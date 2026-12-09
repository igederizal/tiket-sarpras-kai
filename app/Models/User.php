<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nipp',
    'nama_lengkap',
    'email',
    'no_hp',
    'telegram_chat_id',
    'password',
    'role',
    'spesialisasi_tka',
    'unit_kerja_id',
    'is_active',
    'must_change_password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function hasAllUnitsAccess(): bool
    {
        return in_array($this->role, ['admin', 'management'], true);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function ticketsDilaporkan(): HasMany
    {
        return $this->hasMany(Ticket::class, 'pelapor_id');
    }

    public function ticketsDiverifikasi(): HasMany
    {
        return $this->hasMany(Ticket::class, 'admin_verifikator_id');
    }

    public function ticketsDitugaskan(): HasMany
    {
        return $this->hasMany(Ticket::class, 'teknisi_id');
    }

    public function ticketLogs(): HasMany
    {
        return $this->hasMany(TicketLog::class);
    }

    public function handoverDari(): HasMany
    {
        return $this->hasMany(TicketHandover::class, 'dari_teknisi_id');
    }

    public function handoverKe(): HasMany
    {
        return $this->hasMany(TicketHandover::class, 'ke_teknisi_id');
    }

    public function inspeksiRutin(): HasMany
    {
        return $this->hasMany(InspeksiRutin::class, 'tka_id');
    }
}
