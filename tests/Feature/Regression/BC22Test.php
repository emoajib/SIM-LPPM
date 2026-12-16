<?php

/**
 * Regression: BC-22 — Usulan rejected reviewer terminal padahal aturan kampus tetap didanai setelah revisi
 */
use App\Enums\ProposalStatus;
use App\Livewire\Actions\CompleteReviewAction;
use App\Livewire\Actions\SubmitProposalAction;
use App\Livewire\Research\Proposal\KepalaLppmFinalDecision;
use App\Livewire\Research\ProposalRevision\Show as ResearchRevisionShow;
use App\Models\BudgetItem;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\ReviewCriteria;
use App\Models\ReviewScore;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ReviewCompleted;
use App\Support\RektorRecapSummary;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function bc22Setup(): array
{
    test()->seed(RoleSeeder::class);

    // Setting memakai cache statis yang bocor antar-test dalam satu proses
    // (rollback DB tidak membersihkannya) — reset flag BC-22 ke default.
    Setting::clearCache();
    Setting::set('reviewer_count_required', 1, 'integer');
    Setting::set('reviewer_reject_as_revision', true, 'boolean');

    $submitter = User::factory()->create();
    $submitter->assignRole('dosen');

    $reviewer = User::factory()->create();
    $reviewer->assignRole('reviewer');

    $criteria = ReviewCriteria::create([
        'criteria' => 'Metodologi',
        'weight' => 100,
        'type' => 'research',
        'order' => 1,
        'is_active' => true,
    ]);

    $research = Research::factory()->create();
    $proposal = Proposal::factory()->create([
        'submitter_id' => $submitter->id,
        'detailable_id' => $research->id,
        'detailable_type' => Research::class,
        'status' => ProposalStatus::UNDER_REVIEW,
        'start_year' => 2026,
        'semester' => 'ganjil',
    ]);

    $assignment = ProposalReviewer::create([
        'proposal_id' => $proposal->id,
        'user_id' => $reviewer->id,
        'status' => 'pending',
        'round' => 1,
        'deadline_at' => now()->addDays(7),
    ]);

    ReviewScore::create([
        'proposal_reviewer_id' => $assignment->id,
        'review_criteria_id' => $criteria->id,
        'acuan' => 'Standar metodologi minimal belum terpenuhi.',
        'score' => 2,
        'weight_snapshot' => 100,
        'value' => 2,
        'round' => 1,
    ]);

    return [$submitter, $reviewer, $proposal, $assignment];
}

it('BC-22: a sole reviewer rejection returns the proposal for revision instead of terminal rejection', function () {
    [, $reviewer, $proposal, $assignment] = bc22Setup();

    $this->actingAs($reviewer);

    $result = app(CompleteReviewAction::class)->execute(
        $assignment,
        'Metodologi belum memadai dan perlu perbaikan substansial sebelum dapat didanai.',
        'rejected'
    );

    expect($result['success'])->toBeTrue();

    $proposal->refresh();
    expect($proposal->status)->toBe(ProposalStatus::REVISION_NEEDED);

    $this->assertDatabaseHas('proposal_status_logs', [
        'proposal_id' => $proposal->id,
        'user_id' => $reviewer->id,
        'status_after' => ProposalStatus::REVISION_NEEDED->value,
    ]);

    $log = $proposal->statusLogs()->first();
    expect($log->notes)->toContain('dikembalikan untuk perbaikan')
        ->and($log->notes)->toContain('tetap dapat didanai');
});

it('BC-22: disabling reviewer_reject_as_revision restores the legacy terminal rejection', function () {
    [, $reviewer, $proposal, $assignment] = bc22Setup();

    Setting::set('reviewer_reject_as_revision', false, 'boolean');

    $this->actingAs($reviewer);

    $result = app(CompleteReviewAction::class)->execute(
        $assignment,
        'Metodologi belum memadai dan perlu perbaikan substansial sebelum dapat didanai.',
        'rejected'
    );

    expect($result['success'])->toBeTrue();
    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED);
});

