<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    public const CODE_PATTERN = '[a-z0-9][a-z0-9\-]{1,14}[a-z0-9]';

    protected $fillable = ['user_id', 'code', 'destination'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
