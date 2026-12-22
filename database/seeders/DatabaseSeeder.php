<?php

namespace Database\Seeders;

use App\Enums\ProjectRole;
use App\Models\User;
use App\Support\Demo;
use App\Support\Members;
use App\Support\SampleProject;
use Illuminate\Database\Seeder;

/** Local data only: the demo takes guests and elsewhere the first account that registers becomes the administrator. */
class DatabaseSeeder extends Seeder
{
    public const ACCOUNTS = [
        User::ROLE_SUPERADMIN => ['name' => 'Superadmin', 'email' => 'superadmin@kanban.test', 'password' => 'superadmin1234'],
        User::ROLE_USER => ['name' => 'User', 'email' => 'user@kanban.test', 'password' => 'user1234'],
    ];

    public function run(): void
    {
        if (! app()->environment('local') || Demo::enabled()) {
            return;
        }

        app()->setLocale('es');

        foreach (self::ACCOUNTS as $role => $account) {
            $user = User::query()->firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => $account['password'], 'locale' => 'es'],
            );
            $user->syncRoles([$role]);

            if ($user->projects()->doesntExist()) {
                SampleProject::createAll($user);
            }
        }

        $admin = User::query()->where('email', self::ACCOUNTS[User::ROLE_SUPERADMIN]['email'])->first();
        $user = User::query()->where('email', self::ACCOUNTS[User::ROLE_USER]['email'])->first();
        $shared = $admin->ownedProjects()->orderBy('id')->skip(1)->first();

        if ($shared && $shared->roleFor($user) === null) {
            Members::join($shared, $user, ProjectRole::Editor);
        }
    }
}
