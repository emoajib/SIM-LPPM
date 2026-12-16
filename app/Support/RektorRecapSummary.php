<?php

// Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager

namespace App\Support;

use App\Enums\ProposalStatus;
use App\Exports\RektorRecapExport;
use App\Models\CommunityServiceScheme;
use App\Models\Research;
use App\Models\ResearchScheme;
use Illuminate\Support\Facades\DB;

/**
 * Aggregate cards for the Rekap Rektor page and its PDF export.
 * All aggregates are built from RektorRecapExport::buildBaseQuery so the
 * screen, the PDF, and the Excel export always share one filter definition.
 */
final class RektorRecapSummary
{
    /**
     * Pipeline bucket counts. The caller's pipeline filter is ignored so
     * every card keeps its absolute count.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int>
     */
    public static function pipelineCounts(array $filters): array
    {
        $counts = array_fill_keys(array_keys(RektorRecapExport::pipelineLabels()), 0);
        $filters['pipeline'] = 'all';

        $rows = RektorRecapExport::buildBaseQuery($filters)
            ->reorder()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach ($rows as $status => $total) {
            $enum = ProposalStatus::tryFrom((string) $status);

            if ($enum) {
                $counts[RektorRecapExport::bucketForStatus($enum)] += (int) $total;
            }
        }

        return $counts;
    }

    /**
     * Two-dimension highlights around the BC-22 rule.
     *
     * @param  array<string, mixed>  $filters
     * @return array{waiting_revision: int, rejected_to_funded: int}
     */
    public static function recoveryCounts(array $filters): array
    {
        $filters['pipeline'] = 'all';

        $base = fn () => RektorRecapExport::buildBaseQuery($filters)
            ->whereHas('reviewers', fn ($r) => $r->where('recommendation', ProposalStatus::REJECTED->value));

        return [
            'waiting_revision' => $base()->whereIn('status', [
                ProposalStatus::REVISION_NEEDED->value,
                ProposalStatus::REVISION_SUBMITTED->value,
            ])->count(),
            'rejected_to_funded' => $base()->whereIn('status', [
                ProposalStatus::APPROVED->value,
                ProposalStatus::COMPLETED->value,
            ])->count(),
        ];
    }

    /**
     * Budget totals per scheme and faculty, mirroring the "approved budget"
     * definition (sbk_value wins, otherwise active RAB items). Aggregated
     * through a derived table so rows are never multiplied by RAB items.
     *
     * @param  array<string, mixed>  $filters
     * @return array{by_scheme: array<int, array{label: string, total: float}>, by_faculty: array<int, array{label: string, total: float}>, grand_total: float}
     */
    public static function budgetSummary(array $filters): array
    {
        $budgetExpr = 'case when coalesce(proposals.sbk_value, 0) > 0 then proposals.sbk_value
            else (select coalesce(sum(bi.total_price), 0) from budget_items bi
                  where bi.proposal_id = proposals.id and bi.is_active = true) end';

        $schemeInner = RektorRecapExport::buildBaseQuery($filters)
            ->reorder()
            ->selectRaw("proposals.id as proposal_id, case when proposals.detailable_type = ? then 'research' else 'community' end as scheme_type", [Research::class])
            ->selectRaw('case when proposals.detailable_type = ? then proposals.research_scheme_id else proposals.community_service_scheme_id end as scheme_id', [Research::class])
            ->selectRaw($budgetExpr.' as budget_total');

        $schemeRows = DB::query()
            ->fromSub($schemeInner->toBase(), 'p')
            ->selectRaw('scheme_type, scheme_id, sum(budget_total) as total')
            ->groupBy('scheme_type', 'scheme_id')
            ->get();

        $researchNames = ResearchScheme::query()->pluck('name', 'id');
        $communityNames = CommunityServiceScheme::query()->pluck('name', 'id');

        $byScheme = $schemeRows
            ->map(function ($row) use ($researchNames, $communityNames) {
                $isResearch = $row->scheme_type === 'research';
                $name = $isResearch
                    ? $researchNames->get($row->scheme_id)
                    : $communityNames->get($row->scheme_id);

                return [
                    'label' => ($isResearch ? 'Penelitian' : 'Pengabdian').' — '.($name ?: 'Tanpa Skema'),
                    'total' => (float) $row->total,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $facultyInner = RektorRecapExport::buildBaseQuery($filters)
            ->reorder()
            ->join('users as u', 'u.id', '=', 'proposals.submitter_id')
            ->leftJoin('identities as i', 'i.user_id', '=', 'u.id')
            ->leftJoin('faculties as f', 'f.id', '=', 'i.faculty_id')
            ->selectRaw('proposals.id as proposal_id')
            ->selectRaw("coalesce(f.name, 'Tanpa Fakultas') as label")
            ->selectRaw($budgetExpr.' as budget_total');

        $facultyRows = DB::query()
            ->fromSub($facultyInner->toBase(), 'p')
            ->selectRaw('label, sum(budget_total) as total')
            ->groupBy('label')
            ->get();

        $byFaculty = $facultyRows
            ->map(fn ($row) => ['label' => $row->label, 'total' => (float) $row->total])
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'by_scheme' => $byScheme,
            'by_faculty' => $byFaculty,
            'grand_total' => array_sum(array_column($byScheme, 'total')),
        ];
    }
}
