<?php

namespace App\Actions\Proposal;

use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\ProposalStatusLog;
use App\Models\Research;
use App\Models\User;
use App\Notifications\AcademicPeriodCorrected;
use App\Notifications\ProposalReopenedForRevision;
use App\Services\BudgetValidationService;
use App\Support\AcademicPeriod;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectAcademicPeriod
{
    public function __construct(
        protected BudgetValidationService $budgetValidation,
    ) {}

    /**
     * Correct only the academic period of a proposal (decision D3).
     *
     * Historical snapshots that recorded their own period at creation
     * time (Monev monitoring rows, progress reports) intentionally keep
     * their recorded values; only the proposal classification changes.
     */
    public function __invoke(
        User $actor,
        Proposal $proposal,
        string $academicYearLabel,
        string $semester,
        string $reason,
        ?string $budgetReason = null,
    ): Proposal {
        if (! $actor->can('correctAcademicPeriod', $proposal)) {
            throw new AuthorizationException('Anda tidak berwenang mengoreksi periode akademik usulan ini.');
        }

        if (! in_array($semester, [AcademicPeriod::GANJIL, AcademicPeriod::GENAP], true)) {
            throw ValidationException::withMessages(['semester' => ['Semester harus ganjil atau genap.']]);
        }

        $newStartYear = AcademicPeriod::startYearFor($academicYearLabel, $semester);

        if ($newStartYear === null) {
            throw ValidationException::withMessages(['academic_year' => ['Format tahun akademik harus YYYY/YYYY berurutan.']]);
        }

        $reason = trim($reason);
        if (strlen($reason) < 10) {
            throw ValidationException::withMessages(['reason' => ['Alasan koreksi wajib diisi (minimal 10 karakter).']]);
        }

        return DB::transaction(function () use ($actor, $proposal, $semester, $reason, $budgetReason, $newStartYear) {
            $locked = Proposal::query()
                ->with(['budgetItems', 'submitter'])
                ->lockForUpdate()
                ->findOrFail($proposal->id);

            $oldSemester = $locked->semester ?: AcademicPeriod::GANJIL;
            $oldLabel = $locked->academic_year ?? AcademicPeriod::label((int) $locked->start_year);

            if ((int) $locked->start_year === $newStartYear && $oldSemester === $semester) {
                throw ValidationException::withMessages(['academic_year' => ['Periode akademik baru sama dengan periode saat ini.']]);
            }

            [$budgetViolation, $budgetMessages] = $this->checkBudget($locked, $newStartYear, $semester);

            if ($budgetViolation && trim((string) $budgetReason) === '') {
                throw ValidationException::withMessages([
                    'budget_reason' => array_merge(
                        $budgetMessages,
                        ['Isi alasan khusus anggaran untuk tetap menyimpan koreksi; penanda "perlu penyesuaian anggaran" akan dipasang.']
                    ),
                ]);
            }

            $needsAdjustment = (bool) $locked->needs_budget_adjustment || $budgetViolation;

            $locked->forceFill([
                'start_year' => $newStartYear,
                'semester' => $semester,
                'needs_budget_adjustment' => $needsAdjustment,
                'budget_adjustment_reason' => $budgetViolation ? trim((string) $budgetReason) : $locked->budget_adjustment_reason,
            ])->save();

            $newLabel = AcademicPeriod::label(AcademicPeriod::academicStartYear($newStartYear, $semester));

            ProposalStatusLog::create([
                'proposal_id' => $locked->id,
                'user_id' => $actor->id,
                'status_before' => $locked->status,
                'status_after' => $locked->status,
                'body' => 'Koreksi periode akademik',
                'notes' => "Periode lama: {$oldLabel} (".ucfirst($oldSemester).", start_year {$locked->getOriginal('start_year')})\n"
                    ."Periode baru: {$newLabel} (".ucfirst($semester).", start_year {$newStartYear})\n"
                    ."Alasan: {$reason}"
                    .($budgetViolation ? "\nAlasan anggaran: ".trim((string) $budgetReason) : ''),
                'at' => now(),
            ]);

            $recipients = collect();
            if ($locked->submitter) {
                $recipients->push($locked->submitter);
            }
            $recipients = $recipients->merge($locked->teamMembers()->get())
                ->unique('id')
                ->reject(fn (User $user) => $user->id === $actor->id);

            foreach ($recipients as $recipient) {
                $recipient->notify(new AcademicPeriodCorrected(
                    $locked,
                    $oldLabel.' '.ucfirst($oldSemester),
                    $newLabel.' '.ucfirst($semester),
                    $budgetViolation ? trim((string) $budgetReason) : null,
                ));
            }

            return $locked->refresh();
        });
    }

    /**
     * Reopen a reviewer-rejected proposal for revision (decision K3).
     * Eligibility is decided by ProposalPolicy::reopenRejectedToRevision
     * and re-checked on the locked row inside the transaction.
     */
    public function reopenToRevision(User $actor, Proposal $proposal, string $reason): Proposal
    {
        $reason = trim($reason);

        if (strlen($reason) < 10) {
            throw ValidationException::withMessages(['reason' => ['Alasan pembukaan kembali wajib diisi (minimal 10 karakter).']]);
        }

        return DB::transaction(function () use ($actor, $proposal, $reason) {
            $locked = Proposal::query()
                ->with(['submitter', 'teamMembers', 'detailable'])
                ->lockForUpdate()
                ->findOrFail($proposal->id);

            if (! $actor->can('reopenRejectedToRevision', $locked)) {
                throw new AuthorizationException('Usulan ini tidak dapat dibuka kembali untuk perbaikan.');
            }

            $oldStatus = $locked->status;
            $locked->forceFill(['status' => ProposalStatus::REVISION_NEEDED])->save();

            ProposalStatusLog::create([
                'proposal_id' => $locked->id,
                'user_id' => $actor->id,
                'status_before' => $oldStatus,
                'status_after' => ProposalStatus::REVISION_NEEDED,
                'body' => 'Dibuka kembali untuk perbaikan',
                'notes' => "Usulan yang sebelumnya rejected berdasarkan rekomendasi reviewer dibuka kembali oleh Admin LPPM sesuai aturan kampus.\nAlasan: {$reason}",
                'at' => now(),
            ]);

            $recipients = collect();
            if ($locked->submitter) {
                $recipients->push($locked->submitter);
            }
            $recipients = $recipients->merge($locked->teamMembers)
                ->unique('id')
                ->reject(fn (User $user) => $user->id === $actor->id);

            foreach ($recipients as $recipient) {
                $recipient->notify(new ProposalReopenedForRevision($locked));
            }

            return $locked->refresh();
        });
    }

    public function clearBudgetAdjustment(User $actor, Proposal $proposal, string $note): Proposal
    {
        if (! $actor->can('clearBudgetAdjustment', $proposal)) {
            throw new AuthorizationException('Anda tidak berwenang membersihkan penanda penyesuaian anggaran.');
        }

        $note = trim($note);
        if (strlen($note) < 10) {
            throw ValidationException::withMessages(['note' => ['Catatan penyesuaian wajib diisi (minimal 10 karakter).']]);
        }

        return DB::transaction(function () use ($actor, $proposal, $note) {
            $locked = Proposal::query()->lockForUpdate()->findOrFail($proposal->id);

            if (! $locked->needs_budget_adjustment) {
                throw ValidationException::withMessages(['note' => ['Usulan ini tidak memiliki penanda penyesuaian anggaran.']]);
            }

            $locked->forceFill([
                'needs_budget_adjustment' => false,
                'budget_adjustment_reason' => null,
            ])->save();

            ProposalStatusLog::create([
                'proposal_id' => $locked->id,
                'user_id' => $actor->id,
                'status_before' => $locked->status,
                'status_after' => $locked->status,
                'body' => 'Penanda penyesuaian anggaran dibersihkan',
                'notes' => $note,
                'at' => now(),
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @return array{0: bool, 1: list<string>}
     */
    protected function checkBudget(Proposal $proposal, int $startYear, string $semester): array
    {
        $items = $proposal->budgetItems->map(fn ($item) => [
            'budget_group_id' => $item->budget_group_id,
            'total' => $item->total_price ?? 0,
        ])->all();

        if ($items === []) {
            return [false, []];
        }

        $type = $proposal->detailable instanceof Research ? 'research' : 'community-service';
        $schemeIdRaw = $proposal->research_scheme_id ?? $proposal->community_service_scheme_id;
        $schemeId = is_numeric($schemeIdRaw) ? (int) $schemeIdRaw : null;

        try {
            $this->budgetValidation->validateBudgetCap($items, $type, $startYear, $semester, $schemeId);
            $this->budgetValidation->validateBudgetGroupPercentages($items, $type, $startYear, $semester, $schemeId);
        } catch (ValidationException $e) {
            return [true, array_values($e->validator->errors()->all())];
        }

        return [false, []];
    }
}
