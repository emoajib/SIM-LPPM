<?php

namespace App\Livewire\KepalaLppm;

use App\Enums\ProposalStatus;
use App\Models\CommunityService;
use App\Models\CommunityServiceScheme;
use App\Models\Faculty;
use App\Models\Proposal;
use App\Models\Research;
use App\Models\ResearchScheme;
use App\Models\StudyProgram;
use App\Support\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class FinalDecision extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $typeFilter = 'all';

    #[Url]
    public string $yearFilter = '';

    #[Url]
    public string $recommendationFilter = 'all';

    #[Url]
    public string $facultyFilter = '';

    #[Url]
    public string $studyProgramFilter = '';

    #[Url]
    public string $schemeFilter = '';

    public function resetFilters(): void
    {
        $this->search = '';
        $this->typeFilter = 'all';
        $this->yearFilter = '';
        $this->recommendationFilter = 'all';
        $this->facultyFilter = '';
        $this->studyProgramFilter = '';
        $this->schemeFilter = '';
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.kepala-lppm.final-decision');
    }

    #[Computed]
    public function proposals()
    {
        $query = $this->awaitingFinalDecisionQuery();

        return $query
            ->with([
                'submitter.identity',
                'detailable',
                'focusArea',
                'researchScheme',
                'communityServiceScheme',
                'reviewers.user',
            ])
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('title', 'like', "%{$this->search}%")
                        ->orWhere('summary', 'like', "%{$this->search}%");
                });
            })
            ->when($this->typeFilter !== 'all', function ($query) {
                $detailableType = $this->typeFilter === 'research'
                    ? Research::class
                    : CommunityService::class;
                $query->where('detailable_type', $detailableType);
            })
            ->when($this->schemeFilter && $this->typeFilter !== 'all', function ($query) {
                if ($this->typeFilter === 'research') {
                    $query->where('research_scheme_id', $this->schemeFilter);
                } elseif ($this->typeFilter === 'community_service') {
                    $query->where('community_service_scheme_id', $this->schemeFilter);
                }
            })
            ->when($this->yearFilter, function ($query) {
                $query->forAcademicYear($this->yearFilter);
            })
            ->when($this->facultyFilter, function ($query) {
                $query->whereHas('submitter.identity', function ($q) {
                    $q->where('faculty_id', $this->facultyFilter);
                });
            })
            ->when($this->studyProgramFilter, function ($query) {
                $query->whereHas('submitter.identity', function ($q) {
                    $q->where('study_program_id', $this->studyProgramFilter);
                });
            })
            ->when($this->recommendationFilter !== 'all', function ($query) {
                if ($this->recommendationFilter === 'all_approved') {
                    $query->whereHas('reviewers')->whereDoesntHave('reviewers', function ($q) {
                        $q->where('recommendation', '!=', 'approved')->orWhereNull('recommendation');
                    });
                } elseif ($this->recommendationFilter === 'needs_revision') {
                    $query->whereHas('reviewers', function ($q) {
                        $q->where('recommendation', 'revision_needed');
                    });
                } elseif ($this->recommendationFilter === 'rejected') {
                    $query->whereHas('reviewers', function ($q) {
                        $q->where('recommendation', 'rejected');
                    });
                }
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }

    #[Computed]
    public function statusStats(): array
    {
        return [
            'all' => $this->awaitingFinalDecisionQuery()->count(),
            'research' => $this->awaitingFinalDecisionQuery()
                ->where('detailable_type', Research::class)
                ->count(),
            'community_service' => $this->awaitingFinalDecisionQuery()
                ->where('detailable_type', CommunityService::class)
                ->count(),
        ];
    }

    /**
     * Antrean keputusan akhir Kepala LPPM (BC-25):
     * 1) APPROVED pasca-review — semua reviewer menyetujui, menunggu
     *    persetujuan final; 2) REVISION_SUBMITTED — revisi dosen diajukan;
     * 3) REJECTED rekomendasi reviewer yang belum diputus pejabat —
     *    menunggu keputusan Kepala (kembali/revisi atau tolak final).
     *
     * @return Builder<Proposal>
     */
    private function awaitingFinalDecisionQuery(): Builder
    {
        return Proposal::query()
            ->where(function ($query) {
                $query->where('status', ProposalStatus::REVISION_SUBMITTED)
                    ->orWhere(function ($q) {
                        $q->where('status', ProposalStatus::APPROVED)
                            ->whereHas('reviewers')
                            ->whereDoesntHave('reviewers', function ($reviewerQuery) {
                                $reviewerQuery->where('recommendation', '!=', ProposalStatus::APPROVED->value)
                                    ->orWhereNull('recommendation');
                            });
                    })
                    ->orWhere(function ($q) {
                        $q->where('status', ProposalStatus::REJECTED)
                            ->whereHas('reviewers', function ($reviewerQuery) {
                                $reviewerQuery->where('recommendation', ProposalStatus::REJECTED->value);
                            })
                            ->whereDoesntHave('statusLogs', function ($logQuery) {
                                $logQuery->where('status_after', ProposalStatus::REJECTED->value)
                                    ->whereHas('user.roles', function ($roleQuery) {
                                        $roleQuery->whereIn('name', ['kepala lppm', 'dekan']);
                                    });
                            });
                    });
            });
    }

    #[Computed]
    public function availableYears(): array
    {
        $periods = $this->awaitingFinalDecisionQuery()
            ->whereNotNull('start_year')
            ->distinct()
            ->get(['start_year', 'semester']);

        return AcademicPeriod::optionsFromPeriods($periods);
    }

    #[Computed]
    public function availableFaculties()
    {
        return Faculty::orderBy('name')->get();
    }

    #[Computed]
    public function availableStudyPrograms()
    {
        $query = StudyProgram::query();
        if ($this->facultyFilter) {
            $query->where('faculty_id', $this->facultyFilter);
        }

        return $query->orderBy('name')->get();
    }

    #[Computed]
    public function availableSchemes()
    {
        if ($this->typeFilter === 'research') {
            return ResearchScheme::orderBy('name')->get();
        } elseif ($this->typeFilter === 'community_service') {
            return CommunityServiceScheme::orderBy('name')->get();
        }

        return collect();
    }
}
