<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentLoan;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo accounts are for local development and testing only.');
        }

        if (User::where('email', 'admin@lablend.test')->exists()) {
            $this->command?->info('LabLend demo already present. Existing records left unchanged.');

            return;
        }

        $credentials = DB::transaction(function (): array {
            $credentials = [];
            foreach (['admin' => 'Demo Admin', 'student' => 'Demo Student', 'ali' => 'Ali Hassan', 'mei' => 'Mei Lin'] as $key => $name) {
                $email = $key.'@lablend.test';
                $credentials[$email] = Str::random(20);
                $users[$key] = User::create([
                    'name' => $name, 'email' => $email, 'password' => $credentials[$email],
                    'matric_staff_no' => 'DEMO-'.strtoupper($key),
                    'role' => $key === 'admin' ? 'lab_admin' : 'member',
                    'email_verified_at' => now(),
                ]);
            }
            $this->rooms($users);
            $devices = $this->inventory();
            $this->loans($users, $devices);
            $this->repairs($users, $devices);

            return $credentials;
        });

        if (app()->environment('local')) {
            $path = storage_path('app/private/demo-accounts.txt');
            $old = umask(0077);
            try {
                $lines = [];
                foreach ($credentials as $email => $secret) {
                    $lines[] = $email."\t".$secret;
                }
                file_put_contents($path, implode(PHP_EOL, $lines).PHP_EOL, LOCK_EX);
                chmod($path, 0600);
            } finally {
                umask($old);
            }
            $this->command?->info('Local demo credentials: '.$path);
        }
    }

    private function rooms(array $users): void
    {
        foreach (['Programming Lab' => 32, 'Networks Lab' => 24, 'AI Lab' => 20, 'Media Lab' => 16] as $name => $capacity) {
            $rooms[] = Lab::create(['name' => $name, 'building' => $capacity > 20 ? 'Block A' : 'Block B',
                'capacity' => $capacity, 'opening_time' => '08:00', 'closing_time' => '18:00']);
        }
        foreach ([
            ['student', 0, 1, 'approved', 'Database workshop'],
            ['ali', 0, 1, 'rejected', 'Overlapping tutorial'],
            ['student', 1, 2, 'pending', 'Network simulation'],
            ['mei', 2, 3, 'approved', 'Machine learning practical'],
            ['ali', 3, 4, 'cancelled', 'Video editing'],
            ['mei', 0, -7, 'approved', 'SQL practice'],
        ] as [$member,$room,$days,$status,$purpose]) {
            $start = now('Asia/Kuala_Lumpur')->addDays($days)->setTime(10, 0)->utc();
            $submitted = $days < 0 ? $start->copy()->subDays(2) : now()->subHours(3);
            LabBooking::create([
                'lab_id' => $rooms[$room]->id, 'user_id' => $users[$member]->id,
                'start_at' => $start, 'end_at' => $start->copy()->addHours(2), 'purpose' => $purpose,
                'status' => $status, 'created_at' => $submitted,
                'approved_by' => in_array($status, ['approved', 'rejected']) ? $users['admin']->id : null,
                'decided_at' => in_array($status, ['approved', 'rejected']) ? $submitted->copy()->addHour() : null,
            ]);
        }
    }

    private function inventory(): array
    {
        $devices = [];
        foreach (['Laptop' => 'Dell Latitude', 'Projector' => 'Epson EB', 'Camera' => 'Canon EOS', 'Development Kit' => 'Raspberry Pi 5'] as $category => $model) {
            $group = EquipmentCategory::create(['name' => $category]);
            for ($i = 1; $i <= 3; $i++) {
                $number = count($devices) + 1;
                $devices[$number] = Equipment::create([
                    'category_id' => $group->id, 'name' => $model.' '.$i,
                    'asset_tag' => sprintf('EQ-%03d', $number),
                    'purchased_on' => today()->subYear(),
                    'status' => in_array($number, [9, 12]) ? 'maintenance' : 'active',
                ]);
            }
        }

        return $devices;
    }

    private function loans(array $users, array $devices): void
    {
        foreach ([
            ['student', 'Project demo', -2, 1, 'approved', [1, 4, 7], [1]],
            ['ali', 'Overdue field kit', -5, -2, 'approved', [2, 10], [10]],
            ['mei', 'Completed workshop', -10, -8, 'approved', [1, 5], [1, 5]],
            ['student', 'Upcoming presentation', 3, 4, 'pending', [3, 6], []],
            ['mei', 'Camera practice', 2, 3, 'approved', [8], []],
            ['ali', 'Conflicting camera request', 2, 3, 'rejected', [8], []],
        ] as [$member,$purpose,$from,$to,$status,$items,$returned]) {
            $start = now()->addDays($from);
            $submitted = $from < 0 ? $start->copy()->subDays(2) : now()->subHours(3);
            $loan = EquipmentLoan::create([
                'user_id' => $users[$member]->id, 'purpose' => $purpose, 'start_at' => $start,
                'end_at' => now()->addDays($to), 'status' => $status, 'created_at' => $submitted,
                'approved_by' => $status === 'pending' ? null : $users['admin']->id,
                'decided_at' => $status === 'pending' ? null : $submitted->copy()->addHour(),
            ]);
            foreach ($items as $number) {
                $back = in_array($number, $returned);
                $loan->equipment()->attach($devices[$number]->id, [
                    'created_at' => $submitted,
                    'checked_out_at' => $from < 0 ? $start : null,
                    'returned_at' => $back ? $start->copy()->addDay() : null,
                    'condition_on_return' => $back ? 'Good' : null,
                ]);
            }
        }
    }

    private function repairs(array $users, array $devices): void
    {
        foreach ([[9, 'open', 'Lens does not focus'], [12, 'in_progress', 'Power connector loose'], [5, 'resolved', 'HDMI cable damaged']] as [$number,$status,$issue]) {
            $done = $status === 'resolved';
            $reported = now()->subDays($done ? 15 : 1);
            MaintenanceRecord::create([
                'equipment_id' => $devices[$number]->id, 'reported_by' => $users['admin']->id,
                'description' => $issue, 'status' => $status, 'reported_at' => $reported, 'created_at' => $reported,
                'resolved_by' => $done ? $users['admin']->id : null, 'resolved_at' => $done ? $reported->copy()->addDays(2) : null,
                'resolution_notes' => $done ? 'Replaced cable and tested video output.' : null,
            ]);
        }
    }
}
