<?php

declare(strict_types=1);

namespace App\Modules\Continent\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpdateContinentDirectoryRequest extends FormRequest
{
    protected $redirectRoute = 'admin.continent.index';

    private array $entries = [];

    public function authorize(): bool
    {
        return $this->user()?->can('setting.update') === true;
    }

    public function rules(): array
    {
        return [
            'revision' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'published' => ['required', 'boolean'],
            'handles' => ['nullable', 'string', 'max:16000'],
            'confirm_publication' => ['accepted_if:published,1,true'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $this->entries = [];
            $handles = $this->input('handles') ?? '';
            if (strlen($handles) > 16000) {
                $validator->errors()->add('handles', 'Daftar username terlalu panjang.');

                return;
            }

            foreach (preg_split('/\r\n|\n|\r/', $handles) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                if (! preg_match('/\A(instagram|tiktok|youtube):[ \t]*@?([A-Za-z0-9._-]{1,60})\z/', trim($line), $match) || count($this->entries) >= 200) {
                    $validator->errors()->add('handles', 'Gunakan format platform:@username, maksimal 200 baris.');

                    return;
                }
                [, $platform, $username] = $match;
                $key = $platform.':'.strtolower($username);
                if (isset($this->entries[$key])) {
                    $validator->errors()->add('handles', 'Username pada platform yang sama tidak boleh berulang.');

                    return;
                }
                $this->entries[$key] = compact('platform', 'username');
            }
            if ($this->boolean('published') && $this->entries === []) {
                $validator->errors()->add('handles', 'Isi minimal satu username sebelum menerbitkan daftar.');
            }
        });
    }

    public function entries(): array
    {
        return array_values($this->entries);
    }
}
