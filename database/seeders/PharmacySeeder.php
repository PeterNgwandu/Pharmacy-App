<?php
namespace Database\Seeders;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;

class PharmacySeeder extends Seeder
{
    public function run(): void
    {
        $pharmacy = Pharmacy::firstOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'Main Pharmacy',
                'phone' => '0713123740',
                'email' => 'main@pharmacy.com',
                'address' => 'Dar - es-Salaam, Ubungo ,Tanzania',
                'is_active' => true,
            ]
        );

        // Assign all existing users to Main Pharmacy
        User::query()->each(function ($user) use ($pharmacy) {
            $pharmacy->users()->syncWithoutDetaching([
                $user->id => ['is_active' => true],
            ]);
        });

    }
}
