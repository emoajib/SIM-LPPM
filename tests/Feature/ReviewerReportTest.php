<?php

// Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Livewire\Reports\ReviewerReport;
use App\Models\Faculty;
use App\Models\Identity;
use App\Models\Proposal;
use App\Models\ProposalReviewer;
use App\Models\Research;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\InstitutionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ReviewerReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Clear permission cache
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        // Seed roles and institutions
        $this->seed(RoleSeeder::class);
        $this->seed(InstitutionSeeder::class);

        // Ensure permission exists
        Permission::firstOrCreate(['name' => 'module_laporan']);
    }

    public function test_unauthorized_roles_cannot_access_reviewer_report()
    {
        // 1. Dosen cannot access
        $dosen = User::factory()->create();
        $dosen->assignRole('dosen');
        $dosen->givePermissionTo('module_laporan');

        $this->actingAs($dosen);
        Livewire::test(ReviewerReport::class)->assertStatus(403);

        // 2. Reviewer cannot access
        $reviewer = User::factory()->create();
        $reviewer->assignRole('reviewer');
        $reviewer->givePermissionTo('module_laporan');

        $this->actingAs($reviewer);
        Livewire::test(ReviewerReport::class)->assertStatus(403);
    }

    public function test_authorized_roles_can_access_reviewer_report()
    {
        // 1. Admin LPPM
        $admin = User::factory()->create();
        $admin->assignRole('admin lppm');
        $admin->givePermissionTo('module_laporan');

        $this->actingAs($admin);
        Livewire::test(ReviewerReport::class)->assertStatus(200);

        // 2. Kepala LPPM
        $kepala = User::factory()->create();
        $kepala->assignRole('kepala lppm');
        $kepala->givePermissionTo('module_laporan');

        $this->actingAs($kepala);
        Livewire::test(ReviewerReport::class)->assertStatus(200);

        // 3. Rektor
        $rektor = User::factory()->create();
        $rektor->assignRole('rektor');
        $rektor->givePermissionTo('module_laporan');

        $this->actingAs($rektor);
        Livewire::test(ReviewerReport::class)->assertStatus(200);

        // 4. Superadmin
        $superadmin = User::factory()->create();
        $superadmin->assignRole('superadmin');
        $superadmin->givePermissionTo('module_laporan');

        $this->actingAs($superadmin);
        Livewire::test(ReviewerReport::class)->assertStatus(200);
    }

    public function test_reviewer_report_rendering_and_components()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin lppm');
        $admin->givePermissionTo('module_laporan');

        $this->actingAs($admin);

        $component = Livewire::test(ReviewerReport::class);
        $component->assertStatus(200);

        $component->set('activeTab', 'workload');
        $component->assertStatus(200);

        $component->set('activeTab', 'scoring');
        $component->assertStatus(200);
    }

    public function test_reviewer_report_exports()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin lppm');
        $admin->givePermissionTo('module_laporan');

        $this->actingAs($admin);

        // Test PDF export route
        $responsePdf = $this->get(route('reports.reviewer.pdf', ['period' => date('Y')]));
        $responsePdf->assertStatus(200);
        $responsePdf->assertHeader('Content-Type', 'application/pdf');

        // Test Excel export route
        $responseExcel = $this->get(route('reports.reviewer.excel', ['period' => date('Y')]));
        $responseExcel->assertStatus(200);
        $responseExcel->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    private function makeDosenWithIdentity(Faculty $faculty, StudyProgram $program): User
    {
        $user = User::factory()->create();
        $user->assignRole('dosen');

        Identity::factory()->create([
            'user_id' => $user->id,
            'faculty_id' => $faculty->id,
            'study_program_id' => $program->id,
            'type' => 'dosen',
        ]);

        return $user;
    }

    private function makeProposal(User $submitter, string $title, ProposalStatus $status, ?string $recommendation = null): Proposal
    {
        $proposal = Proposal::factory()->create([
            'title' => $title,
            'submitter_id' => $submitter->id,
            'detailable_id' => Research::factory()->create()->id,
            'detailable_type' => Research::class,
            'status' => $status,
            'start_year' => 2026,
            'semester' => 'ganjil',
        ]);

        if ($recommendation !== null) {
            $reviewer = User::factory()->create();
            $reviewer->assignRole('reviewer');

            ProposalReviewer::create([
                'proposal_id' => $proposal->id,
                'user_id' => $reviewer->id,
                'status' => 'completed',
                'round' => 1,
                'recommendation' => $recommendation,
                'deadline_at' => now()->addDays(7),
                'completed_at' => now(),
            ]);
        }

        return $proposal;
    }

    /**
     * @return array{admin: User, facultyA: Faculty, programA: StudyProgram}
     */
    private function seedFilterDataset(): array
    {
        $facultyA = Faculty::factory()->create(['name' => 'Fakultas Alpha']);
        $facultyB = Faculty::factory()->create(['name' => 'Fakultas Beta']);
        $programA = StudyProgram::factory()->create(['name' => 'Prodi Alpha Satu', 'faculty_id' => $facultyA->id]);
        $programB = StudyProgram::factory()->create(['name' => 'Prodi Beta Satu', 'faculty_id' => $facultyB->id]);

        $dosenA = $this->makeDosenWithIdentity($facultyA, $programA);
        $dosenB = $this->makeDosenWithIdentity($facultyB, $programB);

        // BC-22: direkomendasikan ditolak reviewer -> status pendanaan Perlu Revisi (bukan Ditolak)
        $this->makeProposal($dosenA, 'Usulan Alpha Revisi', ProposalStatus::REVISION_NEEDED, 'rejected');
        $this->makeProposal($dosenB, 'Usulan Beta Selesai', ProposalStatus::COMPLETED, 'approved');

        $admin = User::factory()->create();
        $admin->assignRole('admin lppm');
        $admin->givePermissionTo('module_laporan');
        $this->actingAs($admin);

        return ['admin' => $admin, 'facultyA' => $facultyA, 'programA' => $programA];
    }

    public function test_scoring_tab_filters_by_status_faculty_and_study_program()
    {
        ['facultyA' => $facultyA, 'programA' => $programA] = $this->seedFilterDataset();

        $component = Livewire::test(ReviewerReport::class)
            ->set('activeTab', 'scoring')
            ->set('yearFilter', '')
            ->set('semesterFilter', 'all');

        $component->assertSee('Usulan Alpha Revisi')
            ->assertSee('Usulan Beta Selesai');

        // Filter fakultas: hanya Alpha
        $component->set('facultyFilter', (string) $facultyA->id)
            ->assertSee('Usulan Alpha Revisi')
            ->assertDontSee('Usulan Beta Selesai');

        // Filter prodi di dalam Fakultas Alpha
        $component->set('studyProgramFilter', (string) $programA->id)
            ->assertSee('Usulan Alpha Revisi')
            ->assertDontSee('Usulan Beta Selesai');

        // Filter status usulan = completed: hanya Beta
        $component->set('facultyFilter', 'all')
            ->set('studyProgramFilter', 'all')
            ->set('statusFilter', ProposalStatus::COMPLETED->value)
            ->assertSee('Usulan Beta Selesai')
            ->assertDontSee('Usulan Alpha Revisi');
    }

    public function test_reviewer_rejected_proposal_shows_revision_badge_and_supports_recommendation_filter()
    {
        $this->seedFilterDataset();

        $component = Livewire::test(ReviewerReport::class)
            ->set('activeTab', 'scoring')
            ->set('yearFilter', '');

        // BC-22: usulan rekomendasi-rejected tampil sebagai wajib revisi, bukan penolakan final
        $component->assertSee('Ditolak reviewer — wajib revisi');

        // Filter hasil rekomendasi reviewer (ronde terakhir)
        $component->set('recommendationFilter', 'rejected')
            ->assertSee('Usulan Alpha Revisi')
            ->assertDontSee('Usulan Beta Selesai');

        $component->set('recommendationFilter', 'approved')
            ->assertSee('Usulan Beta Selesai')
            ->assertDontSee('Usulan Alpha Revisi');

        // Ekspor mengikuti filter yang sama
        $this->get(route('reports.reviewer.pdf', [
            'period' => '2026/2027',
            'status' => 'revision_needed',
            'recommendation' => 'rejected',
        ]))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('reports.reviewer.excel', [
            'period' => '2026/2027',
            'status' => 'revision_needed',
            'recommendation' => 'rejected',
        ]))->assertOk();
    }

    public function test_reset_filters_clears_status_faculty_study_program_and_recommendation()
    {
        ['facultyA' => $facultyA] = $this->seedFilterDataset();

        Livewire::test(ReviewerReport::class)
            ->set('statusFilter', ProposalStatus::COMPLETED->value)
            ->set('facultyFilter', (string) $facultyA->id)
            ->set('recommendationFilter', 'rejected')
            ->call('resetFilters')
            ->assertSet('statusFilter', 'all')
            ->assertSet('facultyFilter', 'all')
            ->assertSet('studyProgramFilter', 'all')
            ->assertSet('recommendationFilter', 'all');
    }
}
