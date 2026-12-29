<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Demo accounts - all use the password "password". CHANGE OR DELETE THEM IN PRODUCTION. */
    public function run(): void
    {
        $accounts = [
            ['Admin User',        'admin@example.com',      Role::Admin],
            ['Prof. Meera Desai', 'organizer@example.com',  Role::Organizer],
            ['Rahul Mehta',       'organizer2@example.com', Role::Organizer],
            ['Aarav Shah',        'student@example.com',    Role::Student],
        ];

        $students = ['Diya Patel', 'Kabir Singh', 'Ishita Nair', 'Vihaan Rao', 'Anaya Gupta', 'Rohan Iyer',
            'Saanvi Joshi', 'Arjun Verma', 'Myra Kapoor', 'Reyansh Das', 'Tara Menon', 'Dev Malhotra',
            'Kiara Bose', 'Neil Fernandes', 'Zoya Khan'];
        foreach ($students as $i => $name) {
            $accounts[] = [$name, 'student' . ($i + 2) . '@example.com', Role::Student];
        }

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->name = $name;
            $user->password = 'password'; // hashed by the model cast
            $user->role = $role;          // role is not mass-assignable, so set explicitly
            $user->email_verified_at = now();
            $user->save();
        }
    }
}
