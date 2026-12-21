<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Demo;
use App\Support\SampleProject;
use Illuminate\Database\Seeder;

/** Local and demo data only: elsewhere the first account that registers becomes the administrator. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') && ! Demo::enabled()) {
            return;
        }

        app()->setLocale('es');

        foreach (Demo::ACCOUNTS as $role => $account) {
            $user = User::query()->firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => $account['password'], 'locale' => 'es'],
            );
            $user->syncRoles([$role]);

            if ($user->projects()->doesntExist()) {
                SampleProject::createAll($user)->first()->forceFill(['is_favorite' => true])->save();
            }
        }
    }
}
