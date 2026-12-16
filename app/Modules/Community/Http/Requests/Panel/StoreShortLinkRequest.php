<?php

declare(strict_types=1);

namespace App\Modules\Community\Http\Requests\Panel;

use App\Modules\Community\Models\ShortLink;
use App\Modules\Community\Services\CommunityLinkPageService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    public function rules(): array
    {
        return [
            'destination' => ['bail', 'required', 'string', 'max:2048', function (string $attribute, string $value, Closure $fail): void {
                if (! CommunityLinkPageService::safeUrl($value)) {
                    $fail('Masukkan URL HTTP atau HTTPS yang valid, tanpa username atau password di URL.');
                }
            }],
            'alias' => ['bail', 'nullable', 'string', 'regex:/\A'.ShortLink::CODE_PATTERN.'\z/', Rule::unique(ShortLink::class, 'code')],
        ];
    }

    public function messages(): array
    {
        return [
            'alias.string' => 'Alias harus berupa teks.',
            'alias.regex' => 'Gunakan 3–16 huruf kecil, angka, atau tanda hubung. Awali dan akhiri dengan huruf atau angka.',
            'alias.unique' => 'Alias ini sudah dipakai. Pilih alias lain.',
        ];
    }

    public function attributes(): array
    {
        return ['destination' => 'URL tujuan'];
    }
}
