<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_favorite' => false];

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'key', 'description', 'color', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'archived_at' => 'datetime',
            'is_favorite' => 'boolean',
            'next_number' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
        return $user->projects()->active()->orderByDesc('is_favorite')->latest('updated_at')->first();
    }

    /** Reserves the next task number atomically so two quick adds never share a key. */
    public function takeNumber(): int
    {
        return DB::transaction(function () {
            $number = (int) static::query()->whereKey($this->id)->lockForUpdate()->value('next_number');
            static::query()->whereKey($this->id)->update(['next_number' => $number + 1]);
            $this->next_number = $number + 1;

            return $number;
        });
    }

    public static function suggestKey(string $name): string
    {
        $words = preg_split('/[^\pL\pN]+/u', Str::upper(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY);

        $key = count($words) > 1
            ? implode('', array_map(fn (string $word) => $word[0], array_slice($words, 0, 4)))
            : substr($words[0] ?? 'PRJ', 0, 4);

        $key = preg_replace('/[^A-Z0-9]/', '', $key);

        return strlen($key) >= 2 && ctype_alpha($key[0]) ? $key : 'PRJ';
    }

    /** A key not yet used by this user, adding a numeric suffix if needed. */
    public static function uniqueKeyFor(User $user, string $wanted, ?int $ignoreId = null): string
    {
        $base = substr(preg_replace('/[^A-Z0-9]/', '', Str::upper($wanted)), 0, 8);
        if (! preg_match('/^[A-Z][A-Z0-9]+$/', $base)) {
            $base = 'PRJ';
        }
        $taken = $user->projects()
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->pluck('key')
            ->all();

        $key = $base;
        for ($i = 2; in_array($key, $taken, true); $i++) {
            $key = substr($base, 0, 10 - strlen((string) $i)).$i;
        }

        return $key;
    }
}