function bc22AssignReviewer(Proposal $proposal): ProposalReviewer
{
    $reviewer = User::factory()->create();
    $reviewer->assignRole('reviewer');

    $assignment = ProposalReviewer::create([
        'proposal_id' => $proposal->id,
        'user_id' => $reviewer->id,
        'status' => 'pending',
        'round' => 1,
        'deadline_at' => now()->addDays(7),
    ]);

    ReviewScore::create([
        'proposal_reviewer_id' => $assignment->id,
        'review_criteria_id' => ReviewCriteria::first()->id,
        'acuan' => 'Standar metodologi minimal belum terpenuhi.',
        'score' => 2,
        'weight_snapshot' => 100,
        'value' => 2,
        'round' => 1,
    ]);

    return $assignment;
}

function bc22CompleteReview(ProposalReviewer $assignment, string $recommendation): array
{
    test()->actingAs($assignment->user);

    return app(CompleteReviewAction::class)->execute(
        $assignment,
        'Catatan review pengujian matriks BC-22 untuk skenario terkait.',
        $recommendation
    );
}

function bc22KepalaDecide(Proposal $proposal, string $decision): void
{
    $kepala = User::factory()->create();
    $kepala->assignRole('kepala lppm');

    test()->actingAs($kepala);
    Session::put('active_role', 'kepala lppm');

    Livewire::test(KepalaLppmFinalDecision::class, ['proposalId' => (string) $proposal->id])
        ->set('decision', $decision)
        ->call('processDecision');
}

function bc22MakeResubmittable(Proposal $proposal): void
{
    Storage::fake('public');
    $proposal->detailable->addMedia(
        UploadedFile::fake()->createWithContent('substansi-revisi.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF")
    )->toMediaCollection('substance_file');

    BudgetItem::factory()->create(['proposal_id' => $proposal->id]);
}

it('BC-22 S1: a sole approved review approves the proposal (unchanged)', function () {
    [, , $proposal, $assignment] = bc22Setup();

    $result = bc22CompleteReview($assignment, 'approved');

    expect($result['success'])->toBeTrue()
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::APPROVED);
});

it('BC-22 S2: a sole revision_needed review returns the proposal for revision (unchanged)', function () {
    [, , $proposal, $assignment] = bc22Setup();

    $result = bc22CompleteReview($assignment, 'revision_needed');

    expect($result['success'])->toBeTrue()
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED);
});

it('BC-22 S4: mixed reviews including a rejection return the proposal for revision (no veto)', function () {
    [, , $proposal, $assignment] = bc22Setup();
    $second = bc22AssignReviewer($proposal);

    Setting::set('reviewer_count_required', 2, 'integer');

    bc22CompleteReview($assignment, 'approved');
    $result = bc22CompleteReview($second, 'rejected');

    expect($result['success'])->toBeTrue()
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED);
});

it('BC-22 S5: all reviewers approved (2 of 2) approves the proposal', function () {
    [, , $proposal, $assignment] = bc22Setup();
    $second = bc22AssignReviewer($proposal);

    Setting::set('reviewer_count_required', 2, 'integer');

    bc22CompleteReview($assignment, 'approved');
    $result = bc22CompleteReview($second, 'approved');

    expect($result['success'])->toBeTrue()
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::APPROVED);
});

it('BC-22 S6: proposal stays under review until every reviewer has completed', function () {
    [, , $proposal, $assignment] = bc22Setup();
    bc22AssignReviewer($proposal);

    Setting::set('reviewer_count_required', 2, 'integer');

    $result = bc22CompleteReview($assignment, 'approved');

    expect($result['success'])->toBeTrue()
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::UNDER_REVIEW);
});

it('BC-22: all-complete notification after a rejection says this is not a final rejection', function () {
    [$submitter, $reviewer, $proposal, $assignment] = bc22Setup();

    bc22CompleteReview($assignment, 'rejected');
    $proposal->refresh();

    $notification = new ReviewCompleted($proposal, $reviewer, true);
    $database = $notification->toDatabase($submitter);
    $mail = $notification->toMail($submitter);

    expect($database['title'])->toBe('Usulan Dikembalikan untuk Perbaikan')
        ->and($database['body'])->toContain('bukan penolakan final')
        ->and(implode("\n", $mail->introLines))->toContain('Bukan penolakan final');
});

