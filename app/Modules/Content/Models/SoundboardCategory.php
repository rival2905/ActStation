<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoundboardCategory extends Model
{
    public const ACCENT_COLORS = [
        'primary' => 'Biru (Primary)',
        'success' => 'Hijau (Success)',
        'warning' => 'Kuning/Oranye (Warning)',
        'danger' => 'Merah (Danger)',
        'info' => 'Biru Muda (Info)',
        'dark' => 'Gelap (Dark)',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sport_category_id',
        'name',
        'slug',
        'description',
        'accent_color',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sport_category_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(SoundboardTrack::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeTracks(): HasMany
    {
        return $this->hasMany(SoundboardTrack::class)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
