<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Models;

use Illuminate\Database\Eloquent\Model;

class WeddingInquiry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['price' => 'integer'];
}
