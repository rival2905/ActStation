<?php

declare(strict_types=1);

namespace App\Modules\Continent\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ContinentRecapResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total' => $this->resource['total'],
            'observed_at' => $this->resource['observed_at'],
            'status' => $this->resource['status'],
            'by_platform' => $this->resource['by_platform'],
        ];
    }
}
