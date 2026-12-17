<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Enums\ReviewStatus;
use App\Livewire\CommunityService\ProposalRevision\Show as PkmRevisionShow;
use App\Livewire\Forms\ProposalForm;
use App\Livewire\Research\ProposalRevision\Show as ResearchRevisionShow;
use App\Models\BudgetCap;
use App\Models\BudgetComponent;
use App\Models\BudgetGroup;
use App\Models\CommunityService;
use App\Models\CommunityServiceScheme;
use App\Models\Faculty;
use App\Models\FocusArea;
use App\Models\Identity;
use App\Models\MacroResearchGroup;
use App\Models\Partner;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\ResearchScheme;
use App\Models\ScienceCluster;
use App\Models\Setting;
use App\Models\Theme;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\InstitutionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use ReflectionMethod;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Alur mitra: dapat dipanggil (existing) dan ditambah (baru) pada
 * usulan, dapat diubah pada perbaikan usulan (Research + PKM), dan
 * terpanggil read-only pada Laporan Akhir.
 */
class MitraFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $dosen;

    protected Faculty $faculty;

    protected ResearchScheme $researchScheme;

    protected CommunityServiceScheme $pkmScheme;

    protected MacroResearchGroup $macroGroup;

    protected BudgetGroup $budgetGroup;

    protected BudgetComponent $budgetComponent;

    protected FocusArea $focusArea;

    protected Theme $theme;

    protected Topic $topic;

    protected ScienceCluster $scienceCluster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seed(RoleSeeder::class);
        $this->seed(InstitutionSeeder::class);
        Storage::fake('public');

        $this->faculty = Faculty::factory()->create(['name' => 'Fakultas Teknik']);

        $this->dosen = User::factory()->create(['name' => 'Dosen Pengusul']);
        $this->dosen->assignRole('dosen');
        Identity::factory()->create([
            'user_id' => $this->dosen->id,
            'faculty_id' => $this->faculty->id,
        ]);

        $this->researchScheme = ResearchScheme::firstOrCreate(
            ['name' => 'Skema Dasar'],
            ['strata' => 'Reguler', 'duration_in_years' => 1]
        );
        $this->pkmScheme = CommunityServiceScheme::firstOrCreate(
            ['name' => 'Skema PKM Dasar'],
            ['strata' => 'PKM-Reguler', 'duration_in_years' => 1]
        );
        $this->macroGroup = MacroResearchGroup::firstOrCreate(
            ['name' => 'Kesehatan & Pangan'],
            ['code' => 'KP']
        );

        $this->focusArea = FocusArea::factory()->create();
        $this->theme = Theme::factory()->create();
        $this->topic = Topic::factory()->create();
        $this->scienceCluster = ScienceCluster::factory()->create(['level' => 1]);

        BudgetCap::create([
            'year' => 2026,
            'semester' => 'ganjil',
            'research_budget_cap' => 999999999,
            'community_service_budget_cap' => 999999999,
        ]);

        $this->budgetGroup = BudgetGroup::factory()->create(['name' => 'Bahan', 'percentage' => null]);
        $this->budgetComponent = BudgetComponent::create([
            'budget_group_id' => $this->budgetGroup->id,
            'code' => 'BC-01',
            'name' => 'ATK',
            'unit' => 'paket',
        ]);
    }

    private function openRevisionWindow(string $type): void
    {
        Setting::updateOrCreate(
            ['key' => "{$type}_revision_start_date"],
            ['value' => now()->subDay()->toDateString()]
        );
        Setting::updateOrCreate(
            ['key' => "{$type}_revision_end_date"],
            ['value' => now()->addDays(5)->toDateString()]
        );
    }

    private function addSubstanceMedia(object $detailable): void
    {
        $detailable->addMedia(UploadedFile::fake()->createWithContent(
            'substansi.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
        ))->toMediaCollection('substance_file');
    }

    private function addApprovedReviewer(Proposal $proposal): void
    {
        $reviewer = User::factory()->create();
        $reviewer->assignRole('reviewer');

        $proposal->reviewers()->save(new ProposalReviewer([
            'user_id' => $reviewer->id,
            'status' => ReviewStatus::COMPLETED->value,
            'round' => 1,
            'recommendation' => 'approved',
            'assigned_at' => now()->subDay(),
            'completed_at' => now(),
        ]));
    }

    private function addBudgetItem(Proposal $proposal): void
    {
        $proposal->budgetItems()->create([
            'year' => 1,
            'budget_group_id' => $this->budgetGroup->id,
            'budget_component_id' => $this->budgetComponent->id,
            'group' => $this->budgetGroup->name,
            'component' => $this->budgetComponent->name,
            'item_description' => 'ATK revisi',
            'volume' => 1,
            'unit_price' => 100000,
            'total_price' => 100000,
        ]);
    }

    private function makeResearchRevisionProposal(): Proposal
    {
        $research = Research::create([
            'macro_research_group_id' => $this->macroGroup->id,
            'tkt_type' => 'Software',
            'background' => 'Background text',
            'methodology' => 'Methodology text',
        ]);
        $this->addSubstanceMedia($research);

        $proposal = Proposal::create([
            'title' => 'Proposal Riset Bermitra',
            'status' => ProposalStatus::REVISION_NEEDED,
            'submitter_id' => $this->dosen->id,
            'detailable_type' => Research::class,
            'detailable_id' => $research->id,
            'research_scheme_id' => $this->researchScheme->id,
            'semester' => 'ganjil',
            'start_year' => 2026,
            'duration_in_years' => 1,
        ]);

        $this->addApprovedReviewer($proposal);
        $this->addBudgetItem($proposal);

        return $proposal;
    }

    private function makePkmRevisionProposal(Partner $primaryPartner): Proposal
    {
        $communityService = CommunityService::factory()->create([
            'partner_id' => $primaryPartner->id,
            'partner_issue_summary' => str_repeat('Masalah mitra terurai jelas. ', 3),
            'solution_offered' => str_repeat('Solusi yang ditawarkan terukur. ', 3),
        ]);
        $this->addSubstanceMedia($communityService);

        $proposal = Proposal::create([
            'title' => 'Proposal PKM Bermitra',
            'status' => ProposalStatus::REVISION_NEEDED,
            'submitter_id' => $this->dosen->id,
            'detailable_type' => CommunityService::class,
            'detailable_id' => $communityService->id,
            'community_service_scheme_id' => $this->pkmScheme->id,
            'semester' => 'ganjil',
            'start_year' => 2026,
            'duration_in_years' => 1,
        ]);

        $proposal->partners()->attach($primaryPartner->id);
        $this->addApprovedReviewer($proposal);
        $this->addBudgetItem($proposal);

        return $proposal;
    }

    private function actingAsDosen(): void
    {
        $this->actingAs($this->dosen);
        Session::put('active_role', 'dosen');
    }

    public function test_research_revision_can_call_and_change_partners(): void
    {
        $this->openRevisionWindow('research');

        $partnerA = Partner::factory()->create(['name' => 'Mitra Lama A', 'institution' => 'PT A']);
        $partnerB = Partner::factory()->create(['name' => 'Mitra Baru B', 'institution' => 'PT B']);

        $proposal = $this->makeResearchRevisionProposal();
        $proposal->partners()->attach($partnerA->id);

        $this->actingAsDosen();

        $live = Livewire::test(ResearchRevisionShow::class, ['proposal' => $proposal])
            ->assertSee('Mitra Usulan')
            ->assertSee('Mitra Lama A')
            ->assertSee('Mitra Baru B')
            ->call('addExistingPartner', $partnerB->id)
            ->set('form.partner_ids', [$partnerB->id])
            ->set('form.focus_area_id', $this->focusArea->id)
            ->set('form.theme_id', $this->theme->id)
            ->set('form.topic_id', $this->topic->id)
            ->set('form.cluster_level1_id', $this->scienceCluster->id)
            ->set('form.summary', str_repeat('Ringkasan usulan revisi yang diperbaiki sesuai masukan reviewer. ', 3))
            ->set('form.keywords', ['mitra', 'revisi'])
            ->set('form.author_tasks', 'Ketua mengoordinasikan revisi.')
            ->call('save')
            ->assertHasNoErrors();

        $live->assertNotDispatched('show-alert', type: 'error');

        $this->assertEquals(
            [$partnerB->id],
            $proposal->fresh()->partners()->pluck('partners.id')->all()
        );
    }

    public function test_pkm_revision_partner_change_syncs_partner_relation(): void
    {
        $this->openRevisionWindow('community_service');

        $partnerA = Partner::factory()->create(['name' => 'Mitra Utama A', 'institution' => 'PT A']);
        $partnerB = Partner::factory()->create(['name' => 'Mitra Utama B', 'institution' => 'PT B']);

        $proposal = $this->makePkmRevisionProposal($partnerA);

        $this->actingAsDosen();

        Livewire::test(PkmRevisionShow::class, ['proposal' => $proposal])
            ->set('partnerId', $partnerB->id)
            ->set('form.focus_area_id', $this->focusArea->id)
            ->set('form.theme_id', $this->theme->id)
            ->set('form.topic_id', $this->topic->id)
            ->set('form.cluster_level1_id', $this->scienceCluster->id)
            ->set('form.summary', str_repeat('Ringkasan usulan PKM revisi yang diperbaiki sesuai masukan reviewer. ', 3))
            ->set('form.keywords', ['mitra', 'revisi'])
            ->set('form.author_tasks', 'Ketua mengoordinasikan revisi PKM.')
            ->call('save')
            ->assertHasNoErrors();

        $detailable = $proposal->fresh()->detailable;
        $this->assertSame($partnerB->id, (string) $detailable->partner_id);
        $this->assertTrue(
            $proposal->fresh()->partners()->where('partners.id', $partnerB->id)->exists(),
            'Mitra utama baru harus ikut dalam relasi proposal_partner (Laporan Kolaborasi Mitra).'
        );
    }

    public function test_final_report_recalls_registered_partners(): void
    {
        $partner = Partner::factory()->create([
            'name' => 'PT Mitra Laporan',
            'institution' => 'PT Mitra Laporan',
            'country' => 'Indonesia',
        ]);

        $researchProposal = Proposal::factory()->create([
            'title' => 'Usulan Selesai Bermitra',
            'submitter_id' => $this->dosen->id,
            'detailable_id' => Research::factory()->create()->id,
            'detailable_type' => Research::class,
            'status' => ProposalStatus::COMPLETED,
        ]);
        $researchProposal->partners()->attach($partner->id);

        $this->actingAsDosen();
        $this->get(route('research.final-report.show', $researchProposal->id))
            ->assertStatus(200)
            ->assertSee('Mitra terdaftar pada usulan')
            ->assertSee('PT Mitra Laporan');

        $pkmProposal = $this->makePkmRevisionProposal($partner);
        $pkmProposal->update(['status' => ProposalStatus::COMPLETED]);

        $this->actingAsDosen();
        $this->get(route('community-service.final-report.show', $pkmProposal->id))
            ->assertStatus(200)
            ->assertSee('Mitra terdaftar pada usulan')
            ->assertSee('PT Mitra Laporan')
            ->assertSee('Mitra utama');
    }

    public function test_save_new_partner_deduplicates_existing_master_partner(): void
    {
        $this->openRevisionWindow('research');

        $existing = Partner::factory()->create([
            'name' => 'PT Maju Bersama',
            'institution' => 'PT Maju',
            'country' => 'Indonesia',
            'type' => 'Industri',
        ]);

        $proposal = $this->makeResearchRevisionProposal();

        $this->actingAsDosen();

        $partnerCountBefore = Partner::count();

        Livewire::test(ResearchRevisionShow::class, ['proposal' => $proposal])
            ->set('form.new_partner.name', '  pt maju bersama ')
            ->set('form.new_partner.institution', 'PT MAJU')
            ->set('form.new_partner.country', 'Indonesia')
            ->set('form.new_partner.type', 'Industri')
            ->call('saveNewPartner')
            ->assertSet('form.partner_ids', [$existing->id]);

        $this->assertSame($partnerCountBefore, Partner::count());
    }

    public function test_attach_partners_backfills_commitment_proposal_id(): void
    {
        $partner = Partner::factory()->create(['name' => 'PT Tanpa Proposal', 'institution' => 'PT TP']);
        $partner->addMedia(UploadedFile::fake()->createWithContent(
            'kesediaan.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
        ))->toMediaCollection('commitment_letter');

        $proposal = Proposal::factory()->create([
            'submitter_id' => $this->dosen->id,
            'detailable_id' => Research::factory()->create()->id,
            'detailable_type' => Research::class,
            'status' => ProposalStatus::DRAFT,
        ]);

        $form = (new \ReflectionClass(ProposalForm::class))->newInstanceWithoutConstructor();
        $form->partner_ids = [$partner->id];

        $method = new ReflectionMethod($form, 'attachPartners');
        $method->invoke($form, $proposal);

        $this->assertTrue($partner->fresh()->hasCommitmentForProposal($proposal->id));
    }
}
