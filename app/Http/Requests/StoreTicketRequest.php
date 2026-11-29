<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'tka';
    }

    public function rules(): array
    {
        return [
            'judul_keluhan' => ['required', 'string', 'max:200'],
            'deskripsi_temuan' => ['required', 'string', 'max:3000'],
            'lokasi_temuan' => ['required', 'string', 'max:200'],
            'dampak_operasi' => ['required', 'in:normal,pembatasan_kecepatan,siap_operasi_terbatas,tidak_laik_operasi'],
            'aset_id' => ['nullable', 'string', 'max:50'],
            'kereta_api_id' => ['nullable', 'integer', 'exists:kereta_api,id'],
            'nomor_sarana' => ['nullable', 'string', 'max:100'],
            'sarana_manual' => ['nullable', 'boolean'],
            'foto_awal' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'foto_awal_path' => ['nullable', 'string', 'max:255'],
            'konfirmasi_duplikat' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto_awal.max' => 'Ukuran foto maksimal 8 MB.',
        ];
    }
}
