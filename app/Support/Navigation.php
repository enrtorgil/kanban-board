<?php

namespace App\Support;

use App\Models\User;

/** Sidebar menu: the saved order only moves items inside their section, the role decides what shows. */
class Navigation
{
    public const SECTIONS = [
        'general' => ['dashboard'],
        'workspace' => ['projects', 'summary', 'contacts'],
        'settings' => ['settings', 'users'],
    ];

    /** Sections shown without a heading. */
    public const UNTITLED = ['general'];

    /** @var array<string, array<string, mixed>> */
    public const ITEMS = [
        'dashboard' => [
            'route' => 'dashboard',
            'match' => 'dashboard',
            'icon' => 'M3.75 5.25a1.5 1.5 0 0 1 1.5-1.5h13.5a1.5 1.5 0 0 1 1.5 1.5v13.5a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5V5.25ZM8.25 7.5v7.5M12 7.5v4.5M15.75 7.5v9',
        ],
        'summary' => [
            'route' => 'summary',
            'match' => 'summary',
            'icon' => 'M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z',
        ],
        'projects' => [
            'route' => 'projects.index',
            'match' => 'projects.*',
            'icon' => 'M6 6.878V6a2.25 2.25 0 0 1 2.25-2.25h7.5A2.25 2.25 0 0 1 18 6v.878m-12 0c.235-.083.487-.128.75-.128h10.5c.263 0 .515.045.75.128m-12 0A2.25 2.25 0 0 0 4.5 9v.878m13.5-3A2.25 2.25 0 0 1 19.5 9v.878m0 0a2.246 2.246 0 0 0-.75-.128H5.25c-.263 0-.515.045-.75.128m15 0A2.25 2.25 0 0 1 21 12v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6c0-.98.626-1.813 1.5-2.122',
        ],
        'contacts' => [
            'route' => 'contacts.index',
            'match' => 'contacts.*',
            'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        ],
        'settings' => [
            'route' => 'settings.edit',
            'match' => 'settings.*',
            'icon' => 'M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 0 1 1.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 0 1-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527a1.125 1.125 0 0 1-1.45-.12l-.773-.774a1.125 1.125 0 0 1-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 0 1 .12-1.45l.773-.773a1.125 1.125 0 0 1 1.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        ],
        'users' => [
            'route' => 'admin.users.index',
            'match' => 'admin.users.*',
            'superadmin' => true,
            'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        ],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public static function forUser(User $user): array
    {
        $saved = $user->nav_order ?? [];
        $sections = [];

        foreach (array_keys(self::SECTIONS) as $section) {
            $keys = self::order($section, is_array($saved[$section] ?? null) ? $saved[$section] : [], $user);

            if ($keys === []) {
                continue;
            }

            $sections[] = [
                'key' => $section,
                'label' => in_array($section, self::UNTITLED, true) ? '' : __('app.nav.section_'.$section),
                'items' => array_map(fn (string $key) => self::ITEMS[$key] + [
                    'key' => $key,
                    'label' => __('app.nav.'.$key),
                ], $keys),
            ];
        }

        return $sections;
    }

    /**
     * Visible keys in the saved order: unknown ones are dropped and new ones go last.
     *
     * @param  list<mixed>  $wanted
     * @return list<string>
     */
    public static function order(string $section, array $wanted, User $user): array
    {
        $allowed = self::allowed($section, $user);

        $chosen = [];
        foreach ($wanted as $key) {
            if (is_string($key) && in_array($key, $allowed, true) && ! in_array($key, $chosen, true)) {
                $chosen[] = $key;
            }
        }

        return array_merge($chosen, array_values(array_diff($allowed, $chosen)));
    }

    /**
     * @return list<string>
     */
    public static function allowed(string $section, User $user): array
    {
        return array_values(array_filter(
            self::SECTIONS[$section] ?? [],
            fn (string $key) => ! (self::ITEMS[$key]['superadmin'] ?? false) || $user->isSuperadmin(),
        ));
    }
}
