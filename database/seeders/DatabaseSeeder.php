<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@gmail.com']);

        if (! $admin->exists) {
            $admin = User::firstOrNew(['email' => 'admin@example.com']);
        }

        $admin->fill([
            'name' => 'Administrator',
            'email' => 'admin@gmail.com',
            'password' => 'adminicon123',
            'role' => 'admin',
        ]);
        $admin->save();

        foreach ([
            ['name' => 'Pimpinan', 'email' => 'pimpinan@example.com', 'role' => 'pimpinan'],
        ] as $account) {
            $password = Str::password(24);
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [...$account, 'password' => $password],
            );

            if ($user->wasRecentlyCreated) {
                $this->command?->info("Akun {$user->role}: {$user->email} / {$password}");
            }
        }
    }
}
