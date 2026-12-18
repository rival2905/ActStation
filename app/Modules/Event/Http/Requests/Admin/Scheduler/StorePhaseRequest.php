<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests\Admin\Scheduler;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePhaseRequest extends FormRequest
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
            'event_category_id' => ['required', 'integer', Rule::exists('event_categories', 'id')->where('event_id', $this->route('event')->id)],
            'generate' => ['sometimes', 'boolean'],
            'name' => ['required', 'string', 'max:255'],
            'phase_type' => ['required', 'string', 'in:pool,knockout,placement'],
            'phase_order' => ['nullable', 'integer', 'min:0'],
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
            'advancement_rules' => ['nullable', 'array'],
        ];
    }
}
