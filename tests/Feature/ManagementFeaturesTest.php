<?php

namespace Tests\Feature;

use App\Jobs\SendTicketNotification;
use App\Mail\TicketNotification;
use App\Models\AsetSarpras;
use App\Models\EmailNotification;
use App\Models\KategoriSarpras;
use App\Models\Ticket;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class ManagementFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function unit(string $kode = 'PUSAT', string $tipe = 'pusat'): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => $kode,
            'nama_unit' => 'Unit '.$kode,
            'wilayah_daop' => 'Daop 1 Jakarta',
            'tipe_unit' => $tipe,
        ]);
    }

    private function user(string $nipp, string $role, UnitKerja $unit, string $password = 'rahasia123'): User
    {
        return User::query()->create([
            'nipp' => $nipp,
            'nama_lengkap' => 'Petugas '.$nipp,
            'email' => $nipp.'@kai.test',
            'no_hp' => '0812000000',
            'password' => Hash::make($password),
            'role' => $role,
            'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
            'unit_kerja_id' => $unit->id,
            'is_active' => true,
        ]);
    }

    private function asset(UnitKerja $unit, string $kode = 'CC206-13-01'): AsetSarpras
    {
        $kategori = KategoriSarpras::query()->firstOrCreate(
            ['kode_kategori' => 'LOK'],
            ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif diesel.']
        );

        return AsetSarpras::query()->create([
            'kode_sarpras' => $kode,
            'nama_aset' => 'Lokomotif '.$kode,
            'kategori_id' => $kategori->id,
            'unit_induk_id' => $unit->id,
            'kode_rangkaian' => 'CC206-13',
            'status_kondisi' => 'bagus',
            'qr_token' => (string) Str::uuid(),
        ]);
    }

    public function test_manajemen_sees_executive_dashboard_with_analytics(): void
    {
        $pusat = $this->unit();
        $manajemen = $this->user('30001', 'management', $pusat);
        $tka = $this->user('20001', 'tka', $pusat);
        $asset = $this->asset($pusat);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Rem blong',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Rem tidak pakem.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'critical',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'tidak_laik_operasi',
        ])->assertRedirect();

        $this->actingAs($manajemen)->get('/')
            ->assertOk()
            ->assertSee('Dashboard Eksekutif')
            ->assertSee('Kesiapan Operasi')
            ->assertSee('MTTR')
            ->assertSee('Top 10 aset paling sering bermasalah');
    }

    public function test_admin_exports_excel_multisheet(): void
    {
        $pusat = $this->unit();
        $admin = $this->user('10001', 'admin', $pusat);
        $tka = $this->user('20001', 'tka', $pusat);
        $asset = $this->asset($pusat);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Temuan untuk ekspor',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Deskripsi.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'medium',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'normal',
        ]);

        $response = $this->actingAs($this->user('30001', 'management', $pusat))->get('/laporan/excel');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        $file = $response->baseResponse->getFile()->getPathname();
        $this->assertGreaterThan(1000, filesize($file));
        $this->assertSame('PK', substr(file_get_contents($file), 0, 2));
    }

    public function test_admin_exports_pdf_report(): void
    {
        $pusat = $this->unit();
        $admin = $this->user('10001', 'admin', $pusat);
        $manajemen = $this->user('30001', 'management', $pusat);
        $tka = $this->user('20001', 'tka', $pusat);
        $asset = $this->asset($pusat);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Temuan critical',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Deskripsi.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'critical',
            'komponen' => 'Pengereman',
            'dampak_operasi' => 'tidak_laik_operasi',
        ]);

        $response = $this->actingAs($manajemen)->get('/laporan/pdf');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));

        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertGreaterThan(5000, strlen($content));
        $this->assertNotNull($manajemen->nipp);
    }

    public function test_report_page_shows_ticket_counts_per_komponen(): void
    {
        $pusat = $this->unit();
        $management = $this->user('30001', 'management', $pusat);
        $tka = $this->user('20001', 'tka', $pusat);
        $asset = $this->asset($pusat);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'AC tidak dingin',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Suhu kabin naik.',
            'lokasi_temuan' => 'Depo',
            'komponen' => 'AC',
            'dampak_operasi' => 'normal',
        ])->assertRedirect();

        $this->actingAs($management)->get('/laporan')
            ->assertOk()
            ->assertSee('Rekap Tiket per Komponen')
            ->assertSee('AC');
    }

    public function test_tka_cannot_export_reports(): void
    {
        $pusat = $this->unit();
        $tka = $this->user('20001', 'tka', $pusat);

        $this->actingAs($tka)->get('/laporan/excel')->assertForbidden();
        $this->actingAs($tka)->get('/laporan/pdf')->assertForbidden();
    }

    public function test_critical_ticket_queues_emails_to_manajemen_and_admin(): void
    {
        Queue::fake();

        $pusat = $this->unit();
        $admin = $this->user('10001', 'admin', $pusat);
        $manajemen = $this->user('30001', 'management', $pusat);
        $tka = $this->user('20001', 'tka', $pusat);
        $asset = $this->asset($pusat);

        $this->actingAs($tka)->post('/tiket', [
            'aset_id' => $asset->kode_sarpras,
            'judul_keluhan' => 'Kebakaran kompresor',
            'foto_awal' => UploadedFile::fake()->image('awal.jpg'),
            'deskripsi_temuan' => 'Asap keluar dari kompresor.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'critical',
            'komponen' => 'AC',
            'dampak_operasi' => 'tidak_laik_operasi',
        ])->assertRedirect();

        Queue::assertPushed(SendTicketNotification::class);
        Queue::assertPushed(SendTicketNotification::class, 3);

        $this->assertDatabaseHas('email_notifications', ['user_id' => $manajemen->id, 'tipe' => 'critical_baru']);
        $this->assertDatabaseHas('email_notifications', ['user_id' => $admin->id, 'tipe' => 'critical_baru']);
        $this->assertDatabaseHas('email_notifications', ['user_id' => $tka->id, 'tipe' => 'assigned']);
    }

    public function test_notification_job_sends_mailable_via_log_mailer(): void
    {
        $pusat = $this->unit();
        $tka = $this->user('20001', 'tka', $pusat);
        $asset = $this->asset($pusat);

        $notification = EmailNotification::query()->create([
            'ticket_id' => null,
            'user_id' => $tka->id,
            'to_email' => $tka->email,
            'tipe' => 'assigned',
            'subject' => 'Uji email',
            'body' => 'Isi uji',
            'status' => 'pending',
        ]);

        $ticket = Ticket::query()->create([
            'nomor_tiket' => 'TKT-20261120-9001',
            'aset_id' => $asset->id,
            'pelapor_id' => $tka->id,
            'teknisi_id' => $tka->id,
            'sumber_tiket' => 'laporan_temuan',
            'judul_keluhan' => 'Uji',
            'deskripsi_temuan' => 'Uji',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'low',
            'dampak_operasi' => 'normal',
            'status_tiket' => 'open',
        ]);

        $notification->forceFill(['ticket_id' => $ticket->id])->save();

        Mail::fake();

        (new SendTicketNotification($notification->id))->handle();

        Mail::assertSent(TicketNotification::class, function (TicketNotification $mail) use ($tka) {
            return $mail->hasTo($tka->email);
        });

        $this->assertDatabaseHas('email_notifications', ['id' => $notification->id, 'status' => 'sent']);
    }

    public function test_scheduled_command_escalates_stale_critical_open_tickets(): void
    {
        Queue::fake();

        $pusat = $this->unit();
        $manajemen = $this->user('30001', 'management', $pusat);
        $admin = $this->user('10001', 'admin', $pusat);
        $asset = $this->asset($pusat);

        $ticket = Ticket::query()->create([
            'nomor_tiket' => 'TKT-20261120-9100',
            'aset_id' => $asset->id,
            'pelapor_id' => $admin->id,
            'sumber_tiket' => 'laporan_temuan',
            'judul_keluhan' => 'Critical terbengkalai',
            'deskripsi_temuan' => 'Belum ditangani.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'critical',
            'dampak_operasi' => 'tidak_laik_operasi',
            'status_tiket' => 'open',
        ]);

        $ticket->forceFill(['created_at' => now()->subHours(3)])->saveQuietly();

        $fresh = Ticket::query()->create([
            'nomor_tiket' => 'TKT-20261120-9101',
            'aset_id' => $asset->id,
            'pelapor_id' => $admin->id,
            'sumber_tiket' => 'laporan_temuan',
            'judul_keluhan' => 'Critical baru',
            'deskripsi_temuan' => 'Baru.',
            'lokasi_temuan' => 'Depo',
            'urgensi' => 'critical',
            'dampak_operasi' => 'tidak_laik_operasi',
            'status_tiket' => 'open',
        ]);

        $this->artisan('tickets:escalate-critical')->assertSuccessful();

        $this->assertTrue($ticket->refresh()->is_escalated);
        $this->assertFalse($fresh->refresh()->is_escalated);
        $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'status_sesudah' => 'open']);
        Queue::assertPushed(SendTicketNotification::class);
        $this->assertDatabaseHas('email_notifications', ['user_id' => $manajemen->id, 'tipe' => 'eskalasi']);
    }

    public function test_schedule_is_registered_every_thirty_minutes(): void
    {
        $schedule = app(Schedule::class)->events();

        $this->assertTrue(collect($schedule)->contains(
            fn ($event) => str_contains($event->command, 'tickets:escalate-critical')
                && $event->expression === '*/30 * * * *'
        ));
    }
}
