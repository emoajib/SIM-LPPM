<?php

/**
 * Regression: BC-22 — Rekap Rektor (K2) memetakan status pendanaan × rekomendasi reviewer.
 */

use App\Exports\RektorRecapExport;
use App\Livewire\Reports\RektorRecap;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\User;
use Database\Seeders\InstitutionSeeder;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(InstitutionSeeder::class);
});

function rektorRecapUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function rektorRecapProposal(User $submitter, string $status, ?int $startYear = 2026): Proposal
{
    $research = Research::factory()->create();

    return Proposal::factory()->create([
        'submitter_id' => $submitter->id,
        'detailable_id' => $research->id,
        'detailable_type' => Research::class,
        'status' => $status,
        'start_year' => $startYear,
        'semester' => 'ganjil',
    ]);
}

function rektorRecapReview(Proposal $proposal, ?string $recommendation, int $round = 1): ProposalReviewer
{
    $reviewer = User::factory()->create();
    $reviewer->assignRole('reviewer');

    return ProposalReviewer::create([
        'proposal_id' => $proposal->id,
        'user_id' => $reviewer->id,
        'status' => 'completed',
        'round' => $round,
        'recommendation' => $recommendation,
        'deadline_at' => now()->addDays(7),
        'completed_at' => now(),
    ]);
}

it('BC-22: dosen and reviewer cannot open the Rektor recap', function () {
    foreach (['dosen', 'reviewer'] as $role) {
        $this->actingAs(rektorRecapUser($role));

        Livewire::test(RektorRecap::class)->assertStatus(403);
    }
});

it('BC-22: admin LPPM variants, rektor, and kepala LPPM can open the Rektor recap', function (string $role) {
    $this->actingAs(rektorRecapUser($role));

    Livewire::test(RektorRecap::class)->assertStatus(200);
})->with(['admin lppm', 'admin lppm saintek', 'admin lppm dekabita', 'rektor', 'kepala lppm']);

it('BC-22: pipeline and two-dimension counters follow the shared buckets', function () {
    $submitter = rektorRecapUser('dosen');

    $revision = rektorRecapProposal($submitter, 'revision_needed');
    rektorRecapReview($revision, 'rejected');

    $fundedAfterRejection = rektorRecapProposal($submitter, 'completed');
    rektorRecapReview($fundedAfterRejection, 'rejected');

    $approved = rektorRecapProposal($submitter, 'approved');
    rektorRecapReview($approved, 'approved');

    $underReview = rektorRecapProposal($submitter, 'under_review');
    rektorRecapReview($underReview, null);

    $this->actingAs(rektorRecapUser('rektor'));

    $component = Livewire::test(RektorRecap::class, ['academicYear' => '2026/2027']);
    $instance = $component->instance();

    expect($instance->pipelineCounts['revision_needed'])->toBe(1)
        ->and($instance->pipelineCounts['completed'])->toBe(1)
        ->and($instance->pipelineCounts['approved'])->toBe(1)
        ->and($instance->pipelineCounts['under_review'])->toBe(1)
        ->and($instance->recoveryCounts['waiting_revision'])->toBe(1)
        ->and($instance->recoveryCounts['rejected_to_funded'])->toBe(1);
});

it('BC-22: reviewer recommendation filter uses the latest round only', function () {
    $submitter = rektorRecapUser('dosen');

    // Round 1 rejected, round 2 approved → no longer counted as rejected.
    $recovered = rektorRecapProposal($submitter, 'approved');
    rektorRecapReview($recovered, 'rejected', 1);
    rektorRecapReview($recovered, 'approved', 2);

    // Round 1 approved, round 2 rejected → counted as rejected.
    $regressed = rektorRecapProposal($submitter, 'revision_needed');
    rektorRecapReview($regressed, 'approved', 1);
    rektorRecapReview($regressed, 'rejected', 2);

    $rejectedIds = RektorRecapExport::buildQuery([
        'academicYear' => '2026/2027',
        'reviewerOutcome' => 'rejected',
    ])->pluck('id')->all();

    $approvedIds = RektorRecapExport::buildQuery([
        'academicYear' => '2026/2027',
        'reviewerOutcome' => 'approved',
    ])->pluck('id')->all();

    expect($rejectedIds)->toContain($regressed->id)
        ->and($rejectedIds)->not->toContain($recovered->id)
        ->and($approvedIds)->toContain($recovered->id)
        ->and($approvedIds)->not->toContain($regressed->id);
});

it('BC-22: export query row count equals the on-screen list for the same filters', function () {
    $submitter = rektorRecapUser('dosen');

    foreach (['approved', 'completed', 'revision_needed', 'under_review'] as $status) {
        $proposal = rektorRecapProposal($submitter, $status);
        rektorRecapReview($proposal, $status === 'revision_needed' ? 'rejected' : 'approved');
    }

    $this->actingAs(rektorRecapUser('admin lppm'));

    $component = Livewire::test(RektorRecap::class, ['academicYear' => '2026/2027'])
        ->set('pipeline', 'completed');

    $filters = $component->instance()->filters();
    $screenTotal = $component->viewData('proposals')->total();
    $exportTotal = RektorRecapExport::buildQuery($filters)->count();

    expect($screenTotal)->toBe(1)
        ->and($exportTotal)->toBe($screenTotal);
});

it('BC-22: PDF and Excel exports are downloadable with the active filters', function () {
    $submitter = rektorRecapUser('dosen');
    $proposal = rektorRecapProposal($submitter, 'completed');
    rektorRecapReview($proposal, 'rejected');

    $this->actingAs(rektorRecapUser('rektor'));

    $this->get(route('reports.rektor.pdf', [
        'academicYear' => '2026/2027',
        'semester' => 'ganjil',
        'preview' => 1,
    ]))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $this->get(route('reports.rektor.excel', [
        'academicYear' => '2026/2027',
        'semester' => 'ganjil',
    ]))->assertOk();
});
