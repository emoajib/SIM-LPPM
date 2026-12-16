<?php

// Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager

namespace App\Livewire\Reports;

use App\Enums\ProposalStatus;
use App\Livewire\Concerns\HasToast;
use App\Livewire\Traits\WithInstitutionalApproval;
use App\Models\CommunityService;
use App\Models\Faculty;
use App\Models\InstitutionalReport;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\ReviewLog;
use App\Models\StudyProgram;
use App\Models\User;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Laporan Reviewer', 'pageTitle' => 'Laporan Penugasan & Reviewer'])]
class ReviewerReport extends Component
{
    use HasToast, WithInstitutionalApproval, WithPagination;

    #[Url(history: true)]
    public string $activeTab = 'assignment'; // assignment, workload, scoring

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $typeFilter = 'all'; // all, research, community_service

    #[Url(history: true)]
    public string $yearFilter = '';

    #[Url(history: true)]
    public string $semesterFilter = 'all';

    #[Url(history: true)]
    public string $statusFilter = 'all'; // all or ProposalStatus value

    #[Url(history: true)]
    public string $facultyFilter = 'all';

    #[Url(history: true)]
    public string $studyProgramFilter = 'all';

    // BC-22: latest-round reviewer recommendation (approved/revision_needed/rejected)
    #[Url(history: true)]
    public string $recommendationFilter = 'all';

    public ?string $selectedProposalId = null;

    public ?Proposal $selectedProposal = null;

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['admin lppm', 'admin lppm saintek', 'admin lppm dekabita', 'superadmin', 'rektor', 'kepala lppm'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        $this->yearFilter = AcademicPeriod::current();
        $this->semesterFilter = request()->query('semester', 'all');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSemesterFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedFacultyFilter(): void
    {
        // Prodi terikat fakultas — mulai lagi dari semua prodi.
        $this->studyProgramFilter = 'all';
        $this->resetPage();
    }

    public function updatedStudyProgramFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRecommendationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->typeFilter = 'all';
        $this->semesterFilter = 'all';
        $this->statusFilter = 'all';
        $this->facultyFilter = 'all';
        $this->studyProgramFilter = 'all';
        $this->recommendationFilter = 'all';
        $this->yearFilter = AcademicPeriod::current();
        $this->resetPage();
    }

    public function selectProposal(?string $proposalId): void
    {
        $this->selectedProposalId = $proposalId;
        if ($proposalId) {
            $this->selectedProposal = Proposal::query()
                ->with([
                    'submitter.identity.faculty',
                    'reviewers.user',
                    'reviewers.scores.criteria',
                ])
                ->find($proposalId);
        } else {
            $this->selectedProposal = null;
        }
    }

