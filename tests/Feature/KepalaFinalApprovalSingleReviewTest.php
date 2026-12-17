<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Enums\ReviewStatus;
use App\Livewire\CommunityService\Proposal\KepalaLppmInitialApproval as PkmInitialApproval;
use App\Livewire\Research\Proposal\KepalaLppmInitialApproval as ResearchInitialApproval;
use App\Models\CommunityService;
use App\Models\Faculty;
use App\Models\Identity;
use App\Models\Institution;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\User;
use Database\Seeders\InstitutionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Single-review guarantee: APPROVED pasca-review (semua reviewer
 * menyetujui) harus selesai lewat satu klik persetujuan final Kepala
 * LPPM ke COMPLETED — tanpa ronde review ulang, tanpa menyentuh baris
 * reviewer. APPROVED pasca-Dekan (belum ada reviewer) tetap menuju
 * penugasan reviewer seperti semula.
 */
class KepalaFinalApprovalSingleReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $dosen;

    protected User $kepalaLppm;

    protected Faculty $faculty;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seed(RoleSeeder::class);
        $this->seed(InstitutionSeeder::class);

        $this->faculty = Faculty::factory()->create([
            'name' => 'Fakultas Teknik',
            'institution_id' => Institution::first()->id,
        ]);

        $this->dosen = User::factory()->create(['name' => 'Dosen Pengusul']);
        $this->dosen->assignRole('dosen');
        Identity::factory()->create([
            'user_id' => $this->dosen->id,
            'faculty_id' => $this->faculty->id,
        ]);

        $this->kepalaLppm = User::factory()->create(['name' => 'Kepala LPPM']);
        $this->kepalaLppm->assignRole('kepala lppm');
    }

    private function actingAsKepala(): void
    {
        $this->actingAs($this->kepalaLppm);
        session(['active_role' => 'kepala lppm']);
    }

    private function makeReviewer(string $status, ?string $recommendation): ProposalReviewer
    {
        $reviewer = User::factory()->create();
        $reviewer->assignRole('reviewer');

        return new ProposalReviewer([
            'user_id' => $reviewer->id,
            'status' => $status,
            'round' => 1,
            'recommendation' => $recommendation,
            'assigned_at' => now()->subDay(),
            'completed_at' => $status === ReviewStatus::COMPLETED->value ? now() : null,
        ]);
    }

    private function makeResearchProposal(ProposalStatus $status): Proposal
    {
        return Proposal::factory()->create([
            'submitter_id' => $this->dosen->id,
            'detailable_id' => Research::factory()->create()->id,
            'detailable_type' => Research::class,
            'status' => $status,
        ]);
    }

    private function makePkmProposal(ProposalStatus $status): Proposal
    {
        return Proposal::factory()->create([
            'submitter_id' => $this->dosen->id,
            'detailable_id' => CommunityService::factory()->create()->id,
            'detailable_type' => CommunityService::class,
            'status' => $status,
        ]);
    }

    public function test_kepala_final_approval_after_all_reviewers_approve_does_not_re_review(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::APPROVED);
        $review = $this->makeReviewer(ReviewStatus::COMPLETED->value, 'approved');
        $proposal->reviewers()->save($review);

        $this->actingAsKepala();

        Livewire::test(ResearchInitialApproval::class, ['proposalId' => $proposal->id])
            ->assertSet('isFinalApproval', true)
            ->call('approve');

        $this->assertEquals(ProposalStatus::COMPLETED, $proposal->fresh()->status);
        $this->assertSame(1, ProposalReviewer::count());

        $review->refresh();
        $this->assertSame(1, (int) $review->round);
        $this->assertEquals(ReviewStatus::COMPLETED, $review->status);
        $this->assertSame('approved', (string) $review->recommendation);

        $this->assertDatabaseHas('proposal_status_logs', [
            'proposal_id' => $proposal->id,
            'status_after' => ProposalStatus::COMPLETED->value,
        ]);
    }

    public function test_kepala_final_approval_after_all_reviewers_approve_does_not_re_review_pkm(): void
    {
        $proposal = $this->makePkmProposal(ProposalStatus::APPROVED);
        $review = $this->makeReviewer(ReviewStatus::COMPLETED->value, 'approved');
        $proposal->reviewers()->save($review);

        $this->actingAsKepala();

        Livewire::test(PkmInitialApproval::class, ['proposalId' => $proposal->id])
            ->assertSet('isFinalApproval', true)
            ->call('approve');

        $this->assertEquals(ProposalStatus::COMPLETED, $proposal->fresh()->status);
        $this->assertSame(1, ProposalReviewer::count());

        $review->refresh();
        $this->assertSame(1, (int) $review->round);
        $this->assertEquals(ReviewStatus::COMPLETED, $review->status);
        $this->assertSame('approved', (string) $review->recommendation);
    }

    public function test_initial_approval_before_any_reviewer_still_goes_to_assignment(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::APPROVED);

        $this->actingAsKepala();

        Livewire::test(ResearchInitialApproval::class, ['proposalId' => $proposal->id])
            ->assertSet('isFinalApproval', false)
            ->call('approve');

        $this->assertEquals(ProposalStatus::WAITING_REVIEWER, $proposal->fresh()->status);
        $this->assertSame(0, ProposalReviewer::count());
    }

    public function test_kepala_cannot_act_while_review_still_pending(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::APPROVED);
        $review = $this->makeReviewer(ReviewStatus::PENDING->value, null);
        $proposal->reviewers()->save($review);

        $this->actingAsKepala();

        Livewire::test(ResearchInitialApproval::class, ['proposalId' => $proposal->id])
            ->assertSet('canApprove', false)
            ->call('approve');

        $this->assertEquals(ProposalStatus::APPROVED, $proposal->fresh()->status);

        $review->refresh();
        $this->assertSame(1, (int) $review->round);
        $this->assertEquals(ReviewStatus::PENDING, $review->status);
    }

    public function test_has_all_reviewers_approved_distinguishes_dekan_stage(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::APPROVED);

        $this->assertFalse($proposal->hasAllReviewersApproved());

        $proposal->reviewers()->save($this->makeReviewer(ReviewStatus::COMPLETED->value, 'revision_needed'));

        $this->assertFalse($proposal->fresh()->hasAllReviewersApproved());
    }
}
