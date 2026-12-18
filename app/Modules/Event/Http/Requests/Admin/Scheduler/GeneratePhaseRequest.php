<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests\Admin\Scheduler;

use Illuminate\Foundation\Http\FormRequest;

class GeneratePhaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'team_ids' => ['nullable', 'array'],
            'team_ids.*' => ['integer', 'distinct'],
            'config' => ['nullable', 'array'],
            'config.pool_count' => ['sometimes', 'integer', 'between:1,64'],
            'config.round_robin_count' => ['sometimes', 'integer', 'between:1,2'],
            'config.bracket_size' => ['sometimes', 'integer', 'between:2,128'],
            'config.team_count' => ['sometimes', 'integer', 'between:2,128'],
            'config.third_place_match' => ['sometimes', 'boolean'],
            'config.cross_pool' => ['sometimes', 'boolean'],
            'config.seeding_method' => ['sometimes', 'string', 'max:50'],
            'config.point_win' => ['sometimes', 'integer', 'between:0,10'],
            'config.point_draw' => ['sometimes', 'integer', 'between:0,10'],
            'config.point_lose' => ['sometimes', 'integer', 'between:0,10'],
            'config.positions' => ['sometimes', 'array'],
            'config.positions.*' => ['integer', 'between:3,16'],
            'positions' => ['nullable', 'array'],
            'positions.*' => ['integer'],
            'knockout_phase_id' => ['nullable', 'integer'],
        ];
    }
}
