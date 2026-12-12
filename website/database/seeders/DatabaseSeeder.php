<?php

namespace Database\Seeders;

use App\Models\CleaningSetting;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo accounts. Password for all of them: "password" (change before real use!)
        $users = [
            ['name' => 'Admin',                  'username' => 'admin',   'role' => 'admin',    'standing_height' => 110, 'sitting_height' => 72],
            ['name' => 'Daniel Falat',           'username' => 'daniel',  'role' => 'employee', 'standing_height' => 108, 'sitting_height' => 72],
            ['name' => 'Filip Cunderlik',        'username' => 'filip',   'role' => 'employee', 'standing_height' => 112, 'sitting_height' => 75],
            ['name' => 'Dominik Bezo',           'username' => 'dominik', 'role' => 'employee', 'standing_height' => 105, 'sitting_height' => 70],
            ['name' => 'Pavel Seliavko',         'username' => 'pavel',   'role' => 'employee', 'standing_height' => 110, 'sitting_height' => 74],
            ['name' => 'Zoe Elea Schiwy',        'username' => 'zoe',     'role' => 'employee', 'standing_height' => 102, 'sitting_height' => 68],
            ['name' => 'David Nicolae Petrescu', 'username' => 'david',   'role' => 'employee', 'standing_height' => 114, 'sitting_height' => 76],
        ];
        foreach ($users as $user) {
            User::updateOrCreate(['username' => $user['username']], $user + ['password' => 'password']);
        }

        // 1 building, 3 floors, 4 rooms per floor, 16 units per room (192 desks)
        foreach (range(1, 3) as $floor) {
            foreach (range(1, 4) as $roomIndex) {
                $room = $floor * 100 + $roomIndex;
                foreach (range(1, 16) as $deskNumber) {
                    Desk::firstOrCreate(
                        ['building' => 1, 'floor' => $floor, 'room' => $room, 'desk_number' => $deskNumber],
                        ['height' => 72, 'mode' => 'Sitting'],
                    );
                }
            }
        }

        CleaningSetting::current();
    }
}