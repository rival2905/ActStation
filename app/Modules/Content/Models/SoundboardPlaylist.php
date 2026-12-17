<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SoundboardPlaylist extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'sport_category_id',
        'name',
        'description',
        'accent_color',
        'total_play_seconds',
        'play_count',
        'last_played_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'sport_category_id' => 'integer',
            'total_play_seconds' => 'integer',
            'play_count' => 'integer',
            'last_played_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tracks(): BelongsToMany
    {
        return $this->belongsToMany(SoundboardTrack::class, 'soundboard_playlist_tracks')
            ->withPivot(['custom_label', 'custom_hotkey', 'sort_order'])
            ->withTimestamps()
            ->where('soundboard_tracks.is_active', true)
            ->orderByPivot('sort_order')
            ->orderByPivot('id');
    }
}
