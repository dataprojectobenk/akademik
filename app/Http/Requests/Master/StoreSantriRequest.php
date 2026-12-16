<?php

namespace App\Http\Requests\Master;

use App\Models\Kelas;
use App\Rules\UniqueSantriIdentifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSantriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('santri.manage');
    }

    protected function targetSantriId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $santriId = $this->targetSantriId();

        return [
            'nis' => ['required', 'string', 'max:30', new UniqueSantriIdentifier('nis', 'NIS', $santriId)],
            'nisn' => ['required', 'string', 'max:20', new UniqueSantriIdentifier('nisn', 'NISN', $santriId)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'agama' => ['nullable', 'string', 'max:30'],
            'pendidikan_sebelumnya' => ['nullable', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'status_santri' => ['required', Rule::in(['aktif', 'cuti', 'lulus', 'pindah', 'keluar'])],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'jenjang_aktif' => ['nullable', Rule::in(['wustha', 'ulya', 'pengabdian'])],
            'tingkat_kelas_aktif' => ['nullable', 'integer', 'min:7', 'max:13'],

            // Biodata Orang Tua / Wali
            'nama_ayah' => ['nullable', 'string', 'max:150'],
            'profesi_ayah' => ['nullable', 'string', 'max:100'],
            'alamat_ayah' => ['nullable', 'string', 'max:1000'],
            'nama_ibu' => ['nullable', 'string', 'max:150'],
            'profesi_ibu' => ['nullable', 'string', 'max:100'],
            'alamat_ibu' => ['nullable', 'string', 'max:1000'],
            'nama_wali' => ['nullable', 'string', 'max:150'],
            'profesi_wali' => ['nullable', 'string', 'max:100'],
            'alamat_wali' => ['nullable', 'string', 'max:1000'],
            'no_hp_orang_tua' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $kelasId = $this->input('kelas_id');
                $jenisKelamin = $this->input('jenis_kelamin');
                if (empty($kelasId) || ! in_array($jenisKelamin, ['L', 'P'], true)) {
                    return;
                }

                $kelas = Kelas::query()->find($kelasId, ['id', 'nama_kelas', 'jenis_kelamin']);
                if ($kelas && $kelas->jenis_kelamin && $kelas->jenis_kelamin !== $jenisKelamin) {
                    $label = $kelas->jenis_kelamin === 'P' ? 'Akhwat (Putri)' : 'Ikhwan (Putra)';
                    $validator->errors()->add('kelas_id', "Kelas {$kelas->nama_kelas} khusus santri {$label}.");
                }
            },
        ];
    }
}
