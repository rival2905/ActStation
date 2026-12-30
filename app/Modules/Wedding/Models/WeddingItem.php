<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WeddingItem extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array'];

    protected $hidden = ['attachment'];
}
