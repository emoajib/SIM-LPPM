<?php

namespace App\Livewire\Research\Proposal\Components;

use App\Enums\ProposalStatus;
use App\Livewire\Traits\WithApproval;
use App\Livewire\Traits\WithTeamManagement;
use App\Models\Proposal;
use App\Models\User;
use App\Services\LecturerEligibilityService;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class WorkflowActions extends Component
{
    use WithApproval, WithTeamManagement {
        WithApproval::toast insteadof WithTeamManagement;
        WithApproval::toastSuccess insteadof WithTeamManagement;
        WithApproval::toastError insteadof WithTeamManagement;
        WithApproval::toastWarning insteadof WithTeamManagement;
        WithApproval::toastInfo insteadof WithTeamManagement;
        WithApproval::getDefaultToastTitle insteadof WithTeamManagement;
    }

    public Proposal $proposal;

    public function mount(Proposal $proposal): void
    {
        $this->proposal = $proposal;
    }

    protected function getProposal(): Proposal
    {
        return $this->proposal;
    }

    #[Computed]
    public function canEdit(): bool
    {
        $user = auth()->user();

        // Single source of truth: ProposalPolicy::update (WS5 parity).
        if (! $user->can('update', $this->proposal)) {
            return false;
        }

        // The submission schedule window only restricts the submitter
        // editing their own draft; Admin LPPM assistance is not blocked.
        if ($this->proposal->submitter_id === $user->id
            && ! $user->activeHasAnyRole(User::adminLppmRoles())
            && $this->proposal->status === ProposalStatus::DRAFT) {
            return app(LecturerEligibilityService::class)->getScheduleStatus()['research_open'] ?? true;
        }

        return true;
    }

    #[Computed]
    public function canDelete(): bool
    {
        $user = auth()->user();

        // Submitter of a draft proposal can always delete (schedule does not restrict deletion)
        return $this->proposal->status === ProposalStatus::DRAFT
            && $this->proposal->submitter_id === $user->id;
    }

    public function render(): View
    {
        return view('livewire.research.proposal.components.workflow-actions');
    }
}
