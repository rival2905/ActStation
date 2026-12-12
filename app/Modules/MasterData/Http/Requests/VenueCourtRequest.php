<?php

declare(strict_types=1);

namespace App\Modules\MasterData\Http\Requests;

use App\Contracts\VenueCatalog;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VenueCourtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_indoor' => $this->boolean('is_indoor', true),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    protected function failedValidation(Validator $validator): void
    {
        $court = $this->route('court');
        $this->errorBag = $court ? 'courtEdit'.$court->id : 'default';

        parent::failedValidation($validator);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $venue = $this->route('venue');
        $venueId = is_object($venue) ? $venue->id : $venue;

        $court = $this->route('court');
        $courtId = is_object($court) ? $court->id : $court;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('venue_courts', 'name')
                    ->where('venue_id', $venueId)
                    ->ignore($courtId),
            ],
            'surface' => ['nullable', 'string', 'max:50'],
            'condition' => ['nullable', 'string', Rule::in(array_keys(VenueCatalog::CONDITIONS))],
            'is_indoor' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
