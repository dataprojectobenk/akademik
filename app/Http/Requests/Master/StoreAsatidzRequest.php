<?php

namespace App\Http\Requests\Master;

use App\Support\PermissionCatalog;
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

        $rolesInput = $this->input('roles');
        $singleRole = $this->input('role');

        if (! $this->has('roles') && is_string($singleRole) && trim($singleRole) !== '') {
            $rolesInput = [trim($singleRole)];
            $this->merge(['roles' => $rolesInput]);
        }

        if (is_array($rolesInput)) {
            $normalizedRoles = array_values(array_unique(array_filter(array_map('strval', $rolesInput))));
            $this->merge(['roles' => $normalizedRoles]);

            if (! $this->filled('role') && $normalizedRoles !== []) {
                $primary = $this->filled('primary_role') && in_array((string) $this->input('primary_role'), $normalizedRoles, true)
                    ? (string) $this->input('primary_role')
                    : $normalizedRoles[0];
                $this->merge(['role' => $primary]);
            }
        }

        if (! $this->filled('jabatan') && $this->filled('role')) {
            $this->merge([
                'jabatan' => PermissionCatalog::roleToJabatanCode((string) $this->input('role')),
            ]);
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
        $actingIsSuperAdmin = (bool) $this->user()?->isSuperAdmin();

        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'niy' => ['nullable', 'string', 'max:30', Rule::unique('users', 'niy')->ignore($targetId)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'jabatan' => ['nullable', 'string', 'max:50'],
            'role' => [
                'nullable',
                'string',
                'max:50',
                Rule::exists('roles', 'kode'),
                function (string $attribute, mixed $value, Closure $fail) use ($actingIsSuperAdmin): void {
                    if ($value === 'super_admin' && ! $actingIsSuperAdmin) {
                        $fail('Hanya Super Admin yang berhak menetapkan peran Super Admin.');
                    }
                },
            ],
            'roles' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail) use ($actingIsSuperAdmin): void {
                    if (is_array($value) && in_array('super_admin', $value, true) && ! $actingIsSuperAdmin) {
                        $fail('Hanya Super Admin yang berhak menetapkan amanah Super Admin.');
                    }
                },
            ],
            'roles.*' => ['required', 'string', 'max:50', Rule::exists('roles', 'kode')],
            'primary_role' => ['nullable', 'string', 'max:50', Rule::exists('roles', 'kode')],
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
            'roles.required' => 'Pilih minimal satu amanah / jabatan akses untuk pengguna ini.',
            'roles.min' => 'Pilih minimal satu amanah / jabatan akses untuk pengguna ini.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'password.required_with' => 'Kata sandi wajib diisi jika akun diberi username untuk login.',
        ];
    }
}
