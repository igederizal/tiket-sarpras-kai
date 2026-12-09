<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['tka', 'kupt'], true);
    }

    public function rules(): array
    {
        return [
            'judul_keluhan' => ['required', 'string', 'max:200'],
            'deskripsi_temuan' => ['required', 'string', 'max:3000'],
            'lokasi_temuan' => ['required', 'string', 'max:200'],
            'dampak_operasi' => ['required', 'in:normal,pembatasan_kecepatan,siap_operasi_terbatas,tidak_laik_operasi'],
            'komponen' => ['required', 'string', Rule::in(Ticket::KOMPONEN_OPTIONS)],
            'komponen_lainnya' => ['nullable', 'string', 'max:100', 'required_if:komponen,Lainnya'],
            'aset_id' => ['nullable', 'string', 'max:50'],
            'kereta_api_id' => ['nullable', 'integer', 'exists:kereta_api,id'],
            'nomor_sarana' => ['nullable', 'string', 'max:100'],
            'sarana_manual' => ['nullable', 'boolean'],
            'foto_awal' => ['required_without:foto_awal_path', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'foto_awal_path' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! str_starts_with($value, 'tickets/awal/') || str_contains($value, '..') || ! Storage::disk('public')->exists($value)) {
                    $fail('Foto awal tidak valid.');
                }
            }],
            'konfirmasi_duplikat' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'komponen.required' => 'Komponen wajib dipilih.',
            'komponen.in' => 'Komponen yang dipilih tidak valid.',
            'komponen_lainnya.required_if' => 'Nama komponen wajib diisi bila memilih Lainnya.',
            'foto_awal.max' => 'Ukuran foto maksimal 8 MB.',
            'foto_awal.required_without' => 'Foto awal kerusakan wajib diunggah.',
        ];
    }
}
