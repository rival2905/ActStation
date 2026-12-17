<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoundboardTrack extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'soundboard_category_id',
        'title',
        'hotkey',
        'audio_path',
        'duration_seconds',
        'file_size_bytes',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'soundboard_category_id' => 'integer',
            'duration_seconds' => 'integer',
            'file_size_bytes' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SoundboardCategory::class, 'soundboard_category_id');
    }

    public function formattedDuration(): string
    {
        if (! $this->duration_seconds) {
            return '—';
        }

        $minutes = intdiv($this->duration_seconds, 60);
        $seconds = $this->duration_seconds % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }
}
