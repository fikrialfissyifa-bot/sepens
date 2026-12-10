
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sepens.local'],
            [
                'real_name' => 'Administrator SEpens',
                'username' => 'admin',
                'password' => Hash::make('GantiPasswordAdmin123!'),
                'status' => 'approved',
                'is_admin' => true,
            ]
        );
    }
}
