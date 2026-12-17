<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Enums\ReviewStatus;
use App\Livewire\Research\FinalReport\Show as ResearchFinalShow;
use App\Models\CommunityService;
use App\Models\Faculty;
use App\Models\Identity;
use App\Models\ProgressReport;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Opsi B: draft Laporan Akhir boleh diisi sejak semua reviewer
 * menyetujui (APPROVED pasca-review), tetapi pengajuan tetap
 * mensyaratkan persetujuan final Kepala LPPM (COMPLETED). APPROVED
 * pasca-Dekan yang belum direview tidak mendapat akses sama sekali.
 */
class FinalReportDraftAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $dosen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seed(RoleSeeder::class);

        $faculty = Faculty::factory()->create(['name' => 'Fakultas Teknik']);

        $this->dosen = User::factory()->create(['name' => 'Dosen Pengusul']);
        $this->dosen->assignRole('dosen');
        Identity::factory()->create([
            'user_id' => $this->dosen->id,
            'faculty_id' => $faculty->id,
        ]);
    }

    private function addReviewer(Proposal $proposal, string $status, ?string $recommendation): void
    {
        $reviewer = User::factory()->create();
        $reviewer->assignRole('reviewer');

        $proposal->reviewers()->save(new ProposalReviewer([
            'user_id' => $reviewer->id,
            'status' => $status,
            'round' => 1,
            'recommendation' => $recommendation,
            'assigned_at' => now()->subDay(),
            'completed_at' => $status === ReviewStatus::COMPLETED->value ? now() : null,
        ]));
    }

    private function makeResearchProposal(ProposalStatus $status, string $reviewerState): Proposal
    {
        $proposal = Proposal::factory()->create([
            'title' => 'Usulan Draft Access Test',
            'submitter_id' => $this->dosen->id,
            'detailable_id' => Research::factory()->create()->id,
            'detailable_type' => Research::class,
            'status' => $status,
        ]);

        $this->applyReviewerState($proposal, $reviewerState);

        return $proposal;
    }

    private function makePkmProposal(ProposalStatus $status, string $reviewerState): Proposal
    {
        $proposal = Proposal::factory()->create([
            'title' => 'Usulan Draft Access Test PKM',
            'submitter_id' => $this->dosen->id,
            'detailable_id' => CommunityService::factory()->create()->id,
            'detailable_type' => CommunityService::class,
            'status' => $status,
        ]);

        $this->applyReviewerState($proposal, $reviewerState);

        return $proposal;
    }

    private function applyReviewerState(Proposal $proposal, string $state): void
    {
        match ($state) {
            'all_approved' => $this->addReviewer($proposal, ReviewStatus::COMPLETED->value, 'approved'),
            'pending' => $this->addReviewer($proposal, ReviewStatus::PENDING->value, null),
            'revision_recommended' => $this->addReviewer($proposal, ReviewStatus::COMPLETED->value, 'revision_needed'),
            default => null,
        };
    }

    public function test_all_reviewer_approved_can_open_draft_but_cannot_submit(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::APPROVED, 'all_approved');

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('research.final-report.show', $proposal->id))
            ->assertStatus(200);

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('research.final-report.index'))
            ->assertStatus(200)
            ->assertSee('Usulan Draft Access Test');

        Livewire::actingAs($this->dosen)
            ->test(ResearchFinalShow::class, ['proposal' => $proposal])
            ->assertSet('canSubmitFinalReport', false)
            ->call('submit');

        $this->assertSame(0, ProgressReport::count());
    }

    public function test_dekan_approved_without_reviews_has_no_draft_access(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::APPROVED, 'none');

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('research.final-report.show', $proposal->id))
            ->assertStatus(403);

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('research.final-report.index'))
            ->assertDontSee('Usulan Draft Access Test');
    }

    public function test_completed_proposal_can_submit(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::COMPLETED, 'all_approved');

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('research.final-report.show', $proposal->id))
            ->assertStatus(200);

        Livewire::actingAs($this->dosen)
            ->test(ResearchFinalShow::class, ['proposal' => $proposal])
            ->assertSet('canSubmitFinalReport', true);
    }

    public function test_revision_needed_has_no_draft_access(): void
    {
        $proposal = $this->makeResearchProposal(ProposalStatus::REVISION_NEEDED, 'revision_recommended');

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('research.final-report.show', $proposal->id))
            ->assertStatus(403);
    }

    public function test_pkm_all_reviewer_approved_can_open_draft(): void
    {
        $proposal = $this->makePkmProposal(ProposalStatus::APPROVED, 'all_approved');

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('community-service.final-report.show', $proposal->id))
            ->assertStatus(200);

        $this->actingAs($this->dosen)
            ->withSession(['active_role' => 'dosen'])
            ->get(route('community-service.final-report.index'))
            ->assertStatus(200)
            ->assertSee('Usulan Draft Access Test PKM');
    }
}
