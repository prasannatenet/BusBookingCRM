<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) config('admin.admin.name');
        $email = Str::lower((string) config('admin.admin.email'));
        $password = (string) config('admin.admin.password');

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || $password === '') {
            throw new InvalidArgumentException('Admin seeder configuration must include a name, valid email, and password.');
        }

        $role = Role::query()->where('slug', 'admin')->firstOrFail();
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role_id' => $role->id,
            ],
        );

        if ($user->role_id !== $role->id) {
            $user->role()->associate($role);
            $user->save();
        }

        if ($user->name === 'Super Admin') {
            $user->update(['name' => $name]);
        }
    }
}
