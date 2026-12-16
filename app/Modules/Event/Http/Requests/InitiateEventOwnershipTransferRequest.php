<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Requests;

use App\Modules\Event\Models\Event;
use App\Modules\Event\Services\EventCommitteeAccess;
use Illuminate\Foundation\Http\FormRequest;

class InitiateEventOwnershipTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event && app(EventCommitteeAccess::class)->owner($event, $this->user());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target_email' => ['required', 'string', 'email', 'max:255'],
            'current_password' => ['required', 'string', 'current_password'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_email.required' => 'Email penerima wajib diisi.',
            'target_email.email' => 'Format email penerima tidak valid.',
            'current_password.required' => 'Kata sandi akun Anda wajib diisi untuk konfirmasi.',
            'current_password.current_password' => 'Kata sandi akun Anda tidak sesuai.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
