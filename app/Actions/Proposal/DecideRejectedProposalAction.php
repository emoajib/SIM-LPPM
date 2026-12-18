<?php

namespace App\Actions\Proposal;

use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\ProposalStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan final Kepala LPPM untuk usulan REJECTED asal rekomendasi
 * reviewer (BC-25). Hanya dua keputusan yang sah:
 *
 * - `revision_needed`: usulan dikembalikan untuk perbaikan
 *   (status REVISION_NEEDED; dosen merevisi di halaman perbaikan usulan).
 * - `rejected`: penolakan final tercatat (status tetap REJECTED;
 *   log pejabat ini menutup jalur recovery Admin LPPM).
 *
 * Persetujuan langsung ke COMPLETED dari status REJECTED sengaja tidak
 * tersedia — dosen harus memperbaiki usulan terlebih dahulu.
 * Notifikasi tidak dikirim dari action ini; pemanggil yang mengirim
 * (komponen klasik dan API modern memakai notifyFinalDecision dengan
 * daftar penerima masing-masing).
 */
class DecideRejectedProposalAction
{
    /**
     * @return array{success: bool, message: string}
     */
    public function execute(User $actor, Proposal $proposal, string $decision, string $notes): array
    {
        $decision = strtolower(trim($decision));
        $notes = trim($notes);

        if (! in_array($decision, ['revision_needed', 'rejected'], true)) {
            return [
                'success' => false,
                'message' => 'Keputusan tidak valid. Pilihan yang tersedia: kembalikan untuk perbaikan atau tolak final.',
            ];
        }

        if ($decision === 'revision_needed' && strlen($notes) < 10) {
            return [
                'success' => false,
                'message' => 'Catatan perbaikan wajib diisi minimal 10 karakter agar dosen mengetahui apa yang harus diperbaiki.',
            ];
        }

        if ($decision === 'rejected' && $notes === '') {
            return [
                'success' => false,
                'message' => 'Alasan penolakan final wajib diisi.',
            ];
        }

        return DB::transaction(function () use ($actor, $proposal, $decision, $notes): array {
            $locked = Proposal::query()
                ->lockForUpdate()
                ->findOrFail($proposal->id);

            if (! $actor->can('decideReviewerRejected', $locked)) {
                return [
                    'success' => false,
                    'message' => 'Usulan ini tidak dapat diputuskan pada tahap ini.',
                ];
            }

            $oldStatus = $locked->status;
            $newStatus = $decision === 'revision_needed'
                ? ProposalStatus::REVISION_NEEDED
                : ProposalStatus::REJECTED;

            if ($decision === 'revision_needed' && ! $oldStatus->canTransitionTo($newStatus)) {
                return [
                    'success' => false,
                    'message' => 'Transisi status tidak diizinkan.',
                ];
            }

            if ($decision === 'revision_needed') {
                $locked->forceFill(['status' => $newStatus])->save();
            }

            ProposalStatusLog::create([
                'proposal_id' => $locked->id,
                'user_id' => $actor->id,
                'status_before' => $oldStatus,
                'status_after' => $newStatus,
                'body' => $decision === 'revision_needed'
                    ? 'Dikembalikan untuk perbaikan oleh Kepala LPPM'
                    : 'Penolakan final Kepala LPPM',
                'notes' => $notes,
                'at' => now(),
            ]);

            return [
                'success' => true,
                'message' => $decision === 'revision_needed'
                    ? 'Usulan dikembalikan untuk perbaikan. Pengusul dapat merevisi melalui halaman perbaikan usulan.'
                    : 'Usulan ditolak final dan tercatat sebagai keputusan Kepala LPPM.',
            ];
        });
    }
}
