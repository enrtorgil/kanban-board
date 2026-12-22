<?php

namespace App\Models;

use App\Enums\ProjectRole;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'description', 'color', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'archived_at' => 'datetime',
            'next_number' => 'integer',
        ];
    }

    /** @var array<int, ?ProjectRole> */
    private array $roles = [];

    protected static function booted(): void
    {
        static::creating(fn (Project $project) => $project->uuid ??= (string) Str::uuid());
        static::created(fn (Project $project) => $project->members()->attach($project->user_id, ['role' => ProjectRole::Owner->value]));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Everyone with access, the owner included. */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role', 'is_favorite');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class)->latest('id');
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(Status::class)->orderBy('position')->orderBy('id');
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class)->orderBy('name');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** Project shown on Home: the favorite if it is active, else the last one touched. */
    public static function home(User $user): ?self
    {
        return $user->projects()->active()->orderByDesc('project_user.is_favorite')->latest('projects.updated_at')->first();
    }

    public function roleFor(User $user): ?ProjectRole
    {
        if ($this->relationLoaded('pivot') && (int) $this->pivot->user_id === $user->id) {
            return ProjectRole::from($this->pivot->role);
        }

        if (! array_key_exists($user->id, $this->roles)) {
            $role = DB::table('project_user')->where('project_id', $this->id)->where('user_id', $user->id)->value('role');
            $this->roles[$user->id] = $role ? ProjectRole::from($role) : null;
        }

        return $this->roles[$user->id];
    }

    public function isFavoriteFor(User $user): bool
    {
        if ($this->relationLoaded('pivot') && (int) $this->pivot->user_id === $user->id) {
            return (bool) $this->pivot->is_favorite;
        }

        return DB::table('project_user')->where('project_id', $this->id)->where('user_id', $user->id)->where('is_favorite', true)->exists();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /** Reserves the next task number atomically so two quick adds never share one. */
    public function takeNumber(): int
    {
        return DB::transaction(function () {
            $number = (int) static::query()->whereKey($this->id)->lockForUpdate()->value('next_number');
            static::query()->whereKey($this->id)->update(['next_number' => $number + 1]);
            $this->next_number = $number + 1;

            return $number;
        });
    }

    /** First letters of the first and last words, for the project badge. */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY);
        $picked = count($words) > 1 ? [$words[0], end($words)] : [$words[0] ?? '?'];

        return implode('', array_map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)), $picked));
    }
}
