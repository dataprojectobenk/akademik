<?php

namespace App\Http\Requests\Master;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAsatidzRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('asatidz.manage');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('niy')) {
            $niy = trim((string) $this->input('niy'));
            $this->merge(['niy' => $niy === '' ? null : strtoupper($niy)]);
        }
    }

    protected function targetUserId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $targetId = $this->targetUserId();
        $actingRole = $this->user()?->role;

        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'niy' => ['nullable', 'string', 'max:30', Rule::unique('users', 'niy')->ignore($targetId)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'jabatan' => ['required', 'string', 'max:50', Rule::exists('jabatans', 'kode')],
            'role' => [
                'required',
                'string',
                'max:50',
                Rule::exists('roles', 'kode'),
                function (string $attribute, mixed $value, Closure $fail) use ($actingRole): void {
                    if ($value === 'super_admin' && $actingRole !== 'super_admin') {
                        $fail('Hanya Super Admin yang berhak menetapkan peran Super Admin.');
                    }
                },
            ],
            'is_pengajar' => ['boolean'],
            'is_active' => ['boolean'],
            'username' => ['nullable', 'string', 'max:50', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users', 'username')->ignore($targetId)],
            'password' => array_filter([
                'nullable',
                $targetId === null ? 'required_with:username' : null,
                'string',
                'min:6',
                'max:100',
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'password.required_with' => 'Kata sandi wajib diisi jika akun diberi username untuk login.',
        ];
    }
}
