<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if custom admin config was provided by the installer
        $customAdmin = cache('installer_admin_config');

        // Get institution
        $institution = Institution::where('name', 'like', '%Institut Teknologi dan Sains Nahdlatul Ulama%')->first()
            ?? Institution::first();

        if (! $institution) {
            $this->command->warn('Tidak ada institusi yang ditemukan. Silakan jalankan InstitutionSeeder terlebih dahulu.');

            return;
        }

        // BC-20: never seed privileged accounts with a default password.
        // The installer branch supplies its own validated admin password;
        // the default branch requires a strong INITIAL_ADMIN_PASSWORD.
        if (! $customAdmin) {
            $initialPassword = (string) (config('admin.initial_password') ?? '');

            if (strlen($initialPassword) < 12 || $initialPassword === 'password') {
                throw new \RuntimeException(
                    'INITIAL_ADMIN_PASSWORD must be set to a strong password of at least 12 characters before seeding admin users.'
                );
            }
        }

        if ($customAdmin) {
            // Use custom admin data from installer
            $adminUser = User::firstOrCreate(
                ['email' => $customAdmin['email']],
                [
                    'name' => $customAdmin['name'],
                    'password' => Hash::make($customAdmin['password']),
                    'email_verified_at' => now(),
                ]
            );

            if (! $adminUser->identity) {
                $adminUser->identity()->create([
                    'identity_id' => 'ADMIN',
                    'type' => 'dosen',
                    'institution_id' => $institution->id,
                    'address' => 'ITSNU Pekalongan',
                    'birthdate' => '2000-01-01',
                    'birthplace' => 'Institution City',
                ]);
            }

            $adminUser->assignRole('superadmin');

            $this->command->info("Admin user '{$customAdmin['name']}' created successfully!");

            return;
        }

        // Create Superadmin (default)
        $superadmin = User::firstOrCreate(
            ['email' => (string) config('admin.superadmin.email')],
            [
                'name' => (string) config('admin.superadmin.name'),
                'password' => Hash::make((string) config('admin.initial_password')),
                'email_verified_at' => now(),
            ]
        );

        if (! $superadmin->identity) {
            $superadmin->identity()->create([
                'identity_id' => 'SUPERADMIN',
                'type' => 'dosen',
                'institution_id' => $institution->id,
                'address' => 'ITSNU Pekalongan',
                'birthdate' => '2000-01-01',
                'birthplace' => 'Pekalongan',
            ]);
        }

        $superadmin->assignRole('superadmin');

        if ($superadmin->wasRecentlyCreated) {
            $superadmin->forceFill(['must_change_password' => true])->save();
        }

        // Create Admin LPPM
        $adminLppm = User::firstOrCreate(
            ['email' => (string) config('admin.admin_lppm.email')],
            [
                'name' => (string) config('admin.admin_lppm.name'),
                'password' => Hash::make((string) config('admin.initial_password')),
                'email_verified_at' => now(),
            ]
        );

        if (! $adminLppm->identity) {
            $adminLppm->identity()->create([
                'identity_id' => '1',
                'type' => 'dosen',
                'institution_id' => $institution->id,
                'address' => 'ITSNU Pekalongan',
                'birthdate' => '2000-01-01',
                'birthplace' => 'Pekalongan',
            ]);
        }

        $adminLppm->assignRole('admin lppm');

        if ($adminLppm->wasRecentlyCreated) {
            $adminLppm->forceFill(['must_change_password' => true])->save();
        }

        // Create Rektor
        $rektor = User::updateOrCreate(
            ['email' => (string) config('admin.rektor.email')],
            [
                'name' => (string) config('admin.rektor.name'),
                'password' => Hash::make((string) config('admin.initial_password')),
                'email_verified_at' => now(),
            ]
        );

        if (! $rektor->identity) {
            $rektor->identity()->create([
                'identity_id' => '0623098601',
                'type' => 'dosen',
                'institution_id' => $institution->id,
                'address' => 'ITSNU Pekalongan',
                'birthdate' => '1986-09-23',
                'birthplace' => 'Pekalongan',
                'title_prefix' => 'Dr.',
                'title_suffix' => 'S.E., M.Si.',
            ]);
        } else {
            $rektor->update([
                'name' => 'Ali Imron',
            ]);

            // Update existing identity if needed
            $rektor->identity->update([
                'title_prefix' => 'Dr.',
                'title_suffix' => 'S.E., M.Si.',
            ]);
        }

        $rektor->assignRole('rektor');

        if ($rektor->wasRecentlyCreated) {
            $rektor->forceFill(['must_change_password' => true])->save();
        }

        $this->command->info('Admin users seeded successfully!');
    }
}
