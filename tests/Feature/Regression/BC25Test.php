<?php

/**
 * Regression: BC-25 — Kepala LPPM tidak bisa memutuskan usulan REJECTED rekomendasi reviewer
 *
 * Usulan yang direkomendasikan `rejected` reviewer (legacy / flag
 * `reviewer_reject_as_revision` OFF) berstatus REJECTED. Menurut aturan
 * BC-22 status itu belum final: keputusan akhir ada di Kepala LPPM
 * (dikembalikan untuk perbaikan atau ditolak final tercatat), dan
 * usulan itu harus muncul di daftar persetujuan akhir. Sebelum fix,
 * daftar tersebut hanya memuat REVISION_SUBMITTED dan komponen
 * final-decision hanya aktif di status itu — Kepala LPPM tidak punya
 * tombol apa pun untuk proposal REJECTED.
 *
 * Fix: policy `decideReviewerRejected` + `DecideRejectedProposalAction`,
 * antrean persetujuan-akhir mencakup REJECTED reviewer-origin dan
 * APPROVED semua-reviewer-approved, paritas API/React modern via flag
 * `can_decide_rejected`. REJECTED asal pejabat tetap tertutup.
 */

use App\Enums\ProposalStatus;
use App\Enums\ReviewStatus;
use App\Livewire\CommunityService\Proposal\KepalaLppmFinalDecision as PkmFinalDecision;
use App\Livewire\KepalaLppm\FinalDecision as FinalDecisionList;
use App\Livewire\KepalaLppm\InitialApproval as InitialApprovalList;
use App\Livewire\Research\Proposal\KepalaLppmFinalDecision as ResearchFinalDecision;
use App\Models\CommunityService;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\ProposalStatusLog;
use App\Models\Research;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function bc25User(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function bc25Proposal(string $status, array $reviewers = [], string $type = Research::class, ?string $title = null): Proposal
{
    $submitter = bc25User('dosen');
    $detailable = $type === Research::class
        ? Research::factory()->create()
        : CommunityService::factory()->create();

    $proposal = Proposal::factory()->create([
        'title' => $title ?? 'Usulan BC25 '.uniqid(),
        'submitter_id' => $submitter->id,
        'detailable_id' => $detailable->id,
        'detailable_type' => $type,
        'status' => $status,
    ]);

    foreach ($reviewers as [$reviewerStatus, $recommendation]) {
        $reviewerUser = bc25User('reviewer');
        $proposal->reviewers()->save(new ProposalReviewer([
            'user_id' => $reviewerUser->id,
            'status' => $reviewerStatus,
            'round' => 1,
            'recommendation' => $recommendation,
            'assigned_at' => now()->subDay(),
            'completed_at' => $reviewerStatus === ReviewStatus::COMPLETED->value ? now() : null,
        ]));
    }

    return $proposal;
}

function bc25OfficialRejection(Proposal $proposal, User $official): void
{
    ProposalStatusLog::create([
        'proposal_id' => $proposal->id,
        'user_id' => $official->id,
        'status_before' => ProposalStatus::REVISION_SUBMITTED,
        'status_after' => ProposalStatus::REJECTED,
        'body' => 'Keputusan akhir Kepala LPPM',
        'notes' => 'Ditolak final oleh pejabat.',
        'at' => now(),
    ]);
}

function bc25ActingAsKepala(): User
{
    $kepala = bc25User('kepala lppm');
    test()->actingAs($kepala);
    session(['active_role' => 'kepala lppm']);

    return $kepala;
}

it('BC-25: Kepala LPPM dapat mengembalikan usulan REJECTED rekomendasi reviewer untuk perbaikan', function () {
    Notification::fake();
    $kepala = bc25ActingAsKepala();
    $proposal = bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ]);

    Livewire::test(ResearchFinalDecision::class, ['proposalId' => $proposal->id])
        ->assertSet('canDecide', true)
        ->set('decision', 'revision_needed')
        ->set('notes', 'Perbaiki justifikasi anggaran dan metode sesuai catatan reviewer sebelum diajukan ulang.')
        ->call('processDecision')
        ->assertHasNoErrors();

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED)
        ->and($proposal->status->canEdit())->toBeTrue();

    $this->assertDatabaseHas('proposal_status_logs', [
        'proposal_id' => $proposal->id,
        'user_id' => $kepala->id,
        'status_before' => ProposalStatus::REJECTED->value,
        'status_after' => ProposalStatus::REVISION_NEEDED->value,
    ]);
});

