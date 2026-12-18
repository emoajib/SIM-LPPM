<?php

namespace App\Livewire\Research\Proposal;

use App\Actions\Proposal\DecideRejectedProposalAction;
use App\Enums\ProposalStatus;
use App\Livewire\Concerns\HasToast;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\ProposalStatusLog;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * @property-read Proposal|null $proposal
 * @property-read bool $canDecide
 * @property-read Collection|ProposalReviewer[] $pendingReviewers
 * @property-read Collection $reviewSummary
 */
class KepalaLppmFinalDecision extends Component
{
    use HasToast;

    public string $proposalId = '';

    public string $decision = '';

    public string $notes = '';

    public function mount(string $proposalId): void
    {
        $this->proposalId = $proposalId;
    }

    #[Computed]
    public function proposal(): ?Proposal
    {
        return Proposal::with(['reviewers.user', 'teamMembers'])->find($this->proposalId);
    }

    #[Computed]
    public function canDecide(): bool
    {
        $user = Auth::user();

        if (! $user?->activeHasRole('kepala lppm')) {
            return false;
        }

        $proposal = $this->proposal;

        if ($proposal === null) {
            return false;
        }

        if ($proposal->status === ProposalStatus::REVISION_SUBMITTED) {
            return true;
        }

        // BC-25: usulan REJECTED rekomendasi reviewer menunggu keputusan
        // final Kepala LPPM (policy-only: origin pejabat tetap tertutup).
        return $proposal->status === ProposalStatus::REJECTED
            && $user->can('decideReviewerRejected', $proposal);
    }

    /**
     * @return Collection<int, ProposalReviewer>
     */
    #[Computed]
    public function pendingReviewers(): Collection
    {
        return $this->proposal->pendingReviewers()->get();
    }

    /**
     * @return Collection<(int|string), int<0, max>>
     */
    #[Computed]
    public function reviewSummary(): Collection
    {
        return $this->proposal->reviewers()
            ->select('recommendation')
            ->get()
            ->groupBy('recommendation')
            ->map->count();
    }

    public function openDecisionModal(string $decision): void
    {
        $this->decision = $decision;
        $this->notes = '';
        $this->dispatch('open-final-decision-modal');
    }

    public function cancelDecision(): void
    {
        $this->decision = '';
        $this->notes = '';
    }

    #[On('confirm-final-decision')]
    public function processDecision(): void
    {
        $user = Auth::user();
        $isKepalaLppm = $user?->activeHasRole('kepala lppm');

        if (! $isKepalaLppm) {
            $message = 'Anda tidak memiliki akses untuk membuat keputusan';
            session()->flash('error', $message);
            $this->toastError($message);

            return;
        }

        $proposal = $this->proposal;

        // BC-25: REJECTED rekomendasi reviewer diputuskan lewat action
        // khusus (kembalikan untuk perbaikan / tolak final tercatat).
        if ($proposal->status === ProposalStatus::REJECTED) {
            $this->processRejectedDecision($user, $proposal);

            return;
        }

        if ($proposal->status !== ProposalStatus::REVISION_SUBMITTED) {
            $message = 'Proposal tidak dalam status yang dapat diputuskan';
            session()->flash('error', $message);
            $this->toastError($message);

            return;
        }

        $validDecisions = ['completed', 'revision_needed', 'rejected'];

        if (! in_array($this->decision, $validDecisions)) {
            $message = 'Keputusan tidak valid';
            session()->flash('error', $message);
            $this->toastError($message);

            return;
        }

        // Catatan wajib diisi saat mengembalikan ke perbaikan
        if ($this->decision === 'revision_needed' && empty(trim($this->notes))) {
            $message = 'Catatan perbaikan wajib diisi agar dosen mengetahui apa yang harus diperbaiki.';
            session()->flash('error', $message);
            $this->toastError($message);

            return;
        }

        try {
            $newStatus = match ($this->decision) {
                'completed' => ProposalStatus::COMPLETED,
                'rejected' => ProposalStatus::REJECTED,
                'revision_needed' => ProposalStatus::REVISION_NEEDED,
            };

            // Validate transition
            if (! $proposal->status->canTransitionTo($newStatus)) {
                $message = 'Transisi status tidak diizinkan';
                session()->flash('error', $message);
                $this->toastError($message);

                return;
            }

            // Store decision notes in status log (before update)
            $oldStatus = $proposal->status;

            $proposal->update([
                'status' => $newStatus,
            ]);

            ProposalStatusLog::create([
                'proposal_id' => $proposal->id,
                'user_id' => $user->id,
                'status_before' => $oldStatus,
                'status_after' => $newStatus,
                'notes' => $this->notes,
                'at' => now(),
            ]);

            Log::info('Kepala LPPM final decision', [
                'proposal_id' => $proposal->id,
                'user_id' => $user->id,
                'decision' => $this->decision,
                'new_status' => $newStatus->value,
                'notes' => $this->notes,
            ]);

            // Send notifications
            $this->sendNotifications($proposal, $this->decision, $user);

            $message = match ($this->decision) {
                'completed' => 'Proposal berhasil disetujui dan selesai.',
                'rejected' => 'Proposal telah ditolak.',
                'revision_needed' => 'Proposal memerlukan perbaikan dan dikembalikan ke pengusul.',
                default => 'Keputusan berhasil diproses.',
            };

            session()->flash('success', $message);
            $this->toastSuccess($message);
            $this->dispatch('close-final-decision-modal');
            $this->dispatch('proposal-final-decided', proposalId: $proposal->id, decision: $this->decision);
            $this->cancelDecision();
        } catch (\Exception $e) {
            Log::error('Kepala LPPM final decision failed', [
                'proposal_id' => $proposal->id,
                'error' => $e->getMessage(),
            ]);

            $message = 'Terjadi kesalahan saat membuat keputusan: '.$e->getMessage();
            session()->flash('error', $message);
            $this->toastError($message);
        }
    }

