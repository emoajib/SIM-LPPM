<?php

/**
 * Regression: BC-22 — pemulihan satu-per-satu usulan yang terlanjur ditolak final
 * karena rekomendasi reviewer (K3).
 */

use App\Actions\Proposal\CorrectAcademicPeriod;
use App\Enums\ProposalStatus;
use App\Livewire\Admin\RejectedReviewRecovery;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\ProposalStatusLog;
use App\Models\Research;
use App\Models\User;
use App\Notifications\ProposalReopenedForRevision;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function recoveryUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function recoveryProposal(?User $submitter = null): Proposal
{
    $submitter ??= recoveryUser('dosen');
    $research = Research::factory()->create();

    $proposal = Proposal::factory()->create([
        'submitter_id' => $submitter->id,
        'detailable_id' => $research->id,
        'detailable_type' => Research::class,
        'status' => ProposalStatus::REJECTED,
        'start_year' => 2026,
        'semester' => 'ganjil',
    ]);

    $reviewer = recoveryUser('reviewer');
    ProposalReviewer::create([
        'proposal_id' => $proposal->id,
        'user_id' => $reviewer->id,
        'status' => 'completed',
        'round' => 1,
        'recommendation' => ProposalStatus::REJECTED->value,
        'deadline_at' => now()->addDays(7),
        'completed_at' => now(),
    ]);

    return $proposal;
}

it('BC-22: lecturer cannot open the historical recovery page', function () {
    $this->actingAs(recoveryUser('dosen'));
    session(['active_role' => 'dosen']);

    Livewire::test(RejectedReviewRecovery::class)->assertStatus(403);
});

it('BC-22: admin LPPM variants can open the historical recovery page', function (string $role) {
    $this->actingAs(recoveryUser($role));
    session(['active_role' => $role]);

    Livewire::test(RejectedReviewRecovery::class)->assertStatus(200);
})->with(['admin lppm', 'admin lppm saintek', 'admin lppm dekabita', 'superadmin']);

it('BC-22: reopening returns the proposal to revision with audit log and notification', function () {
    Notification::fake();

    $admin = recoveryUser('admin lppm');
    session(['active_role' => 'admin lppm']);
    $proposal = recoveryProposal();

    $this->actingAs($admin);

    Livewire::test(RejectedReviewRecovery::class)
        ->call('open', $proposal->id)
        ->set('reason', 'Aturan kampus baru: rekomendasi ditolak reviewer bukan penolakan final, wajib revisi.')
        ->call('reopen')
        ->assertHasNoErrors();

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED);

    $this->assertDatabaseHas('proposal_status_logs', [
        'proposal_id' => $proposal->id,
        'user_id' => $admin->id,
        'status_after' => ProposalStatus::REVISION_NEEDED->value,
    ]);

    Notification::assertSentTo($proposal->submitter, ProposalReopenedForRevision::class);
});

it('BC-22: reopening requires a meaningful reason', function () {
    $admin = recoveryUser('admin lppm');
    session(['active_role' => 'admin lppm']);
    $proposal = recoveryProposal();

    $this->actingAs($admin);

    Livewire::test(RejectedReviewRecovery::class)
        ->call('open', $proposal->id)
        ->set('reason', 'cukup')
        ->call('reopen')
        ->assertHasErrors(['reason']);

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);
});

it('BC-22: proposals terminally rejected by an official decision stay ineligible', function () {
    $admin = recoveryUser('admin lppm');
    session(['active_role' => 'admin lppm']);

    $kepala = recoveryUser('kepala lppm');
    $proposal = recoveryProposal();

    // The official final decision is recorded as a Kepala LPPM status log.
    ProposalStatusLog::create([
        'proposal_id' => $proposal->id,
        'user_id' => $kepala->id,
        'status_before' => ProposalStatus::REVISION_SUBMITTED,
        'status_after' => ProposalStatus::REJECTED,
        'body' => 'Keputusan akhir Kepala LPPM',
        'notes' => 'Ditolak final oleh pejabat.',
        'at' => now(),
    ]);

    expect($admin->can('reopenRejectedToRevision', $proposal))->toBeFalse();

    $this->actingAs($admin);

    expect(fn () => app(CorrectAcademicPeriod::class)->reopenToRevision(
        $admin,
        $proposal,
        'Mencoba membuka kembali usulan yang sudah diputus final oleh pejabat.'
    ))->toThrow(AuthorizationException::class);

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);
});

it('BC-22: a lecturer cannot invoke the reopen action', function () {
    $dosen = recoveryUser('dosen');
    session(['active_role' => 'dosen']);
    $proposal = recoveryProposal($dosen);

    expect($dosen->can('reopenRejectedToRevision', $proposal))->toBeFalse();

    $this->actingAs($dosen);

    expect(fn () => app(CorrectAcademicPeriod::class)->reopenToRevision(
        $dosen,
        $proposal,
        'Dosen mencoba membuka kembali usulannya sendiri.'
    ))->toThrow(AuthorizationException::class);
});
