<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Wedding extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array', 'published' => 'boolean', 'archived_at' => 'datetime'];
}
