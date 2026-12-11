<?php

namespace Database\Seeders\KolkataDemo;

use App\Enums\ContractorVerificationStatus;
use App\Enums\RoleSlug;
use App\Models\Contractor;
use App\Models\Department;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KolkataUsersAndContractorsSeeder extends Seeder
{
    public function run(): void
    {
        $passwordHash = Hash::make('CivicDemo!2026');
        $roles = Role::pluck('id', 'slug');
        $kmaMunicipalities = Municipality::whereIn('dataset_type', ['kma_demo', 'synthetic_placeholder'])
            ->orderBy('id')
            ->get();

        if ($kmaMunicipalities->isEmpty()) {
            return;
        }

        $firstNames = ['Aarav', 'Ananya', 'Subham', 'Sohini', 'Debashis', 'Rituparna', 'Arjun', 'Moumita', 'Sayantan', 'Priyanka', 'Tathagata', 'Nandini', 'Sourav', 'Ipsita', 'Kaushik', 'Sraboni', 'Indranil', 'Oindrila', 'Rohan', 'Sanchita'];
        $lastNames = ['Chatterjee', 'Banerjee', 'Mukherjee', 'Sen', 'Ghosh', 'Bose', 'Das', 'Sarkar', 'Roy', 'Dutta', 'Mondal', 'Biswas', 'Bhattacharya', 'Chakraborty', 'Saha', 'Halder', 'Pal', 'Nandi', 'Kar', 'Mitra'];

        // 1. 250 Synthetic Citizens across all 50 ULBs (example.test domain, no real phones)
        for ($i = 1; $i <= 250; $i++) {
            $mun = $kmaMunicipalities[($i - 1) % $kmaMunicipalities->count()];
            $name = $firstNames[($i * 3) % count($firstNames)] . ' ' . $lastNames[($i * 7) % count($lastNames)];
            $email = sprintf('kma.citizen.%03d@example.test', $i);

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $passwordHash,
                    'municipality_id' => $mun->id,
                    'is_active' => true,
                    'email_verified_at' => now()->subDays($i % 120),
                    'last_login_at' => now()->subHours($i % 240),
                    'is_demo_data' => true,
                ]
            );

            $user->roles()->syncWithoutDetaching([
                $roles[RoleSlug::CITIZEN->value] => ['municipality_id' => $mun->id],
            ]);
        }

        // 2. 50 Field Officers (1 per ULB)
        foreach ($kmaMunicipalities as $idx => $mun) {
            $num = $idx + 1;
            $dept = Department::where('municipality_id', $mun->id)->first();
            $email = sprintf('kma.officer.%03d@example.test', $num);

            $officer = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => "Field Officer {$mun->code}",
                    'password' => $passwordHash,
                    'municipality_id' => $mun->id,
                    'department_id' => $dept?->id,
                    'is_active' => true,
                    'email_verified_at' => now()->subDays(90),
                    'is_demo_data' => true,
                ]
            );

            $officer->roles()->syncWithoutDetaching([
                $roles[RoleSlug::FIELD_OFFICER->value] => ['municipality_id' => $mun->id],
            ]);
        }

        // 3. 10 Department Heads & 5 Municipal Admins
        for ($i = 1; $i <= 10; $i++) {
            $mun = $kmaMunicipalities[($i - 1) * 5 % $kmaMunicipalities->count()];
            $dept = Department::where('municipality_id', $mun->id)->first();
            $email = sprintf('kma.depthead.%02d@example.test', $i);

            $head = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => "Dept Head {$mun->code}",
                    'password' => $passwordHash,
                    'municipality_id' => $mun->id,
                    'department_id' => $dept?->id,
                    'is_active' => true,
                    'email_verified_at' => now()->subDays(90),
                    'is_demo_data' => true,
                ]
            );

            $head->roles()->syncWithoutDetaching([
                $roles[RoleSlug::DEPARTMENT_HEAD->value] => ['municipality_id' => $mun->id],
            ]);
        }

        for ($i = 1; $i <= 5; $i++) {
            $mun = $kmaMunicipalities[$i - 1];
            $email = sprintf('kma.admin.%02d@example.test', $i);

            $admin = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => "Municipal Admin {$mun->code}",
                    'password' => $passwordHash,
                    'municipality_id' => $mun->id,
                    'is_active' => true,
                    'email_verified_at' => now()->subDays(120),
                    'is_demo_data' => true,
                ]
            );

            $admin->roles()->syncWithoutDetaching([
                $roles[RoleSlug::MUNICIPAL_ADMIN->value] => ['municipality_id' => $mun->id],
            ]);
        }

        // 4. 25 Contractors & Contractor Accounts
        $contractorNames = [
            'Hooghly Civil Works Pvt Ltd', 'Bengal Urban Infra Associates', 'Gangetic Roadways & Bridges',
            'Salt Lake Electrotech Services', 'Howrah Drainage & Pipe Co.', 'South Bengal Asphalt Engineers',
            'Rajarhat Smart Lighting Corp', 'Barrackpore Civic Builders', 'Serampore Heritage Restorations',
            'Kalyani Waterworks & Pumps', 'Bally Structural Maintenance', 'Dum Dum Transit Infra',
            'Maheshtala Municipal Works', 'Barasat Urban Utilities', 'Sonarpur Green Parks & Civil',
            'Chandernagore Public Works', 'Uluberia Riverfront Engineering', 'Naihati Grid & Streetlights',
            'Panihati Sanitation & Drains', 'Bhatpara Heavy Civil Corp', 'Kamarhati Road Builders',
            'Rishra Industrial Maintenance', 'Uttarpara Civic Contractors', 'Dankuni Logistics Infra',
            'Budge Budge Pipeline Services',
        ];

        foreach ($contractorNames as $idx => $bizName) {
            $num = $idx + 1;
            $mun = $kmaMunicipalities[$idx % $kmaMunicipalities->count()];
            $email = sprintf('kma.contractor.%03d@example.test', $num);

            $cUser = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $bizName,
                    'password' => $passwordHash,
                    'municipality_id' => $mun->id,
                    'is_active' => true,
                    'email_verified_at' => now()->subDays(100),
                    'is_demo_data' => true,
                ]
            );

            $cUser->roles()->syncWithoutDetaching([
                $roles[RoleSlug::CONTRACTOR->value] => ['municipality_id' => $mun->id],
            ]);

            Contractor::updateOrCreate(
                ['reference_code' => sprintf('CTR-KMA-%03d', $num)],
                [
                    'user_id' => $cUser->id,
                    'municipality_id' => $mun->id,
                    'business_name' => $bizName,
                    'contact_person' => $firstNames[$idx % count($firstNames)] . ' ' . $lastNames[$idx % count($lastNames)],
                    'email' => $email,
                    'phone' => sprintf('DEMO-EXT-%04d', $num),
                    'address' => "{$mun->name}, {$mun->district}, West Bengal (Synthetic Demo)",
                    'registration_number' => sprintf('WB-KMA-DEMO-%04d', $num),
                    'service_categories' => ['roads', 'drainage', 'streetlights'],
                    'contract_start_date' => now()->subYear()->toDateString(),
                    'contract_expiry_date' => now()->addYear()->toDateString(),
                    'contract_status' => 'active',
                    'verification_status' => ContractorVerificationStatus::VERIFIED,
                    'verified_at' => now()->subMonths(6),
                    'is_demo_data' => true,
                ]
            );
        }
    }
}
