<?php

// Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager

namespace App\Livewire\Reports;

use App\Exports\RektorRecapExport;
use App\Models\CommunityServiceScheme;
use App\Models\Faculty;
use App\Models\Proposal;
use App\Models\ResearchScheme;
use App\Models\StudyProgram;
use App\Support\AcademicPeriod;
use App\Support\RektorRecapSummary;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Rekap untuk Rektor (K2): read-only pipeline + funding map built from the
 * same query the PDF/Excel exports use, so the numbers on screen and in the
 * exports never diverge. This page grants no new approval authority.
 */
#[Layout('components.layouts.app', [
    'title' => 'Rekap Usulan & Pendanaan',
    'pageTitle' => 'Rekap Usulan & Pendanaan (Rektor)',
    'pageSubtitle' => 'Peta pipeline dan pendanaan usulan — baca-saja, tanpa kewenangan persetujuan baru.',
])]
class RektorRecap extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $academicYear = '';

    #[Url(history: true)]
    public string $semester = 'all';

    #[Url(history: true)]
    public string $type = 'all';

    #[Url(history: true)]
    public string $facultyId = '';

    #[Url(history: true)]
    public string $studyProgramId = '';

    #[Url(history: true)]
    public string $schemeId = '';

    #[Url(history: true)]
    public string $pipeline = 'all';

    #[Url(history: true)]
    public string $reviewerOutcome = 'all';

    #[Url(history: true)]
    public string $needsBudget = 'all';

    #[Url(history: true)]
    public string $search = '';

    public function mount(): void
    {
        $user = Auth::user();

        abort_unless($user && $user->can('module_laporan'), 403, 'Anda tidak memiliki hak akses untuk halaman ini.');

        $this->academicYear = $this->academicYear !== '' ? $this->academicYear : AcademicPeriod::current();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['facultyId', 'type'], true)) {
            $this->studyProgramId = '';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['facultyId', 'studyProgramId', 'schemeId', 'reviewerOutcome', 'needsBudget', 'search', 'pipeline']);
        $this->type = 'all';
        $this->semester = 'all';
        $this->academicYear = AcademicPeriod::current();
        $this->resetPage();
    }

    public function selectPipeline(string $bucket): void
    {
        $this->pipeline = $bucket;
        $this->resetPage();
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return [
            'academicYear' => $this->academicYear,
            'semester' => $this->semester,
            'type' => $this->type,
            'facultyId' => $this->facultyId,
            'studyProgramId' => $this->studyProgramId,
            'schemeId' => $this->schemeId,
            'pipeline' => $this->pipeline,
            'reviewerOutcome' => $this->reviewerOutcome,
            'needsBudget' => $this->needsBudget,
            'search' => $this->search,
        ];
    }

    /**
     * Active filters as query-string for the export buttons.
     *
     * @return array<string, string>
     */
    public function exportQuery(): array
    {
        return array_filter(
            $this->filters(),
            fn ($value) => $value !== '' && $value !== null && $value !== 'all'
        );
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function academicYears(): array
    {
        return AcademicPeriod::optionsFromPeriods(
            Proposal::query()->whereNotNull('start_year')->get(['start_year', 'semester'])
        );
    }

    /**
     * @return Collection<int, Faculty>
     */
    #[Computed]
    public function faculties()
    {
        return Faculty::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, StudyProgram>
     */
    #[Computed]
    public function studyPrograms()
    {
        return StudyProgram::query()
            ->when($this->facultyId !== '', fn ($q) => $q->where('faculty_id', $this->facultyId))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    #[Computed]
    public function schemes(): array
    {
        $research = ResearchScheme::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn ($s) => ['value' => (string) $s->id, 'label' => 'Penelitian — '.$s->name]);
        $community = CommunityServiceScheme::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn ($s) => ['value' => (string) $s->id, 'label' => 'Pengabdian — '.$s->name]);

        return $research->merge($community)->values()->all();
    }

    /**
     * Pipeline cards: one GROUP BY query, mapped onto the shared buckets.
     *
     * @return array<string, int>
     */
    #[Computed]
    public function pipelineCounts(): array
    {
        return RektorRecapSummary::pipelineCounts($this->filters());
    }

    /**
     * Two-dimension highlights around the BC-22 rule.
     *
     * @return array{waiting_revision: int, rejected_to_funded: int}
     */
    #[Computed]
    public function recoveryCounts(): array
    {
        return RektorRecapSummary::recoveryCounts($this->filters());
    }

    /**
     * @return array{by_scheme: array<int, array{label: string, total: float}>, by_faculty: array<int, array{label: string, total: float}>, grand_total: float}
     */
    #[Computed]
    public function budgetSummary(): array
    {
        return RektorRecapSummary::budgetSummary($this->filters());
    }

    public function render()
    {
        $proposals = RektorRecapExport::buildQuery($this->filters())
            ->paginate(25);

        return view('livewire.reports.rektor-recap', [
            'proposals' => $proposals,
        ]);
    }
}
