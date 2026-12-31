<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Pendaftaran;
use App\Support\Pengaturan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnggahDokumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pendaftaran = $this->route('pendaftaran');

        return $pendaftaran instanceof Pendaftaran
            && $this->user()?->isPeserta()
            && $this->user()->can('update', $pendaftaran);
    }

    public function rules(): array
    {
        $maksKb = Pengaturan::int('berkas_maks_mb', 2) * 1024;
        $kelompokId = $this->route('pendaftaran')->kelompok_magang_id;

        return [
            'jenis_dokumen_id' => ['required', 'exists:jenis_dokumen,id'],
            'kelompok_anggota_id' => [
                'bail',
                'nullable',
                'integer',
                Rule::prohibitedIf($kelompokId === null),
                Rule::exists('kelompok_anggota', 'id')->where('kelompok_magang_id', $kelompokId),
            ],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                "max:{$maksKb}",
            ],
        ];
    }

    public function messages(): array
    {
        $maksMb = Pengaturan::int('berkas_maks_mb', 2);

        return [
            'jenis_dokumen_id.required' => 'Jenis dokumen persyaratan wajib dipilih.',
            'jenis_dokumen_id.exists' => 'Jenis dokumen tidak valid.',
            'file.required' => 'Berkas dokumen wajib diunggah.',
            'file.mimes' => 'Format berkas hanya boleh berupa PDF, JPG, JPEG, atau PNG.',
            'file.max' => "Ukuran berkas melebihi batas maksimal {$maksMb} MB.",
        ];
    }
}
