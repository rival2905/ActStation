<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Models;

use Illuminate\Database\Eloquent\Model;

class WeddingTemplate extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'is_default' => 'boolean', 'active' => 'boolean'];
}