it('BC-25: Kepala LPPM dapat menolak final usulan REJECTED rekomendasi reviewer dan keputusan itu terkunci', function () {
    Notification::fake();
    $kepala = bc25ActingAsKepala();
    $proposal = bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ]);

    Livewire::test(ResearchFinalDecision::class, ['proposalId' => $proposal->id])
        ->assertSet('canDecide', true)
        ->set('decision', 'rejected')
        ->set('notes', 'Usulan tidak layak didanai meskipun diperbaiki; ditolak final.')
        ->call('processDecision')
        ->assertHasNoErrors();

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);

    $this->assertDatabaseHas('proposal_status_logs', [
        'proposal_id' => $proposal->id,
        'user_id' => $kepala->id,
        'status_before' => ProposalStatus::REJECTED->value,
        'status_after' => ProposalStatus::REJECTED->value,
    ]);

    // Keputusan final pejabat: tidak ada lagi yang dapat membuka kembali.
    expect($kepala->can('decideReviewerRejected', $proposal))->toBeFalse();

    $admin = bc25User('admin lppm');
    session(['active_role' => 'admin lppm']);
    expect($admin->can('reopenRejectedToRevision', $proposal))->toBeFalse();
});

it('BC-25: usulan REJECTED asal keputusan pejabat tetap tertutup untuk Kepala LPPM', function () {
    Notification::fake();
    $kepala = bc25ActingAsKepala();
    $official = bc25User('kepala lppm');
    $proposal = bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ]);
    bc25OfficialRejection($proposal, $official);

    Livewire::test(ResearchFinalDecision::class, ['proposalId' => $proposal->id])
        ->assertSet('canDecide', false)
        ->set('decision', 'revision_needed')
        ->set('notes', 'Mencoba membuka kembali usulan yang sudah diputus final pejabat.')
        ->call('processDecision');

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);

    $this->assertDatabaseMissing('proposal_status_logs', [
        'proposal_id' => $proposal->id,
        'user_id' => $kepala->id,
        'status_after' => ProposalStatus::REVISION_NEEDED->value,
    ]);
});

it('BC-25: non-Kepala dan Kepala dengan active role lain tidak dapat memutuskan', function () {
    Notification::fake();
    $proposal = bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ]);

    $dosen = bc25User('dosen');
    session(['active_role' => 'dosen']);
    $this->actingAs($dosen);

    Livewire::test(ResearchFinalDecision::class, ['proposalId' => $proposal->id])
        ->assertSet('canDecide', false)
        ->set('decision', 'revision_needed')
        ->set('notes', 'Mencoba mengembalikan usulan dari akun dosen.')
        ->call('processDecision');

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);

    // Kepala LPPM yang active role-nya sedang dosen tidak boleh memutuskan
    // (penjaga activeHasRole, bukan hasRole).
    $multiRole = User::factory()->create();
    $multiRole->assignRole(['kepala lppm', 'dosen']);
    session(['active_role' => 'dosen']);
    $this->actingAs($multiRole);

    $revisionSubmitted = bc25Proposal(ProposalStatus::REVISION_SUBMITTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ]);

    Livewire::test(ResearchFinalDecision::class, ['proposalId' => $revisionSubmitted->id])
        ->assertSet('canDecide', false)
        ->set('decision', 'completed')
        ->call('processDecision');

    expect($revisionSubmitted->refresh()->status)->toBe(ProposalStatus::REVISION_SUBMITTED);
});