it('BC-22 S8: Kepala LPPM can still terminally reject after the revision is submitted', function () {
    [, , $proposal, $assignment] = bc22Setup();

    bc22CompleteReview($assignment, 'rejected');
    $proposal->forceFill(['status' => ProposalStatus::REVISION_SUBMITTED])->save();

    bc22KepalaDecide($proposal, 'rejected');

    expect($proposal->refresh()->status)->toBe(ProposalStatus::REJECTED)
        ->and($proposal->statusLogs()->where('status_after', ProposalStatus::REJECTED->value)->exists())->toBeTrue();
});

it('BC-22 S9/UAT: rejected -> lecturer resubmits -> Kepala funds -> Rektor recap funded bucket', function () {
    [$submitter, , $proposal, $assignment] = bc22Setup();

    bc22CompleteReview($assignment, 'rejected');
    expect($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED);

    // Dosen memperbaiki (PDF baru + RAB) lalu mengajukan ulang secara eksplisit.
    bc22MakeResubmittable($proposal);
    test()->actingAs($submitter);
    $submit = app(SubmitProposalAction::class)->execute($proposal);

    expect($submit['success'])->toBeTrue()
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_SUBMITTED);

    // Kepala LPPM menyetujui pendanaan.
    bc22KepalaDecide($proposal, 'completed');

    expect($proposal->refresh()->status)->toBe(ProposalStatus::COMPLETED);

    // Tampil di irisan Rekap Rektor "pernah direkomendasikan ditolak -> kini didanai".
    $counts = RektorRecapSummary::recoveryCounts([]);

    expect($counts['rejected_to_funded'])->toBe(1)
        ->and($counts['waiting_revision'])->toBe(0);
});

it('BC-22 S10: a closed revision window blocks resubmission on the server and the page explains it', function () {
    [$submitter, , $proposal] = bc22Setup();
    $proposal->forceFill(['status' => ProposalStatus::REVISION_NEEDED])->save();

    Setting::updateOrCreate(
        ['key' => 'research_revision_start_date'],
        ['value' => now()->subDays(10)->toDateString()]
    );
    Setting::updateOrCreate(
        ['key' => 'research_revision_end_date'],
        ['value' => now()->subDays(2)->toDateString()]
    );

    test()->actingAs($submitter);
    Session::put('active_role', 'dosen');

    $component = Livewire::test(ResearchRevisionShow::class, ['proposal' => $proposal]);
    $component->assertSee('Jendela Perbaikan Usulan')
        ->assertSee('telah ditutup');

    expect($component->instance()->canEdit())->toBeFalse();

    $result = app(SubmitProposalAction::class)->execute($proposal->refresh());

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('ditutup')
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::REVISION_NEEDED);
});

it('BC-22: the revision page shows the revision window dates and remaining days while open', function () {
    [$submitter, , $proposal] = bc22Setup();
    $proposal->forceFill(['status' => ProposalStatus::REVISION_NEEDED])->save();

    $end = now()->addDays(10);
    Setting::updateOrCreate(
        ['key' => 'research_revision_start_date'],
        ['value' => now()->subDays(5)->toDateString()]
    );
    Setting::updateOrCreate(
        ['key' => 'research_revision_end_date'],
        ['value' => $end->toDateString()]
    );

    test()->actingAs($submitter);
    Session::put('active_role', 'dosen');

    $component = Livewire::test(ResearchRevisionShow::class, ['proposal' => $proposal]);
    $component->assertSee('Jendela Perbaikan Usulan')
        ->assertSee('Sisa waktu perbaikan')
        ->assertSee($end->format('d F Y'))
        ->assertSee('hari');

    expect($component->instance()->canEdit())->toBeTrue();
});
