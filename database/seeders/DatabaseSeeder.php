<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Database\Seeders\DemoSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = Role::create(['name' => 'owner', 'description' => 'Pemilik toko']);

        User::factory()->create([
            'role_id' => $owner->id,
            'name' => 'Owner SembakoPOS',
            'username' => 'owner',
            'email' => 'owner@example.com',
            'password' => 'password',
        ]);

        $this->call(DemoSeeder::class);
    }
}
