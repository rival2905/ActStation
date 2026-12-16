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
            'config.bracket_size' => ['sometimes', 'integer', 'in:2,4,8,16,32,64,128'],
            'advancement_rules' => ['nullable', 'array'],
        ];
    }
}
