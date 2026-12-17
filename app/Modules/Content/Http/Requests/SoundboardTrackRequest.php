<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SoundboardTrackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->is_active && $this->user()->hasAnyRole(['superadmin', 'admin']));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('track') !== null;

        return [
            'soundboard_category_id' => ['required', 'integer', Rule::exists('soundboard_categories', 'id')],
            'title' => ['required', 'string', 'max:150'],
            'hotkey' => ['nullable', 'string', 'max:10'],
            'audio_file' => [
                $isUpdate ? 'nullable' : 'required',
                'file',
                'mimes:mp3,wav,ogg,m4a,aac',
                'max:15360',
            ],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:3600'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
