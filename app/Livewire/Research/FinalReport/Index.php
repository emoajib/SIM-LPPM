<?php

declare(strict_types=1);

namespace App\Livewire\Research\FinalReport;

use App\Enums\ProposalStatus;
use App\Enums\ReviewStatus;
use App\Livewire\Abstracts\ReportIndex;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;

class Index extends ReportIndex
{
    protected function getDetailableType(): string
    {
        return 'App\Models\Research';
    }

    protected function getStatusFilter(): array
    {
        return [ProposalStatus::COMPLETED, ProposalStatus::APPROVED];
    }

    /**
     * Draft Laporan Akhir boleh dimulai sejak semua reviewer menyetujui
     * (APPROVED pasca-review); APPROVED pasca-Dekan yang belum direview
     * tidak ikut. Pengajuan tetap mensyaratkan COMPLETED di halaman detail.
     */
    protected function applyEligibilityConstraint(Builder $query): Builder
    {
        $required = (int) Setting::get('reviewer_count_required', 1);

        return $query->where(function (Builder $q) use ($required) {
            $q->where('status', ProposalStatus::COMPLETED->value)
                ->orWhere(function (Builder $approved) use ($required) {
                    $approved->where('status', ProposalStatus::APPROVED->value)
                        ->has('reviewers', '>=', $required)
                        ->whereDoesntHave('reviewers', function (Builder $reviewer) {
                            $reviewer->where(function (Builder $bad) {
                                $bad->where('status', '!=', ReviewStatus::COMPLETED->value)
                                    ->orWhereNull('recommendation')
                                    ->orWhere('recommendation', '!=', ProposalStatus::APPROVED->value);
                            });
                        });
                });
        });
    }

    protected function getViewName(): string
    {
        return 'livewire.research.final-report.index';
    }

    protected function getRelations(): array
    {
        return [
            'submitter.identity',
            'researchScheme',
            'focusArea',
            'progressReports' => fn ($q) => $q->finalReports()->latest(),
        ];
    }
}
