<?php

namespace App\Models;

use App\Enums\ProjectRole;
use App\Support\Members;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Invitation extends Model
{
    protected $table = 'project_invitations';

    /**
     * @var list<string>
     */
    protected $fillable = ['email', 'role'];

    protected function casts(): array
    {
        return ['role' => ProjectRole::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (Invitation $invitation) => $invitation->token ??= Str::random(48));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function scopeValid(Builder $query): void
    {
        $query->where('updated_at', '>=', now()->subDays(Members::TTL_DAYS));
    }

    public function url(): string
    {
        return route('invitations.show', $this->token);
    }
}
