<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first Super Admin on an installation without demo data:
 *
 *   php artisan lumiere:admin
 */
class CreateAdmin extends Command
{
    protected $signature = 'lumiere:admin {--name=} {--email=} {--password=}';

    protected $description = 'Create a Super Admin account for the admin dashboard';

    public function handle(): int
    {
        $role = Role::where('slug', 'super-admin')->first();

        if (! $role) {
            $this->error('Roles are missing. Run "php artisan db:seed --class=ProductionSeeder" first.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->option('name') ?: $this->ask('Name'),
            'email' => strtolower((string) ($this->option('email') ?: $this->ask('E-mail'))),
            'password' => $this->option('password') ?: $this->secret('Password (min. 8 characters, letters and numbers)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($data);
        $user->forceFill(['email_verified_at' => now(), 'is_active' => true])->save();
        $user->roles()->sync([$role->id]);

        $this->info("Super Admin {$user->email} created. Sign in at ".url('/admin/login'));

        return self::SUCCESS;
    }
}
