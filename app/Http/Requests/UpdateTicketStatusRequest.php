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
            'status_tiket' => ['required', 'in:assigned,in_progress,pending_part,resolved,closed,rejected'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'keterangan_pending_part' => ['nullable', 'string', 'max:1000'],
            'alasan_penolakan' => ['nullable', 'string', 'max:1000'],
            'teknisi_id' => ['nullable', 'integer', 'exists:users,id'],
            'foto_akhir' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'foto_akhir_path' => ['nullable', 'string', 'max:255'],
        ];
    }
}