    /**
     * BC-25: keputusan Kepala LPPM atas usulan REJECTED rekomendasi
     * reviewer — kembalikan untuk perbaikan atau tolak final tercatat.
     * Otorisasi origin dan validasi catatan ditegakkan action + policy.
     */
    private function processRejectedDecision(User $user, Proposal $proposal): void
    {
        try {
            $result = app(DecideRejectedProposalAction::class)->execute(
                $user,
                $proposal,
                $this->decision,
                $this->notes
            );

            if (! $result['success']) {
                session()->flash('error', $result['message']);
                $this->toastError($result['message']);

                return;
            }

            Log::info('Kepala LPPM rejected-review decision', [
                'proposal_id' => $proposal->id,
                'user_id' => $user->id,
                'decision' => $this->decision,
                'notes' => $this->notes,
            ]);

            $this->sendNotifications($proposal, $this->decision, $user);

            session()->flash('success', $result['message']);
            $this->toastSuccess($result['message']);
            $this->dispatch('close-final-decision-modal');
            $this->dispatch('proposal-final-decided', proposalId: $proposal->id, decision: $this->decision);
            $this->cancelDecision();
        } catch (\Exception $e) {
            Log::error('Kepala LPPM rejected-review decision failed', [
                'proposal_id' => $proposal->id,
                'error' => $e->getMessage(),
            ]);

            $message = 'Terjadi kesalahan saat membuat keputusan: '.$e->getMessage();
            session()->flash('error', $message);
            $this->toastError($message);
        }
    }

    /**
     * Send notifications to stakeholders
     */
    protected function sendNotifications(Proposal $proposal, string $decision, User $kepalaLppm): void
    {
        $notificationService = app(NotificationService::class);

        $faculty = $proposal->submitter->identity?->faculty;
        $dekan = $faculty->deanUser ?? User::role('dekan')->whereHas('identity', function ($query) use ($faculty) {
            $query->where('faculty_id', $faculty?->id);
        })->first();

        // Get recipients
        $recipients = collect()
            ->push($proposal->submitter) // Submitter
            ->push($dekan) // Relevant Dekan
            ->push(User::role('admin lppm')->first()) // Admin LPPM
            ->merge($proposal->teamMembers) // Team Members
            ->filter()
            ->unique('id')
            ->values();

        $notificationService->notifyFinalDecision(
            $proposal,
            $decision,
            $kepalaLppm,
            $recipients
        );
    }

    public function render(): View
    {
        return view('livewire.research.proposal.kepala-lppm-final-decision');
    }
}
