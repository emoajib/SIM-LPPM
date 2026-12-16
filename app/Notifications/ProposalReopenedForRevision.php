<?php

namespace App\Notifications;

use App\Models\Proposal;
use App\Models\Research;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProposalReopenedForRevision extends Notification
{
    use Queueable;

    public function __construct(public Proposal $proposal) {}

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

        return [
            'type' => 'proposal_reopened_for_revision',
            'title' => 'Usulan Dibuka Kembali untuk Perbaikan',
            'message' => "Usulan '{$this->proposal->title}' dibuka kembali untuk perbaikan oleh Admin LPPM.",
            'body' => 'Usulan yang sebelumnya berstatus ditolak berdasarkan rekomendasi reviewer kini dikembalikan ke tahap perbaikan. Sesuai aturan kampus, usulan tetap dapat didanai setelah perbaikan sesuai masukan reviewer disetujui Kepala LPPM. Silakan perbaiki usulan Anda selama jendela revisi terbuka.',
            'proposal_id' => $this->proposal->id,
            'proposal_type' => $isResearch ? 'research' : 'community_service',
            'link' => route($isResearch ? 'research.proposal.show' : 'community-service.proposal.show', $this->proposal),
            'icon' => 'refresh-cw',
            'created_at' => now()->toISOString(),
        ];
    }
}
