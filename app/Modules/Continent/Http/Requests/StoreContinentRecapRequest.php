<?php

declare(strict_types=1);

namespace App\Modules\Continent\Http\Requests;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

final class StoreContinentRecapRequest extends FormRequest
{
    public function authorize(): bool
    {
        // AgentOfficeGateway verifies signature, principal and ability before dispatch.
        return true;
    }

    public function rules(): array
    {
        $integer = ['required', 'integer:strict', 'min:0'];

        return [
            'observed_at' => ['required', 'string', 'regex:/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z\z/'],
            'total' => $integer,
            'by_platform' => ['required', 'array:instagram,tiktok,youtube,other'],
            'by_platform.instagram' => $integer,
            'by_platform.tiktok' => $integer,
            'by_platform.youtube' => $integer,
            'by_platform.other' => $integer,
            'usernames' => ['sometimes', 'array', 'list', 'max:1000'],
            'usernames.*' => ['required', 'array:platform,username,building_name,admission_comment'],
            'usernames.*.platform' => ['required', 'string', 'in:instagram,tiktok,youtube,other'],
            'usernames.*.username' => ['required', 'string', 'regex:/\A[A-Za-z0-9._-]{1,60}\z/'],
            'usernames.*.building_name' => ['nullable', 'string', 'regex:/\A[^\p{Cc}]{1,255}\z/u'],
            'usernames.*.admission_comment' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), ['observed_at', 'total', 'by_platform', 'usernames']) !== []) {
                $validator->errors()->add('payload', 'Only citizen recap fields are accepted.');
            }
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $literal = $this->input('observed_at');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $literal, new DateTimeZone('UTC'));
            $now = Carbon::now('UTC')->getTimestamp();
            if ($date === false || $date->format('Y-m-d\TH:i:s\Z') !== $literal || $date->getTimestamp() > $now + 60 || $date->getTimestamp() < $now - 86400) {
                $validator->errors()->add('observed_at', 'Snapshot must be valid UTC, at most 24 hours old and at most one minute ahead.');
            }
            // Subtraction avoids overflowing PHP integers while checking the exact sum.
            $remaining = $this->input('total');
            foreach ($this->input('by_platform') as $count) {
                if ($count > $remaining) {
                    $remaining = -1;
                    break;
                }
                $remaining -= $count;
            }
            if ($remaining !== 0) {
                $validator->errors()->add('total', 'Total must equal the platform sum.');
            }

            if ($this->has('usernames')) {
                $usernames = $this->input('usernames');
                $rawList = json_decode($this->getContent(), false, 8)->usernames ?? null;
                if (! is_array($rawList) || count($usernames) > $this->input('total')) {
                    $validator->errors()->add('usernames', 'Private usernames must be a JSON list and must not exceed the citizen total.');

                    return;
                }
                $seen = [];
                foreach ($usernames as $row) {
                    $id = $row['platform'].':'.strtolower($row['username']);
                    if (isset($seen[$id])) {
                        $validator->errors()->add('usernames', 'Duplicate platform username.');

                        return;
                    }
                    $seen[$id] = true;
                }
            }
        });
    }
}
