<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_USER = 'user';

    /**
     * Column defaults, so a user created in this request reads like one loaded from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'is_guest' => false,
        'locale' => null,
        'palette' => null,
        'nav_order' => null,
        'dismissed_alerts' => null,
        'photo' => null,
        'last_seen_at' => null,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'locale',
        'palette',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::deleted(function (User $user) {
            Storage::disk('local')->deleteDirectory('contacts/'.$user->id);
            Storage::disk('local')->deleteDirectory('users/'.$user->id);
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_guest' => 'boolean',
            'nav_order' => 'array',
            'dismissed_alerts' => 'array',
        ];
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? route('users.photo', ['user' => $this, 'v' => pathinfo($this->photo, PATHINFO_FILENAME)]) : null;
    }

    /** Projects the user owns or was invited to. */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withPivot('role', 'is_favorite');
    }

    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** Members of a common project see each other's name and picture. */
    public function sharesProjectWith(User $other): bool
    {
        return DB::table('project_user as mine')
            ->join('project_user as theirs', 'theirs.project_id', '=', 'mine.project_id')
            ->where('mine.user_id', $this->id)
            ->where('theirs.user_id', $other->id)
            ->exists();
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function isSuperadmin(): bool
    {
        return ! $this->is_guest && $this->hasRole(self::ROLE_SUPERADMIN);
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }
}
