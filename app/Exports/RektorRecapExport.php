<?php

// Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager

namespace App\Exports;

use App\Enums\ProposalStatus;
use App\Models\CommunityService;
use App\Models\Proposal;
use App\Models\Research;
use App\Support\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Shared query behind both the Rekap Rektor screen and its exports,
 * so the exported rows always match the filtered on-screen list.
 *
 * @implements WithMapping<Proposal>
 */
class RektorRecapExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(protected array $filters = []) {}

    /**
     * Pipeline bucket key => proposal statuses in that bucket.
     * Buckets map 1–1 onto ProposalStatus values so the dashboard cards
     * and the status column never disagree.
     *
     * @return list<string>
     */
    public static function pipelineStatuses(string $key): array
    {
        return match ($key) {
            'draft' => [ProposalStatus::DRAFT->value],
            'submitted' => [ProposalStatus::SUBMITTED->value, ProposalStatus::NEED_ASSIGNMENT->value],
            'approved' => [ProposalStatus::APPROVED->value],
            'waiting_reviewer' => [ProposalStatus::WAITING_REVIEWER->value],
            'under_review' => [ProposalStatus::UNDER_REVIEW->value],
            'revision_needed' => [ProposalStatus::REVISION_NEEDED->value],
            'revision_submitted' => [ProposalStatus::REVISION_SUBMITTED->value],
            'completed' => [ProposalStatus::COMPLETED->value],
            'rejected' => [ProposalStatus::REJECTED->value],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function pipelineLabels(): array
    {
        return [
            'draft' => 'Draft',
            'submitted' => 'Diajukan / Persetujuan Anggota',
            'approved' => 'Disetujui Dekan',
            'waiting_reviewer' => 'Menunggu Reviewer',
            'under_review' => 'Sedang Direview',
            'revision_needed' => 'Dikembalikan untuk Revisi',
            'revision_submitted' => 'Revisi Diajukan',
            'completed' => 'Didanai / Selesai',
            'rejected' => 'Ditolak Final',
        ];
    }

    /**
     * Bucket key for a stored status. REVIEWED (review finished but final
     * decision not taken yet) is grouped under under_review so no row is
     * invisible in the recap.
     */
    public static function bucketForStatus(ProposalStatus $status): string
    {
        return match ($status) {
            ProposalStatus::DRAFT => 'draft',
            ProposalStatus::SUBMITTED, ProposalStatus::NEED_ASSIGNMENT => 'submitted',
            ProposalStatus::APPROVED => 'approved',
            ProposalStatus::WAITING_REVIEWER => 'waiting_reviewer',
            ProposalStatus::UNDER_REVIEW, ProposalStatus::REVIEWED => 'under_review',
            ProposalStatus::REVISION_NEEDED => 'revision_needed',
            ProposalStatus::REVISION_SUBMITTED => 'revision_submitted',
            ProposalStatus::COMPLETED => 'completed',
            ProposalStatus::REJECTED => 'rejected',
        };
    }

    /**
     * Filter-only query used for aggregate cards (no eager loading or
     * extra selects, so GROUP BY stays portable across SQLite/MySQL/PG).
     *
     * @param  array<string, mixed>  $filters
     */
    public static function buildBaseQuery(array $filters = []): Builder
    {
        return self::applyFilters(Proposal::query(), $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Proposal>
     */
    public static function buildQuery(array $filters = []): Builder
    {
        $query = Proposal::query()
            ->with([
                'submitter.identity.faculty',
                'submitter.identity.studyProgram',
                'researchScheme',
                'communityServiceScheme',
                'reviewers.user',
            ])
            ->withSum('activeBudgetItems as active_budget_total', 'total_price');

        return self::applyFilters($query, $filters)->latest('updated_at');
    }

    /**
     * @param  Builder<Proposal>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Proposal>
     */
    protected static function applyFilters(Builder $query, array $filters): Builder
    {
        $year = (string) ($filters['academicYear'] ?? '');
        $semester = (string) ($filters['semester'] ?? 'all');
        $type = (string) ($filters['type'] ?? 'all');
        $reviewerOutcome = (string) ($filters['reviewerOutcome'] ?? 'all');

        return $query
            ->when($year !== '', fn ($q) => $q->forAcademicPeriod(
                $year,
                in_array($semester, [AcademicPeriod::GANJIL, AcademicPeriod::GENAP], true) ? $semester : null
            ))
            ->when($type === 'research', fn ($q) => $q->where('detailable_type', Research::class))
            ->when($type === 'community', fn ($q) => $q->where('detailable_type', CommunityService::class))
            ->when(($filters['facultyId'] ?? '') !== '', fn ($q) => $q->whereHas(
                'submitter.identity',
                fn ($i) => $i->where('faculty_id', $filters['facultyId'])
            ))
            ->when(($filters['studyProgramId'] ?? '') !== '', fn ($q) => $q->whereHas(
                'submitter.identity',
                fn ($i) => $i->where('study_program_id', $filters['studyProgramId'])
            ))
            ->when(($filters['schemeId'] ?? '') !== '', function ($q) use ($filters) {
                $q->where(function ($q) use ($filters) {
                    $q->where('research_scheme_id', $filters['schemeId'])
                        ->orWhere('community_service_scheme_id', $filters['schemeId']);
                });
            })
            ->when(($filters['pipeline'] ?? 'all') !== 'all', fn ($q) => $q->whereIn(
                'status',
                self::pipelineStatuses((string) $filters['pipeline'])
            ))
            ->when($reviewerOutcome !== 'all', fn ($q) => $q->whereHas(
                'reviewers',
                fn ($r) => $r->where('recommendation', $reviewerOutcome)
                    ->whereRaw('proposal_reviewer.round = (
                        select max(pr2.round) from proposal_reviewer pr2
                        where pr2.proposal_id = proposal_reviewer.proposal_id
                          and pr2.recommendation is not null
                    )')
            ))
            ->when(($filters['needsBudget'] ?? 'all') !== 'all', fn ($q) => $q->where(
                'needs_budget_adjustment',
                $filters['needsBudget'] === '1'
            ))
            ->when(($filters['search'] ?? '') !== '', function ($q) use ($filters) {
                $q->where(function ($q) use ($filters) {
                    $q->where('title', 'like', '%'.$filters['search'].'%')
                        ->orWhereHas('submitter', fn ($u) => $u->where('name', 'like', '%'.$filters['search'].'%'));
                });
            });
    }

    public function query(): Builder
    {
        return self::buildQuery($this->filters);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Judul', 'Pengusul', 'Fakultas', 'Program Studi', 'Jenis', 'Skema',
            'Tahun Akademik', 'Semester', 'Status Pendanaan',
            'Rekomendasi Reviewer Terakhir', 'Total Anggaran (Rp)', 'Perlu Penyesuaian Anggaran',
        ];
    }

    public function map($proposal): array
    {
        $isResearch = $proposal->detailable_type === Research::class;
        $latestReviewer = $proposal->reviewers->firstWhere('recommendation', '!==', null)
            ?? $proposal->reviewers->first();

        $sbkValue = (float) ($proposal->sbk_value ?? 0);
        $budgetTotal = $sbkValue > 0 ? $sbkValue : (float) ($proposal->active_budget_total ?? 0);

        return [
            $proposal->title,
            $proposal->submitter?->name,
            $proposal->submitter?->identity?->faculty?->name,
            $proposal->submitter?->identity?->studyProgram?->name,
            $isResearch ? 'Penelitian' : 'Pengabdian Masyarakat',
            ($isResearch ? $proposal->researchScheme?->name : $proposal->communityServiceScheme?->name),
            $proposal->academic_year,
            ucfirst($proposal->semester ?: 'ganjil'),
            $proposal->status->label(),
            $latestReviewer?->recommendation ? ucfirst($latestReviewer->recommendation) : '-',
            $budgetTotal,
            $proposal->needs_budget_adjustment ? 'Ya' : 'Tidak',
        ];
    }
}
