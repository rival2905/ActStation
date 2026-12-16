<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests\Admin\Scheduler;

use Illuminate\Foundation\Http\FormRequest;

class SaveScheduleSettingsRequest extends FormRequest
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
            'start_time' => ['required', 'date_format:H:i,H:i:s'],
            'end_time_daily' => ['required', 'date_format:H:i,H:i:s', 'after:start_time'],
            'break_between_games' => ['required', 'integer', 'between:0,1440'],
            'venue_court_ids' => ['sometimes', 'array', 'max:500'],
            'venue_court_ids.*' => ['required', 'integer', 'distinct'],
            'durations' => ['nullable', 'array'],
            'durations.*' => ['integer', 'between:0,1440'],
        ];
    }
}
