<?php

namespace App\Livewire\Admin;

use App\Actions\Proposal\CorrectAcademicPeriod;
use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\User;
use App\Support\AcademicPeriod;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * K3: one-by-one recovery list for proposals terminally rejected by a
 * reviewer recommendation under the pre-BC-22 rules. No mass migration:
 * an admin must review and supply a reason per proposal.
 */
#[Layout('components.layouts.app', ['title' => 'Pulihkan Usulan Ditolak Reviewer', 'pageTitle' => 'Pulihkan Usulan Ditolak Reviewer'])]
class RejectedReviewRecovery extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYear = '';

    #[Locked]
    public ?string $targetId = null;

    #[Validate('required|string|min:10|max:1000')]
    public string $reason = '';

    public bool $showModal = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->activeHasAnyRole(User::adminLppmRoles()), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAcademicYear(): void
    {
        $this->resetPage();
    }

    public function open(string $id): void
    {
        $proposal = Proposal::findOrFail($id);
        $this->authorize('reopenRejectedToRevision', $proposal);

        $this->targetId = $proposal->id;
        $this->reset(['reason']);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function reopen(CorrectAcademicPeriod $action): void
    {
        $proposal = Proposal::findOrFail($this->targetId);
        $this->authorize('reopenRejectedToRevision', $proposal);

        $this->validate();

        try {
            $action->reopenToRevision(auth()->user(), $proposal, $this->reason);
        } catch (ValidationException $e) {
            throw $e;
        }

        $this->showModal = false;
        session()->flash('success', 'Usulan dibuka kembali ke tahap perbaikan.');
    }

    public function render()
    {
        $proposals = Proposal::query()
            ->where('status', ProposalStatus::REJECTED->value)
            ->whereHas('reviewers', fn ($q) => $q->where('recommendation', ProposalStatus::REJECTED->value))
            ->when($this->academicYear !== '', fn ($q) => $q->forAcademicYear($this->academicYear))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('title', 'like', '%'.$this->search.'%')
                        ->orWhereHas('submitter', fn ($u) => $u->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->with(['submitter.identity', 'reviewers.user'])
            ->latest('updated_at')
            ->paginate(15);

        $years = AcademicPeriod::optionsFromPeriods(
            Proposal::query()->whereNotNull('start_year')->get(['start_year', 'semester'])
        );

        return view('livewire.admin.rejected-review-recovery', [
            'proposals' => $proposals,
            'academicYears' => $years,
        ]);
    }
}
