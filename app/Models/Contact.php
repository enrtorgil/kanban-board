<?php

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'phone', 'role', 'color', 'notes'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['photo' => null, 'member_id' => null];

    protected static function booted(): void
    {
        static::deleted(fn (Contact $contact) => $contact->photo && Storage::disk('local')->delete($contact->photo));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Set when the contact stands for a project member, so they can be assigned like anyone else. */
    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class);
    }

    /** The file name changes with every upload, so browsers can cache each version for good. */
    public function photoUrl(): ?string
    {
        return $this->photo ? route('contacts.photo', ['contact' => $this, 'v' => pathinfo($this->photo, PATHINFO_FILENAME)]) : null;
    }

    public function initials(): string
    {
        return self::initialsOf($this->name);
    }

    public static function initialsOf(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
    }
}
