<?php

namespace App\Livewire\Research\Proposal;

use App\Enums\ProposalStatus;
use App\Livewire\Actions\ApproveProposalAction;
use App\Livewire\Concerns\HasToast;
use App\Models\Proposal;
use App\Models\ProposalStatusLog;
use App\Notifications\ReviewerAssignment;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * @property-read Proposal|null $proposal
 * @property-read bool $canApprove
 */
class KepalaLppmInitialApproval extends Component
{
    use HasToast;

    public string $proposalId = '';

    public bool $showModal = false;

    public function mount(string $proposalId): void
    {
        $this->proposalId = $proposalId;
    }

    #[Computed]
    public function proposal()
    {
        return Proposal::find($this->proposalId);
    }

    #[Computed]
    public function canApprove(): bool
    {
        $user = Auth::user();
        $isKepalaLppm = $user?->activeHasRole('kepala lppm');
        $proposal = $this->proposal;

        if (! $isKepalaLppm || $proposal->status !== ProposalStatus::APPROVED) {
            return false;
        }

        // APPROVED berarti dua tahap berbeda: pasca-Dekan (belum ada
        // reviewer) dan pasca-review semua approved. Keduanya boleh
        // ditindaklanjuti Kepala LPPM di sini; reviewer yang masih
        // berjalan tidak boleh (tidak ada aksi Kepala LPPM di tengah).
        return ! $proposal->reviewers()->exists() || $proposal->hasAllReviewersApproved();
    }

    /**
     * True bila APPROVED ini adalah hasil semua reviewer menyetujui —
     * artinya klik Kepala LPPM berikutnya adalah persetujuan final
     * (COMPLETED) tanpa review ulang.
     */
    #[Computed]
    public function isFinalApproval(): bool
    {
        return $this->proposal->hasAllReviewersApproved();
    }

    public function openApprovalModal(): void
    {
        $this->showModal = true;
        $this->dispatch('open-initial-approval-modal');
    }

    public function cancelApproval(): void
    {
        $this->showModal = false;
    }

    #[On('confirm-initial-approval')]
    public function approve(): void
    {
        $user = Auth::user();
        $isKepalaLppm = $user?->activeHasRole('kepala lppm');

        if (! $isKepalaLppm) {
            $message = 'Anda tidak memiliki akses untuk menyetujui proposal';
            session()->flash('error', $message);
            $this->toastError($message);

            return;
        }

        $proposal = $this->proposal;

        if ($proposal->status !== ProposalStatus::APPROVED) {
            $message = 'Proposal tidak dalam status yang dapat disetujui';
            session()->flash('error', $message);
            $this->toastError($message);

            return;
        }

        try {
            $notificationService = app(NotificationService::class);

            if ($proposal->hasAllReviewersApproved()) {
                // Pasca-review: semua reviewer sudah menyetujui. Klik Kepala
                // LPPM di sini adalah persetujuan FINAL (COMPLETED) — review
                // cukup dilakukan sekali, tidak ada review ulang (ronde,
                // status, dan rekomendasi reviewer tidak disentuh).
                $oldStatus = $proposal->status;
                $result = app(ApproveProposalAction::class)
                    ->execute($proposal->fresh(), ProposalStatus::COMPLETED->value);

                if (! $result['success']) {
                    session()->flash('error', $result['message']);
                    $this->toastError($result['message']);

                    return;
                }

                ProposalStatusLog::create([
                    'proposal_id' => $proposal->id,
                    'user_id' => $user->id,
                    'status_before' => $oldStatus,
                    'status_after' => ProposalStatus::COMPLETED,
                    'notes' => 'Persetujuan final Kepala LPPM pasca review: semua reviewer menyetujui, tanpa review ulang.',
                    'at' => now(),
                ]);

                Log::info('Kepala LPPM final approval pasca review', [
                    'proposal_id' => $proposal->id,
                    'user_id' => $user->id,
                    'new_status' => ProposalStatus::COMPLETED->value,
                ]);

                $message = 'Proposal disetujui final oleh Kepala LPPM dan selesai.';
                session()->flash('success', $message);
                $this->toastSuccess($message);
            } elseif ($proposal->reviewers()->exists()) {
                // Reviewer sudah ditugaskan tetapi belum semua tuntas /
                // belum semua menyetujui: tidak ada aksi Kepala LPPM di
                // tengah proses review, dan tidak ada review ulang.
                $message = 'Proposal sedang dalam proses review oleh reviewer. Persetujuan Kepala LPPM dapat diberikan setelah semua reviewer selesai.';
                session()->flash('error', $message);
                $this->toastError($message);

                return;
            } else {
                // First submission - transition to WAITING_REVIEWER status
                $proposal->update([
                    'status' => ProposalStatus::WAITING_REVIEWER,
                ]);

                Log::info('Kepala LPPM initial approval', [
                    'proposal_id' => $proposal->id,
                    'user_id' => $user->id,
                    'new_status' => ProposalStatus::WAITING_REVIEWER->value,
                ]);

                // Send notification to Admin LPPM to assign reviewers
                $adminLppmUsers = $notificationService->getUsersByRole(['admin lppm']);

                if ($adminLppmUsers->isNotEmpty()) {
                    $notificationService->sendToMany($adminLppmUsers, new ReviewerAssignment($proposal, $user));
                }

                $message = 'Proposal berhasil disetujui dan siap untuk ditugaskan reviewer oleh Admin LPPM';
                session()->flash('success', $message);
                $this->toastSuccess($message);
            }

            $this->dispatch('close-modal', modalId: 'initialApprovalModal');
            $this->dispatch('proposal-initial-approved', proposalId: $proposal->id);
            $this->showModal = false;
            // Refresh page to show updated status
            $this->dispatch('refresh-page');
        } catch (\Exception $e) {
            Log::error('Kepala LPPM initial approval failed', [
                'proposal_id' => $proposal->id,
                'error' => $e->getMessage(),
            ]);

            $message = 'Terjadi kesalahan saat menyetujui proposal: '.$e->getMessage();
            session()->flash('error', $message);
            $this->toastError($message);
        }
    }

    public function render(): View
    {
        return view('livewire.research.proposal.kepala-lppm-initial-approval');
    }
}
