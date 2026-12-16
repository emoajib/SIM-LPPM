<?php

namespace App\Livewire\Admin;

use App\Actions\Proposal\CorrectAcademicPeriod as CorrectAcademicPeriodAction;
use App\Models\Proposal;
use App\Support\AcademicPeriod;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Admin LPPM academic-period correction (decision D3/D5).
 * The proposal id is Locked against client-side tampering; the
 * action re-authorizes through ProposalPolicy on the server.
 */
class CorrectAcademicPeriod extends Component
{
    #[Locked]
    public ?string $proposalId = null;

    #[Validate('required|string|regex:/^\d{4}\/\d{4}$/')]
    public string $academicYear = '';

    #[Validate('required|string|in:ganjil,genap')]
    public string $semester = 'ganjil';

    #[Validate('required|string|min:10|max:1000')]
    public string $reason = '';

    public string $budgetReason = '';

    public string $clearNote = '';

    public bool $showModal = false;

    public function mount(?Proposal $proposal = null): void
    {
        $proposal ??= Proposal::find($this->proposalId);

        if ($proposal) {
            $this->proposalId = $proposal->id;
            $this->academicYear = $proposal->academic_year ?? AcademicPeriod::label((int) $proposal->start_year);
            $this->semester = $proposal->semester ?: AcademicPeriod::GANJIL;
        }
    }

    public function open(): void
    {
        $proposal = Proposal::findOrFail($this->proposalId);
        $this->authorize('correctAcademicPeriod', $proposal);

        $this->academicYear = $proposal->academic_year ?? AcademicPeriod::label((int) $proposal->start_year);
        $this->semester = $proposal->semester ?: AcademicPeriod::GANJIL;
        $this->reset(['reason', 'budgetReason', 'clearNote']);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(CorrectAcademicPeriodAction $action): void
    {
        $proposal = Proposal::findOrFail($this->proposalId);
        $this->authorize('correctAcademicPeriod', $proposal);

        $validated = $this->validate();

        try {
            $action(
                auth()->user(),
                $proposal,
                $validated['academicYear'],
                $validated['semester'],
                $validated['reason'],
                trim($this->budgetReason) !== '' ? trim($this->budgetReason) : null,
            );
        } catch (ValidationException $e) {
            throw $e;
        }

        $this->showModal = false;
        session()->flash('success', 'Periode akademik berhasil dikoreksi.');
    }

    public function clearBudgetAdjustment(CorrectAcademicPeriodAction $action): void
    {
        $proposal = Proposal::findOrFail($this->proposalId);
        $this->authorize('clearBudgetAdjustment', $proposal);

        $this->validate(['clearNote' => 'required|string|min:10|max:1000']);

        $action->clearBudgetAdjustment(auth()->user(), $proposal, $this->clearNote);

        $this->reset('clearNote');
        session()->flash('success', 'Penanda penyesuaian anggaran dibersihkan.');
    }

    public function render()
    {
        $proposal = $this->proposalId ? Proposal::find($this->proposalId) : null;

        $years = AcademicPeriod::optionsFromPeriods(
            Proposal::query()->whereNotNull('start_year')->get(['start_year', 'semester'])
        );
        $current = AcademicPeriod::current();
        if (! in_array($current, $years, true)) {
            $years[] = $current;
            rsort($years);
        }
        if ($proposal?->academic_year && ! in_array($proposal->academic_year, $years, true)) {
            $years[] = $proposal->academic_year;
            rsort($years);
        }

        return view('livewire.admin.correct-academic-period', [
            'proposal' => $proposal,
            'academicYears' => $years,
            'previewLabel' => $this->academicYear !== ''
                ? $this->academicYear.' — '.ucfirst($this->semester)
                    .' ('.AcademicPeriod::startYearFor($this->academicYear, $this->semester).')'
                : '',
        ]);
    }
}
