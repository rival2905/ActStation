<?php

declare(strict_types=1);

namespace App\Modules\Continent\Http\Requests;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

final class StoreContinentAudienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ref = $this->input('account_ref');
        $grants = $this->user()?->continent_audience_accounts;

        return is_string($ref) && is_array($grants) && in_array($ref, $grants, true);
    }

    public function rules(): array
    {
        return [
            'account_ref' => ['required', 'string', 'regex:/\A[a-z0-9_-]{1,64}\z/'],
            'platform' => ['required', 'string', 'in:youtube,instagram,tiktok'],
            'metric' => ['required', 'string', 'in:subscribers,followers'],
            'count' => ['required', 'integer:strict', 'min:0', 'max:9007199254740991'],
            'observed_at' => ['required', 'string', 'regex:/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z\z/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), array_keys($this->rules())) !== []) {
                $validator->errors()->add('payload', 'Only aggregate audience fields are accepted.');
            }
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $accounts = config('agent_office.continent_audience_accounts');
            $platform = $this->input('platform');
            if (($accounts[$this->input('account_ref')] ?? null) !== $platform || $this->input('metric') !== ($platform === 'youtube' ? 'subscribers' : 'followers')) {
                $validator->errors()->add('metric', 'Account, platform and metric must match.');
            }
            $literal = $this->input('observed_at');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $literal, new DateTimeZone('UTC'));
            $now = Carbon::now('UTC')->getTimestamp();
            if ($date === false || $date->format('Y-m-d\TH:i:s\Z') !== $literal || $date->getTimestamp() > $now + 60 || $date->getTimestamp() < $now - 86400) {
                $validator->errors()->add('observed_at', 'Snapshot time is not valid or fresh.');
            }
        });
    }
}
