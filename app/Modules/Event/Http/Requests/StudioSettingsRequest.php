<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests;

use App\Modules\Event\Services\PhotoboothStudio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StudioSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user()?->is_active) {
            return false;
        }

        app(PhotoboothStudio::class)->owned($this->user(), (int) $this->route('event'));

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $catalog = Rule::in(array_keys(PhotoboothStudio::catalog()));
        $art = ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=2560,max_height=2560'];

        return [
            'template' => ['required', 'string', $catalog],
            'templates' => ['sometimes', 'array', 'list', 'max:100'],
            'templates.*' => ['string', 'distinct', $catalog],
            'color' => ['nullable', 'string', 'regex:/^#[a-fA-F0-9]{6}$/D'],
            'caption' => ['nullable', 'string', 'max:50'],
            'hashtag' => ['nullable', 'string', 'max:60', 'regex:/^#[\pL\pN_]+$/uD'],
            'start' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'end' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($this->filled('start'), 'after:start')],
            'placement' => ['required', Rule::in(['top-left', 'top-right', 'bottom-left', 'bottom-right'])],
            'logo' => $art,
            'sponsor' => $art,
            'background' => $art,
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_sponsor' => ['sometimes', 'boolean'],
            'remove_background' => ['sometimes', 'boolean'],
            'count_views' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $templates = $this->input('templates');
                if (is_array($templates) && $templates !== [] && ! in_array($this->input('template'), $templates, true)) {
                    $validator->errors()->add('templates', 'Sertakan bingkai pembuka di koleksi eksklusif.');
                }
            },
        ];
    }
}
