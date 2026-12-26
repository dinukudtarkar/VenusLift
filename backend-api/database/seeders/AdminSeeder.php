<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        $name = env('ADMIN_NAME');

        if (! $email || ! $password) {
            if (! $this->command || $this->command->option('no-interaction')) {
                $this->command?->warn('Administrator was not created. Set ADMIN_EMAIL and ADMIN_PASSWORD in .env, or run this seeder interactively.');

                return;
            }

            $name = $name ?: $this->command->ask('Administrator name', 'Administrator');
            $email = $email ?: $this->command->ask('Administrator email');

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->command->error('A valid administrator email is required. Run the seeder again.');

                return;
            }

            if (! $password) {
                $password = $this->command->secret('Administrator password (minimum 8 characters)');
                $confirmation = $this->command->secret('Confirm administrator password');

                if (strlen($password) < 8 || ! hash_equals($password, $confirmation)) {
                    $this->command->error('The password must be at least 8 characters and both entries must match. Run the seeder again.');

                    return;
                }
            }
        }

        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'role_id' => $adminRole->id,
                'name' => $name ?: 'Administrator',
                'password' => $password,
            ],
        );

        $this->command?->info("Administrator account ready for {$email}.");
    }
}
