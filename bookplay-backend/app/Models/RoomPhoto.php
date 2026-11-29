<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class RoomPhoto extends Model
{
    protected $fillable = ['room_id', 'path', 'disk', 'alt_text', 'sort_order', 'is_cover'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        // Never leave orphaned files behind when a photo row is removed.
        static::deleting(function (RoomPhoto $photo): void {
            Storage::disk($photo->disk)->delete($photo->path);
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** Absolute URL for API clients (Android). */
    public function url(): string
    {
        return url(Storage::disk($this->disk)->url($this->path));
    }

    /** Root-relative URL so the admin works on any host/port, not only APP_URL. */
    public function relativeUrl(): string
    {
        return '/storage/'.ltrim($this->path, '/');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            // Path relatif: aplikasi menyelesaikannya terhadap base URL API yang
            // sedang dipakai, jadi foto tetap tampil walau APP_URL berbeda.
            'url' => $this->relativeUrl(),
            'absolute_url' => $this->url(),
            'alt_text' => $this->alt_text,
            'is_cover' => (bool) $this->is_cover,
            'sort_order' => $this->sort_order,
        ];
    }
}
