<?php

declare(strict_types=1);

namespace App\Modules\Continent\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateContinentAudienceRequest extends FormRequest
{
    protected $redirectRoute = 'admin.continent.index';

    public function authorize(): bool
    {
        return $this->user()?->can('setting.update') === true;
    }

    public function rules(): array
    {
        return [
            'account_ref' => ['required', 'string', Rule::in(array_keys(config('agent_office.continent_audience_accounts')))],
            'revision' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'mode' => ['required', 'string', 'in:off,manual,auto'],
            'target' => ['nullable', 'required_if:mode,auto', 'integer', 'min:1', 'max:9007199254740991'],
            'manual_unlocked' => ['required', 'boolean'],
        ];
    }
}
