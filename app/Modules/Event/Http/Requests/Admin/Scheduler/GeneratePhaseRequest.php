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
            'config.bracket_size' => ['sometimes', 'integer', 'in:2,4,8,16,32,64,128'],
            'positions' => ['nullable', 'array'],
            'positions.*' => ['integer'],
            'knockout_phase_id' => ['nullable', 'integer'],
        ];
    }
}
