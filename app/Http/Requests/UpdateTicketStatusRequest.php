<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status_tiket' => ['required', 'in:on_progress,pending,closed'],
            'catatan' => ['required_if:status_tiket,closed', 'nullable', 'string', 'max:2000'],
            'keterangan_pending' => ['required_if:status_tiket,pending', 'nullable', 'string', 'max:1000'],
            'foto_akhir' => ['required_if:status_tiket,closed', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'foto_akhir_path' => ['nullable', 'string', 'max:255'],
        ];
    }
}
