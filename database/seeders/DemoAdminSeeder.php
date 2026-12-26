<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || User::where('email', 'admin@aesss.test')->exists()) {
            $this->command->warn('Skipped. Requires a local environment and an unused demo email.');

            return;
        }

        $password = Str::random(16);
        (new User)->forceFill([
            'role' => 'ngo',
            'staff_id' => 'admin',
            'name' => 'Demo Admin',
            'email' => 'admin@aesss.test',
            'contact_no' => '0000000000',
            'department' => 'Family support',
            'password' => $password,
        ])->save();

        $this->command->info('Local demo password: '.$password);
    }
}
