<?php

/**
 * WS4/WS5: Admin LPPM academic-period correction + RBAC parity.
 * Decisions D3 (submitted/under_review/approved allowed),
 * D4 (saintek/dekabita variants are full Admin LPPM), D5 (budget flag).
 */
use App\Actions\Proposal\CorrectAcademicPeriod;
use App\Enums\ProposalStatus;
use App\Livewire\Research\Proposal\Components\WorkflowActions;
use App\Models\BudgetItem;
use App\Models\Proposal;
use App\Models\Research;
use App\Models\User;
use App\Services\BudgetValidationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->submitter = User::factory()->create(['email' => 'dosen-uji@itsnu.ac.id']);
    $this->submitter->assignRole('dosen');

    // Variant admin role must behave as full Admin LPPM (D4).
    $this->admin = User::factory()->create(['email' => 'admin-uji@itsnu.ac.id']);
    $this->admin->assignRole('admin lppm saintek');

    $research = Research::create(['tkt_type' => 'Software', 'tkt_current' => 2, 'tkt_target' => 3]);

    $this->proposal = Proposal::create([
        'title' => 'Usulan Koreksi Periode',
        'submitter_id' => $this->submitter->id,
        'detailable_id' => $research->id,
        'detailable_type' => Research::class,
        'duration_in_years' => 1,
        'start_year' => 2026,
        'semester' => 'ganjil',
        'status' => ProposalStatus::APPROVED,
        'summary' => 'Usulan untuk pengujian koreksi periode akademik.',
    ]);
});

function actingAsAdminVariant($test, $admin): void
{
    $test->actingAs($admin)->withSession(['active_role' => 'admin lppm saintek']);
}

it('lets a variant Admin LPPM correct ganjil to genap within the same academic year on an approved proposal', function () {
    actingAsAdminVariant($this, $this->admin);

    app(CorrectAcademicPeriod::class)(
        $this->admin,
        $this->proposal,
        '2026/2027',
        'genap',
        'Pengusul salah memilih semester; sesuai konfirmasi prodi.'
    );

    $this->proposal->refresh();

    expect($this->proposal->start_year)->toBe(2027)
        ->and($this->proposal->semester)->toBe('genap')
        ->and($this->proposal->academic_year)->toBe('2026/2027')
        ->and($this->proposal->status)->toBe(ProposalStatus::APPROVED)
        ->and($this->proposal->needs_budget_adjustment)->toBeFalse();

    $this->assertDatabaseHas('proposal_status_logs', [
        'proposal_id' => $this->proposal->id,
        'user_id' => $this->admin->id,
        'body' => 'Koreksi periode akademik',
    ]);
    $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->submitter->id]);
});

it('rejects correction by the submitting dosen and on completed proposals', function () {
    $this->actingAs($this->submitter)->withSession(['active_role' => 'dosen']);

    app(CorrectAcademicPeriod::class)(
        $this->submitter,
        $this->proposal,
        '2026/2027',
        'genap',
        'Pengusul mencoba mengoreksi sendiri periode usulannya.'
    );
})->throws(AuthorizationException::class);

it('rejects correction on completed proposals even for Admin LPPM', function () {
    $this->proposal->forceFill(['status' => ProposalStatus::COMPLETED])->save();
    actingAsAdminVariant($this, $this->admin);

    app(CorrectAcademicPeriod::class)(
        $this->admin,
        $this->proposal,
        '2026/2027',
        'genap',
        'Pengusul salah memilih semester; sesuai konfirmasi prodi.'
    );
})->throws(AuthorizationException::class);

it('saves over-budget corrections only with a special budget reason and flags them (D5)', function () {
    BudgetItem::factory()->create([
        'proposal_id' => $this->proposal->id,
        'total_price' => 10000000,
    ]);

    $mock = Mockery::mock(BudgetValidationService::class);
    $mock->shouldReceive('validateBudgetCap')
        ->andThrow(ValidationException::withMessages(['budget_items' => ['Total anggaran melebihi batas maksimal.']]));
    app()->instance(BudgetValidationService::class, $mock);

    actingAsAdminVariant($this, $this->admin);

    try {
        app(CorrectAcademicPeriod::class)(
            $this->admin,
            $this->proposal,
            '2027/2028',
            'ganjil',
            'Tahun akademik pengajuan memang tertukar dengan usulan lain.'
        );
        $this->fail('Correction without a budget reason should have been rejected.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('budget_reason');
    }

    app(CorrectAcademicPeriod::class)(
        $this->admin,
        $this->proposal,
        '2027/2028',
        'ganjil',
        'Tahun akademik pengajuan memang tertukar dengan usulan lain.',
        'Pagu 2027/2028 berbeda; anggaran akan disesuaikan oleh tim.'
    );

    $this->proposal->refresh();
    expect($this->proposal->needs_budget_adjustment)->toBeTrue()
        ->and($this->proposal->budget_adjustment_reason)->toContain('Pagu 2027/2028');

    app(CorrectAcademicPeriod::class)->clearBudgetAdjustment(
        $this->admin,
        $this->proposal,
        'RAB sudah disesuaikan dengan pagu 2027/2028 dan disetujui.'
    );

    $this->proposal->refresh();
    expect($this->proposal->needs_budget_adjustment)->toBeFalse();
});

it('exposes correction flags and the endpoint through the modern API', function () {
    actingAsAdminVariant($this, $this->admin);

    $this->getJson('/research/api/v1/proposals/'.$this->proposal->id)
        ->assertOk()
        // Approved proposals cannot be fully edited, but the period
        // correction action is still available to Admin LPPM (D3).
        ->assertJsonPath('can_edit', false)
        ->assertJsonPath('can_correct_academic_period', true)
        ->assertJsonPath('academic_year', '2026/2027');

    $this->postJson('/research/api/v1/proposals/'.$this->proposal->id.'/correct-academic-period', [
        'academic_year' => '2026/2027',
        'semester' => 'genap',
        'reason' => 'Pengusul salah memilih semester; sesuai konfirmasi prodi.',
    ])->assertOk()->assertJsonPath('start_year', 2027);
});

it('shows classic workflow Edit to a non-submitter variant admin via Policy (WS5)', function () {
    $this->proposal->forceFill(['status' => ProposalStatus::DRAFT])->save();
    actingAsAdminVariant($this, $this->admin);

    $component = new WorkflowActions;
    $component->proposal = $this->proposal;

    expect($component->canEdit())->toBeTrue();
});
