<?php

// Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager

namespace App\Exports;

use App\Enums\ProposalStatus;
use App\Enums\ReviewStatus;
use App\Models\CommunityService;
use App\Models\Proposal;
use App\Models\Research;
use App\Models\User;
use App\Support\AcademicPeriod;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReviewerReportExport implements FromView, ShouldAutoSize, WithStyles
{
    public function __construct(
        protected string $period,
        protected ?string $type = null,
        protected ?string $search = null,
        protected ?string $semester = null,
        protected ?string $status = null,
        protected ?string $facultyId = null,
        protected ?string $studyProgramId = null,
        protected ?string $recommendation = null
    ) {}

    public function view(): View
    {
        $year = $this->period ?: AcademicPeriod::current();

        // 1. Fetch Proposals (for assignment and scoring rekap)
        $proposalsQuery = Proposal::query()
            ->whereIn('status', [
                ProposalStatus::WAITING_REVIEWER,
                ProposalStatus::UNDER_REVIEW,
                ProposalStatus::REVIEWED,
                ProposalStatus::REVISION_NEEDED,
                ProposalStatus::REVISION_SUBMITTED,
                ProposalStatus::APPROVED,
                ProposalStatus::COMPLETED,
            ])
            ->when($year, fn ($q) => $q->forAcademicYear($year))
            ->when($this->semester && $this->semester !== 'all', fn ($q) => $q->where('semester', $this->semester))
            ->when($this->search, function ($q) {
                $search = (string) $this->search;
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhereHas('submitter', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($this->type && $this->type !== 'all', function ($q) {
                $detailableType = $this->type === 'research'
                    ? Research::class
                    : CommunityService::class;
                $q->where('detailable_type', $detailableType);
            })
            ->when($this->status && $this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when($this->facultyId && $this->facultyId !== 'all', function ($q) {
                $q->whereHas(
                    'submitter.identity',
                    fn ($i) => $i->where('faculty_id', $this->facultyId)
                );
            })
            ->when($this->studyProgramId && $this->studyProgramId !== 'all', function ($q) {
                $q->whereHas(
                    'submitter.identity',
                    fn ($i) => $i->where('study_program_id', $this->studyProgramId)
                );
            })
            // BC-22: rekomendasi reviewer ronde terakhir (mengikuti definisi Rekap Rektor)
            ->when($this->recommendation && $this->recommendation !== 'all', function ($q) {
                $q->whereHas(
                    'reviewers',
                    fn ($r) => $r->where('recommendation', $this->recommendation)
                        ->whereRaw('proposal_reviewer.round = (
                            select max(pr2.round) from proposal_reviewer pr2
                            where pr2.proposal_id = proposal_reviewer.proposal_id
                              and pr2.recommendation is not null
                        )')
                );
            });

        $proposals = $proposalsQuery
            ->with([
                'submitter.identity.faculty',
                'submitter.identity.studyProgram',
                'detailable',
                'researchScheme',
                'communityServiceScheme',
                'reviewers.user',
                'reviewers.logs',
                'reviewers.scores.criteria',
            ])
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

        // 2. Fetch Reviewers (for workload rekap)
        $reviewers = User::role('reviewer')
            ->withCount([
                'reviews as total_assigned' => function ($query) use ($year) {
                    if ($year) {
                        $query->whereHas('proposal', function ($pq) use ($year) {
                            $pq->forAcademicYear($year);
                            if ($this->semester && $this->semester !== 'all') {
                                $pq->where('semester', $this->semester);
                            }
                        });
                    }
                },
                'reviews as pending_count' => function ($query) use ($year) {
                    $query->where('status', ReviewStatus::PENDING->value);
                    if ($year) {
                        $query->whereHas('proposal', function ($pq) use ($year) {
                            $pq->forAcademicYear($year);
                            if ($this->semester && $this->semester !== 'all') {
                                $pq->where('semester', $this->semester);
                            }
                        });
                    }
                },
                'reviews as completed_count' => function ($query) use ($year) {
                    $query->where('status', 'completed');
                    if ($year) {
                        $query->whereHas('proposal', function ($pq) use ($year) {
                            $pq->forAcademicYear($year);
                            if ($this->semester && $this->semester !== 'all') {
                                $pq->where('semester', $this->semester);
                            }
                        });
                    }
                },
            ])
            ->with(['identity.faculty'])
            ->get();

        return view('exports.reviewer-report', [
            'proposals' => $proposals,
            'reviewers' => $reviewers,
            'period' => $this->period,
            'type' => $this->type,
            'semester' => $this->semester,
            'status' => $this->status,
            'facultyId' => $this->facultyId,
            'studyProgramId' => $this->studyProgramId,
            'recommendation' => $this->recommendation,
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
        ];
    }
}
