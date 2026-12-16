<?php

/**
 * Regression: BC-22 — Usulan rejected reviewer terminal padahal aturan kampus tetap didanai setelah revisi
 */
use App\Enums\ProposalStatus;
use App\Livewire\Actions\CompleteReviewAction;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\ReviewCriteria;
use App\Models\ReviewScore;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function bc22Setup(): array
{
    test()->seed(RoleSeeder::class);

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
