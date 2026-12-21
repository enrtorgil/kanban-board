<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'color', 'description', 'position', 'is_done', 'wip_limit'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_done' => 'boolean',
            'wip_limit' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position')->orderBy('id');
    }
}
