<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\SampleProject;
use Illuminate\Database\Seeder;

/** Local data only: elsewhere the first account that registers becomes the administrator. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $admin = User::query()->firstOrCreate(
            ['email' => 'superadmin@kanban.test'],
            ['name' => 'Superadmin', 'password' => 'superadmin1234', 'locale' => 'es'],
        );
        $admin->syncRoles([User::ROLE_SUPERADMIN]);

        if ($admin->projects()->doesntExist()) {
            app()->setLocale('es');
            SampleProject::create($admin);
        }
    }
}
