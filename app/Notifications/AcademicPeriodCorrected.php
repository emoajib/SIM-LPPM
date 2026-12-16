<?php

namespace App\Notifications;

use App\Models\Proposal;
use App\Models\Research;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AcademicPeriodCorrected extends Notification
{
    use Queueable;

    public function __construct(
        public Proposal $proposal,
        public string $oldLabel,
        public string $newLabel,
        public ?string $budgetReason = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $isResearch = $this->proposal->detailable instanceof Research;
        $routeName = $isResearch ? 'research.proposal.show' : 'community-service.proposal.show';

        $message = "Periode akademik usulan '{$this->proposal->title}' dikoreksi Admin LPPM: {$this->oldLabel} menjadi {$this->newLabel}.";

        if ($this->budgetReason) {
            $message .= ' Anggaran perlu penyesuaian untuk periode baru.';
        }

        return [
            'type' => 'academic_period_corrected',
            'title' => 'Koreksi Periode Akademik',
            'message' => $message,
            'body' => $message,
            'proposal_id' => $this->proposal->id,
            'proposal_type' => $isResearch ? 'research' : 'community_service',
            'old_period' => $this->oldLabel,
            'new_period' => $this->newLabel,
            'needs_budget_adjustment' => (bool) $this->proposal->needs_budget_adjustment,
            'link' => route($routeName, $this->proposal),
            'icon' => 'calendar',
            'created_at' => now()->toISOString(),
        ];
    }
}
