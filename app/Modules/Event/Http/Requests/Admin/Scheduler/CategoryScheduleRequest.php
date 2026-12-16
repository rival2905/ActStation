<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests\Admin\Scheduler;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryScheduleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => [$this->isMethod('GET') ? 'sometimes' : 'required', 'integer',
                Rule::exists('event_categories', 'id')->where('event_id', $this->route('event')->id)],
            'min_team_rest' => ['sometimes', 'integer', 'between:0,1440'],
        ];
    }
}