it('BC-25: keputusan Kepala pada usulan REJECTED berlaku juga untuk Pengabdian (PKM)', function () {
    Notification::fake();
    bc25ActingAsKepala();
    $proposal = bc25Proposal(
        ProposalStatus::REJECTED->value,
        [[ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value]],
        CommunityService::class,
    );

    Livewire::test(PkmFinalDecision::class, ['proposalId' => $proposal->id])
        ->assertSet('canDecide', true)
        ->set('decision', 'revision_needed')
        ->set('notes', 'Perbaiki luaran dan keberlanjutan program sesuai catatan reviewer.')
        ->call('processDecision')
        ->assertHasNoErrors();

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED);
});

it('BC-25: daftar persetujuan akhir memuat REJECTED reviewer, revisi diajukan, dan semua-approved; persetujuan awal tidak lagi memuat semua-approved', function () {
    $kepala = bc25ActingAsKepala();

    bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ], title: 'BC25QUEUE Ditolak Reviewer Menunggu Keputusan');
    bc25Proposal(ProposalStatus::REVISION_SUBMITTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REVISION_NEEDED->value],
    ], title: 'BC25QUEUE Revisi Telah Diajukan');
    bc25Proposal(ProposalStatus::APPROVED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::APPROVED->value],
    ], title: 'BC25QUEUE Semua Reviewer Approved');
    bc25Proposal(ProposalStatus::APPROVED->value, [], title: 'BC25QUEUE Masih Persetujuan Awal');

    $official = bc25User('kepala lppm');
    $officialRejected = bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ], title: 'BC25QUEUE Resmi Ditolak Pejabat');
    bc25OfficialRejection($officialRejected, $official);

    Livewire::test(FinalDecisionList::class)
        ->assertSee('BC25QUEUE Ditolak Reviewer Menunggu Keputusan')
        ->assertSee('BC25QUEUE Revisi Telah Diajukan')
        ->assertSee('BC25QUEUE Semua Reviewer Approved')
        ->assertDontSee('BC25QUEUE Masih Persetujuan Awal')
        ->assertDontSee('BC25QUEUE Resmi Ditolak Pejabat');

    Livewire::test(InitialApprovalList::class)
        ->assertSee('BC25QUEUE Masih Persetujuan Awal')
        ->assertDontSee('BC25QUEUE Semua Reviewer Approved');

    expect($kepala->id)->not->toBeEmpty();
});

it('BC-25: API modern decide pada REJECTED reviewer-origin mengembalikan ke perbaikan dengan audit log, dan menolak completed', function () {
    Notification::fake();
    $kepala = bc25ActingAsKepala();
    $proposal = bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ]);

    $this->getJson(route('research.proposal.show.v1', $proposal))
        ->assertOk()
        ->assertJsonPath('can_decide_rejected', true);

    $this->postJson("/research/api/v1/proposals/{$proposal->id}/decide", [
        'decision' => 'completed',
        'notes' => 'Mencoba menyetujui langsung tanpa perbaikan dosen.',
    ])->assertStatus(422);

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);

    $this->postJson("/research/api/v1/proposals/{$proposal->id}/decide", [
        'decision' => 'revision_needed',
        'notes' => 'Perbaiki justifikasi anggaran dan metode sesuai catatan reviewer.',
    ])->assertOk()->assertJson(['success' => true]);

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED);

    $this->assertDatabaseHas('proposal_status_logs', [
        'proposal_id' => $proposal->id,
        'user_id' => $kepala->id,
        'status_before' => ProposalStatus::REJECTED->value,
        'status_after' => ProposalStatus::REVISION_NEEDED->value,
    ]);
});

it('BC-25: API modern menolak keputusan pada REJECTED asal pejabat', function () {
    Notification::fake();
    bc25ActingAsKepala();
    $official = bc25User('kepala lppm');
    $proposal = bc25Proposal(ProposalStatus::REJECTED->value, [
        [ReviewStatus::COMPLETED->value, ProposalStatus::REJECTED->value],
    ]);
    bc25OfficialRejection($proposal, $official);

    $this->getJson(route('research.proposal.show.v1', $proposal))
        ->assertOk()
        ->assertJsonPath('can_decide_rejected', false);

    $this->postJson("/research/api/v1/proposals/{$proposal->id}/decide", [
        'decision' => 'revision_needed',
        'notes' => 'Mencoba membuka usulan yang sudah diputus final pejabat.',
    ])->assertStatus(422);

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);
});