    #[Computed]
    public function proposals()
    {
        $query = Proposal::query()
            ->whereIn('status', [
                ProposalStatus::WAITING_REVIEWER,
                ProposalStatus::UNDER_REVIEW,
                ProposalStatus::REVIEWED,
                ProposalStatus::REVISION_NEEDED,
                ProposalStatus::REVISION_SUBMITTED,
                ProposalStatus::APPROVED,
                ProposalStatus::COMPLETED,
                // BC-22: usulan lama yang ter-veto rekomendasi reviewer tetap
                // tampil di laporan (tidak hilang dari data).
                ProposalStatus::REJECTED,
            ]);

        $proposals = $query
            ->with([
                'submitter.identity.faculty',
                'submitter.identity.studyProgram',
                'detailable',
                'researchScheme',
                'communityServiceScheme',
                'reviewers.user',
                'reviewers.logs',
            ])
            ->when($this->search, function ($q) {
                $search = (string) $this->search;
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhereHas('submitter', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($this->typeFilter !== 'all', function ($q) {
                $type = (string) $this->typeFilter;
                $detailableType = $type === 'research'
                    ? Research::class
                    : CommunityService::class;
                $q->where('detailable_type', $detailableType);
            })
            ->when($this->yearFilter, function ($q) {
                $q->forAcademicYear($this->yearFilter);
            })
            ->when($this->semesterFilter !== 'all', function ($q) {
                $q->where('semester', $this->semesterFilter);
            })
            ->when($this->statusFilter !== 'all', function ($q) {
                $q->where('status', $this->statusFilter);
            })
            ->when($this->facultyFilter !== 'all', function ($q) {
                $q->whereHas(
                    'submitter.identity',
                    fn ($i) => $i->where('faculty_id', $this->facultyFilter)
                );
            })
            ->when($this->studyProgramFilter !== 'all', function ($q) {
                $q->whereHas(
                    'submitter.identity',
                    fn ($i) => $i->where('study_program_id', $this->studyProgramFilter)
                );
            })
            // BC-22: rekomendasi reviewer ronde terakhir (mengikuti definisi Rekap Rektor)
            ->when($this->recommendationFilter !== 'all', function ($q) {
                $q->whereHas(
                    'reviewers',
                    fn ($r) => $r->where('recommendation', $this->recommendationFilter)
                        ->whereRaw('proposal_reviewer.round = (
                            select max(pr2.round) from proposal_reviewer pr2
                            where pr2.proposal_id = proposal_reviewer.proposal_id
                              and pr2.recommendation is not null
                        )')
                );
            })
            ->get();

        $proposals = $proposals->sort(function ($a, $b) {
            // Primary: Penelitian vs PKM
            $typeA = $a->detailable_type === Research::class ? 1 : 2;
            $typeB = $b->detailable_type === Research::class ? 1 : 2;

            if ($typeA !== $typeB) {
                return $typeA <=> $typeB;
            }

            // Secondary: Skor Rev 1 Descending
            $getScore = function ($proposal) {
                $r = $proposal->reviewers->first();

                return $r && $r->isCompleted() ? (float) ($r->latestLog()->total_score ?? 0) : -1;
            };

            $scoreA = $getScore($a);
            $scoreB = $getScore($b);

            if ($scoreA !== $scoreB) {
                return $scoreB <=> $scoreA; // Descending
            }

            // Tertiary: created_at descending
            return $b->created_at <=> $a->created_at;
        })->values();

        // Manual pagination
        $page = $this->getPage();
        $perPage = 15;

        return new LengthAwarePaginator(
            $proposals->forPage($page, $perPage),
            $proposals->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    #[Computed]
    public function reviewersWorkload()
    {
        // Semua filter pada bar filter berlaku juga di tab beban kerja:
        // hitungan penugasan hanya dari usulan yang lolos filter aktif
        // (tahun akademik, semester, jenis, status, fakultas, prodi,
        // dan hasil rekomendasi reviewer ronde terakhir).
        $proposalFilter = function ($pq) {
            if ($this->yearFilter) {
                Proposal::applyAcademicYearFilter($pq, $this->yearFilter);
            }
            if ($this->semesterFilter !== 'all') {
                $pq->where('semester', $this->semesterFilter);
            }
            if ($this->typeFilter !== 'all') {
                $pq->where('detailable_type', $this->typeFilter === 'research' ? Research::class : CommunityService::class);
            }
            if ($this->statusFilter !== 'all') {
                $pq->where('status', $this->statusFilter);
            }
            if ($this->facultyFilter !== 'all') {
                $pq->whereHas('submitter.identity', fn ($i) => $i->where('faculty_id', $this->facultyFilter));
            }
            if ($this->studyProgramFilter !== 'all') {
                $pq->whereHas('submitter.identity', fn ($i) => $i->where('study_program_id', $this->studyProgramFilter));
            }
        };

        $reviewFilter = function ($query) use ($proposalFilter) {
            $query->whereHas('proposal', $proposalFilter);
            if ($this->recommendationFilter !== 'all') {
                $query->where('recommendation', $this->recommendationFilter)
                    ->whereRaw('proposal_reviewer.round = (
                        select max(pr2.round) from proposal_reviewer pr2
                        where pr2.proposal_id = proposal_reviewer.proposal_id
                          and pr2.recommendation is not null
                    )');
            }
        };

        return User::role('reviewer')
            ->withCount([
                'reviews as total_assigned' => $reviewFilter,
                'reviews as pending_count' => function ($query) use ($reviewFilter) {
                    $query->where('status', 'pending');
                    $reviewFilter($query);
                },
                'reviews as completed_count' => function ($query) use ($reviewFilter) {
                    $query->where('status', 'completed');
                    $reviewFilter($query);
                },
            ])
            ->with(['identity.faculty'])
            ->get();
    }

    #[Computed]
    public function summaryStats(): array
    {
        $year = $this->yearFilter;

        $totalProposals = Proposal::query()
            ->whereIn('status', [
                ProposalStatus::WAITING_REVIEWER,
                ProposalStatus::UNDER_REVIEW,
                ProposalStatus::REVIEWED,
                ProposalStatus::REVISION_NEEDED,
                ProposalStatus::REVISION_SUBMITTED,
                ProposalStatus::APPROVED,
                ProposalStatus::COMPLETED,
                // BC-22: usulan lama yang ter-veto rekomendasi reviewer tetap
                // tampil di laporan (tidak hilang dari data).
                ProposalStatus::REJECTED,
            ])
            ->when($year, fn ($q) => $q->forAcademicYear($year))
            ->when($this->semesterFilter !== 'all', fn ($q) => $q->where('semester', $this->semesterFilter))
            ->count();

        $assigned = Proposal::query()
            ->whereIn('status', [
                ProposalStatus::WAITING_REVIEWER,
                ProposalStatus::UNDER_REVIEW,
                ProposalStatus::REVIEWED,
                ProposalStatus::REVISION_NEEDED,
                ProposalStatus::REVISION_SUBMITTED,
                ProposalStatus::APPROVED,
                ProposalStatus::COMPLETED,
                // BC-22: usulan lama yang ter-veto rekomendasi reviewer tetap
                // tampil di laporan (tidak hilang dari data).
                ProposalStatus::REJECTED,
            ])
            ->when($year, fn ($q) => $q->forAcademicYear($year))
            ->when($this->semesterFilter !== 'all', fn ($q) => $q->where('semester', $this->semesterFilter))
            ->has('reviewers')
            ->count();

        $unassigned = $totalProposals - $assigned;

        // Calculate review progress
        $totalReviews = ProposalReviewer::query()
            ->whereHas('proposal', function ($q) use ($year) {
                $q->when($year, fn ($sub) => Proposal::applyAcademicYearFilter($sub, $year))
                    ->when($this->semesterFilter !== 'all', fn ($sub) => $sub->where('semester', $this->semesterFilter));
            })
            ->count();

        $completedReviews = ProposalReviewer::query()
            ->whereHas('proposal', function ($q) use ($year) {
                $q->when($year, fn ($sub) => Proposal::applyAcademicYearFilter($sub, $year))
                    ->when($this->semesterFilter !== 'all', fn ($sub) => $sub->where('semester', $this->semesterFilter));
            })
            ->where('status', 'completed')
            ->count();

        $progressPercent = $totalReviews > 0 ? round(($completedReviews / $totalReviews) * 100) : 0;

        // Calculate average score of completed reviews
        // Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager
        $avgScore = round(ReviewLog::query()
            ->whereHas('proposal', function ($q) use ($year) {
                $q->whereIn('status', [
                    ProposalStatus::REVIEWED,
                    ProposalStatus::REVISION_NEEDED,
                    ProposalStatus::REVISION_SUBMITTED,
                    ProposalStatus::APPROVED,
                    ProposalStatus::COMPLETED,
                ])->when($year, fn ($sub) => Proposal::applyAcademicYearFilter($sub, $year))
                    ->when($this->semesterFilter !== 'all', fn ($sub) => $sub->where('semester', $this->semesterFilter));
            })
            ->whereNotNull('completed_at')
            ->avg('total_score') ?? 0, 1);

        return [
            'total_proposals' => $totalProposals,
            'assigned' => $assigned,
            'unassigned' => $unassigned,
            'progress_percent' => $progressPercent,
            'avg_score' => $avgScore,
        ];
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
            ->when($this->facultyFilter !== 'all', fn ($q) => $q->where('faculty_id', $this->facultyFilter))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    #[Computed]
    public function statusOptions(): array
    {
        return collect([
            ProposalStatus::WAITING_REVIEWER,
            ProposalStatus::UNDER_REVIEW,
            ProposalStatus::REVIEWED,
            ProposalStatus::REVISION_NEEDED,
            ProposalStatus::REVISION_SUBMITTED,
            ProposalStatus::APPROVED,
            ProposalStatus::COMPLETED,
            ProposalStatus::REJECTED,
        ])->map(fn (ProposalStatus $s) => [
            'value' => $s->value,
            'label' => $s->label(),
        ])->all();
    }

    #[Computed]
    public function availableYears(): array
    {
        $periods = Proposal::query()
            ->whereNotNull('start_year')
            ->distinct()
            ->get(['start_year', 'semester']);

        $options = AcademicPeriod::optionsFromPeriods($periods);

        return $options !== [] ? $options : [AcademicPeriod::current()];
    }

    private function institutionalYear(): int
    {
        return AcademicPeriod::startYear($this->yearFilter) ?? (int) date('Y');
    }

    #[Computed]
    public function institutionalReport(): ?InstitutionalReport
    {
        return $this->getInstitutionalReport('reviewer', $this->institutionalYear());
    }

    public function submitToRektor(): void
    {
        $this->submitInstitutionalReport('reviewer', $this->institutionalYear(), [
            'search' => $this->search,
            'type' => $this->typeFilter,
            'semester' => $this->semesterFilter,
            'period' => $this->yearFilter,
        ]);
    }

    public function approveReport(): void
    {
        $this->approveInstitutionalReport('reviewer', $this->institutionalYear());
    }

    public function rejectReport(): void
    {
        $this->rejectInstitutionalReport('reviewer', $this->institutionalYear());
    }

    public function resetReport(): void
    {
        $report = $this->institutionalReport();
        if ($report) {
            $report->delete();
            $this->toastSuccess('Status laporan telah di-reset.');
        }
    }

    public function render(): View
    {
        return view('livewire.reports.reviewer-report');
    }
}
