# Dokumentasi kode sumber KAI Sarpras Ticketing.
# File ini adalah dokumentasi, bukan aplikasi Python.
# Setiap bagian diberi nama file asal. Rahasia dan dependensi tidak disertakan.

# ======================================================================
# FILE: app/Console/Commands/EscalateCriticalTickets.php
# ======================================================================
# <?php
# 
# namespace App\Console\Commands;
# 
# use App\Models\Ticket;
# use App\Services\NotificationService;
# use Illuminate\Console\Command;
# 
# class EscalateCriticalTickets extends Command
# {
#     protected $signature = 'tickets:escalate-critical {--jam=1 : Batas jam tiket open sebelum dieskalasi}';
# 
#     protected $description = 'Eskalasi tiket critical yang masih open melebihi batas jam dan kirim email ke manajemen';
# 
#     public function handle(NotificationService $notifications): int
#     {
#         $jam = (int) $this->option('jam');
# 
#         $tickets = Ticket::query()
#             ->with(['aset.unitInduk', 'pelapor', 'teknisi'])
#             ->where('urgensi', 'critical')
#             ->where('status_tiket', 'open')
#             ->where('is_escalated', false)
#             ->where('created_at', '<=', now()->subHours($jam))
#             ->get();
# 
#         $escalated = 0;
# 
#         foreach ($tickets as $ticket) {
#             $ticket->forceFill(['is_escalated' => true])->save();
# 
#             $ticket->logs()->create([
#                 'user_id' => $ticket->pelapor_id,
#                 'status_sebelum' => 'open',
#                 'status_sesudah' => 'open',
#                 'catatan_aktivitas' => "Eskalasi otomatis: tiket critical open lebih dari {$jam} jam.",
#                 'created_at' => now(),
#             ]);
# 
#             $notifications->ticketEscalated($ticket, $jam);
# 
#             $this->line("Eskalasi: {$ticket->nomor_tiket} ({$ticket->aset?->kode_sarpras})");
#             $escalated++;
#         }
# 
#         $this->info("Selesai. {$escalated} tiket dieskalasi.");
# 
#         return self::SUCCESS;
#     }
# }
# 

# ======================================================================
# FILE: app/Exceptions/TicketActionException.php
# ======================================================================
# <?php
# 
# namespace App\Exceptions;
# 
# use RuntimeException;
# 
# class TicketActionException extends RuntimeException
# {
# }
# 

# ======================================================================
# FILE: app/Exports/AsetTemplateExport.php
# ======================================================================
# <?php
# 
# namespace App\Exports;
# 
# use App\Models\KategoriSarpras;
# use App\Models\UnitKerja;
# use Maatwebsite\Excel\Concerns\Export;
# use Maatwebsite\Excel\Concerns\FromArray;
# use Maatwebsite\Excel\Concerns\ShouldAutoSize;
# use Maatwebsite\Excel\Concerns\WithEvents;
# use Maatwebsite\Excel\Concerns\WithMultipleSheets;
# use Maatwebsite\Excel\Concerns\WithTitle;
# use Maatwebsite\Excel\Events\AfterSheet;
# use PhpOffice\PhpSpreadsheet\Style\Alignment;
# use PhpOffice\PhpSpreadsheet\Style\Fill;
# 
# class AsetTemplateExport implements Export, WithMultipleSheets
# {
#     public function sheets(): array
#     {
#         return [
#             new AsetTemplateSheet,
#             new AsetReferenceSheet,
#         ];
#     }
# }
# 
# class AsetTemplateSheet implements FromArray, ShouldAutoSize, WithEvents, WithTitle
# {
#     public function array(): array
#     {
#         return [
#             ['kode_sarpras', 'nama_aset', 'kode_kategori', 'kode_unit_induk', 'kode_rangkaian', 'spesifikasi_singkat', 'status_kondisi'],
#             ['CC206-13-99', 'Lokomotif CC206 13 99', 'LOK', 'DEPO-LOK-JNG', 'CC206-13', 'Lokomotif diesel elektrik 1500 HP', 'bagus'],
#             ['SINYAL-MGR-99', 'Sinyal Elektrik Manggarai 99', 'SNT', 'RESOR-JR-MGR', '', 'Sinyal muka LED, sistem elektrik', 'cacat_minor'],
#         ];
#     }
# 
#     public function title(): string
#     {
#         return 'Template Import Aset';
#     }
# 
#     public function registerEvents(): array
#     {
#         return [
#             AfterSheet::class => function (AfterSheet $event) {
#                 $sheet = $event->sheet->getDelegate();
# 
#                 $sheet->getStyle('A1:G1')->applyFromArray([
#                     'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
#                     'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '252271']],
#                     'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
#                 ]);
# 
#                 $sheet->freezePane('A2');
# 
#                 $notes = [
#                     'A1' => 'Wajib diisi dan unik. Baris dengan kode yang sudah ada akan dilewati (duplikat).',
#                     'B1' => 'Wajib diisi. Nama aset/sarpras.',
#                     'C1' => 'Wajib. Lihat sheet "Referensi Kode". Contoh: LOK, KRT, JRB, SNT, FST.',
#                     'D1' => 'Wajib. Lihat sheet "Referensi Kode". Contoh: PUSAT, DAOP-1, DEPO-LOK-JNG.',
#                     'E1' => 'Opsional. Kode rangkaian, mis. CC206-13. Boleh dikosongkan.',
#                     'F1' => 'Opsional. Spesifikasi singkat aset.',
#                     'G1' => 'Opsional. Pilihan: bagus, cacat_minor, butuh_perbaikan, dalam_perbaikan, afkir. Kosong = bagus.',
#                 ];
# 
#                 foreach ($notes as $cell => $note) {
#                     $sheet->getComment($cell)->getText()->createTextRun($note);
#                 }
#             },
#         ];
#     }
# }
# 
# class AsetReferenceSheet implements FromArray, ShouldAutoSize, WithEvents, WithTitle
# {
#     public function title(): string
#     {
#         return 'Referensi Kode';
#     }
# 
#     public function array(): array
#     {
#         $rows = [
#             ['KODE KATEGORI (kolom kode_kategori)'],
#             ['kode_kategori', 'nama_kategori', 'kelompok_aset'],
#         ];
# 
#         $kategori = KategoriSarpras::query()->orderBy('kode_kategori')->get(['kode_kategori', 'nama_kategori', 'kelompok_aset']);
# 
#         if ($kategori->isEmpty()) {
#             $rows[] = ['(belum ada data kategori di database)', '', ''];
#         } else {
#             foreach ($kategori as $item) {
#                 $rows[] = [$item->kode_kategori, $item->nama_kategori, $item->kelompok_aset];
#             }
#         }
# 
#         $rows[] = ['', '', ''];
#         $rows[] = ['KODE UNIT KERJA (kolom kode_unit_induk)'];
#         $rows[] = ['kode_unit', 'nama_unit', 'tipe_unit'];
# 
#         $units = UnitKerja::query()->orderBy('kode_unit')->get(['kode_unit', 'nama_unit', 'tipe_unit']);
# 
#         if ($units->isEmpty()) {
#             $rows[] = ['(belum ada data unit kerja di database)', '', ''];
#         } else {
#             foreach ($units as $item) {
#                 $rows[] = [$item->kode_unit, $item->nama_unit, $item->tipe_unit];
#             }
#         }
# 
#         $rows[] = ['', '', ''];
#         $rows[] = ['STATUS KONDISI (kolom status_kondisi)'];
#         $rows[] = ['nilai', 'keterangan', ''];
# 
#         foreach ([
#             'bagus' => 'Kondisi baik, siap operasi (default bila kosong).',
#             'cacat_minor' => 'Ada cacat ringan, masih dapat dioperasikan.',
#             'butuh_perbaikan' => 'Perlu perbaikan, belum laik operasi.',
#             'dalam_perbaikan' => 'Sedang dalam proses perbaikan.',
#             'afkir' => 'Sudah tidak laik pakai / dikeluarkan dari operasi.',
#         ] as $value => $keterangan) {
#             $rows[] = [$value, $keterangan, ''];
#         }
# 
#         return $rows;
#     }
# 
#     public function registerEvents(): array
#     {
#         return [
#             AfterSheet::class => function (AfterSheet $event) {
#                 $sheet = $event->sheet->getDelegate();
#                 $highest = $sheet->getHighestRow();
# 
#                 for ($row = 1; $row <= $highest; $row++) {
#                     $value = (string) $sheet->getCell('A'.$row)->getValue();
#                     $isSectionTitle = $value !== '' && ! str_contains($value, ' ') === false && str_contains($value, '(');
# 
#                     if ($isSectionTitle) {
#                         $sheet->mergeCells('A'.$row.':C'.$row);
#                         $sheet->getStyle('A'.$row.':C'.$row)->applyFromArray([
#                             'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
#                             'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF6F00']],
#                         ]);
#                     }
# 
#                     if (in_array($value, ['kode_kategori', 'kode_unit', 'nilai'], true)) {
#                         $sheet->getStyle('A'.$row.':C'.$row)->applyFromArray([
#                             'font' => ['bold' => true],
#                             'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
#                         ]);
#                     }
#                 }
#             },
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Exports/LaporanMultiSheet.php
# ======================================================================
# <?php
# 
# namespace App\Exports;
# 
# use App\Exports\Sheets\DataTiketSheet;
# use App\Exports\Sheets\LogAktivitasSheet;
# use App\Exports\Sheets\PendingPartSheet;
# use App\Exports\Sheets\RekapKondisiAsetSheet;
# use App\Models\User;
# use Maatwebsite\Excel\Concerns\Export;
# use Maatwebsite\Excel\Concerns\WithMultipleSheets;
# 
# class LaporanMultiSheet implements Export, WithMultipleSheets
# {
#     /**
#      * @param array<string, mixed> $filters
#      */
#     public function __construct(
#         private readonly User $user,
#         private readonly array $filters = [],
#     ) {
#     }
# 
#     public function sheets(): array
#     {
#         return [
#             'Rekap Kondisi Aset' => new RekapKondisiAsetSheet($this->user),
#             'Data Tiket & SLA' => new DataTiketSheet($this->user, $this->filters),
#             'Pending Part' => new PendingPartSheet($this->user),
#             'Log Aktivitas' => new LogAktivitasSheet($this->user),
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Exports/Sheets/BaseSheet.php
# ======================================================================
# <?php
# 
# namespace App\Exports\Sheets;
# 
# use App\Models\User;
# use Maatwebsite\Excel\Concerns\ShouldAutoSize;
# use Maatwebsite\Excel\Concerns\WithEvents;
# use Maatwebsite\Excel\Concerns\WithStyles;
# use Maatwebsite\Excel\Events\AfterSheet;
# use PhpOffice\PhpSpreadsheet\Style\Alignment;
# use PhpOffice\PhpSpreadsheet\Style\Fill;
# use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
# 
# abstract class BaseSheet implements ShouldAutoSize, WithStyles, WithEvents
# {
#     public function __construct(protected readonly User $user)
#     {
#     }
# 
#     public function styles(Worksheet $sheet): ?array
#     {
#         return [
#             1 => [
#                 'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
#                 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
#                 'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
#             ],
#         ];
#     }
# 
#     public function registerEvents(): array
#     {
#         return [
#             AfterSheet::class => function (AfterSheet $event) {
#                 $event->sheet->getDelegate()->freezePane('A2');
#             },
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Exports/Sheets/DataTiketSheet.php
# ======================================================================
# <?php
# 
# namespace App\Exports\Sheets;
# 
# use App\Models\Ticket;
# use App\Models\User;
# use Illuminate\Database\Eloquent\Builder;
# use Illuminate\Support\Enumerable;
# use Maatwebsite\Excel\Concerns\FromCollection;
# use Maatwebsite\Excel\Concerns\WithHeadings;
# use Maatwebsite\Excel\Concerns\WithMapping;
# use Maatwebsite\Excel\Concerns\WithTitle;
# 
# class DataTiketSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
# {
#     /**
#      * @param  array<string, mixed>  $filters
#      */
#     public function __construct(
#         User $user,
#         private readonly array $filters = [],
#     ) {
#         parent::__construct($user);
#     }
# 
#     public function title(): string
#     {
#         return 'Data Tiket & SLA';
#     }
# 
#     public function collection(): Enumerable
#     {
#         return Ticket::query()
#             ->with([
#                 'aset:id,kode_sarpras,nama_aset,kode_rangkaian',
#                 'pelapor:id,nama_lengkap,nipp',
#                 'teknisi:id,nama_lengkap,nipp',
#                 'adminVerifikator:id,nama_lengkap',
#             ])
#             ->when($this->user->role !== 'manajemen', fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $this->user->unit_kerja_id)))
#             ->when(! empty($this->filters['dari']), fn (Builder $q) => $q->whereDate('created_at', '>=', $this->filters['dari']))
#             ->when(! empty($this->filters['sampai']), fn (Builder $q) => $q->whereDate('created_at', '<=', $this->filters['sampai']))
#             ->when(! empty($this->filters['status']), fn (Builder $q) => $q->where('status_tiket', $this->filters['status']))
#             ->orderByDesc('created_at')
#             ->get();
#     }
# 
#     public function headings(): array
#     {
#         return [
#             'Nomor Tiket',
#             'Kode Sarpras',
#             'Nama Aset',
#             'Rangkaian',
#             'Sumber',
#             'Judul Keluhan',
#             'Urgensi',
#             'Dampak Operasi',
#             'Status',
#             'Pelapor',
#             'Teknisi',
#             'Verifikator',
#             'Batas SLA',
#             'Waktu Assigned',
#             'Waktu Mulai',
#             'Waktu Resolved',
#             'Waktu Closed',
#             'Durasi Kerja (jam)',
#             'Durasi Total (jam)',
#             'SLA Terlampaui',
#             'Eskalasi',
#             'Dibuat',
#         ];
#     }
# 
#     public function map($ticket): array
#     {
#         $durasiKerja = ($ticket->waktu_mulai_kerja && $ticket->waktu_resolved)
#             ? round($ticket->waktu_mulai_kerja->diffInMinutes($ticket->waktu_resolved) / 60, 2)
#             : null;
# 
#         $durasiTotal = $ticket->waktu_resolved
#             ? round($ticket->created_at->diffInMinutes($ticket->waktu_resolved) / 60, 2)
#             : null;
# 
#         $terlampaui = false;
# 
#         if ($ticket->batas_sla) {
#             $terlampaui = in_array($ticket->status_tiket, ['closed', 'rejected'], true)
#                 ? (($ticket->waktu_resolved ?? $ticket->waktu_closed) > $ticket->batas_sla)
#                 : (now() > $ticket->batas_sla);
#         }
# 
#         return [
#             $ticket->nomor_tiket,
#             $ticket->aset?->kode_sarpras,
#             $ticket->aset?->nama_aset,
#             $ticket->aset?->kode_rangkaian,
#             $ticket->sumber_tiket,
#             $ticket->judul_keluhan,
#             $ticket->urgensi,
#             $ticket->dampak_operasi,
#             $ticket->status_tiket,
#             $ticket->pelapor?->nama_lengkap,
#             $ticket->teknisi?->nama_lengkap,
#             $ticket->adminVerifikator?->nama_lengkap,
#             $ticket->batas_sla?->format('Y-m-d H:i'),
#             $ticket->waktu_assigned?->format('Y-m-d H:i'),
#             $ticket->waktu_mulai_kerja?->format('Y-m-d H:i'),
#             $ticket->waktu_resolved?->format('Y-m-d H:i'),
#             $ticket->waktu_closed?->format('Y-m-d H:i'),
#             $durasiKerja,
#             $durasiTotal,
#             $terlampaui ? 'YA' : 'TIDAK',
#             $ticket->is_escalated ? 'YA' : 'TIDAK',
#             $ticket->created_at?->format('Y-m-d H:i'),
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Exports/Sheets/LogAktivitasSheet.php
# ======================================================================
# <?php
# 
# namespace App\Exports\Sheets;
# 
# use App\Models\TicketLog;
# use Illuminate\Database\Eloquent\Builder;
# use Maatwebsite\Excel\Concerns\FromCollection;
# use Maatwebsite\Excel\Concerns\WithHeadings;
# use Maatwebsite\Excel\Concerns\WithMapping;
# use Maatwebsite\Excel\Concerns\WithTitle;
# 
# class LogAktivitasSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
# {
#     public function title(): string
#     {
#         return 'Log Aktivitas';
#     }
# 
#     public function collection(): \Illuminate\Support\Enumerable
#     {
#         return TicketLog::query()
#             ->with(['ticket:id,nomor_tiket', 'user:id,nama_lengkap,nipp,role'])
#             ->when(
#                 $this->user->role !== 'manajemen',
#                 fn (Builder $q) => $q->whereHas('ticket', fn (Builder $t) => $t->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $this->user->unit_kerja_id)))
#             )
#             ->orderByDesc('id')
#             ->get();
#     }
# 
#     public function headings(): array
#     {
#         return [
#             'ID Log',
#             'Nomor Tiket',
#             'Waktu',
#             'User',
#             'NIPP',
#             'Role',
#             'Status Sebelum',
#             'Status Sesudah',
#             'Catatan Aktivitas',
#             'Foto Lampiran',
#         ];
#     }
# 
#     public function map($log): array
#     {
#         return [
#             $log->id,
#             $log->ticket?->nomor_tiket,
#             $log->created_at?->format('Y-m-d H:i:s'),
#             $log->user?->nama_lengkap,
#             $log->user?->nipp,
#             $log->user?->role,
#             $log->status_sebelum,
#             $log->status_sesudah,
#             $log->catatan_aktivitas,
#             $log->foto_lampiran,
#         ];
#     }
# }
# 
# 

# ======================================================================
# FILE: app/Exports/Sheets/PendingPartSheet.php
# ======================================================================
# <?php
# 
# namespace App\Exports\Sheets;
# 
# use App\Services\AnalyticsService;
# use Illuminate\Support\Collection;
# use Maatwebsite\Excel\Concerns\FromCollection;
# use Maatwebsite\Excel\Concerns\WithHeadings;
# use Maatwebsite\Excel\Concerns\WithMapping;
# use Maatwebsite\Excel\Concerns\WithTitle;
# 
# class PendingPartSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
# {
#     public function title(): string
#     {
#         return 'Pending Part';
#     }
# 
#     public function collection(): Collection
#     {
#         return collect((new AnalyticsService)->pendingPartTickets($this->user, 500));
#     }
# 
#     public function headings(): array
#     {
#         return [
#             'Nomor Tiket',
#             'Kode Sarpras',
#             'Nama Aset',
#             'Unit Kerja',
#             'Keterangan Pending Part',
#             'Teknisi',
#             'Tertahan Sejak',
#             'Durasi (hari)',
#             'Durasi (jam)',
#         ];
#     }
# 
#     public function map($row): array
#     {
#         return [
#             $row['nomor_tiket'],
#             $row['kode_sarpras'],
#             $row['nama_aset'],
#             $row['unit'],
#             $row['keterangan'],
#             $row['teknisi'],
#             $row['sejak'],
#             $row['hari'],
#             $row['total_jam'],
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Exports/Sheets/RekapKondisiAsetSheet.php
# ======================================================================
# <?php
# 
# namespace App\Exports\Sheets;
# 
# use App\Models\AsetSarpras;
# use Illuminate\Database\Eloquent\Builder;
# use Maatwebsite\Excel\Concerns\FromCollection;
# use Maatwebsite\Excel\Concerns\WithHeadings;
# use Maatwebsite\Excel\Concerns\WithMapping;
# use Maatwebsite\Excel\Concerns\WithTitle;
# 
# class RekapKondisiAsetSheet extends BaseSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
# {
#     public function title(): string
#     {
#         return 'Rekap Kondisi Aset';
#     }
# 
#     public function collection(): \Illuminate\Support\Enumerable
#     {
#         return AsetSarpras::query()
#             ->with(['kategori:id,nama_kategori,kelompok_aset', 'unitInduk:id,nama_unit,wilayah_daop'])
#             ->when($this->user->role !== 'manajemen', fn (Builder $q) => $q->where('unit_induk_id', $this->user->unit_kerja_id))
#             ->orderBy('kode_sarpras')
#             ->get();
#     }
# 
#     public function headings(): array
#     {
#         return [
#             'Kode Sarpras',
#             'Nama Aset',
#             'Kategori',
#             'Kelompok',
#             'Kode Rangkaian',
#             'Unit Induk',
#             'Wilayah',
#             'Status Kondisi',
#             'Perawatan Berikutnya',
#             'QR Token',
#         ];
#     }
# 
#     public function map($aset): array
#     {
#         return [
#             $aset->kode_sarpras,
#             $aset->nama_aset,
#             $aset->kategori?->nama_kategori,
#             $aset->kategori?->kelompok_aset,
#             $aset->kode_rangkaian,
#             $aset->unitInduk?->nama_unit,
#             $aset->unitInduk?->wilayah_daop,
#             $aset->status_kondisi,
#             $aset->jadwal_perawatan_berikutnya?->format('Y-m-d'),
#             $aset->qr_token,
#         ];
#     }
# }
# 
# 

# ======================================================================
# FILE: app/Http/Controllers/Admin/UnitKerjaController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers\Admin;
# 
# use App\Http\Controllers\Controller;
# use App\Models\UnitKerja;
# use Illuminate\Http\RedirectResponse;
# use Illuminate\Http\Request;
# use Illuminate\Validation\Rule;
# use Illuminate\View\View;
# 
# class UnitKerjaController extends Controller
# {
#     public const TIPE = ['pusat', 'daop_divre', 'depo_sarana', 'resort_prasarana', 'stasiun'];
# 
#     public function index(Request $request): View
#     {
#         $units = UnitKerja::query()
#             ->withCount(['users', 'asetSarpras'])
#             ->when($request->filled('q'), function ($q) use ($request) {
#                 $term = $request->string('q')->toString();
#                 $q->where(fn ($inner) => $inner
#                     ->where('kode_unit', 'like', "%{$term}%")
#                     ->orWhere('nama_unit', 'like', "%{$term}%")
#                     ->orWhere('wilayah_daop', 'like', "%{$term}%"));
#             })
#             ->orderBy('tipe_unit')
#             ->orderBy('nama_unit')
#             ->paginate(25)
#             ->withQueryString();
# 
#         return view('admin.unit-kerja.index', [
#             'units' => $units,
#             'tipe' => self::TIPE,
#         ]);
#     }
# 
#     public function store(Request $request): RedirectResponse
#     {
#         $data = $request->validate($this->rules());
# 
#         $unit = UnitKerja::query()->create($data);
# 
#         return redirect()
#             ->route('admin.unit-kerja.index')
#             ->with('status', "Unit kerja {$unit->nama_unit} ditambahkan.");
#     }
# 
#     public function edit(UnitKerja $unit): View
#     {
#         return view('admin.unit-kerja.edit', [
#             'unit' => $unit,
#             'tipe' => self::TIPE,
#         ]);
#     }
# 
#     public function update(Request $request, UnitKerja $unit): RedirectResponse
#     {
#         $data = $request->validate($this->rules($unit));
# 
#         $unit->update($data);
# 
#         return redirect()
#             ->route('admin.unit-kerja.index')
#             ->with('status', "Unit kerja {$unit->nama_unit} diperbarui.");
#     }
# 
#     /**
#      * @return array<string, array<int, mixed>>
#      */
#     private function rules(?UnitKerja $ignore = null): array
#     {
#         return [
#             'kode_unit' => ['required', 'string', 'max:50', Rule::unique('unit_kerja', 'kode_unit')->ignore($ignore?->id)],
#             'nama_unit' => ['required', 'string', 'max:150'],
#             'wilayah_daop' => ['required', 'string', 'max:100'],
#             'tipe_unit' => ['required', Rule::in(self::TIPE)],
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/Admin/UserManagementController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers\Admin;
# 
# use App\Http\Controllers\Controller;
# use App\Models\UnitKerja;
# use App\Models\User;
# use Illuminate\Http\RedirectResponse;
# use Illuminate\Http\Request;
# use Illuminate\Support\Collection;
# use Illuminate\Support\Facades\Hash;
# use Illuminate\Validation\Rule;
# use Illuminate\View\View;
# 
# class UserManagementController extends Controller
# {
#     private const ROLES = ['admin', 'tka', 'manajemen'];
# 
#     public function index(Request $request): View
#     {
#         $users = User::query()
#             ->with('unitKerja:id,nama_unit')
#             ->when($request->filled('q'), function ($q) use ($request) {
#                 $term = $request->string('q')->toString();
#                 $q->where(fn ($inner) => $inner
#                     ->where('nipp', 'like', "%{$term}%")
#                     ->orWhere('nama_lengkap', 'like', "%{$term}%")
#                     ->orWhere('email', 'like', "%{$term}%"));
#             })
#             ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')->toString()))
#             ->orderBy('nipp')
#             ->paginate(20)
#             ->withQueryString();
# 
#         return view('admin.users.index', [
#             'users' => $users,
#             'roles' => self::ROLES,
#         ]);
#     }
# 
#     public function create(): View
#     {
#         return view('admin.users.create', [
#             'user' => new User(['is_active' => true, 'role' => 'tka']),
#             'units' => $this->units(),
#             'roles' => self::ROLES,
#         ]);
#     }
# 
#     public function store(Request $request): RedirectResponse
#     {
#         $data = $request->validate($this->rules());
# 
#         $data['is_active'] = true;
#         $data['password'] = Hash::make($data['password']);
# 
#         $user = User::query()->create($data);
# 
#         return redirect()
#             ->route('admin.users.index')
#             ->with('status', "Akun {$user->nama_lengkap} (NIPP {$user->nipp}) berhasil dibuat.");
#     }
# 
#     public function edit(User $user): View
#     {
#         return view('admin.users.edit', [
#             'user' => $user,
#             'units' => $this->units(),
#             'roles' => self::ROLES,
#         ]);
#     }
# 
#     public function update(Request $request, User $user): RedirectResponse
#     {
#         $data = $request->validate($this->rules($user));
# 
#         if (blank($data['password'] ?? null)) {
#             unset($data['password']);
#         } else {
#             $data['password'] = Hash::make($data['password']);
#         }
# 
#         $user->update($data);
# 
#         return redirect()
#             ->route('admin.users.index')
#             ->with('status', "Data akun {$user->nama_lengkap} diperbarui.");
#     }
# 
#     public function resetPassword(Request $request, User $user): RedirectResponse
#     {
#         $data = $request->validate([
#             'password' => ['required', 'string', 'min:8', 'confirmed'],
#         ]);
# 
#         $user->forceFill(['password' => Hash::make($data['password'])])->save();
# 
#         return back()->with('status', "Password {$user->nama_lengkap} berhasil direset.");
#     }
# 
#     public function toggleActive(Request $request, User $user): RedirectResponse
#     {
#         if ((int) $user->id === (int) $request->user()->id) {
#             return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
#         }
# 
#         $user->forceFill(['is_active' => ! $user->is_active])->save();
# 
#         return back()->with(
#             'status',
#             $user->is_active
#                 ? "Akun {$user->nama_lengkap} diaktifkan."
#                 : "Akun {$user->nama_lengkap} dinonaktifkan."
#         );
#     }
# 
#     /**
#      * @return array<string, array<int, mixed>>
#      */
#     private function rules(?User $ignore = null): array
#     {
#         return [
#             'nipp' => ['required', 'string', 'max:30', Rule::unique('users', 'nipp')->ignore($ignore?->id)],
#             'nama_lengkap' => ['required', 'string', 'max:150'],
#             'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignore?->id)],
#             'no_hp' => ['nullable', 'string', 'max:20'],
#             'role' => ['required', Rule::in(self::ROLES)],
#             'spesialisasi_tka' => ['nullable', 'string', 'max:50'],
#             'unit_kerja_id' => ['required', 'exists:unit_kerja,id'],
#             'password' => [$ignore ? 'nullable' : 'required', 'string', 'min:8'],
#         ];
#     }
# 
#     private function units(): Collection
#     {
#         return UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit', 'tipe_unit']);
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/AsetController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers;
# 
# use App\Exports\AsetTemplateExport;
# use App\Imports\AsetSarprasImport;
# use App\Models\AsetSarpras;
# use App\Models\KategoriSarpras;
# use App\Models\UnitKerja;
# use App\Services\TicketService;
# use Barryvdh\DomPDF\Facade\Pdf;
# use Illuminate\Http\JsonResponse;
# use Illuminate\Http\RedirectResponse;
# use Illuminate\Http\Request;
# use Illuminate\Validation\Rule;
# use Illuminate\View\View;
# use Maatwebsite\Excel\Facades\Excel;
# use SimpleSoftwareIO\QrCode\Facades\QrCode;
# 
# class AsetController extends Controller
# {
#     public function __construct(private readonly TicketService $tickets) {}
# 
#     public function index(Request $request): View
#     {
#         $user = $request->user();
# 
#         $assets = AsetSarpras::query()
#             ->with(['kategori:id,nama_kategori', 'unitInduk:id,nama_unit'])
#             ->when($user->role !== 'manajemen', fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
#             ->when($request->filled('q'), function ($q) use ($request) {
#                 $term = $request->string('q')->toString();
#                 $q->where(fn ($inner) => $inner
#                     ->where('kode_sarpras', 'like', "%{$term}%")
#                     ->orWhere('nama_aset', 'like', "%{$term}%"));
#             })
#             ->orderBy('kode_sarpras')
#             ->paginate(20)
#             ->withQueryString();
# 
#         return view('aset.index', ['assets' => $assets]);
#     }
# 
#     public function create(Request $request): View
#     {
#         return view('aset.create', $this->formOptions($request, new AsetSarpras(['status_kondisi' => 'bagus'])));
#     }
# 
#     public function store(Request $request): RedirectResponse
#     {
#         $user = $request->user();
#         $data = $this->validateAsset($request);
# 
#         if ($user->role !== 'manajemen') {
#             $data['unit_induk_id'] = $user->unit_kerja_id;
#         }
# 
#         $asset = AsetSarpras::query()->create($data);
# 
#         return redirect()
#             ->route('aset.show', $asset)
#             ->with('status', "Aset {$asset->kode_sarpras} berhasil ditambahkan.");
#     }
# 
#     public function edit(Request $request, AsetSarpras $aset): View
#     {
#         $user = $request->user();
#         abort_unless($user->role === 'manajemen' || (int) $aset->unit_induk_id === (int) $user->unit_kerja_id, 403);
# 
#         return view('aset.edit', $this->formOptions($request, $aset));
#     }
# 
#     public function update(Request $request, AsetSarpras $aset): RedirectResponse
#     {
#         $user = $request->user();
#         abort_unless($user->role === 'manajemen' || (int) $aset->unit_induk_id === (int) $user->unit_kerja_id, 403);
# 
#         $data = $this->validateAsset($request, $aset);
# 
#         if ($user->role !== 'manajemen') {
#             $data['unit_induk_id'] = $user->unit_kerja_id;
#         }
# 
#         $aset->update($data);
# 
#         return redirect()
#             ->route('aset.show', $aset)
#             ->with('status', "Data aset {$aset->kode_sarpras} diperbarui.");
#     }
# 
#     public function templateImport()
#     {
#         return Excel::download(new AsetTemplateExport, 'template-import-aset.xlsx');
#     }
# 
#     public function importExcel(Request $request): RedirectResponse
#     {
#         $request->validate([
#             'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
#         ]);
# 
#         $import = new AsetSarprasImport($request->user()->role === 'manajemen' ? null : $request->user()->unit_kerja_id);
# 
#         try {
#             Excel::import($import, $request->file('file'));
#         } catch (\Throwable $e) {
#             return back()->withErrors([
#                 'file' => 'File tidak dapat dibaca. Pastikan format sesuai template Excel.',
#             ]);
#         }
# 
#         $stats = $import->stats();
#         $message = "Import selesai: {$stats['imported']} aset baru ditambahkan";
# 
#         if ($stats['duplicates']) {
#             $message .= ', '.count($stats['duplicates']).' baris duplikat dilewati';
#         }
# 
#         if ($stats['errors']) {
#             $message .= ', '.count($stats['errors']).' baris gagal';
#         }
# 
#         return back()
#             ->with('status', $message.'.')
#             ->with('import_stats', $stats);
#     }
# 
#     public function cetakQr(Request $request)
#     {
#         $data = $request->validate([
#             'ids' => ['required', 'array', 'min:1', 'max:150'],
#             'ids.*' => ['integer', 'exists:aset_sarpras,id'],
#         ]);
# 
#         $user = $request->user();
#         $uniqueIds = array_values(array_unique($data['ids']));
# 
#         $assets = AsetSarpras::query()
#             ->with(['kategori:id,nama_kategori', 'unitInduk:id,nama_unit'])
#             ->whereIn('id', $uniqueIds)
#             ->when($user->role !== 'manajemen', fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
#             ->orderBy('kode_sarpras')
#             ->get();
# 
#         abort_if($assets->count() !== count($uniqueIds), 403, 'Sebagian aset berada di luar unit kerja Anda.');
# 
#         $labels = $assets->map(fn (AsetSarpras $aset) => [
#             'kode_sarpras' => $aset->kode_sarpras,
#             'nama_aset' => $aset->nama_aset,
#             'unit' => $aset->unitInduk?->nama_unit,
#             'qr' => base64_encode(QrCode::format('png')->size(220)->margin(1)->generate(url('/scan/'.$aset->qr_token))),
#         ]);
# 
#         $pdf = Pdf::loadView('aset.pdf.qr-labels', [
#             'labels' => $labels,
#             'printedBy' => $request->user()->nama_lengkap,
#             'printedAt' => now()->locale('id')->translatedFormat('d F Y H:i'),
#         ])->setPaper('a4', 'portrait');
# 
#         return $pdf->stream('label-qr-aset-'.now()->format('Ymd-His').'.pdf');
#     }
# 
#     public function show(Request $request, AsetSarpras $aset): View
#     {
#         $user = $request->user();
#         abort_unless($user->role === 'manajemen' || (int) $aset->unit_induk_id === (int) $user->unit_kerja_id, 403);
# 
#         $aset->load(['kategori', 'unitInduk']);
# 
#         return view('aset.show', [
#             'asset' => $aset,
#             'activeTicket' => $this->tickets->activeTicketFor($aset),
#             'history' => $aset->tickets()->with('teknisi:id,nama_lengkap')->latest('id')->limit(10)->get(),
#             'user' => $user,
#         ]);
#     }
# 
#     public function byQr(Request $request, string $token): View
#     {
#         $aset = AsetSarpras::query()->where('qr_token', $token)->firstOrFail();
# 
#         $user = $request->user();
#         if ($user && $user->role !== 'manajemen' && (int) $aset->unit_induk_id !== (int) $user->unit_kerja_id) {
#             abort(403, 'Aset ini di luar unit kerja Anda.');
#         }
# 
#         return view('aset.qr', [
#             'asset' => $aset->load(['kategori', 'unitInduk']),
#             'activeTicket' => $this->tickets->activeTicketFor($aset),
#             'isPublic' => ! $user,
#         ]);
#     }
# 
#     public function autocomplete(Request $request): JsonResponse
#     {
#         $term = trim($request->string('q')->toString());
#         $user = $request->user();
# 
#         if (mb_strlen($term) < 2) {
#             return response()->json(['data' => []]);
#         }
# 
#         $assets = AsetSarpras::query()
#             ->with('unitInduk:id,nama_unit')
#             ->when($user->role !== 'manajemen', fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
#             ->where(fn ($q) => $q
#                 ->where('kode_sarpras', 'like', "%{$term}%")
#                 ->orWhere('nama_aset', 'like', "%{$term}%"))
#             ->orderBy('kode_sarpras')
#             ->limit(15)
#             ->get(['id', 'kode_sarpras', 'nama_aset', 'unit_induk_id', 'status_kondisi']);
# 
#         return response()->json([
#             'data' => $assets->map(fn (AsetSarpras $a) => [
#                 'id' => $a->id,
#                 'kode_sarpras' => $a->kode_sarpras,
#                 'nama_aset' => $a->nama_aset,
#                 'status_kondisi' => $a->status_kondisi,
#                 'unit' => $a->unitInduk?->nama_unit,
#             ]),
#         ]);
#     }
# 
#     private function validateAsset(Request $request, ?AsetSarpras $ignore = null): array
#     {
#         return $request->validate([
#             'kode_sarpras' => ['required', 'string', 'max:50', Rule::unique('aset_sarpras', 'kode_sarpras')->ignore($ignore?->id)],
#             'nama_aset' => ['required', 'string', 'max:150'],
#             'kategori_id' => ['required', 'exists:kategori_sarpras,id'],
#             'unit_induk_id' => ['required', 'exists:unit_kerja,id'],
#             'kode_rangkaian' => ['nullable', 'string', 'max:50'],
#             'spesifikasi_singkat' => ['nullable', 'string', 'max:2000'],
#             'jadwal_perawatan_berikutnya' => ['nullable', 'date'],
#             'status_kondisi' => ['required', 'in:bagus,cacat_minor,butuh_perbaikan,dalam_perbaikan,afkir'],
#         ]);
#     }
# 
#     private function formOptions(Request $request, AsetSarpras $aset): array
#     {
#         $user = $request->user();
# 
#         return [
#             'asset' => $aset,
#             'kategoris' => KategoriSarpras::query()->orderBy('nama_kategori')->get(['id', 'kode_kategori', 'nama_kategori']),
#             'units' => UnitKerja::query()
#                 ->when($user->role !== 'manajemen', fn ($q) => $q->whereKey($user->unit_kerja_id))
#                 ->orderBy('nama_unit')
#                 ->get(['id', 'kode_unit', 'nama_unit']),
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/Auth/LoginController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers\Auth;
# 
# use App\Http\Controllers\Controller;
# use Illuminate\Http\RedirectResponse;
# use Illuminate\Http\Request;
# use Illuminate\Support\Facades\Auth;
# use Illuminate\Support\Facades\RateLimiter;
# use Illuminate\Support\Str;
# use Illuminate\View\View;
# 
# class LoginController extends Controller
# {
#     public function show(): View
#     {
#         return view('auth.login');
#     }
# 
#     public function store(Request $request): RedirectResponse
#     {
#         $credentials = $request->validate([
#             'nipp' => ['required', 'string', 'max:30'],
#             'password' => ['required', 'string'],
#         ]);
# 
#         $throttleKey = Str::lower($credentials['nipp']).'|'.$request->ip();
# 
#         if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
#             $seconds = RateLimiter::availableIn($throttleKey);
# 
#             return back()
#                 ->withInput($request->only('nipp'))
#                 ->withErrors(['nipp' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."]);
#         }
# 
#         $credentials['is_active'] = true;
# 
#         if (! Auth::attempt($credentials, $request->boolean('remember'))) {
#             RateLimiter::hit($throttleKey, 60);
# 
#             return back()
#                 ->withInput($request->only('nipp'))
#                 ->withErrors(['nipp' => 'NIPP atau password salah, atau akun tidak aktif.']);
#         }
# 
#         RateLimiter::clear($throttleKey);
#         $request->session()->regenerate();
# 
#         return redirect()->intended(route('dashboard'));
#     }
# 
#     public function destroy(Request $request): RedirectResponse
#     {
#         Auth::logout();
#         $request->session()->invalidate();
#         $request->session()->regenerateToken();
# 
#         return redirect()->route('login');
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/Auth/PasswordController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers\Auth;
# 
# use App\Http\Controllers\Controller;
# use Illuminate\Http\RedirectResponse;
# use Illuminate\Http\Request;
# use Illuminate\Support\Facades\Hash;
# use Illuminate\View\View;
# 
# class PasswordController extends Controller
# {
#     public function edit(): View
#     {
#         return view('auth.password');
#     }
# 
#     public function update(Request $request): RedirectResponse
#     {
#         $data = $request->validate([
#             'current_password' => ['required', 'current_password'],
#             'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
#         ]);
# 
#         $request->user()->forceFill([
#             'password' => Hash::make($data['password']),
#         ])->save();
# 
#         return back()->with('status', 'Password Anda berhasil diperbarui.');
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/Controller.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers;
# 
# abstract class Controller
# {
#     //
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/DashboardController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers;
# 
# use App\Models\Ticket;
# use App\Services\AnalyticsService;
# use Illuminate\Database\Eloquent\Builder;
# use Illuminate\Http\Request;
# use Illuminate\View\View;
# 
# class DashboardController extends Controller
# {
#     public function __construct(private readonly AnalyticsService $analytics)
#     {
#     }
# 
#     public function __invoke(Request $request): View
#     {
#         $user = $request->user();
# 
#         if ($user->role === 'manajemen') {
#             return $this->executive($request);
#         }
# 
#         $stats = [
#             'aktif' => $this->analytics->tickets($user)->whereNotIn('status_tiket', ['closed', 'rejected'])->count(),
#             'critical' => $this->analytics->tickets($user)->whereNotIn('status_tiket', ['closed', 'rejected'])->where('urgensi', 'critical')->count(),
#             'resolved' => $this->analytics->tickets($user)->where('status_tiket', 'resolved')->count(),
#             'aset' => $this->analytics->assets($user)->count(),
#             'butuh_perbaikan' => $this->analytics->assets($user)->whereIn('status_kondisi', ['butuh_perbaikan', 'dalam_perbaikan'])->count(),
#             'inspeksi_hari_ini' => \App\Models\InspeksiRutin::query()
#                 ->when($user->role === 'tka', fn (Builder $q) => $q->where('tka_id', $user->id))
#                 ->whereDate('tanggal_inspeksi', today())
#                 ->count(),
#         ];
# 
#         $tickets = $this->analytics->tickets($user)
#             ->with(['aset:id,kode_sarpras,nama_aset', 'teknisi:id,nama_lengkap'])
#             ->whereNotIn('status_tiket', ['closed', 'rejected'])
#             ->orderByRaw("CASE urgensi WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
#             ->latest('id')
#             ->limit(8)
#             ->get();
# 
#         return view('dashboard', ['stats' => $stats, 'tickets' => $tickets, 'user' => $user]);
#     }
# 
#     private function executive(Request $request): View
#     {
#         $user = $request->user();
# 
#         return view('manajemen.dashboard', [
#             'user' => $user,
#             'summary' => $this->analytics->summary($user),
#             'readinessKategori' => $this->analytics->readinessPerKategori($user),
#             'readinessRangkaian' => $this->analytics->readinessPerRangkaian($user),
#             'trend' => $this->analytics->monthlyTrend($user),
#             'topAssets' => $this->analytics->topAssets($user),
#             'mttr' => $this->analytics->mttr($user),
#             'pendingParts' => $this->analytics->pendingPartTickets($user),
#             'pendingCount' => $this->analytics->pendingPartCount($user),
#             'kritis' => Ticket::query()
#                 ->with(['aset:id,kode_sarpras,nama_aset', 'teknisi:id,nama_lengkap'])
#                 ->when($user->role !== 'manajemen', fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
#                 ->whereNotIn('status_tiket', ['closed', 'rejected'])
#                 ->where(fn (Builder $q) => $q->where('urgensi', 'critical')->orWhere('is_escalated', true))
#                 ->latest('id')
#                 ->limit(10)
#                 ->get(),
#         ]);
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/InspeksiController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers;
# 
# use App\Models\AsetSarpras;
# use App\Models\InspeksiRutin;
# use App\Models\Ticket;
# use App\Models\User;
# use App\Services\TicketService;
# use Illuminate\Http\RedirectResponse;
# use Illuminate\Http\Request;
# use Illuminate\Support\Facades\DB;
# use Illuminate\View\View;
# 
# class InspeksiController extends Controller
# {
#     public const CHECKLIST = [
#         'Kondisi rem dan pengereman',
#         'Kondisi roda dan bogie',
#         'Kelistrikan dan baterai',
#         'Sistem pendingin udara / ventilasi',
#         'Pintu dan kunci pengaman',
#         'Lampu penerangan dan sinyal',
#         'Kebersihan dan kebocoran',
#         'Alat pemadam api ringan (APAR)',
#     ];
# 
#     public function __construct(private readonly TicketService $tickets) {}
# 
#     public function index(Request $request): View
#     {
#         $user = $request->user();
# 
#         $inspections = InspeksiRutin::query()
#             ->with(['aset:id,kode_sarpras,nama_aset,unit_induk_id', 'tka:id,nama_lengkap'])
#             ->when($user->role === 'tka', fn ($q) => $q->where('tka_id', $user->id))
#             ->when($user->role === 'admin', fn ($q) => $q->whereHas('aset', fn ($a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
#             ->latest('id')
#             ->paginate(15);
# 
#         return view('inspeksi.index', ['inspections' => $inspections]);
#     }
# 
#     public function create(Request $request): View
#     {
#         $user = $request->user();
#         $asset = null;
# 
#         if ($request->filled('aset')) {
#             $asset = AsetSarpras::query()
#                 ->with('unitInduk:id,nama_unit')
#                 ->where('unit_induk_id', $user->unit_kerja_id)
#                 ->where(fn ($q) => $q->where('kode_sarpras', $request->string('aset')->toString())->orWhere('qr_token', $request->string('aset')->toString()))
#                 ->first();
#         }
# 
#         return view('inspeksi.create', [
#             'asset' => $asset,
#             'checklist' => self::CHECKLIST,
#             'user' => $user,
#         ]);
#     }
# 
#     public function store(Request $request): RedirectResponse
#     {
#         $data = $request->validate([
#             'aset_id' => ['required', 'string', 'max:50'],
#             'shift' => ['required', 'in:pagi,siang,malam'],
#             'lokasi' => ['nullable', 'string', 'max:200'],
#             'catatan' => ['nullable', 'string', 'max:2000'],
#             'hasil' => ['required', 'array', 'size:'.count(self::CHECKLIST)],
#             'hasil.*' => ['required', 'in:baik,cacat_minor,tidak_laik'],
#             'keterangan' => ['nullable', 'array'],
#             'keterangan.*' => ['nullable', 'string', 'max:500'],
#         ]);
# 
#         foreach (self::CHECKLIST as $index => $item) {
#             if (! array_key_exists($index, $data['hasil'])) {
#                 return back()->withInput()->withErrors(['hasil' => 'Semua item inspeksi wajib diisi.']);
#             }
# 
#             if ($data['hasil'][$index] !== 'baik' && blank($data['keterangan'][$index] ?? null)) {
#                 return back()->withInput()->withErrors(["keterangan.$index" => "Keterangan untuk {$item} wajib diisi."]);
#             }
#         }
# 
#         $user = $request->user();
# 
#         $asset = AsetSarpras::query()
#             ->where('unit_induk_id', $user->unit_kerja_id)
#             ->where(fn ($q) => $q->where('kode_sarpras', $data['aset_id'])->orWhere('qr_token', $data['aset_id']))
#             ->first();
# 
#         if (! $asset) {
#             return back()->withInput()->withErrors(['aset_id' => 'Aset tidak ditemukan di unit kerja Anda.']);
#         }
# 
#         $result = DB::transaction(function () use ($user, $asset, $data) {
#             $prefix = 'INS-'.now()->format('Ymd').'-';
#             $last = InspeksiRutin::query()
#                 ->where('nomor_inspeksi', 'like', $prefix.'%')
#                 ->lockForUpdate()
#                 ->orderByDesc('nomor_inspeksi')
#                 ->value('nomor_inspeksi');
#             $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
#             $nomor = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
# 
#             $inspection = InspeksiRutin::query()->create([
#                 'nomor_inspeksi' => $nomor,
#                 'aset_id' => $asset->id,
#                 'tka_id' => $user->id,
#                 'tanggal_inspeksi' => now()->toDateString(),
#                 'shift' => $data['shift'],
#                 'lokasi' => $data['lokasi'] ?? $asset->unitInduk?->nama_unit,
#                 'catatan' => $data['catatan'] ?? null,
#                 'status' => 'selesai',
#             ]);
# 
#             $createdTickets = [];
#             $worst = 'baik';
# 
#             foreach (self::CHECKLIST as $index => $item) {
#                 $hasil = $data['hasil'][$index] ?? 'baik';
#                 $detail = $inspection->details()->create([
#                     'item_checklist' => $item,
#                     'hasil' => $hasil,
#                     'keterangan' => $data['keterangan'][$index] ?? null,
#                 ]);
# 
#                 if ($hasil === 'tidak_laik') {
#                     $worst = 'tidak_laik';
#                 } elseif ($hasil === 'cacat_minor' && $worst !== 'tidak_laik') {
#                     $worst = 'cacat_minor';
#                 }
# 
#                 if (in_array($hasil, ['cacat_minor', 'tidak_laik'], true)) {
#                     $existing = Ticket::query()
#                         ->where('aset_id', $asset->id)
#                         ->whereNotIn('status_tiket', ['closed', 'rejected'])
#                         ->where('judul_keluhan', 'like', '%'.$item.'%')
#                         ->first();
# 
#                     if (! $existing) {
#                         $ticket = $this->tickets->create($user, $asset, [
#                             'sumber_tiket' => 'inspeksi_rutin',
#                             'judul_keluhan' => 'Inspeksi rutin: '.$item,
#                             'deskripsi_temuan' => 'Temuan inspeksi shift '.$data['shift'].' pada '.$asset->kode_sarpras.': '.$item.' berstatus '.$hasil.'.'
#                                 .(filled($data['keterangan'][$index] ?? null) ? ' Catatan: '.$data['keterangan'][$index] : ''),
#                             'lokasi_temuan' => $data['lokasi'] ?? ($asset->unitInduk?->nama_unit ?? '-'),
#                             'urgensi' => $hasil === 'tidak_laik' ? 'critical' : 'medium',
#                             'dampak_operasi' => $hasil === 'tidak_laik' ? 'tidak_laik_operasi' : 'normal',
#                         ]);
# 
#                         $detail->forceFill(['ticket_id' => $ticket->id])->save();
#                         $createdTickets[] = $ticket->nomor_tiket;
#                     }
#                 }
#             }
# 
#             $hasActiveTickets = $this->tickets->activeTicketFor($asset) !== null;
#             if ($asset->status_kondisi !== 'afkir' && in_array($worst, ['cacat_minor', 'tidak_laik'], true)) {
#                 $asset->forceFill([
#                     'status_kondisi' => $worst === 'tidak_laik' || $asset->status_kondisi === 'butuh_perbaikan' ? 'butuh_perbaikan' : 'cacat_minor',
#                 ])->save();
#             } elseif ($asset->status_kondisi !== 'afkir' && ! $hasActiveTickets) {
#                 $asset->forceFill(['status_kondisi' => 'bagus'])->save();
#             }
# 
#             return ['inspection' => $inspection, 'tickets' => $createdTickets];
#         });
# 
#         $message = "Inspeksi {$result['inspection']->nomor_inspeksi} tersimpan.";
# 
#         if ($result['tickets']) {
#             $message .= ' Tiket otomatis dibuat: '.implode(', ', $result['tickets']).'.';
#         }
# 
#         return redirect()->route('inspeksi.show', $result['inspection'])->with('status', $message);
#     }
# 
#     public function show(Request $request, InspeksiRutin $inspeksi): View
#     {
#         $inspeksi->load(['aset.unitInduk', 'tka', 'details.ticket']);
#         $user = $request->user();
# 
#         $allowed = $user->role === 'manajemen'
#             || (int) $inspeksi->tka_id === (int) $user->id
#             || ($user->role === 'admin' && (int) $inspeksi->aset?->unit_induk_id === (int) $user->unit_kerja_id);
# 
#         abort_unless($allowed, 403);
# 
#         return view('inspeksi.show', [
#             'inspection' => $inspeksi,
#         ]);
#     }
# 
#     public function teknisi(Request $request): array
#     {
#         return User::query()
#             ->where('role', 'tka')
#             ->where('is_active', true)
#             ->where('unit_kerja_id', $request->user()->unit_kerja_id)
#             ->orderBy('nama_lengkap')
#             ->get(['id', 'nama_lengkap', 'nipp'])
#             ->toArray();
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/QrController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers;
# 
# use Illuminate\Http\Request;
# use Illuminate\View\View;
# use SimpleSoftwareIO\QrCode\Facades\QrCode;
# 
# class QrController extends Controller
# {
#     public function svg(Request $request, string $token)
#     {
#         $url = url('/scan/'.$token);
#         $svg = QrCode::format('svg')->size((int) $request->integer('size', 180))->margin(1)->generate($url);
# 
#         return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/ReportController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers;
# 
# use App\Exports\LaporanMultiSheet;
# use App\Models\Ticket;
# use App\Services\AnalyticsService;
# use Barryvdh\DomPDF\Facade\Pdf;
# use Illuminate\Database\Eloquent\Builder;
# use Illuminate\Http\Request;
# use Maatwebsite\Excel\Facades\Excel;
# 
# class ReportController extends Controller
# {
#     public function __construct(private readonly AnalyticsService $analytics)
#     {
#     }
# 
#     public function index(Request $request): \Illuminate\View\View
#     {
#         $user = $request->user();
# 
#         return view('reports.index', [
#             'user' => $user,
#             'summary' => $this->analytics->summary($user),
#             'readinessKategori' => $this->analytics->readinessPerKategori($user),
#             'mttr' => $this->analytics->mttr($user),
#         ]);
#     }
# 
#     public function exportExcel(Request $request)
#     {
#         $user = $request->user();
#         $filters = $request->validate([
#             'dari' => ['nullable', 'date'],
#             'sampai' => ['nullable', 'date'],
#             'status' => ['nullable', 'in:open,assigned,in_progress,pending_part,resolved,closed,rejected'],
#         ]);
# 
#         return Excel::download(
#             new LaporanMultiSheet($user, $filters),
#             'laporan-sarpras-kai-'.now()->format('Ymd-His').'.xlsx'
#         );
#     }
# 
#     public function exportPdf(Request $request)
#     {
#         $user = $request->user();
#         $filters = $request->validate([
#             'dari' => ['nullable', 'date'],
#             'sampai' => ['nullable', 'date'],
#             'status' => ['nullable', 'in:open,assigned,in_progress,pending_part,resolved,closed,rejected'],
#         ]);
# 
#         $summary = $this->analytics->summary($user);
#         $readinessKategori = $this->analytics->readinessPerKategori($user);
#         $readinessRangkaian = $this->analytics->readinessPerRangkaian($user);
#         $mttr = $this->analytics->mttr($user);
#         $topAssets = $this->analytics->topAssets($user);
# 
#         $criticalTickets = Ticket::query()
#             ->with(['aset.kategori:id,nama_kategori', 'aset.unitInduk:id,nama_unit', 'teknisi:id,nama_lengkap', 'pelapor:id,nama_lengkap'])
#             ->when($user->role !== 'manajemen', fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
#             ->when(! empty($filters['dari']), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['dari']))
#             ->when(! empty($filters['sampai']), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['sampai']))
#             ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status_tiket', $filters['status']))
#             ->where(fn (Builder $q) => $q->where('urgensi', 'critical')->orWhere('is_escalated', true))
#             ->whereNotIn('status_tiket', ['closed', 'rejected'])
#             ->latest('id')
#             ->limit(25)
#             ->get();
# 
#         $signer = $user->role === 'manajemen' ? $user : \App\Models\User::query()
#             ->where('role', 'manajemen')
#             ->where('is_active', true)
#             ->where(fn (Builder $q) => $q->where('unit_kerja_id', $user->unit_kerja_id)->orWhereHas('unitKerja', fn (Builder $u) => $u->where('tipe_unit', 'pusat')))
#             ->first();
# 
#         $pdf = Pdf::loadView('reports.pdf.laporan', [
#             'user' => $user,
#             'summary' => $summary,
#             'readinessKategori' => $readinessKategori,
#             'readinessRangkaian' => $readinessRangkaian,
#             'mttr' => $mttr,
#             'topAssets' => $topAssets,
#             'criticalTickets' => $criticalTickets,
#             'signer' => $signer,
#             'generatedAt' => now()->locale('id')->translatedFormat('d F Y H:i'),
#         ])->setPaper('a4', 'portrait');
# 
#         return $pdf->download('laporan-eksekutif-sarpras-kai-'.now()->format('Ymd-His').'.pdf');
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Controllers/TicketController.php
# ======================================================================
# <?php
# 
# namespace App\Http\Controllers;
# 
# use App\Http\Requests\StoreTicketRequest;
# use App\Http\Requests\UpdateTicketStatusRequest;
# use App\Models\AsetSarpras;
# use App\Models\Ticket;
# use App\Models\User;
# use App\Services\TicketService;
# use Illuminate\Http\JsonResponse;
# use Illuminate\Http\RedirectResponse;
# use Illuminate\Http\Request;
# use Illuminate\Support\Facades\Storage;
# use Illuminate\Support\Facades\Validator;
# use Illuminate\Validation\ValidationException;
# use Illuminate\View\View;
# 
# class TicketController extends Controller
# {
#     public function __construct(private readonly TicketService $tickets) {}
# 
#     public function index(Request $request): View
#     {
#         $user = $request->user();
#         $active = $request->string('status', 'aktif')->toString();
# 
#         $query = Ticket::query()->with(['aset:id,kode_sarpras,nama_aset,unit_induk_id', 'aset.unitInduk:id,nama_unit', 'teknisi:id,nama_lengkap'])
#             ->when($active === 'aktif', fn ($q) => $q->whereNotIn('status_tiket', ['closed', 'rejected']))
#             ->when($active === 'selesai', fn ($q) => $q->whereIn('status_tiket', ['closed', 'rejected']))
#             ->when($request->filled('q'), function ($q) use ($request) {
#                 $term = $request->string('q')->toString();
#                 $q->where(fn ($inner) => $inner
#                     ->where('nomor_tiket', 'like', "%{$term}%")
#                     ->orWhere('judul_keluhan', 'like', "%{$term}%")
#                     ->orWhereHas('aset', fn ($a) => $a->where('kode_sarpras', 'like', "%{$term}%")));
#             })
#             ->when($user->role === 'tka', fn ($q) => $q->where('teknisi_id', $user->id))
#             ->when($user->role === 'admin', fn ($q) => $q->whereHas('aset', fn ($a) => $a->where('unit_induk_id', $user->unit_kerja_id)))
#             ->latest('id');
# 
#         return view('tickets.index', [
#             'tickets' => $query->paginate(20)->withQueryString(),
#             'active' => $active,
#         ]);
#     }
# 
#     public function create(Request $request): View
#     {
#         $user = $request->user();
#         $asset = null;
# 
#         if ($request->filled('aset')) {
#             $asset = $this->findAccessibleAsset($request->string('aset')->toString(), $user);
#         }
# 
#         return view('tickets.create', [
#             'user' => $user,
#             'asset' => $asset,
#             'activeTicket' => $asset ? $this->tickets->activeTicketFor($asset) : null,
#         ]);
#     }
# 
#     public function store(StoreTicketRequest $request): RedirectResponse
#     {
#         $asset = $this->findAccessibleAsset($request->string('aset_id')->toString(), $request->user());
# 
#         if ($this->tickets->activeTicketFor($asset) && ! $request->boolean('konfirmasi_duplikat')) {
#             throw ValidationException::withMessages([
#                 'konfirmasi_duplikat' => 'Aset memiliki tiket aktif. Konfirmasi untuk membuat tiket tambahan.',
#             ]);
#         }
# 
#         $ticket = $this->tickets->create(
#             $request->user(),
#             $asset,
#             $request->validated(),
#             $request->file('foto_awal'),
#         );
# 
#         if ($request->expectsJson()) {
#             return response()->json([
#                 'redirect' => route('tickets.show', $ticket),
#                 'nomor_tiket' => $ticket->nomor_tiket,
#             ], 201);
#         }
# 
#         return redirect()
#             ->route('tickets.show', $ticket)
#             ->with('status', "Tiket {$ticket->nomor_tiket} dibuat.");
#     }
# 
#     public function show(Request $request, Ticket $ticket): View
#     {
#         $this->authorizeTicket($request, $ticket);
# 
#         $ticket->load([
#             'aset.kategori',
#             'aset.unitInduk',
#             'pelapor:id,nama_lengkap,nipp',
#             'teknisi:id,nama_lengkap,nipp',
#             'adminVerifikator:id,nama_lengkap',
#             'logs.user:id,nama_lengkap,nipp',
#             'handovers.dariTeknisi:id,nama_lengkap',
#             'handovers.keTeknisi:id,nama_lengkap',
#         ]);
# 
#         return view('tickets.show', [
#             'ticket' => $ticket,
#             'activeTicket' => $this->tickets->activeTicketFor($ticket->aset, $ticket->id),
#             'teknisiList' => User::query()
#                 ->where('role', 'tka')
#                 ->where('is_active', true)
#                 ->where('id', '!=', $request->user()->id)
#                 ->where('unit_kerja_id', $ticket->aset->unit_induk_id)
#                 ->orderBy('nama_lengkap')
#                 ->get(['id', 'nama_lengkap', 'nipp']),
#             'canUpdate' => $this->canUpdate($request->user(), $ticket),
#             'availableTransitions' => $this->canUpdate($request->user(), $ticket)
#                 ? $this->tickets->availableTransitions($request->user(), $ticket) : [],
#         ]);
#     }
# 
#     public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): RedirectResponse
#     {
#         $this->authorizeTicket($request, $ticket);
# 
#         $this->tickets->transition(
#             $request->user(),
#             $ticket,
#             $request->string('status_tiket')->toString(),
#             $request->validated(),
#             $request->file('foto_akhir'),
#         );
# 
#         return redirect()->route('tickets.show', $ticket)->with('status', 'Status tiket diperbarui.');
#     }
# 
#     public function handover(Request $request, Ticket $ticket): RedirectResponse
#     {
#         $this->authorizeTicket($request, $ticket);
# 
#         $data = $request->validate([
#             'ke_teknisi_id' => ['required', 'exists:users,id'],
#             'progres_terakhir' => ['required', 'string', 'max:2000'],
#         ]);
# 
#         $data['ke_teknisi_id'] = User::query()
#             ->whereKey($data['ke_teknisi_id'])
#             ->where('role', 'tka')
#             ->where('is_active', true)
#             ->value('id');
# 
#         if (! $data['ke_teknisi_id']) {
#             return back()->withErrors(['ke_teknisi_id' => 'Teknisi tujuan tidak valid.']);
#         }
# 
#         $this->tickets->handover($request->user(), $ticket, (int) $data['ke_teknisi_id'], $data['progres_terakhir']);
# 
#         return redirect()->route('tickets.show', $ticket)->with('status', 'Tiket diserahkan ke teknisi berikutnya.');
#     }
# 
#     public function acceptHandover(Request $request, Ticket $ticket): RedirectResponse
#     {
#         $this->authorizeTicket($request, $ticket);
#         $this->tickets->acceptLatestHandover($request->user(), $ticket);
# 
#         return redirect()->route('tickets.show', $ticket)->with('status', 'Serah terima diterima.');
#     }
# 
#     public function checkActive(Request $request): JsonResponse
#     {
#         $asset = $this->findAccessibleAsset($request->string('kode_sarpras')->toString(), $request->user());
#         $active = $this->tickets->activeTicketFor($asset);
# 
#         return response()->json([
#             'aset' => [
#                 'id' => $asset->id,
#                 'kode_sarpras' => $asset->kode_sarpras,
#                 'nama_aset' => $asset->nama_aset,
#                 'status_kondisi' => $asset->status_kondisi,
#                 'unit' => $asset->unitInduk?->nama_unit,
#             ],
#             'duplikat' => $active !== null,
#             'ticket' => $active ? [
#                 'id' => $active->id,
#                 'nomor_tiket' => $active->nomor_tiket,
#                 'status_tiket' => $active->status_tiket,
#                 'judul_keluhan' => $active->judul_keluhan,
#                 'url' => route('tickets.show', $active),
#             ] : null,
#         ]);
#     }
# 
#     public function uploadWatermarked(Request $request): JsonResponse
#     {
#         $data = $request->validate([
#             'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
#         ]);
# 
#         $path = $data['file']->store('tickets/awal', 'public');
# 
#         return response()->json(['path' => $path, 'url' => Storage::disk('public')->url($path)]);
#     }
# 
#     private function findAccessibleAsset(string $key, User $user): AsetSarpras
#     {
#         $validator = Validator::make(['aset_id' => $key], ['aset_id' => ['required', 'string', 'max:50']]);
# 
#         if ($validator->fails()) {
#             abort(422, 'Kode sarpras tidak valid.');
#         }
# 
#         $asset = AsetSarpras::query()
#             ->with('unitInduk:id,nama_unit')
#             ->where(fn ($q) => $q->where('kode_sarpras', $key)->orWhere('qr_token', $key))
#             ->when($user->role !== 'manajemen', fn ($q) => $q->where('unit_induk_id', $user->unit_kerja_id))
#             ->first();
# 
#         if (! $asset) {
#             abort(404, 'Aset tidak ditemukan atau di luar unit kerja Anda.');
#         }
# 
#         return $asset;
#     }
# 
#     private function authorizeTicket(Request $request, Ticket $ticket): void
#     {
#         $user = $request->user();
# 
#         if ($user->role === 'manajemen') {
#             return;
#         }
# 
#         if ($user->role === 'tka') {
#             $isAssignee = (int) $ticket->teknisi_id === $user->id;
#             $isReporter = (int) $ticket->pelapor_id === $user->id;
#             $hasHandover = $ticket->handovers()
#                 ->where('ke_teknisi_id', $user->id)
#                 ->where('status_handover', 'menunggu_terima')
#                 ->exists();
# 
#             abort_unless(
#                 $isAssignee || $isReporter || $hasHandover,
#                 403,
#                 'Tiket ini bukan bagian dari tugas Anda.'
#             );
# 
#             return;
#         }
# 
#         abort_unless((int) $ticket->aset->unit_induk_id === (int) $user->unit_kerja_id, 403, 'Tiket di luar unit kerja Anda.');
#     }
# 
#     private function canUpdate(User $user, Ticket $ticket): bool
#     {
#         if (in_array($ticket->status_tiket, ['closed', 'rejected'], true)) {
#             return false;
#         }
# 
#         if ($user->role === 'tka') {
#             return (int) $ticket->teknisi_id === $user->id;
#         }
# 
#         if ($user->role === 'manajemen') {
#             return true;
#         }
# 
#         return $user->role === 'admin'
#             && (int) $ticket->aset->unit_induk_id === (int) $user->unit_kerja_id;
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Middleware/EnsureRole.php
# ======================================================================
# <?php
# 
# namespace App\Http\Middleware;
# 
# use Closure;
# use Illuminate\Http\Request;
# use Symfony\Component\HttpFoundation\Response;
# 
# class EnsureRole
# {
#     public function handle(Request $request, Closure $next, string ...$roles): Response
#     {
#         $user = $request->user();
# 
#         if (! $user || ! $user->is_active) {
#             abort(403, 'Akun tidak aktif atau belum login.');
#         }
# 
#         if (! in_array($user->role, $roles, true)) {
#             abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
#         }
# 
#         return $next($request);
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Requests/StoreTicketRequest.php
# ======================================================================
# <?php
# 
# namespace App\Http\Requests;
# 
# use Illuminate\Foundation\Http\FormRequest;
# 
# class StoreTicketRequest extends FormRequest
# {
#     public function authorize(): bool
#     {
#         return $this->user()?->role === 'tka';
#     }
# 
#     public function rules(): array
#     {
#         return [
#             'aset_id' => ['required', 'string', 'max:50'],
#             'judul_keluhan' => ['required', 'string', 'max:200'],
#             'deskripsi_temuan' => ['required', 'string', 'max:3000'],
#             'lokasi_temuan' => ['required', 'string', 'max:200'],
#             'urgensi' => ['required', 'in:low,medium,high,critical'],
#             'dampak_operasi' => ['required', 'in:normal,pembatasan_kecepatan,siap_operasi_terbatas,tidak_laik_operasi'],
#             'foto_awal' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
#             'foto_awal_path' => ['nullable', 'string', 'max:255'],
#             'konfirmasi_duplikat' => ['nullable', 'boolean'],
#         ];
#     }
# 
#     public function messages(): array
#     {
#         return [
#             'aset_id.required' => 'Pilih aset terlebih dahulu.',
#             'foto_awal.max' => 'Ukuran foto maksimal 8 MB.',
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Http/Requests/UpdateTicketStatusRequest.php
# ======================================================================
# <?php
# 
# namespace App\Http\Requests;
# 
# use Illuminate\Foundation\Http\FormRequest;
# 
# class UpdateTicketStatusRequest extends FormRequest
# {
#     public function authorize(): bool
#     {
#         return true;
#     }
# 
#     public function rules(): array
#     {
#         return [
#             'status_tiket' => ['required', 'in:assigned,in_progress,pending_part,resolved,closed,rejected'],
#             'catatan' => ['nullable', 'string', 'max:2000'],
#             'keterangan_pending_part' => ['nullable', 'string', 'max:1000'],
#             'alasan_penolakan' => ['nullable', 'string', 'max:1000'],
#             'teknisi_id' => ['nullable', 'integer', 'exists:users,id'],
#             'foto_akhir' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
#             'foto_akhir_path' => ['nullable', 'string', 'max:255'],
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Imports/AsetSarprasImport.php
# ======================================================================
# <?php
# 
# namespace App\Imports;
# 
# use App\Models\AsetSarpras;
# use App\Models\KategoriSarpras;
# use App\Models\UnitKerja;
# use Illuminate\Support\Collection;
# use Illuminate\Support\Str;
# use Maatwebsite\Excel\Concerns\ToCollection;
# use Maatwebsite\Excel\Concerns\WithHeadingRow;
# 
# class AsetSarprasImport implements ToCollection, WithHeadingRow
# {
#     public const KONDISI = ['bagus', 'cacat_minor', 'butuh_perbaikan', 'dalam_perbaikan', 'afkir'];
# 
#     private int $imported = 0;
# 
#     /** @var array<int, string> */
#     private array $duplicates = [];
# 
#     /** @var array<int, string> */
#     private array $errors = [];
# 
#     public function __construct(private readonly ?int $allowedUnitId = null) {}
# 
#     public function collection(Collection $rows): void
#     {
#         $kategori = KategoriSarpras::query()->pluck('id', 'kode_kategori');
#         $units = UnitKerja::query()->pluck('id', 'kode_unit');
#         $existing = AsetSarpras::query()->pluck('kode_sarpras')->flip()->all();
#         $seen = [];
#         $records = [];
#         $now = now();
# 
#         foreach ($rows as $index => $row) {
#             $baris = $index + 2;
#             $kode = trim((string) ($row['kode_sarpras'] ?? ''));
#             $nama = trim((string) ($row['nama_aset'] ?? ''));
# 
#             if ($kode === '' && $nama === '') {
#                 continue;
#             }
# 
#             if ($kode === '') {
#                 $this->errors[] = "Baris {$baris}: kode_sarpras wajib diisi.";
# 
#                 continue;
#             }
# 
#             if ($nama === '') {
#                 $this->errors[] = "Baris {$baris}: nama_aset wajib diisi.";
# 
#                 continue;
#             }
# 
#             if (isset($existing[$kode]) || isset($seen[$kode])) {
#                 $this->duplicates[] = $kode;
# 
#                 continue;
#             }
# 
#             $kodeKategori = trim((string) ($row['kode_kategori'] ?? ''));
#             $kodeUnit = trim((string) ($row['kode_unit_induk'] ?? ''));
# 
#             if (! isset($kategori[$kodeKategori])) {
#                 $this->errors[] = "Baris {$baris}: kode_kategori '{$kodeKategori}' tidak ditemukan.";
# 
#                 continue;
#             }
# 
#             if (! isset($units[$kodeUnit])) {
#                 $this->errors[] = "Baris {$baris}: kode_unit_induk '{$kodeUnit}' tidak ditemukan.";
# 
#                 continue;
#             }
# 
#             if ($this->allowedUnitId !== null && (int) $units[$kodeUnit] !== $this->allowedUnitId) {
#                 $this->errors[] = "Baris {$baris}: unit di luar unit kerja Anda.";
# 
#                 continue;
#             }
# 
#             $kondisi = $this->normalizeKondisi((string) ($row['status_kondisi'] ?? ''));
# 
#             if ($kondisi === null) {
#                 $this->errors[] = "Baris {$baris}: status_kondisi tidak valid (".implode(', ', self::KONDISI).').';
# 
#                 continue;
#             }
# 
#             $records[] = [
#                 'kode_sarpras' => $kode,
#                 'nama_aset' => $nama,
#                 'kategori_id' => $kategori[$kodeKategori],
#                 'unit_induk_id' => $units[$kodeUnit],
#                 'kode_rangkaian' => $this->nullable($row['kode_rangkaian'] ?? null),
#                 'spesifikasi_singkat' => $this->nullable($row['spesifikasi_singkat'] ?? null),
#                 'status_kondisi' => $kondisi,
#                 'qr_token' => (string) Str::uuid(),
#                 'created_at' => $now,
#                 'updated_at' => $now,
#             ];
# 
#             $seen[$kode] = true;
#         }
# 
#         foreach (array_chunk($records, 200) as $chunk) {
#             AsetSarpras::query()->insert($chunk);
#             $this->imported += count($chunk);
#         }
#     }
# 
#     /**
#      * @return array{imported: int, duplicates: array<int, string>, errors: array<int, string>}
#      */
#     public function stats(): array
#     {
#         return [
#             'imported' => $this->imported,
#             'duplicates' => $this->duplicates,
#             'errors' => $this->errors,
#         ];
#     }
# 
#     private function normalizeKondisi(string $value): ?string
#     {
#         $value = strtolower(trim(str_replace(['-', ' '], '_', $value)));
# 
#         if ($value === '') {
#             return 'bagus';
#         }
# 
#         return in_array($value, self::KONDISI, true) ? $value : null;
#     }
# 
#     private function nullable(mixed $value): ?string
#     {
#         $value = trim((string) ($value ?? ''));
# 
#         return $value === '' ? null : $value;
#     }
# }
# 

# ======================================================================
# FILE: app/Jobs/SendTicketNotification.php
# ======================================================================
# <?php
# 
# namespace App\Jobs;
# 
# use App\Mail\TicketNotification;
# use App\Models\EmailNotification;
# use Illuminate\Contracts\Queue\ShouldQueue;
# use Illuminate\Foundation\Queue\Queueable;
# use Illuminate\Support\Facades\Mail;
# use Throwable;
# 
# class SendTicketNotification implements ShouldQueue
# {
#     use Queueable;
# 
#     public int $tries = 3;
# 
#     public int $backoff = 30;
# 
#     public function __construct(public readonly int $notificationId)
#     {
#     }
# 
#     public function handle(): void
#     {
#         $record = EmailNotification::query()->with('ticket')->find($this->notificationId);
# 
#         if (! $record || ! $record->ticket) {
#             return;
#         }
# 
#         $ticket = $record->ticket->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);
# 
#         try {
#             Mail::to($record->to_email)->send(new TicketNotification(
#                 $ticket,
#                 $record->tipe,
#                 $record->subject,
#                 $record->body,
#             ));
# 
#             $record->forceFill(['status' => 'sent', 'sent_at' => now(), 'error_message' => null])->save();
#         } catch (Throwable $e) {
#             $record->forceFill(['status' => 'failed', 'error_message' => $e->getMessage()])->save();
# 
#             throw $e;
#         }
#     }
# 
#     public function failed(Throwable $exception): void
#     {
#         EmailNotification::query()
#             ->whereKey($this->notificationId)
#             ->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
#     }
# }
# 

# ======================================================================
# FILE: app/Mail/TicketNotification.php
# ======================================================================
# <?php
# 
# namespace App\Mail;
# 
# use App\Models\Ticket;
# use Illuminate\Mail\Mailable;
# use Illuminate\Mail\Mailables\Content;
# use Illuminate\Mail\Mailables\Envelope;
# 
# class TicketNotification extends Mailable
# {
#     public function __construct(
#         public readonly Ticket $ticket,
#         public readonly string $tipe,
#         public readonly string $judul,
#         public readonly string $keterangan,
#     ) {
#     }
# 
#     public function envelope(): Envelope
#     {
#         return new Envelope(
#             subject: '['.strtoupper($this->tipe).'] '.$this->judul.' - '.$this->ticket->nomor_tiket,
#         );
#     }
# 
#     public function content(): Content
#     {
#         return new Content(
#             view: 'mail.ticket',
#         );
#     }
# }
# 

# ======================================================================
# FILE: app/Models/AsetSarpras.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# use Illuminate\Database\Eloquent\Relations\HasMany;
# use Illuminate\Support\Str;
# 
# #[Fillable([
#     'kode_sarpras',
#     'nama_aset',
#     'kategori_id',
#     'unit_induk_id',
#     'kode_rangkaian',
#     'spesifikasi_singkat',
#     'jadwal_perawatan_berikutnya',
#     'status_kondisi',
#     'qr_token',
# ])]
# class AsetSarpras extends Model
# {
#     protected $table = 'aset_sarpras';
# 
#     protected function casts(): array
#     {
#         return [
#             'jadwal_perawatan_berikutnya' => 'date',
#         ];
#     }
# 
#     protected static function booted(): void
#     {
#         static::creating(function (AsetSarpras $aset) {
#             if (blank($aset->qr_token)) {
#                 $aset->qr_token = (string) Str::uuid();
#             }
#         });
#     }
# 
#     public function kategori(): BelongsTo
#     {
#         return $this->belongsTo(KategoriSarpras::class, 'kategori_id');
#     }
# 
#     public function unitInduk(): BelongsTo
#     {
#         return $this->belongsTo(UnitKerja::class, 'unit_induk_id');
#     }
# 
#     public function tickets(): HasMany
#     {
#         return $this->hasMany(Ticket::class, 'aset_id');
#     }
# 
#     public function inspeksiRutin(): HasMany
#     {
#         return $this->hasMany(InspeksiRutin::class, 'aset_id');
#     }
# }
# 

# ======================================================================
# FILE: app/Models/EmailNotification.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# 
# #[Fillable([
#     'ticket_id',
#     'user_id',
#     'to_email',
#     'tipe',
#     'subject',
#     'body',
#     'status',
#     'sent_at',
#     'error_message',
# ])]
# class EmailNotification extends Model
# {
#     protected $table = 'email_notifications';
# 
#     protected function casts(): array
#     {
#         return [
#             'sent_at' => 'datetime',
#         ];
#     }
# 
#     public function ticket(): BelongsTo
#     {
#         return $this->belongsTo(Ticket::class);
#     }
# 
#     public function user(): BelongsTo
#     {
#         return $this->belongsTo(User::class);
#     }
# }
# 

# ======================================================================
# FILE: app/Models/InspeksiDetail.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# 
# #[Fillable([
#     'inspeksi_rutin_id',
#     'item_checklist',
#     'hasil',
#     'keterangan',
#     'foto',
#     'ticket_id',
# ])]
# class InspeksiDetail extends Model
# {
#     protected $table = 'inspeksi_detail';
# 
#     public function inspeksiRutin(): BelongsTo
#     {
#         return $this->belongsTo(InspeksiRutin::class);
#     }
# 
#     public function ticket(): BelongsTo
#     {
#         return $this->belongsTo(Ticket::class);
#     }
# }
# 

# ======================================================================
# FILE: app/Models/InspeksiRutin.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# use Illuminate\Database\Eloquent\Relations\HasMany;
# 
# #[Fillable([
#     'nomor_inspeksi',
#     'aset_id',
#     'tka_id',
#     'tanggal_inspeksi',
#     'shift',
#     'lokasi',
#     'catatan',
#     'status',
# ])]
# class InspeksiRutin extends Model
# {
#     protected $table = 'inspeksi_rutin';
# 
#     protected function casts(): array
#     {
#         return [
#             'tanggal_inspeksi' => 'date',
#         ];
#     }
# 
#     public function aset(): BelongsTo
#     {
#         return $this->belongsTo(AsetSarpras::class, 'aset_id');
#     }
# 
#     public function tka(): BelongsTo
#     {
#         return $this->belongsTo(User::class, 'tka_id');
#     }
# 
#     public function details(): HasMany
#     {
#         return $this->hasMany(InspeksiDetail::class);
#     }
# }
# 

# ======================================================================
# FILE: app/Models/KategoriSarpras.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\HasMany;
# 
# #[Fillable(['kode_kategori', 'nama_kategori', 'kelompok_aset', 'deskripsi'])]
# class KategoriSarpras extends Model
# {
#     protected $table = 'kategori_sarpras';
# 
#     public function asetSarpras(): HasMany
#     {
#         return $this->hasMany(AsetSarpras::class, 'kategori_id');
#     }
# }
# 

# ======================================================================
# FILE: app/Models/Ticket.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# use Illuminate\Database\Eloquent\Relations\HasMany;
# 
# #[Fillable([
#     'nomor_tiket',
#     'aset_id',
#     'pelapor_id',
#     'admin_verifikator_id',
#     'teknisi_id',
#     'sumber_tiket',
#     'judul_keluhan',
#     'deskripsi_temuan',
#     'lokasi_temuan',
#     'urgensi',
#     'dampak_operasi',
#     'status_tiket',
#     'keterangan_pending_part',
#     'catatan_perbaikan',
#     'alasan_penolakan',
#     'foto_awal',
#     'foto_akhir',
#     'is_escalated',
#     'batas_sla',
#     'waktu_assigned',
#     'waktu_mulai_kerja',
#     'waktu_resolved',
#     'waktu_closed',
# ])]
# class Ticket extends Model
# {
#     protected $table = 'tickets';
# 
#     protected function casts(): array
#     {
#         return [
#             'is_escalated' => 'boolean',
#             'batas_sla' => 'datetime',
#             'waktu_assigned' => 'datetime',
#             'waktu_mulai_kerja' => 'datetime',
#             'waktu_resolved' => 'datetime',
#             'waktu_closed' => 'datetime',
#         ];
#     }
# 
#     public function isSlaBreached(): bool
#     {
#         if (! $this->batas_sla) {
#             return false;
#         }
# 
#         if ($this->status_tiket === 'rejected') {
#             return false;
#         }
# 
#         $end = in_array($this->status_tiket, ['resolved', 'closed'], true)
#             ? ($this->waktu_resolved ?? $this->waktu_closed)
#             : now();
# 
#         return $end !== null && $end->gt($this->batas_sla);
#     }
# 
#     public function aset(): BelongsTo
#     {
#         return $this->belongsTo(AsetSarpras::class, 'aset_id');
#     }
# 
#     public function pelapor(): BelongsTo
#     {
#         return $this->belongsTo(User::class, 'pelapor_id');
#     }
# 
#     public function adminVerifikator(): BelongsTo
#     {
#         return $this->belongsTo(User::class, 'admin_verifikator_id');
#     }
# 
#     public function teknisi(): BelongsTo
#     {
#         return $this->belongsTo(User::class, 'teknisi_id');
#     }
# 
#     public function logs(): HasMany
#     {
#         return $this->hasMany(TicketLog::class);
#     }
# 
#     public function handovers(): HasMany
#     {
#         return $this->hasMany(TicketHandover::class);
#     }
# 
#     public function inspeksiDetail(): HasMany
#     {
#         return $this->hasMany(InspeksiDetail::class);
#     }
# }
# 

# ======================================================================
# FILE: app/Models/TicketHandover.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# 
# #[Fillable([
#     'ticket_id',
#     'dari_teknisi_id',
#     'ke_teknisi_id',
#     'progres_terakhir',
#     'status_handover',
#     'waktu_handover',
# ])]
# class TicketHandover extends Model
# {
#     protected $table = 'ticket_handovers';
# 
#     protected function casts(): array
#     {
#         return [
#             'waktu_handover' => 'datetime',
#         ];
#     }
# 
#     public function ticket(): BelongsTo
#     {
#         return $this->belongsTo(Ticket::class);
#     }
# 
#     public function dariTeknisi(): BelongsTo
#     {
#         return $this->belongsTo(User::class, 'dari_teknisi_id');
#     }
# 
#     public function keTeknisi(): BelongsTo
#     {
#         return $this->belongsTo(User::class, 'ke_teknisi_id');
#     }
# }
# 

# ======================================================================
# FILE: app/Models/TicketLog.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# 
# #[Fillable([
#     'ticket_id',
#     'user_id',
#     'status_sebelum',
#     'status_sesudah',
#     'catatan_aktivitas',
#     'foto_lampiran',
# ])]
# class TicketLog extends Model
# {
#     public $timestamps = false;
# 
#     protected $table = 'ticket_logs';
# 
#     protected function casts(): array
#     {
#         return [
#             'created_at' => 'datetime',
#         ];
#     }
# 
#     public function ticket(): BelongsTo
#     {
#         return $this->belongsTo(Ticket::class);
#     }
# 
#     public function user(): BelongsTo
#     {
#         return $this->belongsTo(User::class);
#     }
# }
# 

# ======================================================================
# FILE: app/Models/UnitKerja.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Factories\HasFactory;
# use Illuminate\Database\Eloquent\Model;
# use Illuminate\Database\Eloquent\Relations\HasMany;
# 
# #[Fillable(['kode_unit', 'nama_unit', 'wilayah_daop', 'tipe_unit'])]
# class UnitKerja extends Model
# {
#     use HasFactory;
# 
#     protected $table = 'unit_kerja';
# 
#     public function users(): HasMany
#     {
#         return $this->hasMany(User::class, 'unit_kerja_id');
#     }
# 
#     public function asetSarpras(): HasMany
#     {
#         return $this->hasMany(AsetSarpras::class, 'unit_induk_id');
#     }
# }
# 

# ======================================================================
# FILE: app/Models/User.php
# ======================================================================
# <?php
# 
# namespace App\Models;
# 
# use Database\Factories\UserFactory;
# use Illuminate\Database\Eloquent\Attributes\Fillable;
# use Illuminate\Database\Eloquent\Attributes\Hidden;
# use Illuminate\Database\Eloquent\Factories\HasFactory;
# use Illuminate\Database\Eloquent\Relations\BelongsTo;
# use Illuminate\Database\Eloquent\Relations\HasMany;
# use Illuminate\Foundation\Auth\User as Authenticatable;
# use Illuminate\Notifications\Notifiable;
# 
# #[Fillable([
#     'nipp',
#     'nama_lengkap',
#     'email',
#     'no_hp',
#     'password',
#     'role',
#     'spesialisasi_tka',
#     'unit_kerja_id',
#     'is_active',
# ])]
# #[Hidden(['password', 'remember_token'])]
# class User extends Authenticatable
# {
#     /** @use HasFactory<UserFactory> */
#     use HasFactory, Notifiable;
# 
#     protected function casts(): array
#     {
#         return [
#             'password' => 'hashed',
#             'is_active' => 'boolean',
#         ];
#     }
# 
#     public function unitKerja(): BelongsTo
#     {
#         return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
#     }
# 
#     public function ticketsDilaporkan(): HasMany
#     {
#         return $this->hasMany(Ticket::class, 'pelapor_id');
#     }
# 
#     public function ticketsDiverifikasi(): HasMany
#     {
#         return $this->hasMany(Ticket::class, 'admin_verifikator_id');
#     }
# 
#     public function ticketsDitugaskan(): HasMany
#     {
#         return $this->hasMany(Ticket::class, 'teknisi_id');
#     }
# 
#     public function ticketLogs(): HasMany
#     {
#         return $this->hasMany(TicketLog::class);
#     }
# 
#     public function handoverDari(): HasMany
#     {
#         return $this->hasMany(TicketHandover::class, 'dari_teknisi_id');
#     }
# 
#     public function handoverKe(): HasMany
#     {
#         return $this->hasMany(TicketHandover::class, 'ke_teknisi_id');
#     }
# 
#     public function inspeksiRutin(): HasMany
#     {
#         return $this->hasMany(InspeksiRutin::class, 'tka_id');
#     }
# }
# 

# ======================================================================
# FILE: app/Providers/AppServiceProvider.php
# ======================================================================
# <?php
# 
# namespace App\Providers;
# 
# use Illuminate\Support\ServiceProvider;
# 
# class AppServiceProvider extends ServiceProvider
# {
#     /**
#      * Register any application services.
#      */
#     public function register(): void
#     {
#         //
#     }
# 
#     /**
#      * Bootstrap any application services.
#      */
#     public function boot(): void
#     {
#         //
#     }
# }
# 

# ======================================================================
# FILE: app/Services/AnalyticsService.php
# ======================================================================
# <?php
# 
# namespace App\Services;
# 
# use App\Models\AsetSarpras;
# use App\Models\KategoriSarpras;
# use App\Models\Ticket;
# use App\Models\TicketLog;
# use App\Models\User;
# use Illuminate\Database\Eloquent\Builder;
# use Illuminate\Support\Carbon;
# use Illuminate\Support\Facades\DB;
# 
# class AnalyticsService
# {
#     public function assets(User $user): Builder
#     {
#         return AsetSarpras::query()->when(
#             $user->role !== 'manajemen',
#             fn (Builder $q) => $q->where('unit_induk_id', $user->unit_kerja_id),
#         );
#     }
# 
#     public function tickets(User $user): Builder
#     {
#         return Ticket::query()->when(
#             $user->role !== 'manajemen',
#             fn (Builder $q) => $q->whereHas('aset', fn (Builder $a) => $a->where('unit_induk_id', $user->unit_kerja_id)),
#         )->when($user->role === 'tka', fn (Builder $q) => $q->where('teknisi_id', $user->id));
#     }
# 
#     /**
#      * @return array<int, array{nama: string, total: int, bagus: int, perlu: int, kesiapan: float}>
#      */
#     public function readinessPerKategori(User $user): array
#     {
#         $rows = $this->assets($user)
#             ->select([
#                 'kategori_id',
#                 DB::raw('COUNT(*) as total'),
#                 DB::raw("SUM(CASE WHEN status_kondisi = 'bagus' THEN 1 ELSE 0 END) as bagus"),
#                 DB::raw("SUM(CASE WHEN status_kondisi IN ('cacat_minor','butuh_perbaikan','dalam_perbaikan') THEN 1 ELSE 0 END) as perlu"),
#                 DB::raw("SUM(CASE WHEN status_kondisi = 'afkir' THEN 1 ELSE 0 END) as afkir"),
#             ])
#             ->groupBy('kategori_id')
#             ->get();
# 
#         $names = KategoriSarpras::query()->pluck('nama_kategori', 'id');
# 
#         return $rows
#             ->map(function ($row) use ($names) {
#                 $total = (int) $row->total;
# 
#                 return [
#                     'nama' => $names[$row->kategori_id] ?? 'Tanpa kategori',
#                     'total' => $total,
#                     'bagus' => (int) $row->bagus,
#                     'perlu' => (int) $row->perlu,
#                     'afkir' => (int) $row->afkir,
#                     'kesiapan' => $total > 0 ? round(((int) $row->bagus / $total) * 100, 1) : 0.0,
#                 ];
#             })
#             ->sortByDesc('total')
#             ->values()
#             ->all();
#     }
# 
#     /**
#      * Kesiapan operasi per rangkaian (hanya aset yang punya kode rangkaian).
#      *
#      * @return array<int, array{rangkaian: string, total: int, bagus: int, kesiapan: float}>
#      */
#     public function readinessPerRangkaian(User $user): array
#     {
#         return $this->assets($user)
#             ->whereNotNull('kode_rangkaian')
#             ->where('kode_rangkaian', '!=', '')
#             ->select([
#                 'kode_rangkaian',
#                 DB::raw('COUNT(*) as total'),
#                 DB::raw("SUM(CASE WHEN status_kondisi = 'bagus' THEN 1 ELSE 0 END) as bagus"),
#             ])
#             ->groupBy('kode_rangkaian')
#             ->orderBy('kode_rangkaian')
#             ->get()
#             ->map(function ($row) {
#                 $total = (int) $row->total;
# 
#                 return [
#                     'rangkaian' => (string) $row->kode_rangkaian,
#                     'total' => $total,
#                     'bagus' => (int) $row->bagus,
#                     'kesiapan' => $total > 0 ? round(((int) $row->bagus / $total) * 100, 1) : 0.0,
#                 ];
#             })
#             ->all();
#     }
# 
#     /**
#      * @return array{labels: array<int, string>, masuk: array<int, int>, selesai: array<int, int>}
#      */
#     public function monthlyTrend(User $user, int $months = 6): array
#     {
#         $start = now()->startOfMonth()->subMonths($months - 1);
# 
#         $created = $this->tickets($user)
#             ->where('created_at', '>=', $start)
#             ->get(['created_at'])
#             ->groupBy(fn (Ticket $ticket) => $ticket->created_at->format('Y-m'))
#             ->map->count();
# 
#         $closed = $this->tickets($user)
#             ->whereNotNull('waktu_closed')
#             ->where('waktu_closed', '>=', $start)
#             ->get(['waktu_closed'])
#             ->groupBy(fn (Ticket $ticket) => $ticket->waktu_closed->format('Y-m'))
#             ->map->count();
# 
#         $labels = [];
#         $masuk = [];
#         $selesai = [];
# 
#         for ($i = 0; $i < $months; $i++) {
#             $month = (clone $start)->addMonths($i);
#             $key = $month->format('Y-m');
# 
#             $labels[] = $month->locale('id')->translatedFormat('M Y');
#             $masuk[] = (int) ($created[$key] ?? 0);
#             $selesai[] = (int) ($closed[$key] ?? 0);
#         }
# 
#         return ['labels' => $labels, 'masuk' => $masuk, 'selesai' => $selesai];
#     }
# 
#     /**
#      * @return array<int, array{kode: string, nama: string, rangkaian: ?string, jumlah: int, aktif: int}>
#      */
#     public function topAssets(User $user, int $limit = 10): array
#     {
#         return $this->tickets($user)
#             ->select(['aset_id', DB::raw('COUNT(*) as jumlah'), DB::raw("SUM(CASE WHEN status_tiket NOT IN ('closed','rejected') THEN 1 ELSE 0 END) as aktif")])
#             ->groupBy('aset_id')
#             ->orderByDesc('jumlah')
#             ->limit($limit)
#             ->with('aset:id,kode_sarpras,nama_aset,kode_rangkaian')
#             ->get()
#             ->map(fn (Ticket $row) => [
#                 'kode' => $row->aset?->kode_sarpras ?? '-',
#                 'nama' => $row->aset?->nama_aset ?? '-',
#                 'rangkaian' => $row->aset?->kode_rangkaian,
#                 'jumlah' => (int) $row->jumlah,
#                 'aktif' => (int) $row->aktif,
#             ])
#             ->all();
#     }
# 
#     /**
#      * Tiket yang tertahan menunggu suku cadang (pending part).
#      *
#      * @return array<int, array<string, mixed>>
#      */
#     public function pendingPartTickets(User $user, int $limit = 20): array
#     {
#         $tickets = $this->tickets($user)
#             ->where('status_tiket', 'pending_part')
#             ->with([
#                 'aset:id,kode_sarpras,nama_aset,unit_induk_id',
#                 'aset.unitInduk:id,nama_unit',
#                 'teknisi:id,nama_lengkap',
#             ])
#             ->orderByDesc('updated_at')
#             ->limit($limit)
#             ->get();
# 
#         if ($tickets->isEmpty()) {
#             return [];
#         }
# 
#         $sejak = TicketLog::query()
#             ->whereIn('ticket_id', $tickets->pluck('id'))
#             ->where('status_sesudah', 'pending_part')
#             ->selectRaw('ticket_id, MAX(created_at) as waktu')
#             ->groupBy('ticket_id')
#             ->pluck('waktu', 'ticket_id');
# 
#         return $tickets->map(function (Ticket $ticket) use ($sejak) {
#             $since = $sejak[$ticket->id] ?? $ticket->waktu_mulai_kerja ?? $ticket->created_at;
#             $since = Carbon::parse($since);
# 
#             $totalJam = (int) floor($since->diffInMinutes(now()) / 60);
#             $hari = intdiv($totalJam, 24);
#             $jam = $totalJam % 24;
# 
#             return [
#                 'id' => $ticket->id,
#                 'nomor_tiket' => $ticket->nomor_tiket,
#                 'kode_sarpras' => $ticket->aset?->kode_sarpras,
#                 'nama_aset' => $ticket->aset?->nama_aset,
#                 'keterangan' => $ticket->keterangan_pending_part,
#                 'unit' => $ticket->aset?->unitInduk?->nama_unit,
#                 'teknisi' => $ticket->teknisi?->nama_lengkap,
#                 'sejak' => $since->format('Y-m-d H:i'),
#                 'hari' => $hari,
#                 'jam' => $jam,
#                 'durasi' => $hari > 0 ? "{$hari} hari {$jam} jam" : "{$jam} jam",
#                 'total_jam' => $totalJam,
#             ];
#         })->all();
#     }
# 
#     public function pendingPartCount(User $user): int
#     {
#         return $this->tickets($user)->where('status_tiket', 'pending_part')->count();
#     }
# 
#     /**
#      * @return array{akhir: float, dari_lapor: float, sampel: int, tercepat_jam: float, terlama_jam: float}
#      */
#     public function mttr(User $user): array
#     {
#         $resolved = $this->tickets($user)
#             ->whereNotNull('waktu_resolved')
#             ->whereNotNull('waktu_mulai_kerja')
#             ->get(['waktu_mulai_kerja', 'waktu_resolved', 'created_at']);
# 
#         if ($resolved->isEmpty()) {
#             return ['akhir' => 0.0, 'dari_lapor' => 0.0, 'sampel' => 0, 'tercepat_jam' => 0.0, 'terlama_jam' => 0.0];
#         }
# 
#         $durasiKerja = $resolved->map(fn (Ticket $t) => $t->waktu_mulai_kerja->diffInMinutes($t->waktu_resolved) / 60);
#         $durasiTotal = $resolved->map(fn (Ticket $t) => $t->created_at->diffInMinutes($t->waktu_resolved) / 60);
# 
#         return [
#             'akhir' => round($durasiKerja->avg(), 2),
#             'dari_lapor' => round($durasiTotal->avg(), 2),
#             'sampel' => $resolved->count(),
#             'tercepat_jam' => round($durasiKerja->min(), 2),
#             'terlama_jam' => round($durasiKerja->max(), 2),
#         ];
#     }
# 
#     /**
#      * @return array<string, mixed>
#      */
#     public function summary(User $user): array
#     {
#         $assets = $this->assets($user);
#         $totalAssets = (clone $assets)->count();
#         $readyAssets = (clone $assets)->where('status_kondisi', 'bagus')->count();
#         $tickets = $this->tickets($user);
# 
#         return [
#             'total_aset' => $totalAssets,
#             'aset_bagus' => $readyAssets,
#             'aset_perlu' => (clone $assets)->whereIn('status_kondisi', ['cacat_minor', 'butuh_perbaikan', 'dalam_perbaikan'])->count(),
#             'aset_afkir' => (clone $assets)->where('status_kondisi', 'afkir')->count(),
#             'kesiapan_total' => $totalAssets > 0 ? round(($readyAssets / $totalAssets) * 100, 1) : 0.0,
#             'tiket_total' => (clone $tickets)->count(),
#             'tiket_aktif' => (clone $tickets)->whereNotIn('status_tiket', ['closed', 'rejected'])->count(),
#             'tiket_critical_aktif' => (clone $tickets)->whereNotIn('status_tiket', ['closed', 'rejected'])->where('urgensi', 'critical')->count(),
#             'tiket_eskalasi' => (clone $tickets)->where('is_escalated', true)->count(),
#             'tiket_resolved' => (clone $tickets)->where('status_tiket', 'resolved')->count(),
#             'tiket_closed' => (clone $tickets)->where('status_tiket', 'closed')->count(),
#             'sla_terlampaui' => (clone $tickets)
#                 ->whereNotIn('status_tiket', ['closed', 'rejected', 'resolved'])
#                 ->whereNotNull('batas_sla')
#                 ->where('batas_sla', '<', now())
#                 ->count(),
#             'periode' => now()->locale('id')->translatedFormat('F Y'),
#             'dibuat_pada' => Carbon::now()->locale('id')->translatedFormat('d F Y H:i'),
#         ];
#     }
# }
# 

# ======================================================================
# FILE: app/Services/NotificationService.php
# ======================================================================
# <?php
# 
# namespace App\Services;
# 
# use App\Jobs\SendTicketNotification;
# use App\Models\EmailNotification;
# use App\Models\Ticket;
# use App\Models\User;
# use Throwable;
# 
# class NotificationService
# {
#     public function ticketCreated(Ticket $ticket): void
#     {
#         if ($ticket->urgensi !== 'critical') {
#             return;
#         }
# 
#         $recipients = $this->recipients('manajemen', $ticket);
#         $admins = $this->recipients('admin', $ticket);
# 
#         foreach ($recipients->merge($admins)->unique('id') as $user) {
#             $this->send($ticket, $user, 'critical_baru', 'Tiket critical baru',
#                 "Tiket critical {$ticket->nomor_tiket} pada aset {$ticket->aset?->kode_sarpras} baru saja dilaporkan dan membutuhkan perhatian segera.");
#         }
#     }
# 
#     public function ticketAssigned(Ticket $ticket): void
#     {
#         $teknisi = $ticket->teknisi;
# 
#         if (! $teknisi) {
#             return;
#         }
# 
#         $this->send($ticket, $teknisi, 'assigned', 'Tiket ditugaskan kepada Anda',
#             "Tiket {$ticket->nomor_tiket} telah ditugaskan kepada Anda. Segera periksa detail temuan dan mulai pengerjaan.");
#     }
# 
#     public function ticketResolved(Ticket $ticket): void
#     {
#         $recipients = $this->recipients('admin', $ticket)
#             ->merge($this->recipients('manajemen', $ticket))
#             ->merge($ticket->pelapor ? collect([$ticket->pelapor]) : collect());
# 
#         foreach ($recipients->unique('id') as $user) {
#             $this->send($ticket, $user, 'resolved', 'Tiket selesai dikerjakan (resolved)',
#                 "Tiket {$ticket->nomor_tiket} pada aset {$ticket->aset?->kode_sarpras} telah ditandai resolved oleh {$ticket->teknisi?->nama_lengkap}. Menunggu verifikasi akhir admin.");
#         }
#     }
# 
#     public function ticketEscalated(Ticket $ticket, int $jam): void
#     {
#         foreach ($this->recipients('manajemen', $ticket) as $user) {
#             $this->send($ticket, $user, 'eskalasi', 'Eskalasi SLA tiket critical',
#                 "Tiket critical {$ticket->nomor_tiket} sudah berstatus open lebih dari {$jam} jam dan belum ditangani. Tiket telah ditandai eskalaasi dan membutuhkan tindakan manajemen.");
#         }
#     }
# 
#     public function ticketHandover(Ticket $ticket, User $dari, User $ke, string $progres): void
#     {
#         $this->send(
#             $ticket,
#             $ke,
#             'handover',
#             'Permintaan serah terima (handover) tiket',
#             "{$dari->nama_lengkap} mengajukan serah terima tiket {$ticket->nomor_tiket} ({$ticket->aset?->kode_sarpras}) kepada Anda. Progres terakhir: {$progres}"
#         );
#     }
# 
#     private function recipients(string $role, Ticket $ticket)
#     {
#         return User::query()
#             ->where('role', $role)
#             ->where('is_active', true)
#             ->where(function ($query) use ($ticket) {
#                 $query->where('unit_kerja_id', $ticket->aset?->unit_induk_id)
#                     ->orWhereHas('unitKerja', fn ($unit) => $unit->where('tipe_unit', 'pusat'));
#             })
#             ->get();
#     }
# 
#     private function send(Ticket $ticket, User $user, string $tipe, string $judul, string $keterangan): void
#     {
#         try {
#             $record = EmailNotification::query()->create([
#                 'ticket_id' => $ticket->id,
#                 'user_id' => $user->id,
#                 'to_email' => $user->email,
#                 'tipe' => $tipe,
#                 'subject' => '['.strtoupper($tipe).'] '.$judul.' - '.$ticket->nomor_tiket,
#                 'body' => $keterangan,
#                 'status' => 'pending',
#             ]);
# 
#             SendTicketNotification::dispatch($record->id);
#         } catch (Throwable $e) {
#             report($e);
#         }
#     }
# }
# 

# ======================================================================
# FILE: app/Services/TicketService.php
# ======================================================================
# <?php
# 
# namespace App\Services;
# 
# use App\Exceptions\TicketActionException;
# use App\Models\AsetSarpras;
# use App\Models\Ticket;
# use App\Models\TicketHandover;
# use App\Models\TicketLog;
# use App\Models\User;
# use Illuminate\Http\UploadedFile;
# use Illuminate\Support\Facades\DB;
# use Illuminate\Support\Facades\Storage;
# 
# class TicketService
# {
#     private const ALLOWED_TRANSITIONS = [
#         'open' => ['assigned', 'rejected'],
#         'assigned' => ['in_progress', 'pending_part', 'assigned', 'rejected'],
#         'in_progress' => ['pending_part', 'resolved', 'assigned', 'rejected'],
#         'pending_part' => ['in_progress', 'resolved', 'assigned', 'rejected'],
#         'resolved' => ['closed', 'in_progress'],
#     ];
# 
#     private const SLA_HOURS = [
#         'critical' => 4,
#         'high' => 8,
#         'medium' => 24,
#         'low' => 72,
#     ];
# 
#     public function __construct(private readonly NotificationService $notifications) {}
# 
#     public function activeTicketFor(AsetSarpras $asset, ?int $exceptTicketId = null): ?Ticket
#     {
#         return Ticket::query()
#             ->where('aset_id', $asset->id)
#             ->whereNotIn('status_tiket', ['closed', 'rejected'])
#             ->when($exceptTicketId, fn ($q) => $q->whereKeyNot($exceptTicketId))
#             ->orderByDesc('id')
#             ->first();
#     }
# 
#     public function availableTransitions(User $actor, Ticket $ticket): array
#     {
#         $allowed = match ($actor->role) {
#             'tka' => (int) $ticket->teknisi_id === (int) $actor->id ? ['in_progress', 'pending_part', 'resolved'] : [],
#             'admin' => ['assigned', 'in_progress', 'pending_part', 'resolved', 'closed', 'rejected'],
#             'manajemen' => $ticket->status_tiket === 'resolved' ? ['closed', 'in_progress'] : [],
#             default => [],
#         };
# 
#         return array_values(array_intersect(self::ALLOWED_TRANSITIONS[$ticket->status_tiket] ?? [], $allowed));
#     }
# 
#     public function create(User $reporter, AsetSarpras $asset, array $data, ?UploadedFile $photo = null): Ticket
#     {
#         return DB::transaction(function () use ($reporter, $asset, $data, $photo) {
#             $fotoAwal = $this->storePhoto($photo, $data['foto_awal_path'] ?? null, 'tickets/awal');
# 
#             $status = $reporter->role === 'tka' ? 'assigned' : 'open';
#             $teknisiId = $reporter->role === 'tka' ? $reporter->id : null;
#             $penalizedStatus = $data['dampak_operasi'] === 'tidak_laik_operasi';
# 
#             $ticket = Ticket::query()->create([
#                 'nomor_tiket' => $this->nextNomorTiket(),
#                 'aset_id' => $asset->id,
#                 'pelapor_id' => $reporter->id,
#                 'teknisi_id' => $teknisiId,
#                 'sumber_tiket' => $data['sumber_tiket'] ?? 'laporan_temuan',
#                 'judul_keluhan' => $data['judul_keluhan'],
#                 'deskripsi_temuan' => $data['deskripsi_temuan'],
#                 'lokasi_temuan' => $data['lokasi_temuan'],
#                 'urgensi' => $data['urgensi'],
#                 'dampak_operasi' => $data['dampak_operasi'],
#                 'status_tiket' => $status,
#                 'foto_awal' => $fotoAwal,
#                 'batas_sla' => now()->addHours(self::SLA_HOURS[$data['urgensi']]),
#                 'waktu_assigned' => $status === 'assigned' ? now() : null,
#             ]);
# 
#             if ($penalizedStatus && $asset->status_kondisi !== 'afkir') {
#                 $asset->forceFill(['status_kondisi' => 'butuh_perbaikan'])->save();
#             }
# 
#             if ($status === 'assigned') {
#                 $asset->forceFill(['status_kondisi' => $asset->status_kondisi === 'bagus' ? 'dalam_perbaikan' : $asset->status_kondisi])->save();
#             }
# 
#             $this->log($ticket, $reporter, null, $status, $status === 'assigned'
#                 ? 'Tiket dibuat dan ditugaskan ke teknisi pelapor.'
#                 : 'Tiket dibuat, menunggu verifikasi admin.');
# 
#             $ticket->load(['aset.unitInduk', 'teknisi', 'pelapor']);
# 
#             $this->notifications->ticketCreated($ticket);
# 
#             if ($ticket->teknisi_id) {
#                 $this->notifications->ticketAssigned($ticket);
#             }
# 
#             return $ticket;
#         });
#     }
# 
#     public function transition(User $actor, Ticket $ticket, string $to, array $data = [], ?UploadedFile $photo = null): Ticket
#     {
#         $allowed = match ($actor->role) {
#             'tka' => ['in_progress', 'pending_part', 'resolved'],
#             'admin' => ['assigned', 'in_progress', 'pending_part', 'resolved', 'closed', 'rejected'],
#             'manajemen' => $ticket->status_tiket === 'resolved' ? ['closed', 'in_progress'] : [],
#             default => [],
#         };
# 
#         if (! in_array($to, $allowed, true)) {
#             throw new TicketActionException('Role Anda tidak boleh mengubah tiket ke status tersebut.');
#         }
# 
#         if ($actor->role === 'tka' && (int) $ticket->teknisi_id !== (int) $actor->id) {
#             throw new TicketActionException('Tiket ini bukan tugas Anda.');
#         }
# 
#         if (in_array($ticket->status_tiket, ['closed', 'rejected'], true)) {
#             throw new TicketActionException('Tiket sudah selesai dan tidak dapat diubah.');
#         }
# 
#         $allowedNext = self::ALLOWED_TRANSITIONS[$ticket->status_tiket] ?? [];
#         if (! in_array($to, $allowedNext, true)) {
#             throw new TicketActionException("Transisi status dari {$ticket->status_tiket} ke {$to} tidak diizinkan.");
#         }
# 
#         $teknisiBaru = null;
# 
#         if ($to === 'assigned') {
#             $teknisiBaru = User::query()
#                 ->whereKey($data['teknisi_id'] ?? null)
#                 ->where('role', 'tka')
#                 ->where('is_active', true)
#                 ->where('unit_kerja_id', $ticket->aset->unit_induk_id)
#                 ->first();
# 
#             if (! $teknisiBaru) {
#                 throw new TicketActionException('Teknisi tujuan harus TKA aktif di unit aset yang sama.');
#             }
#         }
# 
#         return DB::transaction(function () use ($actor, $ticket, $to, $data, $photo, $teknisiBaru) {
#             $from = $ticket->status_tiket;
#             $fotoAkhir = $this->storePhoto($photo, $data['foto_akhir_path'] ?? null, 'tickets/akhir');
#             $ticket->status_tiket = $to;
# 
#             match ($to) {
#                 'assigned' => $ticket->forceFill([
#                     'teknisi_id' => $teknisiBaru->id,
#                     'admin_verifikator_id' => $actor->role === 'admin' ? $actor->id : $ticket->admin_verifikator_id,
#                     'waktu_assigned' => now(),
#                 ]),
#                 'in_progress' => $ticket->forceFill([
#                     'waktu_mulai_kerja' => $ticket->waktu_mulai_kerja ?? now(),
#                     'waktu_resolved' => $from === 'resolved' ? null : $ticket->waktu_resolved,
#                     'keterangan_pending_part' => null,
#                 ]),
#                 'pending_part' => $ticket->forceFill([
#                     'keterangan_pending_part' => $data['keterangan_pending_part'] ?? null,
#                 ]),
#                 'resolved' => $ticket->forceFill([
#                     'waktu_resolved' => now(),
#                     'catatan_perbaikan' => $data['catatan'] ?? $ticket->catatan_perbaikan,
#                     'foto_akhir' => $fotoAkhir ?? $ticket->foto_akhir,
#                 ]),
#                 'closed' => $ticket->forceFill([
#                     'waktu_closed' => now(),
#                     'admin_verifikator_id' => $actor->role === 'admin' ? $actor->id : $ticket->admin_verifikator_id,
#                 ]),
#                 'rejected' => $ticket->forceFill([
#                     'alasan_penolakan' => $data['alasan_penolakan'] ?? 'Ditolak admin.',
#                     'admin_verifikator_id' => $actor->role === 'admin' ? $actor->id : $ticket->admin_verifikator_id,
#                 ]),
#                 default => null,
#             };
# 
#             $ticket->save();
# 
#             if ($to === 'closed' && ! $this->activeTicketFor($ticket->aset, $ticket->id)) {
#                 $ticket->aset->forceFill([
#                     'status_kondisi' => $ticket->aset->status_kondisi === 'afkir' ? 'afkir' : 'bagus',
#                 ])->save();
#             }
# 
#             if ($to === 'in_progress' && in_array($ticket->aset->status_kondisi, ['bagus', 'cacat_minor'], true)) {
#                 $ticket->aset->forceFill(['status_kondisi' => 'dalam_perbaikan'])->save();
#             }
# 
#             $this->log($ticket, $actor, $from, $to, $data['catatan'] ?? "Status berubah dari {$from} ke {$to}.");
# 
#             $ticket->refresh()->loadMissing(['aset.unitInduk', 'pelapor', 'teknisi']);
# 
#             if ($to === 'assigned') {
#                 $this->notifications->ticketAssigned($ticket);
#             }
# 
#             if ($to === 'resolved') {
#                 $this->notifications->ticketResolved($ticket);
#             }
# 
#             return $ticket;
#         });
#     }
# 
#     public function handover(User $actor, Ticket $ticket, int $keTeknisiId, string $progres): TicketHandover
#     {
#         if ((int) $ticket->teknisi_id !== $actor->id) {
#             throw new TicketActionException('Hanya teknisi pemegang tiket yang boleh melakukan handover.');
#         }
# 
#         if ($ticket->status_tiket !== 'in_progress') {
#             throw new TicketActionException('Handover hanya untuk tiket berstatus in_progress.');
#         }
# 
#         $target = User::query()
#             ->whereKey($keTeknisiId)
#             ->where('role', 'tka')
#             ->where('is_active', true)
#             ->where('unit_kerja_id', $ticket->aset->unit_induk_id)
#             ->first();
# 
#         if (! $target) {
#             throw new TicketActionException('Teknisi tujuan harus TKA aktif di unit aset yang sama.');
#         }
# 
#         if (TicketHandover::query()->where('ticket_id', $ticket->id)->where('status_handover', 'menunggu_terima')->exists()) {
#             throw new TicketActionException('Sudah ada handover yang menunggu diterima pada tiket ini.');
#         }
# 
#         return DB::transaction(function () use ($actor, $ticket, $target, $progres) {
#             $handover = TicketHandover::query()->create([
#                 'ticket_id' => $ticket->id,
#                 'dari_teknisi_id' => $actor->id,
#                 'ke_teknisi_id' => $target->id,
#                 'progres_terakhir' => $progres,
#                 'status_handover' => 'menunggu_terima',
#                 'waktu_handover' => now(),
#             ]);
# 
#             $this->log($ticket, $actor, $ticket->status_tiket, $ticket->status_tiket, "Handover diajukan ke {$target->nama_lengkap}: {$progres}");
# 
#             $ticket->loadMissing('aset');
#             $this->notifications->ticketHandover($ticket, $actor, $target, $progres);
# 
#             return $handover;
#         });
#     }
# 
#     public function acceptLatestHandover(User $actor, Ticket $ticket): void
#     {
#         $handover = TicketHandover::query()
#             ->where('ticket_id', $ticket->id)
#             ->where('ke_teknisi_id', $actor->id)
#             ->where('status_handover', 'menunggu_terima')
#             ->latest('id')
#             ->first();
# 
#         if (! $handover) {
#             throw new TicketActionException('Tidak ada handover yang menunggu Anda terima.');
#         }
# 
#         DB::transaction(function () use ($actor, $ticket, $handover) {
#             $handover->forceFill(['status_handover' => 'diterima'])->save();
#             $ticket->forceFill(['teknisi_id' => $actor->id])->save();
#             $this->log($ticket, $actor, $ticket->status_tiket, $ticket->status_tiket, 'Serah terima diterima, tiket kini dipegang '.$actor->nama_lengkap.'.');
#         });
#     }
# 
#     public function log(Ticket $ticket, User $user, ?string $before, ?string $after, string $note, ?string $photo = null): TicketLog
#     {
#         return $ticket->logs()->create([
#             'user_id' => $user->id,
#             'status_sebelum' => $before,
#             'status_sesudah' => $after,
#             'catatan_aktivitas' => $note,
#             'foto_lampiran' => $photo,
#             'created_at' => now(),
#         ]);
#     }
# 
#     public function nextNomorTiket(): string
#     {
#         $prefix = 'TKT-'.now()->format('Ymd').'-';
# 
#         $last = Ticket::query()
#             ->where('nomor_tiket', 'like', $prefix.'%')
#             ->lockForUpdate()
#             ->orderByDesc('nomor_tiket')
#             ->value('nomor_tiket');
# 
#         $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;
# 
#         return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
#     }
# 
#     private function storePhoto(?UploadedFile $file, ?string $existingPath, string $folder): ?string
#     {
#         if ($file) {
#             return $file->store($folder, 'public');
#         }
# 
#         if ($existingPath && str_starts_with($existingPath, $folder.'/') && Storage::disk('public')->exists($existingPath)) {
#             return $existingPath;
#         }
# 
#         return null;
#     }
# }
# 

# ======================================================================
# FILE: artisan
# ======================================================================
# #!/usr/bin/env php
# <?php
# 
# use Illuminate\Foundation\Application;
# use Symfony\Component\Console\Input\ArgvInput;
# 
# define('LARAVEL_START', microtime(true));
# 
# // Register the Composer autoloader...
# require __DIR__.'/vendor/autoload.php';
# 
# // Bootstrap Laravel and handle the command...
# /** @var Application $app */
# $app = require_once __DIR__.'/bootstrap/app.php';
# 
# $status = $app->handleCommand(new ArgvInput);
# 
# exit($status);
# 

# ======================================================================
# FILE: bootstrap/app.php
# ======================================================================
# <?php
# 
# use App\Exceptions\TicketActionException;
# use App\Http\Middleware\EnsureRole;
# use Illuminate\Foundation\Application;
# use Illuminate\Foundation\Configuration\Exceptions;
# use Illuminate\Foundation\Configuration\Middleware;
# use Illuminate\Http\Request;
# 
# return Application::configure(basePath: dirname(__DIR__))
#     ->withRouting(
#         web: __DIR__.'/../routes/web.php',
#         commands: __DIR__.'/../routes/console.php',
#         health: '/up',
#     )
#     ->withMiddleware(function (Middleware $middleware): void {
#         $middleware->alias([
#             'role' => EnsureRole::class,
#         ]);
#     })
#     ->withExceptions(function (Exceptions $exceptions): void {
#         $exceptions->shouldRenderJsonWhen(
#             fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
#         );
# 
#         $exceptions->render(function (TicketActionException $e, Request $request) {
#             if ($request->expectsJson()) {
#                 return response()->json(['message' => $e->getMessage()], 422);
#             }
# 
#             return back()->withInput()->withErrors(['tiket' => $e->getMessage()]);
#         });
#     })->create();
# 

# ======================================================================
# FILE: bootstrap/providers.php
# ======================================================================
# <?php
# 
# use App\Providers\AppServiceProvider;
# 
# return [
#     AppServiceProvider::class,
# ];
# 

# ======================================================================
# FILE: composer.json
# ======================================================================
# {
#     "$schema": "https://getcomposer.org/schema.json",
#     "name": "laravel/laravel",
#     "type": "project",
#     "description": "The skeleton application for the Laravel framework.",
#     "keywords": ["laravel", "framework"],
#     "license": "MIT",
#     "require": {
#         "php": "^8.3",
#         "barryvdh/laravel-dompdf": "^3.1",
#         "laravel/framework": "^13.17",
#         "laravel/tinker": "^3.0",
#         "maatwebsite/excel": "^4.0",
#         "simplesoftwareio/simple-qrcode": "^4.2"
#     },
#     "require-dev": {
#         "fakerphp/faker": "^1.23",
#         "laravel/boost": "^2.10",
#         "laravel/pail": "^1.2.5",
#         "laravel/pao": "^1.0.6",
#         "laravel/pint": "^1.27",
#         "mockery/mockery": "^1.6",
#         "nunomaduro/collision": "^8.6",
#         "phpunit/phpunit": "^12.5.12"
#     },
#     "autoload": {
#         "psr-4": {
#             "App\\": "app/",
#             "Database\\Factories\\": "database/factories/",
#             "Database\\Seeders\\": "database/seeders/"
#         }
#     },
#     "autoload-dev": {
#         "psr-4": {
#             "Tests\\": "tests/"
#         }
#     },
#     "scripts": {
#         "setup": [
#             "composer install",
#             "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
#             "@php artisan key:generate",
#             "@php artisan migrate --force",
#             "npm install --ignore-scripts",
#             "npm run build"
#         ],
#         "dev": [
#             "Composer\\Config::disableProcessTimeout",
#             "@php artisan dev"
#         ],
#         "test": [
#             "@php artisan config:clear --ansi @no_additional_args",
#             "@php artisan test"
#         ],
#         "post-autoload-dump": [
#             "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
#             "@php artisan package:discover --ansi"
#         ],
#         "post-update-cmd": [
#             "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
#         ],
#         "post-root-package-install": [
#             "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
#         ],
#         "post-create-project-cmd": [
#             "@php artisan key:generate --ansi",
#             "@php -r \"file_exists('database/database.sqlite') || touch('database/database.sqlite');\"",
#             "@php artisan migrate --graceful --ansi"
#         ],
#         "pre-package-uninstall": [
#             "Illuminate\\Foundation\\ComposerScripts::prePackageUninstall"
#         ]
#     },
#     "extra": {
#         "laravel": {
#             "dont-discover": []
#         }
#     },
#     "config": {
#         "optimize-autoloader": true,
#         "preferred-install": "dist",
#         "sort-packages": true,
#         "allow-plugins": {
#             "pestphp/pest-plugin": true,
#             "php-http/discovery": true
#         }
#     },
#     "minimum-stability": "stable",
#     "prefer-stable": true
# }
# 

# ======================================================================
# FILE: config/app.php
# ======================================================================
# <?php
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Application Name
#     |--------------------------------------------------------------------------
#     |
#     | This value is the name of your application, which will be used when the
#     | framework needs to place the application's name in a notification or
#     | other UI elements where an application name needs to be displayed.
#     |
#     */
# 
#     'name' => env('APP_NAME', 'Laravel'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Application Environment
#     |--------------------------------------------------------------------------
#     |
#     | This value determines the "environment" your application is currently
#     | running in. This may determine how you prefer to configure various
#     | services the application utilizes. Set this in your ".env" file.
#     |
#     */
# 
#     'env' => env('APP_ENV', 'production'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Application Debug Mode
#     |--------------------------------------------------------------------------
#     |
#     | When your application is in debug mode, detailed error messages with
#     | stack traces will be shown on every error that occurs within your
#     | application. If disabled, a simple generic error page is shown.
#     |
#     */
# 
#     'debug' => (bool) env('APP_DEBUG', false),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Application URL
#     |--------------------------------------------------------------------------
#     |
#     | This URL is used by the console to properly generate URLs when using
#     | the Artisan command line tool. You should set this to the root of
#     | the application so that it's available within Artisan commands.
#     |
#     */
# 
#     'url' => env('APP_URL', 'http://localhost'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Application Timezone
#     |--------------------------------------------------------------------------
#     |
#     | Here you may specify the default timezone for your application, which
#     | will be used by the PHP date and date-time functions. The timezone
#     | is set to "UTC" by default as it is suitable for most use cases.
#     |
#     */
# 
#     'timezone' => 'Asia/Jakarta',
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Application Locale Configuration
#     |--------------------------------------------------------------------------
#     |
#     | The application locale determines the default locale that will be used
#     | by Laravel's translation / localization methods. This option can be
#     | set to any locale for which you plan to have translation strings.
#     |
#     */
# 
#     'locale' => env('APP_LOCALE', 'en'),
# 
#     'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
# 
#     'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Encryption Key
#     |--------------------------------------------------------------------------
#     |
#     | This key is utilized by Laravel's encryption services and should be set
#     | to a random, 32 character string to ensure that all encrypted values
#     | are secure. You should do this prior to deploying the application.
#     |
#     */
# 
#     'cipher' => 'AES-256-CBC',
# 
#     'key' => env('APP_KEY'),
# 
#     'previous_keys' => [
#         ...array_filter(
#             explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
#         ),
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Maintenance Mode Driver
#     |--------------------------------------------------------------------------
#     |
#     | These configuration options determine the driver used to determine and
#     | manage Laravel's "maintenance mode" status. The "cache" driver will
#     | allow maintenance mode to be controlled across multiple machines.
#     |
#     | Supported drivers: "file", "cache", "array"
#     |
#     */
# 
#     'maintenance' => [
#         'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
#         'store' => env('APP_MAINTENANCE_STORE', 'database'),
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/auth.php
# ======================================================================
# <?php
# 
# use App\Models\User;
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Authentication Defaults
#     |--------------------------------------------------------------------------
#     |
#     | This option defines the default authentication "guard" and password
#     | reset "broker" for your application. You may change these values
#     | as required, but they're a perfect start for most applications.
#     |
#     */
# 
#     'defaults' => [
#         'guard' => env('AUTH_GUARD', 'web'),
#         'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Authentication Guards
#     |--------------------------------------------------------------------------
#     |
#     | Next, you may define every authentication guard for your application.
#     | Of course, a great default configuration has been defined for you
#     | which utilizes session storage plus the Eloquent user provider.
#     |
#     | All authentication guards have a user provider, which defines how the
#     | users are actually retrieved out of your database or other storage
#     | system used by the application. Typically, Eloquent is utilized.
#     |
#     | Supported: "session"
#     |
#     */
# 
#     'guards' => [
#         'web' => [
#             'driver' => 'session',
#             'provider' => 'users',
#         ],
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | User Providers
#     |--------------------------------------------------------------------------
#     |
#     | All authentication guards have a user provider, which defines how the
#     | users are actually retrieved out of your database or other storage
#     | system used by the application. Typically, Eloquent is utilized.
#     |
#     | If you have multiple user tables or models you may configure multiple
#     | providers to represent the model / table. These providers may then
#     | be assigned to any extra authentication guards you have defined.
#     |
#     | Supported: "database", "eloquent"
#     |
#     */
# 
#     'providers' => [
#         'users' => [
#             'driver' => 'eloquent',
#             'model' => env('AUTH_MODEL', User::class),
#         ],
# 
#         // 'users' => [
#         //     'driver' => 'database',
#         //     'table' => 'users',
#         // ],
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Resetting Passwords
#     |--------------------------------------------------------------------------
#     |
#     | These configuration options specify the behavior of Laravel's password
#     | reset functionality, including the table utilized for token storage
#     | and the user provider that is invoked to actually retrieve users.
#     |
#     | The expiry time is the number of minutes that each reset token will be
#     | considered valid. This security feature keeps tokens short-lived so
#     | they have less time to be guessed. You may change this as needed.
#     |
#     | The throttle setting is the number of seconds a user must wait before
#     | generating more password reset tokens. This prevents the user from
#     | quickly generating a very large amount of password reset tokens.
#     |
#     */
# 
#     'passwords' => [
#         'users' => [
#             'provider' => 'users',
#             'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
#             'expire' => 60,
#             'throttle' => 60,
#         ],
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Password Confirmation Timeout
#     |--------------------------------------------------------------------------
#     |
#     | Here you may define the number of seconds before a password confirmation
#     | window expires and users are asked to re-enter their password via the
#     | confirmation screen. By default, the timeout lasts for three hours.
#     |
#     */
# 
#     'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
# 
# ];
# 

# ======================================================================
# FILE: config/cache.php
# ======================================================================
# <?php
# 
# use Illuminate\Support\Str;
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Default Cache Store
#     |--------------------------------------------------------------------------
#     |
#     | This option controls the default cache store that will be used by the
#     | framework. This connection is utilized if another isn't explicitly
#     | specified when running a cache operation inside the application.
#     |
#     */
# 
#     'default' => env('CACHE_STORE', 'database'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Cache Stores
#     |--------------------------------------------------------------------------
#     |
#     | Here you may define all of the cache "stores" for your application as
#     | well as their drivers. You may even define multiple stores for the
#     | same cache driver to group types of items stored in your caches.
#     |
#     | Supported drivers: "array", "database", "file", "memcached",
#     |                    "redis", "dynamodb", "storage", "octane",
#     |                    "session", "failover", "null"
#     |
#     */
# 
#     'stores' => [
# 
#         'array' => [
#             'driver' => 'array',
#             'serialize' => false,
#         ],
# 
#         'database' => [
#             'driver' => 'database',
#             'connection' => env('DB_CACHE_CONNECTION'),
#             'table' => env('DB_CACHE_TABLE', 'cache'),
#             'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
#             'lock_table' => env('DB_CACHE_LOCK_TABLE'),
#         ],
# 
#         'file' => [
#             'driver' => 'file',
#             'path' => storage_path('framework/cache/data'),
#             'lock_path' => storage_path('framework/cache/locks'),
#         ],
# 
#         'storage' => [
#             'driver' => 'storage',
#             'disk' => env('CACHE_STORAGE_DISK'),
#             'path' => env('CACHE_STORAGE_PATH', 'framework/cache/data'),
#         ],
# 
#         'memcached' => [
#             'driver' => 'memcached',
#             'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
#             'sasl' => [
#                 env('MEMCACHED_USERNAME'),
#                 env('MEMCACHED_PASSWORD'),
#             ],
#             'options' => [
#                 // Memcached::OPT_CONNECT_TIMEOUT => 2000,
#             ],
#             'servers' => [
#                 [
#                     'host' => env('MEMCACHED_HOST', '127.0.0.1'),
#                     'port' => env('MEMCACHED_PORT', 11211),
#                     'weight' => 100,
#                 ],
#             ],
#         ],
# 
#         'redis' => [
#             'driver' => 'redis',
#             'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
#             'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
#         ],
# 
#         'dynamodb' => [
#             'driver' => 'dynamodb',
#             'key' => env('AWS_ACCESS_KEY_ID'),
#             'secret' => env('AWS_SECRET_ACCESS_KEY'),
#             'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
#             'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
#             'endpoint' => env('DYNAMODB_ENDPOINT'),
#         ],
# 
#         'octane' => [
#             'driver' => 'octane',
#         ],
# 
#         'failover' => [
#             'driver' => 'failover',
#             'stores' => [
#                 'database',
#                 'array',
#             ],
#         ],
# 
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Cache Key Prefix
#     |--------------------------------------------------------------------------
#     |
#     | When utilizing the APC, database, memcached, Redis, and DynamoDB cache
#     | stores, there might be other applications using the same cache. For
#     | that reason, you may prefix every cache key to avoid collisions.
#     |
#     */
# 
#     'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Serializable Classes
#     |--------------------------------------------------------------------------
#     |
#     | This value determines the classes that can be unserialized from cache
#     | storage. By default, no PHP classes will be unserialized from your
#     | cache to prevent gadget chain attacks if your APP_KEY is leaked.
#     |
#     */
# 
#     'serializable_classes' => false,
# 
# ];
# 

# ======================================================================
# FILE: config/database.php
# ======================================================================
# <?php
# 
# use Illuminate\Support\Str;
# use Pdo\Mysql;
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Default Database Connection Name
#     |--------------------------------------------------------------------------
#     |
#     | Here you may specify which of the database connections below you wish
#     | to use as your default connection for database operations. This is
#     | the connection which will be utilized unless another connection
#     | is explicitly specified when you execute a query / statement.
#     |
#     */
# 
#     'default' => env('DB_CONNECTION', 'sqlite'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Database Connections
#     |--------------------------------------------------------------------------
#     |
#     | Below are all of the database connections defined for your application.
#     | An example configuration is provided for each database system which
#     | is supported by Laravel. You're free to add / remove connections.
#     |
#     */
# 
#     'connections' => [
# 
#         'sqlite' => [
#             'driver' => 'sqlite',
#             'url' => env('DB_URL'),
#             'database' => env('DB_DATABASE', database_path('database.sqlite')),
#             'prefix' => '',
#             'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
#             'busy_timeout' => null,
#             'journal_mode' => null,
#             'synchronous' => null,
#             'transaction_mode' => 'DEFERRED',
#         ],
# 
#         'mysql' => [
#             'driver' => 'mysql',
#             'url' => env('DB_URL'),
#             'host' => env('DB_HOST', '127.0.0.1'),
#             'port' => env('DB_PORT', '3306'),
#             'database' => env('DB_DATABASE', 'laravel'),
#             'username' => env('DB_USERNAME', 'root'),
#             'password' => env('DB_PASSWORD', ''),
#             'unix_socket' => env('DB_SOCKET', ''),
#             'charset' => env('DB_CHARSET', 'utf8mb4'),
#             'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
#             'prefix' => '',
#             'prefix_indexes' => true,
#             'strict' => true,
#             'engine' => null,
#             'options' => extension_loaded('pdo_mysql') ? array_filter([
#                 Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
#             ]) : [],
#         ],
# 
#         'mariadb' => [
#             'driver' => 'mariadb',
#             'url' => env('DB_URL'),
#             'host' => env('DB_HOST', '127.0.0.1'),
#             'port' => env('DB_PORT', '3306'),
#             'database' => env('DB_DATABASE', 'laravel'),
#             'username' => env('DB_USERNAME', 'root'),
#             'password' => env('DB_PASSWORD', ''),
#             'unix_socket' => env('DB_SOCKET', ''),
#             'charset' => env('DB_CHARSET', 'utf8mb4'),
#             'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
#             'prefix' => '',
#             'prefix_indexes' => true,
#             'strict' => true,
#             'engine' => null,
#             'options' => extension_loaded('pdo_mysql') ? array_filter([
#                 Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
#             ]) : [],
#         ],
# 
#         'pgsql' => [
#             'driver' => 'pgsql',
#             'url' => env('DB_URL'),
#             'host' => env('DB_HOST', '127.0.0.1'),
#             'port' => env('DB_PORT', '5432'),
#             'database' => env('DB_DATABASE', 'laravel'),
#             'username' => env('DB_USERNAME', 'root'),
#             'password' => env('DB_PASSWORD', ''),
#             'charset' => env('DB_CHARSET', 'utf8'),
#             'prefix' => '',
#             'prefix_indexes' => true,
#             'search_path' => 'public',
#             'sslmode' => env('DB_SSLMODE', 'prefer'),
#         ],
# 
#         'sqlsrv' => [
#             'driver' => 'sqlsrv',
#             'url' => env('DB_URL'),
#             'host' => env('DB_HOST', 'localhost'),
#             'port' => env('DB_PORT', '1433'),
#             'database' => env('DB_DATABASE', 'laravel'),
#             'username' => env('DB_USERNAME', 'root'),
#             'password' => env('DB_PASSWORD', ''),
#             'charset' => env('DB_CHARSET', 'utf8'),
#             'prefix' => '',
#             'prefix_indexes' => true,
#             // 'encrypt' => env('DB_ENCRYPT', 'yes'),
#             // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
#         ],
# 
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Migration Repository Table
#     |--------------------------------------------------------------------------
#     |
#     | This table keeps track of all the migrations that have already run for
#     | your application. Using this information, we can determine which of
#     | the migrations on disk haven't actually been run on the database.
#     |
#     */
# 
#     'migrations' => [
#         'table' => 'migrations',
#         'update_date_on_publish' => true,
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Redis Databases
#     |--------------------------------------------------------------------------
#     |
#     | Redis is an open source, fast, and advanced key-value store that also
#     | provides a richer body of commands than a typical key-value system
#     | such as Memcached. You may define your connection settings here.
#     |
#     */
# 
#     'redis' => [
# 
#         'client' => env('REDIS_CLIENT', 'phpredis'),
# 
#         'options' => [
#             'cluster' => env('REDIS_CLUSTER', 'redis'),
#             'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
#             'persistent' => env('REDIS_PERSISTENT', false),
#         ],
# 
#         'default' => [
#             'url' => env('REDIS_URL'),
#             'host' => env('REDIS_HOST', '127.0.0.1'),
#             'username' => env('REDIS_USERNAME'),
#             'password' => env('REDIS_PASSWORD'),
#             'port' => env('REDIS_PORT', '6379'),
#             'database' => env('REDIS_DB', '0'),
#             'max_retries' => env('REDIS_MAX_RETRIES', 3),
#             'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
#             'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
#             'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
#         ],
# 
#         'cache' => [
#             'url' => env('REDIS_URL'),
#             'host' => env('REDIS_HOST', '127.0.0.1'),
#             'username' => env('REDIS_USERNAME'),
#             'password' => env('REDIS_PASSWORD'),
#             'port' => env('REDIS_PORT', '6379'),
#             'database' => env('REDIS_CACHE_DB', '1'),
#             'max_retries' => env('REDIS_MAX_RETRIES', 3),
#             'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
#             'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
#             'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
#         ],
# 
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/dompdf.php
# ======================================================================
# <?php
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Settings
#     |--------------------------------------------------------------------------
#     |
#     | Set some default values. It is possible to add all defines that can be set
#     | in dompdf_config.inc.php. You can also override the entire config file.
#     |
#     */
#     'show_warnings' => false,   // Throw an Exception on warnings from dompdf
# 
#     'public_path' => null,  // Override the public path if needed
# 
#     /*
#      * Dejavu Sans font is missing glyphs for converted entities, turn it off if you need to show € and £.
#      */
#     'convert_entities' => true,
# 
#     'options' => [
#         /**
#          * The location of the DOMPDF font directory
#          *
#          * The location of the directory where DOMPDF will store fonts and font metrics
#          * Note: This directory must exist and be writable by the webserver process.
#          * *Please note the trailing slash.*
#          *
#          * Notes regarding fonts:
#          * Additional .afm font metrics can be added by executing load_font.php from command line.
#          *
#          * Only the original "Base 14 fonts" are present on all pdf viewers. Additional fonts must
#          * be embedded in the pdf file or the PDF may not display correctly. This can significantly
#          * increase file size unless font subsetting is enabled. Before embedding a font please
#          * review your rights under the font license.
#          *
#          * Any font specification in the source HTML is translated to the closest font available
#          * in the font directory.
#          *
#          * The pdf standard "Base 14 fonts" are:
#          * Courier, Courier-Bold, Courier-BoldOblique, Courier-Oblique,
#          * Helvetica, Helvetica-Bold, Helvetica-BoldOblique, Helvetica-Oblique,
#          * Times-Roman, Times-Bold, Times-BoldItalic, Times-Italic,
#          * Symbol, ZapfDingbats.
#          */
#         'font_dir' => storage_path('fonts'), // advised by dompdf (https://github.com/dompdf/dompdf/pull/782)
# 
#         /**
#          * The location of the DOMPDF font cache directory
#          *
#          * This directory contains the cached font metrics for the fonts used by DOMPDF.
#          * This directory can be the same as DOMPDF_FONT_DIR
#          *
#          * Note: This directory must exist and be writable by the webserver process.
#          */
#         'font_cache' => storage_path('fonts'),
# 
#         /**
#          * The location of a temporary directory.
#          *
#          * The directory specified must be writeable by the webserver process.
#          * The temporary directory is required to download remote images and when
#          * using the PDFLib back end.
#          */
#         'temp_dir' => sys_get_temp_dir(),
# 
#         /**
#          * ==== IMPORTANT ====
#          *
#          * dompdf's "chroot": Prevents dompdf from accessing system files or other
#          * files on the webserver.  All local files opened by dompdf must be in a
#          * subdirectory of this directory.  DO NOT set it to '/' since this could
#          * allow an attacker to use dompdf to read any files on the server.  This
#          * should be an absolute path.
#          * This is only checked on command line call by dompdf.php, but not by
#          * direct class use like:
#          * $dompdf = new DOMPDF();  $dompdf->load_html($htmldata); $dompdf->render(); $pdfdata = $dompdf->output();
#          */
#         'chroot' => realpath(base_path()),
# 
#         /**
#          * Protocol whitelist
#          *
#          * Protocols and PHP wrappers allowed in URIs, and the validation rules
#          * that determine if a resouce may be loaded. Full support is not guaranteed
#          * for the protocols/wrappers specified
#          * by this array.
#          *
#          * @var array
#          */
#         'allowed_protocols' => [
#             'data://' => ['rules' => []],
#             'file://' => ['rules' => []],
#             'http://' => ['rules' => []],
#             'https://' => ['rules' => []],
#         ],
# 
#         /**
#          * Operational artifact (log files, temporary files) path validation
#          */
#         'artifactPathValidation' => null,
# 
#         /**
#          * @var string
#          */
#         'log_output_file' => null,
# 
#         /**
#          * Whether to enable font subsetting or not.
#          */
#         'enable_font_subsetting' => false,
# 
#         /**
#          * The PDF rendering backend to use
#          *
#          * Valid settings are 'PDFLib', 'CPDF' (the bundled R&OS PDF class), 'GD' and
#          * 'auto'. 'auto' will look for PDFLib and use it if found, or if not it will
#          * fall back on CPDF. 'GD' renders PDFs to graphic files.
#          * {@link * Canvas_Factory} ultimately determines which rendering class to
#          * instantiate based on this setting.
#          *
#          * Both PDFLib & CPDF rendering backends provide sufficient rendering
#          * capabilities for dompdf, however additional features (e.g. object,
#          * image and font support, etc.) differ between backends.  Please see
#          * {@link PDFLib_Adapter} for more information on the PDFLib backend
#          * and {@link CPDF_Adapter} and lib/class.pdf.php for more information
#          * on CPDF. Also see the documentation for each backend at the links
#          * below.
#          *
#          * The GD rendering backend is a little different than PDFLib and
#          * CPDF. Several features of CPDF and PDFLib are not supported or do
#          * not make any sense when creating image files.  For example,
#          * multiple pages are not supported, nor are PDF 'objects'.  Have a
#          * look at {@link GD_Adapter} for more information.  GD support is
#          * experimental, so use it at your own risk.
#          *
#          * @link http://www.pdflib.com
#          * @link http://www.ros.co.nz/pdf
#          * @link http://www.php.net/image
#          */
#         'pdf_backend' => 'CPDF',
# 
#         /**
#          * html target media view which should be rendered into pdf.
#          * List of types and parsing rules for future extensions:
#          * http://www.w3.org/TR/REC-html40/types.html
#          *   screen, tty, tv, projection, handheld, print, braille, aural, all
#          * Note: aural is deprecated in CSS 2.1 because it is replaced by speech in CSS 3.
#          * Note, even though the generated pdf file is intended for print output,
#          * the desired content might be different (e.g. screen or projection view of html file).
#          * Therefore allow specification of content here.
#          */
#         'default_media_type' => 'screen',
# 
#         /**
#          * The default paper size.
#          *
#          * North America standard is "letter"; other countries generally "a4"
#          *
#          * @see CPDF_Adapter::PAPER_SIZES for valid sizes ('letter', 'legal', 'A4', etc.)
#          */
#         'default_paper_size' => 'a4',
# 
#         /**
#          * The default paper orientation.
#          *
#          * The orientation of the page (portrait or landscape).
#          *
#          * @var string
#          */
#         'default_paper_orientation' => 'portrait',
# 
#         /**
#          * The default font family
#          *
#          * Used if no suitable fonts can be found. This must exist in the font folder.
#          *
#          * @var string
#          */
#         'default_font' => 'serif',
# 
#         /**
#          * Image DPI setting
#          *
#          * This setting determines the default DPI setting for images and fonts.  The
#          * DPI may be overridden for inline images by explictly setting the
#          * image's width & height style attributes (i.e. if the image's native
#          * width is 600 pixels and you specify the image's width as 72 points,
#          * the image will have a DPI of 600 in the rendered PDF.  The DPI of
#          * background images can not be overridden and is controlled entirely
#          * via this parameter.
#          *
#          * For the purposes of DOMPDF, pixels per inch (PPI) = dots per inch (DPI).
#          * If a size in html is given as px (or without unit as image size),
#          * this tells the corresponding size in pt.
#          * This adjusts the relative sizes to be similar to the rendering of the
#          * html page in a reference browser.
#          *
#          * In pdf, always 1 pt = 1/72 inch
#          *
#          * Rendering resolution of various browsers in px per inch:
#          * Windows Firefox and Internet Explorer:
#          *   SystemControl->Display properties->FontResolution: Default:96, largefonts:120, custom:?
#          * Linux Firefox:
#          *   about:config *resolution: Default:96
#          *   (xorg screen dimension in mm and Desktop font dpi settings are ignored)
#          *
#          * Take care about extra font/image zoom factor of browser.
#          *
#          * In images, <img> size in pixel attribute, img css style, are overriding
#          * the real image dimension in px for rendering.
#          *
#          * @var int
#          */
#         'dpi' => 96,
# 
#         /**
#          * Enable embedded PHP
#          *
#          * If this setting is set to true then DOMPDF will automatically evaluate embedded PHP contained
#          * within <script type="text/php"> ... </script> tags.
#          *
#          * ==== IMPORTANT ==== Enabling this for documents you do not trust (e.g. arbitrary remote html pages)
#          * is a security risk.
#          * Embedded scripts are run with the same level of system access available to dompdf.
#          * Set this option to false (recommended) if you wish to process untrusted documents.
#          * This setting may increase the risk of system exploit.
#          * Do not change this settings without understanding the consequences.
#          * Additional documentation is available on the dompdf wiki at:
#          * https://github.com/dompdf/dompdf/wiki
#          *
#          * @var bool
#          */
#         'enable_php' => false,
# 
#         /**
#          * Enable inline JavaScript
#          *
#          * If this setting is set to true then DOMPDF will automatically insert JavaScript code contained
#          * within <script type="text/javascript"> ... </script> tags as written into the PDF.
#          * NOTE: This is PDF-based JavaScript to be executed by the PDF viewer,
#          * not browser-based JavaScript executed by Dompdf.
#          *
#          * @var bool
#          */
#         'enable_javascript' => true,
# 
#         /**
#          * Enable remote file access
#          *
#          *  If this setting is set to true, DOMPDF will access remote sites for
#          *  images and CSS files as required.
#          *
#          *  ==== IMPORTANT ====
#          *  This can be a security risk, in particular in combination with isPhpEnabled and
#          *  allowing remote html code to be passed to $dompdf = new DOMPDF(); $dompdf->load_html(...);
#          *  This allows anonymous users to download legally doubtful internet content which on
#          *  tracing back appears to being downloaded by your server, or allows malicious php code
#          *  in remote html pages to be executed by your server with your account privileges.
#          *
#          *  This setting may increase the risk of system exploit. Do not change
#          *  this settings without understanding the consequences. Additional
#          *  documentation is available on the dompdf wiki at:
#          *  https://github.com/dompdf/dompdf/wiki
#          *
#          * @var bool
#          */
#         'enable_remote' => false,
# 
#         /**
#          * List of allowed remote hosts
#          *
#          * Each value of the array must be a valid hostname.
#          *
#          * This will be used to filter which resources can be loaded in combination with
#          * isRemoteEnabled. If enable_remote is FALSE, then this will have no effect.
#          *
#          * Leave to NULL to allow any remote host.
#          *
#          * @var array|null
#          */
#         'allowed_remote_hosts' => null,
# 
#         /**
#          * A ratio applied to the fonts height to be more like browsers' line height
#          */
#         'font_height_ratio' => 1.1,
# 
#         /**
#          * Use the HTML5 Lib parser
#          *
#          * @deprecated This feature is now always on in dompdf 2.x
#          *
#          * @var bool
#          */
#         'enable_html5_parser' => true,
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/excel.php
# ======================================================================
# <?php
# 
# declare(strict_types=1);
# 
# use Maatwebsite\Excel\DefaultValueBinder;
# use Maatwebsite\Excel\Excel;
# use PhpOffice\PhpSpreadsheet\Reader\Csv;
# 
# return [
#     'exports' => [
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Chunk size
#         |--------------------------------------------------------------------------
#         |
#         | When using FromQuery, the query is automatically chunked.
#         | Here you can specify how big the chunk should be.
#         |
#         */
#         'chunk_size' => env('EXCEL_CHUNK_SIZE', 1000),
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Pre-calculate formulas during export
#         |--------------------------------------------------------------------------
#         */
#         'pre_calculate_formulas' => false,
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Enable strict null comparison
#         |--------------------------------------------------------------------------
#         |
#         | When enabling strict null comparison empty cells ('') will
#         | be added to the sheet.
#         */
#         'strict_null_comparison' => false,
# 
#         /*
#         |--------------------------------------------------------------------------
#         | CSV Settings
#         |--------------------------------------------------------------------------
#         |
#         | Configure e.g. delimiter, enclosure and line ending for CSV exports.
#         |
#         */
#         'csv' => [
#             'delimiter'              => ',',
#             'enclosure'              => '"',
#             'line_ending'            => PHP_EOL,
#             'use_bom'                => false,
#             'include_separator_line' => false,
#             'excel_compatibility'    => false,
#             'output_encoding'        => '',
#             'test_auto_detect'       => true,
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Worksheet properties
#         |--------------------------------------------------------------------------
#         |
#         | Configure e.g. default title, creator, subject,...
#         |
#         */
#         'properties' => [
#             'creator'        => '',
#             'lastModifiedBy' => '',
#             'title'          => '',
#             'description'    => '',
#             'subject'        => '',
#             'keywords'       => '',
#             'category'       => '',
#             'manager'        => '',
#             'company'        => '',
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Custom source handlers
#         |--------------------------------------------------------------------------
#         |
#         | Register class names that implement SheetSourceHandler or
#         | QueuedSheetSourceHandler. They are resolved from the service container
#         | and take priority over the built-in From* handlers.
#         |
#         */
#         'source_handlers' => [],
#     ],
# 
#     'imports' => [
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Read Only
#         |--------------------------------------------------------------------------
#         |
#         | When dealing with imports, you might only be interested in the
#         | data that the sheet exists. By default we ignore all styles,
#         | however if you want to do some logic based on style data
#         | you can enable it by setting read_only to false.
#         |
#         */
#         'read_only' => true,
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Ignore Empty
#         |--------------------------------------------------------------------------
#         |
#         | When dealing with imports, you might be interested in ignoring
#         | rows that have null values or empty strings. By default rows
#         | containing empty strings or empty values are not ignored but can be
#         | ignored by enabling the setting ignore_empty to true.
#         |
#         */
#         'ignore_empty' => false,
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Heading Row Formatter
#         |--------------------------------------------------------------------------
#         |
#         | Configure the heading row formatter.
#         | Available options: none|slug|custom
#         |
#         */
#         'heading_row' => [
#             'formatter' => 'slug',
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | CSV Settings
#         |--------------------------------------------------------------------------
#         |
#         | Configure e.g. delimiter, enclosure and line ending for CSV imports.
#         |
#         */
#         'csv' => [
#             'delimiter'        => null,
#             'enclosure'        => '"',
#             'escape_character' => '\\',
#             'contiguous'       => false,
#             'input_encoding'   => Csv::GUESS_ENCODING,
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Worksheet properties
#         |--------------------------------------------------------------------------
#         |
#         | Configure e.g. default title, creator, subject,...
#         |
#         */
#         'properties' => [
#             'creator'        => '',
#             'lastModifiedBy' => '',
#             'title'          => '',
#             'description'    => '',
#             'subject'        => '',
#             'keywords'       => '',
#             'category'       => '',
#             'manager'        => '',
#             'company'        => '',
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Cell Middleware
#         |--------------------------------------------------------------------------
#         |
#         | Configure middleware that is executed on getting a cell value
#         |
#         */
#         'cells' => [
#             'middleware' => [
#                 // \Maatwebsite\Excel\Middleware\TrimCellValue::class,
#                 // \Maatwebsite\Excel\Middleware\ConvertEmptyCellValuesToNull::class,
#             ],
#         ],
# 
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Extension detector
#     |--------------------------------------------------------------------------
#     |
#     | Configure here which writer/reader type should be used when the package
#     | needs to guess the correct type based on the extension alone.
#     |
#     */
#     'extension_detector' => [
#         'xlsx'     => Excel::XLSX,
#         'xlsm'     => Excel::XLSX,
#         'xltx'     => Excel::XLSX,
#         'xltm'     => Excel::XLSX,
#         'xls'      => Excel::XLS,
#         'xlt'      => Excel::XLS,
#         'ods'      => Excel::ODS,
#         'ots'      => Excel::ODS,
#         'slk'      => Excel::SLK,
#         'xml'      => Excel::XML,
#         'gnumeric' => Excel::GNUMERIC,
#         'htm'      => Excel::HTML,
#         'html'     => Excel::HTML,
#         'csv'      => Excel::CSV,
#         'tsv'      => Excel::TSV,
# 
#         /*
#         |--------------------------------------------------------------------------
#         | PDF Extension
#         |--------------------------------------------------------------------------
#         |
#         | Configure here which Pdf driver should be used by default.
#         | Available options: Excel::MPDF | Excel::TCPDF | Excel::DOMPDF
#         |
#         */
#         'pdf' => Excel::DOMPDF,
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Value Binder
#     |--------------------------------------------------------------------------
#     |
#     | PhpSpreadsheet offers a way to hook into the process of a value being
#     | written to a cell. In there some assumptions are made on how the
#     | value should be formatted. If you want to change those defaults,
#     | you can implement your own default value binder.
#     |
#     | Possible value binders:
#     |
#     | [x] Maatwebsite\Excel\DefaultValueBinder::class
#     | [x] PhpOffice\PhpSpreadsheet\Cell\StringValueBinder::class
#     | [x] PhpOffice\PhpSpreadsheet\Cell\AdvancedValueBinder::class
#     |
#     */
#     'value_binder' => [
#         'default' => DefaultValueBinder::class,
#     ],
# 
#     'cache' => [
#         /*
#         |--------------------------------------------------------------------------
#         | Default cell caching driver
#         |--------------------------------------------------------------------------
#         |
#         | By default PhpSpreadsheet keeps all cell values in memory, however when
#         | dealing with large files, this might result into memory issues. If you
#         | want to mitigate that, you can configure a cell caching driver here.
#         | When using the illuminate driver, it will store each value in the
#         | cache store. This can slow down the process, because it needs to
#         | store each value. You can use the "batch" store if you want to
#         | only persist to the store when the memory limit is reached.
#         |
#         | Drivers: memory|illuminate|batch
#         |
#         */
#         'driver' => env('EXCEL_CACHE_DRIVER', 'memory'),
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Batch memory caching
#         |--------------------------------------------------------------------------
#         |
#         | When dealing with the "batch" caching driver, it will only
#         | persist to the store when the memory limit is reached.
#         | Here you can tweak the memory limit to your liking.
#         |
#         */
#         'batch' => [
#             'memory_limit' => env('EXCEL_CACHE_BATCH_MEMORY', 60000),
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Illuminate cache
#         |--------------------------------------------------------------------------
#         |
#         | When using the "illuminate" caching driver, it will automatically use
#         | your default cache store. However if you prefer to have the cell
#         | cache on a separate store, you can configure the store name here.
#         | You can use any store defined in your cache config. When leaving
#         | at "null" it will use the default store.
#         |
#         */
#         'illuminate' => [
#             'store' => env('EXCEL_CACHE_STORAGE'),
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Cache Time-to-live (TTL)
#         |--------------------------------------------------------------------------
#         |
#         | The TTL of items written to cache. If you want to keep the items cached
#         | indefinitely, set this to null.  Otherwise, set a number of seconds,
#         | a \DateInterval, or a callable.
#         |
#         | Allowable types: callable|\DateInterval|int|null
#         |
#          */
#         'default_ttl' => 10800,
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Transaction Handler
#     |--------------------------------------------------------------------------
#     |
#     | By default the import is wrapped in a transaction. This is useful
#     | for when an import may fail and you want to retry it. With the
#     | transactions, the previous import gets rolled-back.
#     |
#     | You can disable the transaction handler by setting this to null.
#     | Or you can choose a custom made transaction handler here.
#     |
#     | Supported handlers: null|db
#     |
#     */
#     'transactions' => [
#         'handler' => 'db',
#         'db'      => [
#             'connection' => null,
#         ],
#     ],
# 
#     'temporary_files' => [
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Local Temporary Path
#         |--------------------------------------------------------------------------
#         |
#         | When exporting and importing files, we use a temporary file, before
#         | storing reading or downloading. Here you can customize that path.
#         | permissions is an array with the permission flags for the directory (dir)
#         | and the create file (file).
#         |
#         */
#         'local_path' => storage_path('framework/cache/laravel-excel'),
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Local Temporary Path Permissions
#         |--------------------------------------------------------------------------
#         |
#         | Permissions is an array with the permission flags for the directory (dir)
#         | and the create file (file).
#         | If omitted the default permissions of the filesystem will be used.
#         |
#         */
#         'local_permissions' => [
#             // 'dir'  => 0755,
#             // 'file' => 0644,
#         ],
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Remote Temporary Disk
#         |--------------------------------------------------------------------------
#         |
#         | When dealing with a multi server setup with queues in which you
#         | cannot rely on having a shared local temporary path, you might
#         | want to store the temporary file on a shared disk. During the
#         | queue executing, we'll retrieve the temporary file from that
#         | location instead. When left to null, it will always use
#         | the local path. This setting only has effect when using
#         | in conjunction with queued imports and exports.
#         |
#         */
#         'remote_disk'   => null,
#         'remote_prefix' => null,
# 
#         /*
#         |--------------------------------------------------------------------------
#         | Force Resync
#         |--------------------------------------------------------------------------
#         |
#         | When dealing with a multi server setup as above, it's possible
#         | for the clean up that occurs after entire queue has been run to only
#         | cleanup the server that the last AfterImportJob runs on. The rest of the server
#         | would still have the local temporary file stored on it. In this case your
#         | local storage limits can be exceeded and future imports won't be processed.
#         | To mitigate this you can set this config value to be true, so that after every
#         | queued chunk is processed the local temporary file is deleted on the server that
#         | processed it.
#         |
#         */
#         'force_resync_remote' => null,
#     ],
# ];
# 

# ======================================================================
# FILE: config/filesystems.php
# ======================================================================
# <?php
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Default Filesystem Disk
#     |--------------------------------------------------------------------------
#     |
#     | Here you may specify the default filesystem disk that should be used
#     | by the framework. The "local" disk, as well as a variety of cloud
#     | based disks are available to your application for file storage.
#     |
#     */
# 
#     'default' => env('FILESYSTEM_DISK', 'local'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Filesystem Disks
#     |--------------------------------------------------------------------------
#     |
#     | Below you may configure as many filesystem disks as necessary, and you
#     | may even configure multiple disks for the same driver. Examples for
#     | most supported storage drivers are configured here for reference.
#     |
#     | Supported drivers: "local", "ftp", "sftp", "s3"
#     |
#     */
# 
#     'disks' => [
# 
#         'local' => [
#             'driver' => 'local',
#             'root' => storage_path('app/private'),
#             'serve' => true,
#             'throw' => false,
#             'report' => false,
#         ],
# 
#         'public' => [
#             'driver' => 'local',
#             'root' => storage_path('app/public'),
#             'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
#             'visibility' => 'public',
#             'throw' => false,
#             'report' => false,
#         ],
# 
#         's3' => [
#             'driver' => 's3',
#             'key' => env('AWS_ACCESS_KEY_ID'),
#             'secret' => env('AWS_SECRET_ACCESS_KEY'),
#             'region' => env('AWS_DEFAULT_REGION'),
#             'bucket' => env('AWS_BUCKET'),
#             'url' => env('AWS_URL'),
#             'endpoint' => env('AWS_ENDPOINT'),
#             'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
#             'throw' => false,
#             'report' => false,
#         ],
# 
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Symbolic Links
#     |--------------------------------------------------------------------------
#     |
#     | Here you may configure the symbolic links that will be created when the
#     | `storage:link` Artisan command is executed. The array keys should be
#     | the locations of the links and the values should be their targets.
#     |
#     */
# 
#     'links' => [
#         public_path('storage') => storage_path('app/public'),
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/logging.php
# ======================================================================
# <?php
# 
# use Monolog\Handler\NullHandler;
# use Monolog\Handler\StreamHandler;
# use Monolog\Handler\SyslogUdpHandler;
# use Monolog\Processor\PsrLogMessageProcessor;
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Default Log Channel
#     |--------------------------------------------------------------------------
#     |
#     | This option defines the default log channel that is utilized to write
#     | messages to your logs. The value provided here should match one of
#     | the channels present in the list of "channels" configured below.
#     |
#     */
# 
#     'default' => env('LOG_CHANNEL', 'stack'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Deprecations Log Channel
#     |--------------------------------------------------------------------------
#     |
#     | This option controls the log channel that should be used to log warnings
#     | regarding deprecated PHP and library features. This allows you to get
#     | your application ready for upcoming major versions of dependencies.
#     |
#     */
# 
#     'deprecations' => [
#         'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
#         'trace' => env('LOG_DEPRECATIONS_TRACE', false),
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Log Channels
#     |--------------------------------------------------------------------------
#     |
#     | Here you may configure the log channels for your application. Laravel
#     | utilizes the Monolog PHP logging library, which includes a variety
#     | of powerful log handlers and formatters that you're free to use.
#     |
#     | Available drivers: "single", "daily", "monthly", "slack", "syslog",
#     |                    "errorlog", "monolog", "custom", "stack"
#     |
#     */
# 
#     'channels' => [
# 
#         'stack' => [
#             'driver' => 'stack',
#             'channels' => explode(',', (string) env('LOG_STACK', 'single')),
#             'ignore_exceptions' => false,
#         ],
# 
#         'single' => [
#             'driver' => 'single',
#             'path' => storage_path('logs/laravel.log'),
#             'level' => env('LOG_LEVEL', 'debug'),
#             'replace_placeholders' => true,
#         ],
# 
#         'daily' => [
#             'driver' => 'daily',
#             'path' => storage_path('logs/laravel.log'),
#             'level' => env('LOG_LEVEL', 'debug'),
#             'max_files' => env('LOG_DAILY_DAYS', 14),
#             'replace_placeholders' => true,
#         ],
# 
#         'monthly' => [
#             'driver' => 'monthly',
#             'path' => storage_path('logs/laravel.log'),
#             'level' => env('LOG_LEVEL', 'debug'),
#             'max_files' => 3,
#             'replace_placeholders' => true,
#         ],
# 
#         'slack' => [
#             'driver' => 'slack',
#             'url' => env('LOG_SLACK_WEBHOOK_URL'),
#             'username' => env('LOG_SLACK_USERNAME', env('APP_NAME', 'Laravel')),
#             'emoji' => env('LOG_SLACK_EMOJI', ':boom:'),
#             'level' => env('LOG_LEVEL', 'critical'),
#             'replace_placeholders' => true,
#         ],
# 
#         'papertrail' => [
#             'driver' => 'monolog',
#             'level' => env('LOG_LEVEL', 'debug'),
#             'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),
#             'handler_with' => [
#                 'host' => env('PAPERTRAIL_URL'),
#                 'port' => env('PAPERTRAIL_PORT'),
#                 'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
#             ],
#             'processors' => [PsrLogMessageProcessor::class],
#         ],
# 
#         'stderr' => [
#             'driver' => 'monolog',
#             'level' => env('LOG_LEVEL', 'debug'),
#             'handler' => StreamHandler::class,
#             'handler_with' => [
#                 'stream' => 'php://stderr',
#             ],
#             'formatter' => env('LOG_STDERR_FORMATTER'),
#             'processors' => [PsrLogMessageProcessor::class],
#         ],
# 
#         'syslog' => [
#             'driver' => 'syslog',
#             'level' => env('LOG_LEVEL', 'debug'),
#             'facility' => env('LOG_SYSLOG_FACILITY', LOG_USER),
#             'replace_placeholders' => true,
#         ],
# 
#         'errorlog' => [
#             'driver' => 'errorlog',
#             'level' => env('LOG_LEVEL', 'debug'),
#             'replace_placeholders' => true,
#         ],
# 
#         'null' => [
#             'driver' => 'monolog',
#             'handler' => NullHandler::class,
#         ],
# 
#         'emergency' => [
#             'path' => storage_path('logs/laravel.log'),
#         ],
# 
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/mail.php
# ======================================================================
# <?php
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Default Mailer
#     |--------------------------------------------------------------------------
#     |
#     | This option controls the default mailer that is used to send all email
#     | messages unless another mailer is explicitly specified when sending
#     | the message. All additional mailers can be configured within the
#     | "mailers" array. Examples of each type of mailer are provided.
#     |
#     */
# 
#     'default' => env('MAIL_MAILER', 'log'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Mailer Configurations
#     |--------------------------------------------------------------------------
#     |
#     | Here you may configure all of the mailers used by your application plus
#     | their respective settings. Several examples have been configured for
#     | you and you are free to add your own as your application requires.
#     |
#     | Laravel supports a variety of mail "transport" drivers that can be used
#     | when delivering an email. You may specify which one you're using for
#     | your mailers below. You may also add additional mailers if needed.
#     |
#     | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
#     |            "postmark", "resend", "log", "array",
#     |            "failover", "roundrobin"
#     |
#     */
# 
#     'mailers' => [
# 
#         'smtp' => [
#             'transport' => 'smtp',
#             'scheme' => env('MAIL_SCHEME'),
#             'url' => env('MAIL_URL'),
#             'host' => env('MAIL_HOST', '127.0.0.1'),
#             'port' => env('MAIL_PORT', 2525),
#             'username' => env('MAIL_USERNAME'),
#             'password' => env('MAIL_PASSWORD'),
#             'timeout' => null,
#             'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
#         ],
# 
#         'ses' => [
#             'transport' => 'ses',
#         ],
# 
#         'postmark' => [
#             'transport' => 'postmark',
#             // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
#             // 'client' => [
#             //     'timeout' => 5,
#             // ],
#         ],
# 
#         'resend' => [
#             'transport' => 'resend',
#         ],
# 
#         'sendmail' => [
#             'transport' => 'sendmail',
#             'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
#         ],
# 
#         'log' => [
#             'transport' => 'log',
#             'channel' => env('MAIL_LOG_CHANNEL'),
#         ],
# 
#         'array' => [
#             'transport' => 'array',
#         ],
# 
#         'failover' => [
#             'transport' => 'failover',
#             'mailers' => [
#                 'smtp',
#                 'log',
#             ],
#             'retry_after' => 60,
#         ],
# 
#         'roundrobin' => [
#             'transport' => 'roundrobin',
#             'mailers' => [
#                 'ses',
#                 'postmark',
#             ],
#             'retry_after' => 60,
#         ],
# 
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Global "From" Address
#     |--------------------------------------------------------------------------
#     |
#     | You may wish for all emails sent by your application to be sent from
#     | the same address. Here you may specify a name and address that is
#     | used globally for all emails that are sent by your application.
#     |
#     */
# 
#     'from' => [
#         'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
#         'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/queue.php
# ======================================================================
# <?php
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Default Queue Connection Name
#     |--------------------------------------------------------------------------
#     |
#     | Laravel's queue supports a variety of backends via a single, unified
#     | API, giving you convenient access to each backend using identical
#     | syntax for each. The default queue connection is defined below.
#     |
#     */
# 
#     'default' => env('QUEUE_CONNECTION', 'database'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Queue Connections
#     |--------------------------------------------------------------------------
#     |
#     | Here you may configure the connection options for every queue backend
#     | used by your application. An example configuration is provided for
#     | each backend supported by Laravel. You're also free to add more.
#     |
#     | Drivers: "sync", "database", "beanstalkd", "sqs", "redis",
#     |          "deferred", "background", "failover", "null"
#     |
#     */
# 
#     'connections' => [
# 
#         'sync' => [
#             'driver' => 'sync',
#         ],
# 
#         'database' => [
#             'driver' => 'database',
#             'connection' => env('DB_QUEUE_CONNECTION'),
#             'table' => env('DB_QUEUE_TABLE', 'jobs'),
#             'queue' => env('DB_QUEUE', 'default'),
#             'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
#             'after_commit' => false,
#         ],
# 
#         'beanstalkd' => [
#             'driver' => 'beanstalkd',
#             'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
#             'queue' => env('BEANSTALKD_QUEUE', 'default'),
#             'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
#             'block_for' => 0,
#             'after_commit' => false,
#         ],
# 
#         'sqs' => [
#             'driver' => 'sqs',
#             'key' => env('AWS_ACCESS_KEY_ID'),
#             'secret' => env('AWS_SECRET_ACCESS_KEY'),
#             'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
#             'queue' => env('SQS_QUEUE', 'default'),
#             'suffix' => env('SQS_SUFFIX'),
#             'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
#             'after_commit' => false,
#         ],
# 
#         'redis' => [
#             'driver' => 'redis',
#             'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
#             'queue' => env('REDIS_QUEUE', 'default'),
#             'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
#             'block_for' => null,
#             'after_commit' => false,
#         ],
# 
#         'deferred' => [
#             'driver' => 'deferred',
#         ],
# 
#         'background' => [
#             'driver' => 'background',
#         ],
# 
#         'failover' => [
#             'driver' => 'failover',
#             'connections' => [
#                 'database',
#                 'deferred',
#             ],
#         ],
# 
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Job Batching
#     |--------------------------------------------------------------------------
#     |
#     | The following options configure the database and table that store job
#     | batching information. These options can be updated to any database
#     | connection and table which has been defined by your application.
#     |
#     */
# 
#     'batching' => [
#         'database' => env('DB_CONNECTION', 'sqlite'),
#         'table' => 'job_batches',
#     ],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Failed Queue Jobs
#     |--------------------------------------------------------------------------
#     |
#     | These options configure the behavior of failed queue job logging so you
#     | can control how and where failed jobs are stored. Laravel ships with
#     | support for storing failed jobs in a simple file or in a database.
#     |
#     | Supported drivers: "database-uuids", "dynamodb", "file", "null"
#     |
#     */
# 
#     'failed' => [
#         'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
#         'database' => env('DB_CONNECTION', 'sqlite'),
#         'table' => 'failed_jobs',
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/services.php
# ======================================================================
# <?php
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Third Party Services
#     |--------------------------------------------------------------------------
#     |
#     | This file is for storing the credentials for third party services such
#     | as Resend, Postmark, AWS, and more. This file provides the de facto
#     | location for this type of information, allowing packages to have
#     | a conventional file to locate the various service credentials.
#     |
#     */
# 
#     'postmark' => [
#         'key' => env('POSTMARK_API_KEY'),
#     ],
# 
#     'resend' => [
#         'key' => env('RESEND_API_KEY'),
#     ],
# 
#     'ses' => [
#         'key' => env('AWS_ACCESS_KEY_ID'),
#         'secret' => env('AWS_SECRET_ACCESS_KEY'),
#         'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
#     ],
# 
#     'slack' => [
#         'notifications' => [
#             'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
#             'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
#         ],
#     ],
# 
# ];
# 

# ======================================================================
# FILE: config/session.php
# ======================================================================
# <?php
# 
# use Illuminate\Support\Str;
# 
# return [
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Default Session Driver
#     |--------------------------------------------------------------------------
#     |
#     | This option determines the default session driver that is utilized for
#     | incoming requests. Laravel supports a variety of storage options to
#     | persist session data. Database storage is a great default choice.
#     |
#     | Supported: "file", "cookie", "database", "memcached",
#     |            "redis", "dynamodb", "array"
#     |
#     */
# 
#     'driver' => env('SESSION_DRIVER', 'database'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Lifetime
#     |--------------------------------------------------------------------------
#     |
#     | Here you may specify the number of minutes that you wish the session
#     | to be allowed to remain idle before it expires. If you want them
#     | to expire immediately when the browser is closed then you may
#     | indicate that via the expire_on_close configuration option.
#     |
#     */
# 
#     'lifetime' => (int) env('SESSION_LIFETIME', 120),
# 
#     'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Encryption
#     |--------------------------------------------------------------------------
#     |
#     | This option allows you to easily specify that all of your session data
#     | should be encrypted before it's stored. All encryption is performed
#     | automatically by Laravel and you may use the session like normal.
#     |
#     */
# 
#     'encrypt' => env('SESSION_ENCRYPT', false),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session File Location
#     |--------------------------------------------------------------------------
#     |
#     | When utilizing the "file" session driver, the session files are placed
#     | on disk. The default storage location is defined here; however, you
#     | are free to provide another location where they should be stored.
#     |
#     */
# 
#     'files' => storage_path('framework/sessions'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Database Connection
#     |--------------------------------------------------------------------------
#     |
#     | When using the "database" or "redis" session drivers, you may specify a
#     | connection that should be used to manage these sessions. This should
#     | correspond to a connection in your database configuration options.
#     |
#     */
# 
#     'connection' => env('SESSION_CONNECTION'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Database Table
#     |--------------------------------------------------------------------------
#     |
#     | When using the "database" session driver, you may specify the table to
#     | be used to store sessions. Of course, a sensible default is defined
#     | for you; however, you're welcome to change this to another table.
#     |
#     */
# 
#     'table' => env('SESSION_TABLE', 'sessions'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Cache Store
#     |--------------------------------------------------------------------------
#     |
#     | When using one of the framework's cache driven session backends, you may
#     | define the cache store which should be used to store the session data
#     | between requests. This must match one of your defined cache stores.
#     |
#     | Affects: "dynamodb", "memcached", "redis"
#     |
#     */
# 
#     'store' => env('SESSION_STORE'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Sweeping Lottery
#     |--------------------------------------------------------------------------
#     |
#     | Some session drivers must manually sweep their storage location to get
#     | rid of old sessions from storage. Here are the chances that it will
#     | happen on a given request. By default, the odds are 2 out of 100.
#     |
#     */
# 
#     'lottery' => [2, 100],
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Cookie Name
#     |--------------------------------------------------------------------------
#     |
#     | Here you may change the name of the session cookie that is created by
#     | the framework. Typically, you should not need to change this value
#     | since doing so does not grant a meaningful security improvement.
#     |
#     */
# 
#     'cookie' => env(
#         'SESSION_COOKIE',
#         Str::slug((string) env('APP_NAME', 'laravel')).'-session'
#     ),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Cookie Path
#     |--------------------------------------------------------------------------
#     |
#     | The session cookie path determines the path for which the cookie will
#     | be regarded as available. Typically, this will be the root path of
#     | your application, but you're free to change this when necessary.
#     |
#     */
# 
#     'path' => env('SESSION_PATH', '/'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Cookie Domain
#     |--------------------------------------------------------------------------
#     |
#     | This value determines the domain and subdomains the session cookie is
#     | available to. By default, the cookie will be available to the root
#     | domain without subdomains. Typically, this shouldn't be changed.
#     |
#     */
# 
#     'domain' => env('SESSION_DOMAIN'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | HTTPS Only Cookies
#     |--------------------------------------------------------------------------
#     |
#     | By setting this option to true, session cookies will only be sent back
#     | to the server if the browser has a HTTPS connection. This will keep
#     | the cookie from being sent to you when it can't be done securely.
#     |
#     */
# 
#     'secure' => env('SESSION_SECURE_COOKIE'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | HTTP Access Only
#     |--------------------------------------------------------------------------
#     |
#     | Setting this value to true will prevent JavaScript from accessing the
#     | value of the cookie and the cookie will only be accessible through
#     | the HTTP protocol. It's unlikely you should disable this option.
#     |
#     */
# 
#     'http_only' => env('SESSION_HTTP_ONLY', true),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Same-Site Cookies
#     |--------------------------------------------------------------------------
#     |
#     | This option determines how your cookies behave when cross-site requests
#     | take place, and can be used to mitigate CSRF attacks. By default, we
#     | will set this value to "lax" to permit secure cross-site requests.
#     |
#     | See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
#     |
#     | Supported: "lax", "strict", "none", null
#     |
#     */
# 
#     'same_site' => env('SESSION_SAME_SITE', 'lax'),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Partitioned Cookies
#     |--------------------------------------------------------------------------
#     |
#     | Setting this value to true will tie the cookie to the top-level site for
#     | a cross-site context. Partitioned cookies are accepted by the browser
#     | when flagged "secure" and the Same-Site attribute is set to "none".
#     |
#     */
# 
#     'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),
# 
#     /*
#     |--------------------------------------------------------------------------
#     | Session Serialization
#     |--------------------------------------------------------------------------
#     |
#     | This value controls the serialization strategy for session data, which
#     | is JSON by default. Setting this to "php" allows the storage of PHP
#     | objects in the session but can make an application vulnerable to
#     | "gadget chain" serialization attacks if the APP_KEY is leaked.
#     |
#     | Supported: "json", "php"
#     |
#     */
# 
#     'serialization' => 'json',
# 
# ];
# 

# ======================================================================
# FILE: database/factories/UnitKerjaFactory.php
# ======================================================================
# <?php
# 
# namespace Database\Factories;
# 
# use App\Models\UnitKerja;
# use Illuminate\Database\Eloquent\Factories\Factory;
# 
# /**
#  * @extends Factory<UnitKerja>
#  */
# class UnitKerjaFactory extends Factory
# {
#     protected $model = UnitKerja::class;
# 
#     public function definition(): array
#     {
#         return [
#             'kode_unit' => 'UNIT-'.fake()->unique()->numerify('####'),
#             'nama_unit' => 'Unit Kerja '.fake()->city(),
#             'wilayah_daop' => 'Daop '.fake()->numberBetween(1, 9).' '.fake()->city(),
#             'tipe_unit' => fake()->randomElement([
#                 'daop_divre',
#                 'depo_sarana',
#                 'resort_prasarana',
#                 'stasiun',
#             ]),
#         ];
#     }
# }
# 

# ======================================================================
# FILE: database/factories/UserFactory.php
# ======================================================================
# <?php
# 
# namespace Database\Factories;
# 
# use App\Models\UnitKerja;
# use App\Models\User;
# use Illuminate\Database\Eloquent\Factories\Factory;
# use Illuminate\Support\Facades\Hash;
# use Illuminate\Support\Str;
# 
# /**
#  * @extends Factory<User>
#  */
# class UserFactory extends Factory
# {
#     protected static ?string $password;
# 
#     public function definition(): array
#     {
#         return [
#             'nipp' => fake()->unique()->numerify('9#####'),
#             'nama_lengkap' => fake()->name(),
#             'email' => fake()->unique()->safeEmail(),
#             'no_hp' => fake()->numerify('08##########'),
#             'password' => static::$password ??= Hash::make('password'),
#             'role' => 'tka',
#             'spesialisasi_tka' => fake()->randomElement(['Mekanik', 'Elektrik', 'Sinyal', 'Jalan Rel']),
#             'unit_kerja_id' => UnitKerja::factory(),
#             'is_active' => true,
#             'remember_token' => Str::random(10),
#         ];
#     }
# 
#     public function admin(): static
#     {
#         return $this->state(fn (array $attributes) => [
#             'role' => 'admin',
#             'spesialisasi_tka' => null,
#         ]);
#     }
# 
#     public function manajemen(): static
#     {
#         return $this->state(fn (array $attributes) => [
#             'role' => 'manajemen',
#             'spesialisasi_tka' => null,
#         ]);
#     }
# 
#     public function inactive(): static
#     {
#         return $this->state(fn (array $attributes) => [
#             'is_active' => false,
#         ]);
#     }
# }
# 

# ======================================================================
# FILE: database/migrations/0000_01_01_000000_create_unit_kerja_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('unit_kerja', function (Blueprint $table) {
#             $table->id();
#             $table->string('kode_unit', 50)->unique();
#             $table->string('nama_unit', 150);
#             $table->string('wilayah_daop', 100);
#             $table->enum('tipe_unit', [
#                 'pusat',
#                 'daop_divre',
#                 'depo_sarana',
#                 'resort_prasarana',
#                 'stasiun',
#             ]);
#             $table->timestamps();
# 
#             $table->index(['tipe_unit', 'wilayah_daop']);
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('unit_kerja');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/0001_01_01_000000_create_users_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('users', function (Blueprint $table) {
#             $table->id();
#             $table->string('nipp', 30)->unique();
#             $table->string('nama_lengkap', 150);
#             $table->string('email')->unique();
#             $table->string('no_hp', 30)->nullable();
#             $table->string('password');
#             $table->enum('role', ['admin', 'tka', 'manajemen'])->default('tka');
#             $table->string('spesialisasi_tka', 100)->nullable();
#             $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->restrictOnDelete();
#             $table->boolean('is_active')->default(true);
#             $table->rememberToken();
#             $table->timestamps();
# 
#             $table->index(['role', 'unit_kerja_id']);
#             $table->index('is_active');
#         });
# 
#         Schema::create('password_reset_tokens', function (Blueprint $table) {
#             $table->string('email')->primary();
#             $table->string('token');
#             $table->timestamp('created_at')->nullable();
#         });
# 
#         Schema::create('sessions', function (Blueprint $table) {
#             $table->string('id')->primary();
#             $table->foreignId('user_id')->nullable()->index();
#             $table->string('ip_address', 45)->nullable();
#             $table->text('user_agent')->nullable();
#             $table->longText('payload');
#             $table->integer('last_activity')->index();
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('sessions');
#         Schema::dropIfExists('password_reset_tokens');
#         Schema::dropIfExists('users');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/0001_01_01_000001_create_cache_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     /**
#      * Run the migrations.
#      */
#     public function up(): void
#     {
#         Schema::create('cache', function (Blueprint $table) {
#             $table->string('key')->primary();
#             $table->mediumText('value');
#             $table->bigInteger('expiration')->index();
#         });
# 
#         Schema::create('cache_locks', function (Blueprint $table) {
#             $table->string('key')->primary();
#             $table->string('owner');
#             $table->bigInteger('expiration')->index();
#         });
#     }
# 
#     /**
#      * Reverse the migrations.
#      */
#     public function down(): void
#     {
#         Schema::dropIfExists('cache');
#         Schema::dropIfExists('cache_locks');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/0001_01_01_000002_create_jobs_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     /**
#      * Run the migrations.
#      */
#     public function up(): void
#     {
#         Schema::create('jobs', function (Blueprint $table) {
#             $table->id();
#             $table->string('queue')->index();
#             $table->longText('payload');
#             $table->unsignedSmallInteger('attempts');
#             $table->unsignedInteger('reserved_at')->nullable();
#             $table->unsignedInteger('available_at');
#             $table->unsignedInteger('created_at');
#         });
# 
#         Schema::create('job_batches', function (Blueprint $table) {
#             $table->string('id')->primary();
#             $table->string('name');
#             $table->integer('total_jobs');
#             $table->integer('pending_jobs');
#             $table->integer('failed_jobs');
#             $table->longText('failed_job_ids');
#             $table->mediumText('options')->nullable();
#             $table->integer('cancelled_at')->nullable();
#             $table->integer('created_at');
#             $table->integer('finished_at')->nullable();
#         });
# 
#         Schema::create('failed_jobs', function (Blueprint $table) {
#             $table->id();
#             $table->string('uuid')->unique();
#             $table->string('connection');
#             $table->string('queue');
#             $table->longText('payload');
#             $table->longText('exception');
#             $table->timestamp('failed_at')->useCurrent();
# 
#             $table->index(['connection', 'queue', 'failed_at']);
#         });
#     }
# 
#     /**
#      * Reverse the migrations.
#      */
#     public function down(): void
#     {
#         Schema::dropIfExists('jobs');
#         Schema::dropIfExists('job_batches');
#         Schema::dropIfExists('failed_jobs');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000001_create_kategori_sarpras_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('kategori_sarpras', function (Blueprint $table) {
#             $table->id();
#             $table->string('kode_kategori', 30)->unique();
#             $table->string('nama_kategori', 100);
#             $table->enum('kelompok_aset', ['sarana', 'prasarana']);
#             $table->text('deskripsi')->nullable();
#             $table->timestamps();
# 
#             $table->index('kelompok_aset');
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('kategori_sarpras');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000002_create_aset_sarpras_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('aset_sarpras', function (Blueprint $table) {
#             $table->id();
#             $table->string('kode_sarpras', 50)->unique();
#             $table->string('nama_aset', 150);
#             $table->foreignId('kategori_id')->constrained('kategori_sarpras')->restrictOnDelete();
#             $table->foreignId('unit_induk_id')->constrained('unit_kerja')->restrictOnDelete();
#             $table->string('kode_rangkaian', 50)->nullable();
#             $table->text('spesifikasi_singkat')->nullable();
#             $table->date('jadwal_perawatan_berikutnya')->nullable();
#             $table->enum('status_kondisi', [
#                 'bagus',
#                 'cacat_minor',
#                 'butuh_perbaikan',
#                 'dalam_perbaikan',
#                 'afkir',
#             ])->default('bagus');
#             $table->string('qr_token', 64)->unique();
#             $table->timestamps();
# 
#             $table->index('nama_aset');
#             $table->index('kode_rangkaian');
#             $table->index(['unit_induk_id', 'status_kondisi']);
#             $table->index('jadwal_perawatan_berikutnya');
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('aset_sarpras');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000003_create_tickets_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('tickets', function (Blueprint $table) {
#             $table->id();
#             $table->string('nomor_tiket', 30)->unique();
#             $table->foreignId('aset_id')->constrained('aset_sarpras')->restrictOnDelete();
#             $table->foreignId('pelapor_id')->constrained('users')->restrictOnDelete();
#             $table->foreignId('admin_verifikator_id')->nullable()->constrained('users')->nullOnDelete();
#             $table->foreignId('teknisi_id')->nullable()->constrained('users')->nullOnDelete();
#             $table->enum('sumber_tiket', ['laporan_temuan', 'inspeksi_rutin']);
#             $table->string('judul_keluhan', 200);
#             $table->text('deskripsi_temuan');
#             $table->string('lokasi_temuan', 200);
#             $table->enum('urgensi', ['low', 'medium', 'high', 'critical'])->default('medium');
#             $table->enum('dampak_operasi', [
#                 'normal',
#                 'pembatasan_kecepatan',
#                 'siap_operasi_terbatas',
#                 'tidak_laik_operasi',
#             ])->default('normal');
#             $table->enum('status_tiket', [
#                 'open',
#                 'assigned',
#                 'in_progress',
#                 'pending_part',
#                 'resolved',
#                 'closed',
#                 'rejected',
#             ])->default('open');
#             $table->text('keterangan_pending_part')->nullable();
#             $table->text('catatan_perbaikan')->nullable();
#             $table->text('alasan_penolakan')->nullable();
#             $table->string('foto_awal')->nullable();
#             $table->string('foto_akhir')->nullable();
#             $table->boolean('is_escalated')->default(false);
#             $table->dateTime('batas_sla')->nullable();
#             $table->dateTime('waktu_assigned')->nullable();
#             $table->dateTime('waktu_mulai_kerja')->nullable();
#             $table->dateTime('waktu_resolved')->nullable();
#             $table->dateTime('waktu_closed')->nullable();
#             $table->timestamps();
# 
#             $table->index(['aset_id', 'status_tiket']);
#             $table->index(['teknisi_id', 'status_tiket']);
#             $table->index(['status_tiket', 'urgensi']);
#             $table->index('batas_sla');
#             $table->index('created_at');
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('tickets');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000004_create_ticket_logs_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('ticket_logs', function (Blueprint $table) {
#             $table->id();
#             $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
#             $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
#             $table->string('status_sebelum', 30)->nullable();
#             $table->string('status_sesudah', 30)->nullable();
#             $table->text('catatan_aktivitas');
#             $table->string('foto_lampiran')->nullable();
#             $table->timestamp('created_at')->useCurrent();
# 
#             $table->index(['ticket_id', 'created_at']);
#             $table->index('user_id');
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('ticket_logs');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000005_create_ticket_handovers_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('ticket_handovers', function (Blueprint $table) {
#             $table->id();
#             $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
#             $table->foreignId('dari_teknisi_id')->constrained('users')->restrictOnDelete();
#             $table->foreignId('ke_teknisi_id')->constrained('users')->restrictOnDelete();
#             $table->text('progres_terakhir');
#             $table->enum('status_handover', ['menunggu_terima', 'diterima'])->default('menunggu_terima');
#             $table->dateTime('waktu_handover');
#             $table->timestamps();
# 
#             $table->index(['ticket_id', 'status_handover']);
#             $table->index('ke_teknisi_id');
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('ticket_handovers');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000006_create_inspeksi_rutin_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('inspeksi_rutin', function (Blueprint $table) {
#             $table->id();
#             $table->string('nomor_inspeksi', 30)->unique();
#             $table->foreignId('aset_id')->constrained('aset_sarpras')->restrictOnDelete();
#             $table->foreignId('tka_id')->constrained('users')->restrictOnDelete();
#             $table->date('tanggal_inspeksi');
#             $table->enum('shift', ['pagi', 'siang', 'malam']);
#             $table->string('lokasi', 200)->nullable();
#             $table->text('catatan')->nullable();
#             $table->enum('status', ['draft', 'selesai'])->default('draft');
#             $table->timestamps();
# 
#             $table->index(['aset_id', 'tanggal_inspeksi']);
#             $table->index(['tka_id', 'tanggal_inspeksi']);
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('inspeksi_rutin');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000007_create_inspeksi_detail_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('inspeksi_detail', function (Blueprint $table) {
#             $table->id();
#             $table->foreignId('inspeksi_rutin_id')->constrained('inspeksi_rutin')->cascadeOnDelete();
#             $table->string('item_checklist', 200);
#             $table->enum('hasil', ['baik', 'cacat_minor', 'tidak_laik']);
#             $table->text('keterangan')->nullable();
#             $table->string('foto')->nullable();
#             $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
#             $table->timestamps();
# 
#             $table->index(['inspeksi_rutin_id', 'hasil']);
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('inspeksi_detail');
#     }
# };
# 

# ======================================================================
# FILE: database/migrations/2026_11_20_000008_create_email_notifications_table.php
# ======================================================================
# <?php
# 
# use Illuminate\Database\Migrations\Migration;
# use Illuminate\Database\Schema\Blueprint;
# use Illuminate\Support\Facades\Schema;
# 
# return new class extends Migration
# {
#     public function up(): void
#     {
#         Schema::create('email_notifications', function (Blueprint $table) {
#             $table->id();
#             $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
#             $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
#             $table->string('to_email');
#             $table->string('tipe', 50);
#             $table->string('subject');
#             $table->longText('body');
#             $table->enum('status', ['pending', 'sent', 'failed'])->default('pending');
#             $table->dateTime('sent_at')->nullable();
#             $table->text('error_message')->nullable();
#             $table->timestamps();
# 
#             $table->index(['status', 'created_at']);
#             $table->index('to_email');
#         });
#     }
# 
#     public function down(): void
#     {
#         Schema::dropIfExists('email_notifications');
#     }
# };
# 

# ======================================================================
# FILE: database/seeders/AsetSarprasSeeder.php
# ======================================================================
# <?php
# 
# namespace Database\Seeders;
# 
# use App\Models\AsetSarpras;
# use App\Models\KategoriSarpras;
# use App\Models\UnitKerja;
# use Illuminate\Database\Seeder;
# use Illuminate\Support\Str;
# 
# class AsetSarprasSeeder extends Seeder
# {
#     public function run(): void
#     {
#         $categories = KategoriSarpras::query()->pluck('id', 'kode_kategori');
#         $units = UnitKerja::query()->pluck('id', 'kode_unit');
# 
#         $assets = [
#             [
#                 'kode_sarpras' => 'CC206-13-01',
#                 'nama_aset' => 'Lokomotif CC206 13 01',
#                 'kategori_id' => $categories['LOK'],
#                 'unit_induk_id' => $units['DEPO-LOK-JNG'],
#                 'kode_rangkaian' => 'CC206-13',
#                 'spesifikasi_singkat' => 'Lokomotif diesel elektrik, daya 1.500 HP, berat 106 ton.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-03',
#                 'status_kondisi' => 'bagus',
#             ],
#             [
#                 'kode_sarpras' => 'CC206-13-02',
#                 'nama_aset' => 'Lokomotif CC206 13 02',
#                 'kategori_id' => $categories['LOK'],
#                 'unit_induk_id' => $units['DEPO-LOK-JNG'],
#                 'kode_rangkaian' => 'CC206-13',
#                 'spesifikasi_singkat' => 'Lokomotif diesel elektrik, daya 1.500 HP, berat 106 ton.',
#                 'jadwal_perawatan_berikutnya' => '2026-11-28',
#                 'status_kondisi' => 'cacat_minor',
#             ],
#             [
#                 'kode_sarpras' => 'CC201-83-05',
#                 'nama_aset' => 'Lokomotif CC201 83 05',
#                 'kategori_id' => $categories['LOK'],
#                 'unit_induk_id' => $units['DEPO-LOK-JNG'],
#                 'kode_rangkaian' => 'CC201-83',
#                 'spesifikasi_singkat' => 'Lokomotif diesel elektrik, daya 1.450 HP, berat 84 ton.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-10',
#                 'status_kondisi' => 'butuh_perbaikan',
#             ],
#             [
#                 'kode_sarpras' => 'K1-0-18-01',
#                 'nama_aset' => 'Kereta Eksekutif K1 0 18 01',
#                 'kategori_id' => $categories['KRT'],
#                 'unit_induk_id' => $units['DEPO-KRT-JKTK'],
#                 'kode_rangkaian' => 'K1-0-18',
#                 'spesifikasi_singkat' => 'Kereta eksekutif, kapasitas 50 penumpang, pendingin udara.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-01',
#                 'status_kondisi' => 'bagus',
#             ],
#             [
#                 'kode_sarpras' => 'K1-0-18-02',
#                 'nama_aset' => 'Kereta Eksekutif K1 0 18 02',
#                 'kategori_id' => $categories['KRT'],
#                 'unit_induk_id' => $units['DEPO-KRT-JKTK'],
#                 'kode_rangkaian' => 'K1-0-18',
#                 'spesifikasi_singkat' => 'Kereta eksekutif, kapasitas 50 penumpang, pendingin udara.',
#                 'jadwal_perawatan_berikutnya' => '2026-11-25',
#                 'status_kondisi' => 'dalam_perbaikan',
#             ],
#             [
#                 'kode_sarpras' => 'K3-0-18-01',
#                 'nama_aset' => 'Kereta Ekonomi K3 0 18 01',
#                 'kategori_id' => $categories['KRT'],
#                 'unit_induk_id' => $units['DEPO-KRT-JKTK'],
#                 'kode_rangkaian' => 'K3-0-18',
#                 'spesifikasi_singkat' => 'Kereta ekonomi, kapasitas 106 penumpang, kipas angin.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-07',
#                 'status_kondisi' => 'bagus',
#             ],
#             [
#                 'kode_sarpras' => 'K3-0-18-02',
#                 'nama_aset' => 'Kereta Ekonomi K3 0 18 02',
#                 'kategori_id' => $categories['KRT'],
#                 'unit_induk_id' => $units['DEPO-KRT-JKTK'],
#                 'kode_rangkaian' => 'K3-0-18',
#                 'spesifikasi_singkat' => 'Kereta ekonomi, kapasitas 106 penumpang, kipas angin.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-15',
#                 'status_kondisi' => 'cacat_minor',
#             ],
#             [
#                 'kode_sarpras' => 'WESEL-MGR-01',
#                 'nama_aset' => 'Wesel Manggarai 01',
#                 'kategori_id' => $categories['JRB'],
#                 'unit_induk_id' => $units['RESOR-JR-MGR'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Wesel tipe R54, jalur 3, wesel kiri.',
#                 'jadwal_perawatan_berikutnya' => '2026-11-27',
#                 'status_kondisi' => 'cacat_minor',
#             ],
#             [
#                 'kode_sarpras' => 'JEMBATAN-BH-101',
#                 'nama_aset' => 'Jembatan BH 101 Manggarai',
#                 'kategori_id' => $categories['JRB'],
#                 'unit_induk_id' => $units['RESOR-JR-MGR'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Jembatan baja bentang 25 meter, jalur hulu.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-20',
#                 'status_kondisi' => 'bagus',
#             ],
#             [
#                 'kode_sarpras' => 'REL-MGR-04',
#                 'nama_aset' => 'Jalan Rel KM 4+200 Manggarai',
#                 'kategori_id' => $categories['JRB'],
#                 'unit_induk_id' => $units['RESOR-JR-MGR'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Rel R54, bantalan beton, jalur 4.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-05',
#                 'status_kondisi' => 'bagus',
#             ],
#             [
#                 'kode_sarpras' => 'SINYAL-MGR-01',
#                 'nama_aset' => 'Sinyal Elektrik Manggarai 01',
#                 'kategori_id' => $categories['SNT'],
#                 'unit_induk_id' => $units['RESOR-JR-MGR'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Sinyal muka, lampu LED, sistem persinyalan elektrik.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-02',
#                 'status_kondisi' => 'bagus',
#             ],
#             [
#                 'kode_sarpras' => 'TELKOM-MGR-02',
#                 'nama_aset' => 'Perangkat Telekomunikasi Manggarai 02',
#                 'kategori_id' => $categories['SNT'],
#                 'unit_induk_id' => $units['RESOR-JR-MGR'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Radio trunking, frekuensi 400 MHz, 16 kanal.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-12',
#                 'status_kondisi' => 'butuh_perbaikan',
#             ],
#             [
#                 'kode_sarpras' => 'PERSINYALAN-JKTK-03',
#                 'nama_aset' => 'Persinyalan Stasiun Jakarta Kota 03',
#                 'kategori_id' => $categories['SNT'],
#                 'unit_induk_id' => $units['ST-JKTK'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Interlocking elektrik, 32 rute, terhubung ke pusat kendali.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-18',
#                 'status_kondisi' => 'bagus',
#             ],
#             [
#                 'kode_sarpras' => 'ESKALATOR-JKTK-01',
#                 'nama_aset' => 'Eskalator Stasiun Jakarta Kota 01',
#                 'kategori_id' => $categories['FST'],
#                 'unit_induk_id' => $units['ST-JKTK'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Eskalator naik, lebar 1 meter, kapasitas 6.000 orang per jam.',
#                 'jadwal_perawatan_berikutnya' => '2026-11-30',
#                 'status_kondisi' => 'cacat_minor',
#             ],
#             [
#                 'kode_sarpras' => 'LIFT-JKTK-01',
#                 'nama_aset' => 'Lift Stasiun Jakarta Kota 01',
#                 'kategori_id' => $categories['FST'],
#                 'unit_induk_id' => $units['ST-JKTK'],
#                 'kode_rangkaian' => null,
#                 'spesifikasi_singkat' => 'Lift penumpang, kapasitas 1.000 kg, dua lantai.',
#                 'jadwal_perawatan_berikutnya' => '2026-12-22',
#                 'status_kondisi' => 'bagus',
#             ],
#         ];
# 
#         foreach ($assets as $asset) {
#             $record = AsetSarpras::firstOrNew(['kode_sarpras' => $asset['kode_sarpras']]);
#             $record->fill($asset);
# 
#             if (blank($record->qr_token)) {
#                 $record->qr_token = (string) Str::uuid();
#             }
# 
#             $record->save();
#         }
#     }
# }
# 

# ======================================================================
# FILE: database/seeders/DatabaseSeeder.php
# ======================================================================
# <?php
# 
# namespace Database\Seeders;
# 
# use Illuminate\Database\Console\Seeds\WithoutModelEvents;
# use Illuminate\Database\Seeder;
# 
# class DatabaseSeeder extends Seeder
# {
#     use WithoutModelEvents;
# 
#     public function run(): void
#     {
#         $this->call([
#             UnitKerjaSeeder::class,
#             UserSeeder::class,
#             KategoriSarprasSeeder::class,
#             AsetSarprasSeeder::class,
#         ]);
#     }
# }
# 

# ======================================================================
# FILE: database/seeders/KategoriSarprasSeeder.php
# ======================================================================
# <?php
# 
# namespace Database\Seeders;
# 
# use App\Models\KategoriSarpras;
# use Illuminate\Database\Seeder;
# 
# class KategoriSarprasSeeder extends Seeder
# {
#     public function run(): void
#     {
#         $categories = [
#             [
#                 'kode_kategori' => 'LOK',
#                 'nama_kategori' => 'Lokomotif',
#                 'kelompok_aset' => 'sarana',
#                 'deskripsi' => 'Lokomotif diesel elektrik dan diesel hidraulik untuk operasi kereta.',
#             ],
#             [
#                 'kode_kategori' => 'KRT',
#                 'nama_kategori' => 'Kereta Penumpang',
#                 'kelompok_aset' => 'sarana',
#                 'deskripsi' => 'Kereta eksekutif, bisnis, ekonomi, dan kereta khusus penumpang.',
#             ],
#             [
#                 'kode_kategori' => 'JRB',
#                 'nama_kategori' => 'Jalan Rel & Jembatan',
#                 'kelompok_aset' => 'prasarana',
#                 'deskripsi' => 'Rel, wesel, bantalan, jembatan, dan bangunan jalan rel.',
#             ],
#             [
#                 'kode_kategori' => 'SNT',
#                 'nama_kategori' => 'Sintelis',
#                 'kelompok_aset' => 'prasarana',
#                 'deskripsi' => 'Sistem persinyalan, telekomunikasi, dan kelistrikan operasi.',
#             ],
#             [
#                 'kode_kategori' => 'FST',
#                 'nama_kategori' => 'Fasilitas Stasiun',
#                 'kelompok_aset' => 'prasarana',
#                 'deskripsi' => 'Fasilitas pelayanan penumpang dan bangunan stasiun.',
#             ],
#         ];
# 
#         foreach ($categories as $category) {
#             KategoriSarpras::updateOrCreate(
#                 ['kode_kategori' => $category['kode_kategori']],
#                 $category
#             );
#         }
#     }
# }
# 

# ======================================================================
# FILE: database/seeders/UnitKerjaSeeder.php
# ======================================================================
# <?php
# 
# namespace Database\Seeders;
# 
# use App\Models\UnitKerja;
# use Illuminate\Database\Seeder;
# 
# class UnitKerjaSeeder extends Seeder
# {
#     public function run(): void
#     {
#         $units = [
#             [
#                 'kode_unit' => 'PUSAT',
#                 'nama_unit' => 'Kantor Pusat PT Kereta Api Indonesia (Persero)',
#                 'wilayah_daop' => 'Jakarta',
#                 'tipe_unit' => 'pusat',
#             ],
#             [
#                 'kode_unit' => 'DAOP-1',
#                 'nama_unit' => 'Daerah Operasi 1 Jakarta',
#                 'wilayah_daop' => 'Daop 1 Jakarta',
#                 'tipe_unit' => 'daop_divre',
#             ],
#             [
#                 'kode_unit' => 'DEPO-LOK-JNG',
#                 'nama_unit' => 'Depo Lokomotif Jatinegara',
#                 'wilayah_daop' => 'Daop 1 Jakarta',
#                 'tipe_unit' => 'depo_sarana',
#             ],
#             [
#                 'kode_unit' => 'DEPO-KRT-JKTK',
#                 'nama_unit' => 'Depo Kereta Jakarta Kota',
#                 'wilayah_daop' => 'Daop 1 Jakarta',
#                 'tipe_unit' => 'depo_sarana',
#             ],
#             [
#                 'kode_unit' => 'RESOR-JR-MGR',
#                 'nama_unit' => 'Resort Jalan Rel Manggarai',
#                 'wilayah_daop' => 'Daop 1 Jakarta',
#                 'tipe_unit' => 'resort_prasarana',
#             ],
#             [
#                 'kode_unit' => 'ST-JKTK',
#                 'nama_unit' => 'Stasiun Jakarta Kota',
#                 'wilayah_daop' => 'Daop 1 Jakarta',
#                 'tipe_unit' => 'stasiun',
#             ],
#         ];
# 
#         foreach ($units as $unit) {
#             UnitKerja::updateOrCreate(['kode_unit' => $unit['kode_unit']], $unit);
#         }
#     }
# }
# 

# ======================================================================
# FILE: database/seeders/UserSeeder.php
# ======================================================================
# <?php
# 
# namespace Database\Seeders;
# 
# use App\Models\UnitKerja;
# use App\Models\User;
# use Illuminate\Database\Seeder;
# use Illuminate\Support\Facades\Hash;
# 
# class UserSeeder extends Seeder
# {
#     public function run(): void
#     {
#         $unitIds = UnitKerja::query()->pluck('id', 'kode_unit');
# 
#         $users = [
#             [
#                 'nipp' => '10001',
#                 'nama_lengkap' => 'Ahmad Fauzi',
#                 'email' => 'ahmad.fauzi@kai.id',
#                 'no_hp' => '081210001001',
#                 'role' => 'admin',
#                 'spesialisasi_tka' => null,
#                 'unit_kerja_id' => $unitIds['DAOP-1'],
#                 'password' => 'admin123',
#             ],
#             [
#                 'nipp' => '10002',
#                 'nama_lengkap' => 'Siti Nurhaliza',
#                 'email' => 'siti.nurhaliza@kai.id',
#                 'no_hp' => '081210001002',
#                 'role' => 'admin',
#                 'spesialisasi_tka' => null,
#                 'unit_kerja_id' => $unitIds['DEPO-KRT-JKTK'],
#                 'password' => 'admin123',
#             ],
#             [
#                 'nipp' => '20001',
#                 'nama_lengkap' => 'Budi Santoso',
#                 'email' => 'budi.santoso@kai.id',
#                 'no_hp' => '081220002001',
#                 'role' => 'tka',
#                 'spesialisasi_tka' => 'Mekanik',
#                 'unit_kerja_id' => $unitIds['DEPO-LOK-JNG'],
#                 'password' => 'tka123',
#             ],
#             [
#                 'nipp' => '20002',
#                 'nama_lengkap' => 'Rizky Pratama',
#                 'email' => 'rizky.pratama@kai.id',
#                 'no_hp' => '081220002002',
#                 'role' => 'tka',
#                 'spesialisasi_tka' => 'Elektrik',
#                 'unit_kerja_id' => $unitIds['DEPO-KRT-JKTK'],
#                 'password' => 'tka123',
#             ],
#             [
#                 'nipp' => '20003',
#                 'nama_lengkap' => 'Dedi Kurniawan',
#                 'email' => 'dedi.kurniawan@kai.id',
#                 'no_hp' => '081220002003',
#                 'role' => 'tka',
#                 'spesialisasi_tka' => 'Sinyal',
#                 'unit_kerja_id' => $unitIds['RESOR-JR-MGR'],
#                 'password' => 'tka123',
#             ],
#             [
#                 'nipp' => '30001',
#                 'nama_lengkap' => 'Hendra Wijaya',
#                 'email' => 'hendra.wijaya@kai.id',
#                 'no_hp' => '081230003001',
#                 'role' => 'manajemen',
#                 'spesialisasi_tka' => null,
#                 'unit_kerja_id' => $unitIds['PUSAT'],
#                 'password' => 'manajemen123',
#             ],
#             [
#                 'nipp' => '30002',
#                 'nama_lengkap' => 'Dewi Anggraini',
#                 'email' => 'dewi.anggraini@kai.id',
#                 'no_hp' => '081230003002',
#                 'role' => 'manajemen',
#                 'spesialisasi_tka' => null,
#                 'unit_kerja_id' => $unitIds['DAOP-1'],
#                 'password' => 'manajemen123',
#             ],
#         ];
# 
#         foreach ($users as $data) {
#             $password = $data['password'];
#             unset($data['password']);
# 
#             User::updateOrCreate(
#                 ['nipp' => $data['nipp']],
#                 [...$data, 'password' => Hash::make($password), 'is_active' => true]
#             );
#         }
#     }
# }
# 

# ======================================================================
# FILE: package.json
# ======================================================================
# {
#     "$schema": "https://www.schemastore.org/package.json",
#     "private": true,
#     "type": "module",
#     "scripts": {
#         "build": "vite build",
#         "dev": "vite"
#     },
#     "devDependencies": {
#         "@tailwindcss/vite": "^4.0.0",
#         "concurrently": "^10.0.3",
#         "laravel-vite-plugin": "^3.1",
#         "tailwindcss": "^4.0.0",
#         "vite": "^8.0.0"
#     },
#     "optionalDependencies": {
#         "@laravel/multiplex": "^0.4.1"
#     },
#     "dependencies": {
#         "alpinejs": "^3.17.5",
#         "chart.js": "^4.6.1",
#         "html5-qrcode": "^2.3.8",
#         "tom-select": "^2.7.0"
#     }
# }
# 

# ======================================================================
# FILE: phpunit.xml
# ======================================================================
# <?xml version="1.0" encoding="UTF-8"?>
# <phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
#          xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
#          bootstrap="vendor/autoload.php"
#          colors="true"
# >
#     <testsuites>
#         <testsuite name="Unit">
#             <directory>tests/Unit</directory>
#         </testsuite>
#         <testsuite name="Feature">
#             <directory>tests/Feature</directory>
#         </testsuite>
#     </testsuites>
#     <source>
#         <include>
#             <directory>app</directory>
#         </include>
#     </source>
#     <php>
#         <env name="APP_ENV" value="testing"/>
#         <env name="APP_MAINTENANCE_DRIVER" value="file"/>
#         <env name="BCRYPT_ROUNDS" value="4"/>
#         <env name="BROADCAST_CONNECTION" value="null"/>
#         <env name="CACHE_STORE" value="array"/>
#         <env name="DB_CONNECTION" value="sqlite"/>
#         <env name="DB_DATABASE" value=":memory:"/>
#         <env name="DB_URL" value=""/>
#         <env name="MAIL_MAILER" value="array"/>
#         <env name="QUEUE_CONNECTION" value="sync"/>
#         <env name="SESSION_DRIVER" value="array"/>
#         <env name="PULSE_ENABLED" value="false"/>
#         <env name="TELESCOPE_ENABLED" value="false"/>
#         <env name="NIGHTWATCH_ENABLED" value="false"/>
#     </php>
# </phpunit>
# 

# ======================================================================
# FILE: public/index.php
# ======================================================================
# <?php
# 
# use Illuminate\Foundation\Application;
# use Illuminate\Http\Request;
# 
# define('LARAVEL_START', microtime(true));
# 
# // Determine if the application is in maintenance mode...
# if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
#     require $maintenance;
# }
# 
# // Register the Composer autoloader...
# require __DIR__.'/../vendor/autoload.php';
# 
# // Bootstrap Laravel and handle the request...
# /** @var Application $app */
# $app = require_once __DIR__.'/../bootstrap/app.php';
# 
# $app->handleRequest(Request::capture());
# 

# ======================================================================
# FILE: public/manifest.json
# ======================================================================
# {
#     "name": "KAI Sarpras Ticketing",
#     "short_name": "KAI Sarpras",
#     "description": "Pelaporan dan pemeliharaan sarana prasarana PT Kereta Api Indonesia",
#     "start_url": "/",
#     "scope": "/",
#     "display": "standalone",
#     "orientation": "portrait-primary",
#     "background_color": "#0f172a",
#     "theme_color": "#f97316",
#     "lang": "id",
#     "icons": [
#         {
#             "src": "/icons/icon-192.png",
#             "sizes": "192x192",
#             "type": "image/png",
#             "purpose": "any maskable"
#         },
#         {
#             "src": "/icons/icon-512.png",
#             "sizes": "512x512",
#             "type": "image/png",
#             "purpose": "any maskable"
#         }
#     ]
# }
# 

# ======================================================================
# FILE: public/offline.html
# ======================================================================
# <!DOCTYPE html>
# <html lang="id">
# <head>
#     <meta charset="utf-8">
#     <meta name="viewport" content="width=device-width, initial-scale=1">
#     <meta name="theme-color" content="#0f172a">
#     <title>Mode Offline · KAI Sarpras</title>
#     <style>
#         body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0f172a;color:#e2e8f0;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;padding:24px;text-align:center}
#         .badge{display:inline-grid;place-items:center;width:56px;height:56px;border-radius:16px;background:#f97316;font-weight:900;margin-bottom:16px}
#         h1{font-size:1.25rem;margin:0 0 8px}
#         p{color:#94a3b8;max-width:420px;line-height:1.5;font-size:.9rem}
#         button{margin-top:20px;background:#f97316;color:#fff;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
#     </style>
# </head>
# <body>
#     <div>
#         <div class="badge">KAI</div>
#         <h1>Anda sedang offline</h1>
#         <p>Koneksi internet terputus. Formulir tiket yang sedang diisi tetap tersimpan di perangkat dan dapat dilanjutkan saat koneksi pulih.</p>
#         <button onclick="location.reload()">Coba lagi</button>
#     </div>
# </body>
# </html>
# 

# ======================================================================
# FILE: public/sw.js
# ======================================================================
# const CACHE = 'kai-sarpras-v1';
# const OFFLINE_URL = '/offline.html';
# const PRECACHE = [OFFLINE_URL, '/manifest.json', '/icons/icon-192.png', '/icons/icon-512.png'];
# 
# self.addEventListener('install', (event) => {
#     event.waitUntil(
#         caches.open(CACHE).then((cache) => cache.addAll(PRECACHE).catch(() => {})).then(() => self.skipWaiting())
#     );
# });
# 
# self.addEventListener('activate', (event) => {
#     event.waitUntil(
#         caches.keys()
#             .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
#             .then(() => self.clients.claim())
#     );
# });
# 
# self.addEventListener('fetch', (event) => {
#     const request = event.request;
# 
#     if (request.method !== 'GET') {
#         return;
#     }
# 
#     const url = new URL(request.url);
# 
#     if (url.origin !== self.location.origin) {
#         return;
#     }
# 
#     if (request.mode === 'navigate') {
#         event.respondWith(
#             fetch(request)
#                 .then((response) => {
#                     const copy = response.clone();
#                     caches.open(CACHE).then((cache) => cache.put(request, copy)).catch(() => {});
#                     return response;
#                 })
#                 .catch(async () => {
#                     const cached = await caches.match(request);
#                     return cached || caches.match(OFFLINE_URL);
#                 })
#         );
#         return;
#     }
# 
#     if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
#         event.respondWith(
#             caches.match(request).then((cached) => cached || fetch(request).then((response) => {
#                 const copy = response.clone();
#                 caches.open(CACHE).then((cache) => cache.put(request, copy)).catch(() => {});
#                 return response;
#             }))
#         );
#     }
# });
# 

# ======================================================================
# FILE: resources/css/app.css
# ======================================================================
# @import 'tailwindcss';
# 
# @source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
# @source '../../storage/framework/views/*.php';
# 
# @theme {
#     --font-sans: 'Inter', 'Segoe UI', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji',
#         'Segoe UI Symbol', 'Noto Color Emoji';
#     --font-display: 'Poppins', 'Inter', 'Segoe UI', ui-sans-serif, system-ui, sans-serif;
#     --font-mono: 'JetBrains Mono', 'Cascadia Code', ui-monospace, monospace;
# 
#     /* ─── Official KAI GSM Brand Colors ─── */
#     --color-kai-navy:        #2d2b70;
#     --color-kai-navy-deep:   #1d1b54;
#     --color-kai-navy-soft:   #3b398a;
#     --color-kai-orange:      #f26924;
#     --color-kai-orange-deep: #d95311;
#     --color-kai-orange-soft: #fef0e9;
#     --color-kai-mist:        #f4f5f9;
#     --color-kai-line:        #dcdbe8;
#     --color-kai-muted:       #6b6888;
#     --color-kai-ink:         #1b1a32;
# 
#     /* Remap slate to KAI navy scale */
#     --color-slate-900: #1d1b54;
#     --color-slate-800: #262444;
#     --color-slate-700: #3a385c;
#     --color-slate-600: #514f73;
#     --color-slate-500: #6c6a8f;
#     --color-slate-400: #8d8ba9;
#     --color-slate-300: #b9b8ce;
#     --color-slate-200: #dedde8;
#     --color-slate-100: #f0eff5;
#     --color-slate-50:  #f8f8fb;
# 
#     /* Remap orange to KAI orange scale */
#     --color-orange-700: #b84107;
#     --color-orange-600: #d95311;
#     --color-orange-500: #f26924;
#     --color-orange-400: #f78b54;
#     --color-orange-300: #faad85;
#     --color-orange-200: #fccfb6;
#     --color-orange-100: #fde8dc;
#     --color-orange-50:  #fef5f0;
# }
# 
# /* ═══════════════════════════════════════════
#    BASE
# ═══════════════════════════════════════════ */
# @layer base {
#     :root { color-scheme: light; }
# 
#     body {
#         background-color: var(--color-kai-mist);
#         color: var(--color-kai-ink);
#         font-family: var(--font-sans);
#         font-feature-settings: "cv02", "cv03", "cv04", "cv11";
#         -webkit-font-smoothing: antialiased;
#     }
# 
#     h1, h2, h3,
#     .kai-page-title,
#     .kai-section-title {
#         font-family: var(--font-display);
#     }
# 
#     button, a, input, select, textarea {
#         -webkit-tap-highlight-color: transparent;
#     }
# 
#     button:focus-visible,
#     a:focus-visible,
#     input:focus-visible,
#     select:focus-visible,
#     textarea:focus-visible {
#         outline: 2.5px solid rgba(242, 105, 36, 0.4);
#         outline-offset: 2px;
#         border-radius: 4px;
#     }
# }
# 
# /* ═══════════════════════════════════════════
#    SIDEBAR NAV LINKS
# ═══════════════════════════════════════════ */
# @layer components {
# 
#     .kai-nav-link {
#         display: flex;
#         align-items: center;
#         gap: 10px;
#         border-radius: 10px;
#         padding: 10px 12px;
#         color: #3c3a56;
#         font-size: 13px;
#         font-weight: 500;
#         transition: background-color 0.14s ease, color 0.14s ease;
#         width: 100%;
#         text-align: left;
#     }
# 
#     .kai-nav-link:hover {
#         background: #f0eff8;
#         color: var(--color-kai-navy);
#     }
# 
#     .kai-nav-link.is-active {
#         background: linear-gradient(to right, #fff3ec, #fff8f5);
#         color: #c24400;
#         font-weight: 600;
#         box-shadow: inset 3px 0 0 var(--color-kai-orange);
#     }
# 
#     /* ─── Hero banner ─── */
#     .kai-hero {
#         position: relative;
#         overflow: hidden;
#         border-radius: 20px;
#         background:
#             radial-gradient(ellipse at 92% 20%, rgba(242, 105, 36, 0.5) 0%, transparent 50%),
#             radial-gradient(ellipse at 10% 85%, rgba(45, 43, 112, 0.9) 0%, transparent 55%),
#             linear-gradient(135deg, #1d1b54 0%, #2d2b70 55%, #252375 100%);
#         color: #fff;
#         box-shadow:
#             0 24px 50px -16px rgba(29, 27, 84, 0.55),
#             0 1px 2px rgba(29, 27, 84, 0.2);
#     }
# 
#     .kai-hero::before {
#         content: '';
#         position: absolute;
#         top: -60px;
#         right: -60px;
#         width: 280px;
#         height: 280px;
#         border-radius: 50%;
#         border: 44px solid rgba(255,255,255,0.03);
#         pointer-events: none;
#     }
# 
#     .kai-hero::after {
#         content: '';
#         position: absolute;
#         inset: auto 0 -60px 40%;
#         height: 180px;
#         background: radial-gradient(ellipse, rgba(242, 105, 36, 0.35), transparent 65%);
#         filter: blur(16px);
#         pointer-events: none;
#     }
# 
#     /* ─── Eyebrow label ─── */
#     .kai-eyebrow {
#         font-size: 11px;
#         letter-spacing: 1.4px;
#         text-transform: uppercase;
#         font-weight: 700;
#         color: var(--color-kai-orange);
#     }
# 
#     /* ─── Cards ─── */
#     .kai-card {
#         border: 1px solid var(--color-kai-line);
#         border-radius: 14px;
#         background: #fff;
#         box-shadow: 0 1px 4px rgba(37, 34, 113, 0.04), 0 2px 8px rgba(37, 34, 113, 0.03);
#     }
# 
#     .kai-card, .kai-table-wrap {
#         color: var(--color-kai-ink);
#     }
# 
#     /* ─── Page heading ─── */
#     .kai-page-head {
#         display: flex;
#         align-items: flex-end;
#         justify-content: space-between;
#         gap: 16px;
#         margin-bottom: 24px;
#     }
# 
#     .kai-page-title {
#         color: var(--color-kai-navy);
#         font-size: clamp(20px, 2.2vw, 28px);
#         font-weight: 700;
#         letter-spacing: -0.02em;
#         line-height: 1.2;
#     }
# 
#     .kai-page-subtitle {
#         margin-top: 5px;
#         color: var(--color-kai-muted);
#         font-size: 13px;
#         line-height: 1.55;
#     }
# 
#     .kai-section-title {
#         color: var(--color-kai-navy);
#         font-size: 14px;
#         font-weight: 700;
#         letter-spacing: -0.01em;
#     }
# 
#     /* ─── Stat cards ─── */
#     .kai-stat-card {
#         border: 1px solid var(--color-kai-line);
#         border-radius: 14px;
#         background: #fff;
#         padding: 18px 16px;
#         box-shadow: 0 1px 4px rgba(37, 34, 113, 0.04);
#         transition: transform 0.15s ease, box-shadow 0.15s ease;
#     }
# 
#     .kai-stat-card:hover {
#         transform: translateY(-2px);
#         box-shadow: 0 6px 18px rgba(37, 34, 113, 0.09);
#     }
# 
#     .kai-stat-card.accent {
#         border-color: #fccfb6;
#         background: linear-gradient(135deg, #fff, #fff8f4);
#     }
# 
#     /* ─── Tables ─── */
#     .kai-table-wrap {
#         overflow: hidden;
#         border: 1px solid var(--color-kai-line);
#         border-radius: 14px;
#         background: #fff;
#         box-shadow: 0 1px 4px rgba(37, 34, 113, 0.04), 0 2px 8px rgba(37, 34, 113, 0.03);
#     }
# 
#     .kai-table {
#         width: 100%;
#         border-collapse: separate;
#         border-spacing: 0;
#         text-align: left;
#         font-size: 13px;
#     }
# 
#     .kai-table thead th {
#         background: #f7f6fb;
#         color: #55527a;
#         font-size: 10px;
#         font-weight: 700;
#         letter-spacing: 0.08em;
#         padding: 11px 16px;
#         text-transform: uppercase;
#         white-space: nowrap;
#         border-bottom: 1px solid var(--color-kai-line);
#     }
# 
#     .kai-table tbody td {
#         border-top: 1px solid #efeeF7;
#         padding: 13px 16px;
#         vertical-align: middle;
#     }
# 
#     .kai-table tbody tr {
#         transition: background-color 0.12s ease;
#     }
# 
#     .kai-table tbody tr:hover {
#         background: #fbfaff;
#     }
# 
#     /* ─── Form fields ─── */
#     .kai-field {
#         width: 100%;
#         border: 1px solid #d4d2e8;
#         border-radius: 9px;
#         background: #fff;
#         padding: 10px 12px;
#         color: var(--color-kai-ink);
#         font-size: 13px;
#         font-family: var(--font-sans);
#         transition: border-color 0.15s ease, box-shadow 0.15s ease;
#     }
# 
#     .kai-field::placeholder {
#         color: #9896b4;
#     }
# 
#     .kai-field:focus {
#         border-color: var(--color-kai-orange);
#         box-shadow: 0 0 0 3px rgba(242, 105, 36, 0.12);
#         outline: none;
#     }
# 
#     .kai-label {
#         display: block;
#         margin-bottom: 6px;
#         color: #3a3869;
#         font-size: 12px;
#         font-weight: 650;
#         letter-spacing: 0.01em;
#     }
# 
#     /* ─── Icon box ─── */
#     .kai-icon-box {
#         display: grid;
#         width: 42px;
#         height: 42px;
#         flex: none;
#         place-items: center;
#         border-radius: 12px;
#         background: var(--color-kai-orange-soft);
#         color: var(--color-kai-orange-deep);
#     }
# 
#     .kai-icon-box-navy {
#         display: grid;
#         width: 42px;
#         height: 42px;
#         flex: none;
#         place-items: center;
#         border-radius: 12px;
#         background: rgba(45, 43, 112, 0.08);
#         color: var(--color-kai-navy);
#     }
# 
#     /* ─── Divider heading ─── */
#     .kai-divider-heading {
#         display: flex;
#         align-items: center;
#         gap: 10px;
#         color: var(--color-kai-muted);
#         font-size: 11px;
#         font-weight: 700;
#         letter-spacing: 0.08em;
#         text-transform: uppercase;
#     }
# 
#     .kai-divider-heading::after {
#         height: 1px;
#         flex: 1;
#         background: var(--color-kai-line);
#         content: '';
#     }
# 
#     /* ─── Buttons ─── */
#     .kai-btn {
#         display: inline-flex;
#         align-items: center;
#         gap: 7px;
#         border-radius: 10px;
#         padding: 9px 16px;
#         font-size: 13px;
#         font-weight: 600;
#         font-family: var(--font-sans);
#         transition: background-color 0.18s, color 0.18s, transform 0.15s, box-shadow 0.18s;
#         cursor: pointer;
#         white-space: nowrap;
#     }
# 
#     .kai-btn:active { transform: translateY(1px); }
# 
#     .kai-btn-primary {
#         background: var(--color-kai-orange);
#         color: #fff;
#         font-weight: 700;
#         box-shadow: 0 2px 8px rgba(242, 105, 36, 0.25);
#     }
# 
#     .kai-btn-primary:hover {
#         background: var(--color-kai-orange-deep);
#         box-shadow: 0 6px 16px rgba(242, 105, 36, 0.4);
#     }
# 
#     .kai-btn-dark {
#         background: var(--color-kai-navy);
#         color: #fff;
#         font-weight: 700;
#         box-shadow: 0 2px 8px rgba(45, 43, 112, 0.2);
#     }
# 
#     .kai-btn-dark:hover {
#         background: var(--color-kai-navy-soft);
#         box-shadow: 0 6px 16px rgba(45, 43, 112, 0.35);
#     }
# 
#     .kai-btn-ghost {
#         border: 1px solid var(--color-kai-line);
#         background: #fff;
#         color: var(--color-kai-navy);
#     }
# 
#     .kai-btn-ghost:hover {
#         border-color: var(--color-kai-orange);
#         color: var(--color-kai-orange);
#         background: #fff8f4;
#     }
# 
#     .kai-btn-outline {
#         border: 1.5px solid var(--color-kai-navy);
#         background: transparent;
#         color: var(--color-kai-navy);
#     }
# 
#     .kai-btn-outline:hover {
#         background: var(--color-kai-navy);
#         color: #fff;
#     }
# 
#     /* ─── Status dot ─── */
#     .kai-status-dot {
#         width: 7px;
#         height: 7px;
#         border-radius: 50%;
#         background: currentColor;
#         display: inline-block;
#     }
# 
#     /* ─── Badge / pill ─── */
#     .kai-badge {
#         display: inline-flex;
#         align-items: center;
#         gap: 5px;
#         border-radius: 999px;
#         padding: 3px 10px;
#         font-size: 11px;
#         font-weight: 700;
#         letter-spacing: 0.03em;
#     }
# 
#     /* ─── Page breadcrumb strip ─── */
#     .kai-breadcrumb {
#         display: flex;
#         align-items: center;
#         gap: 6px;
#         font-size: 12px;
#         color: var(--color-kai-muted);
#         margin-bottom: 20px;
#     }
# 
#     .kai-breadcrumb a { color: var(--color-kai-navy); font-weight: 500; }
#     .kai-breadcrumb a:hover { text-decoration: underline; }
#     .kai-breadcrumb-sep { opacity: 0.4; }
# }
# 
# @media (max-width: 640px) {
#     .kai-page-head {
#         align-items: flex-start;
#         flex-direction: column;
#     }
#     .kai-table thead th,
#     .kai-table tbody td {
#         padding-right: 12px;
#         padding-left: 12px;
#     }
# }
# 

# ======================================================================
# FILE: resources/js/app.js
# ======================================================================
# import TomSelect from 'tom-select';
# import 'tom-select/dist/css/tom-select.default.css';
# 
# import Alpine from 'alpinejs';
# import './forms';
# import { initScanner, extractAsetKey } from './scan';
# import { watermarkFiles } from './watermark';
# 
# window.TomSelect = TomSelect;
# window.Alpine = Alpine;
# window.KAI = { initScanner, extractAsetKey, watermarkFiles };
# 
# Alpine.start();
# 
# if (document.querySelector('[data-kai-charts]')) {
#     import('./charts').then((module) => {
#         document.querySelectorAll('[data-kai-charts]').forEach((element) => module.default(element));
#     });
# }
# 

# ======================================================================
# FILE: resources/js/charts.js
# ======================================================================
# ﻿import {
#     BarController,
#     BarElement,
#     CategoryScale,
#     Chart,
#     DoughnutController,
#     Legend,
#     LineController,
#     LineElement,
#     LinearScale,
#     PointElement,
#     Tooltip,
# } from 'chart.js';
# 
# Chart.register(
#     BarController, BarElement, LineController, LineElement, PointElement,
#     CategoryScale, LinearScale, DoughnutController, Tooltip, Legend,
# );
# 
# Chart.defaults.font.family = 'Instrument Sans, ui-sans-serif, system-ui, sans-serif';
# Chart.defaults.font.size = 11;
# Chart.defaults.color = '#475569';
# 
# export default function renderKaiCharts(root) {
#     if (!root) {
#         return;
#     }
# 
#     const state = { charts: [] };
# 
#     const categories = JSON.parse(root.dataset.categories || '[]');
#     const ringkas = JSON.parse(root.dataset.circuits || '[]');
#     const trend = JSON.parse(root.dataset.trend || '{}');
# 
#     const destroy = () => {
#         state.charts.forEach((chart) => chart.destroy());
#         state.charts = [];
#     };
# 
#     const chartFor = (id) => {
#         const canvas = root.querySelector('#' + id);
#         return canvas ? canvas.getContext('2d') : null;
#     };
# 
#     if (categories.length && chartFor('chart-kategori')) {
#         state.charts.push(new Chart(chartFor('chart-kategori'), {
#             type: 'bar',
#             data: {
#                 labels: categories.map((row) => row.nama),
#                 datasets: [
#                     {
#                         label: 'Bagus',
#                         data: categories.map((row) => row.bagus),
#                         backgroundColor: '#10b981',
#                         borderRadius: 4,
#                     },
#                     {
#                         label: 'Perlu perbaikan',
#                         data: categories.map((row) => row.perlu),
#                         backgroundColor: '#f97316',
#                         borderRadius: 4,
#                     },
#                     {
#                         label: 'Afkir',
#                         data: categories.map((row) => row.afkir || 0),
#                         backgroundColor: '#64748b',
#                         borderRadius: 4,
#                     },
#                 ],
#             },
#             options: {
#                 responsive: true,
#                 maintainAspectRatio: false,
#                 scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } },
#                 plugins: { legend: { position: 'bottom' } },
#             },
#         }));
#     }
# 
#     if (ringkas.length && chartFor('chart-rangkaian')) {
#         state.charts.push(new Chart(chartFor('chart-rangkaian'), {
#             type: 'bar',
#             data: {
#                 labels: ringkas.map((row) => row.rangkaian),
#                 datasets: [{
#                     label: 'Kesiapan (%)',
#                     data: ringkas.map((row) => row.kesiapan),
#                     backgroundColor: ringkas.map((row) => (row.kesiapan >= 90 ? '#10b981' : row.kesiapan >= 70 ? '#f59e0b' : '#ef4444')),
#                     borderRadius: 4,
#                 }],
#             },
#             options: {
#                 indexAxis: 'y',
#                 responsive: true,
#                 maintainAspectRatio: false,
#                 scales: { x: { beginAtZero: true, max: 100 } },
#                 plugins: { legend: { display: false } },
#             },
#         }));
#     }
# 
#     if (trend.labels && chartFor('chart-trend')) {
#         state.charts.push(new Chart(chartFor('chart-trend'), {
#             type: 'line',
#             data: {
#                 labels: trend.labels,
#                 datasets: [
#                     {
#                         label: 'Tiket masuk',
#                         data: trend.masuk,
#                         borderColor: '#f97316',
#                         backgroundColor: 'rgba(249,115,22,.15)',
#                         fill: true,
#                         tension: 0.35,
#                     },
#                     {
#                         label: 'Tiket closed',
#                         data: trend.selesai,
#                         borderColor: '#0ea5e9',
#                         backgroundColor: 'rgba(14,165,233,.12)',
#                         fill: true,
#                         tension: 0.35,
#                     },
#                 ],
#             },
#             options: {
#                 responsive: true,
#                 maintainAspectRatio: false,
#                 scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
#                 plugins: { legend: { position: 'bottom' } },
#             },
#         }));
#     }
# 
#     window.addEventListener('beforeunload', destroy);
# }
# 
# 

# ======================================================================
# FILE: resources/js/draft-store.js
# ======================================================================
# const DB_NAME = 'kai-sarpras';
# const STORE = 'drafts';
# const VERSION = 1;
# 
# function openDb() {
#     return new Promise((resolve, reject) => {
#         if (!('indexedDB' in window)) {
#             reject(new Error('IndexedDB tidak tersedia'));
#             return;
#         }
# 
#         const request = indexedDB.open(DB_NAME, VERSION);
# 
#         request.onupgradeneeded = () => {
#             const db = request.result;
#             if (!db.objectStoreNames.contains(STORE)) {
#                 db.createObjectStore(STORE);
#             }
#         };
# 
#         request.onsuccess = () => resolve(request.result);
#         request.onerror = () => reject(request.error);
#     });
# }
# 
# function tx(db, mode) {
#     return db.transaction(STORE, mode).objectStore(STORE);
# }
# 
# function localStorageKey(key) {
#     return 'idb.' + key;
# }
# 
# export async function saveDraftRecord(key, record) {
#     try {
#         const db = await openDb();
#         await new Promise((resolve, reject) => {
#             const request = tx(db, 'readwrite').put(record, key);
#             request.onsuccess = () => resolve();
#             request.onerror = () => reject(request.error);
#         });
#         db.close();
#     } catch (e) {
#         // IndexedDB gagal: simpan ringkasan (tanpa foto) di localStorage
#     }
# 
#     try {
#         const { photos, ...meta } = record;
#         localStorage.setItem(localStorageKey(key), JSON.stringify(meta));
#     } catch (e) {
#         // penyimpanan penuh, abaikan
#     }
# }
# 
# export async function loadDraftRecord(key) {
#     try {
#         const db = await openDb();
#         const record = await new Promise((resolve, reject) => {
#             const request = tx(db, 'readonly').get(key);
#             request.onsuccess = () => resolve(request.result ?? null);
#             request.onerror = () => reject(request.error);
#         });
#         db.close();
# 
#         if (record) {
#             return record;
#         }
#     } catch (e) {
#         // lanjut ke fallback localStorage
#     }
# 
#     try {
#         const raw = localStorage.getItem(localStorageKey(key));
#         return raw ? JSON.parse(raw) : null;
#     } catch (e) {
#         return null;
#     }
# }
# 
# export async function removeDraftRecord(key) {
#     try {
#         const db = await openDb();
#         await new Promise((resolve, reject) => {
#             const request = tx(db, 'readwrite').delete(key);
#             request.onsuccess = () => resolve();
#             request.onerror = () => reject(request.error);
#         });
#         db.close();
#     } catch (e) {
#         // abaikan
#     }
# 
#     try {
#         localStorage.removeItem(localStorageKey(key));
#     } catch (e) {
#         // abaikan
#     }
# }
# 

# ======================================================================
# FILE: resources/js/forms.js
# ======================================================================
# import Alpine from 'alpinejs';
# import { saveDraftRecord, loadDraftRecord, removeDraftRecord } from './draft-store';
# 
# function fileToDataUrl(file) {
#     return new Promise((resolve) => {
#         const reader = new FileReader();
#         reader.onload = () => resolve(reader.result);
#         reader.onerror = () => resolve(null);
#         reader.readAsDataURL(file);
#     });
# }
# 
# function dataUrlToFile(dataUrl, name) {
#     const [header, base64] = dataUrl.split(',');
#     const mime = (header.match(/data:(.*?);/) || [])[1] || 'image/jpeg';
#     const binary = atob(base64 || '');
#     const bytes = new Uint8Array(binary.length);
# 
#     for (let i = 0; i < binary.length; i++) {
#         bytes[i] = binary.charCodeAt(i);
#     }
# 
#     return new File([bytes], name, { type: mime });
# }
# 
# Alpine.data('ticketForm', (config) => ({
#     config,
#     form: {
#         judul_keluhan: '',
#         deskripsi_temuan: '',
#         lokasi_temuan: '',
#         urgensi: 'medium',
#         dampak_operasi: 'normal',
#     },
#     selectedAsset: null,
#     duplicate: null,
#     confirmDuplicate: false,
#     offline: !navigator.onLine,
#     draftAvailable: false,
#     draftHasPhotos: false,
#     draftNotice: '',
#     submitErrors: [],
#     previews: { awal: [] },
#     photoData: { awal: [] },
#     photoBusy: false,
#     submitting: false,
#     scannerOpen: false,
#     scannerError: '',
#     scanner: null,
#     select: null,
#     draftTimer: null,
#     draftDebounce: null,
# 
#     init() {
#         this.offline = !navigator.onLine;
# 
#         this.select = new window.TomSelect('#aset-select', {
#             valueField: 'kode_sarpras',
#             labelField: 'kode_sarpras',
#             searchField: ['kode_sarpras', 'nama_aset'],
#             loadThrottle: 300,
#             maxOptions: 20,
#             placeholder: 'Ketik kode sarpras atau nama aset...',
#             render: {
#                 option: (item, escape) => `<div class="py-2 px-2"><div class="font-mono font-bold">${escape(item.kode_sarpras)}</div><div class="text-xs text-slate-500">${escape(item.nama_aset)}</div></div>`,
#                 option_create: (data, escape) => `<div class="create py-2 px-2">Cari: <strong>${escape(data.input)}</strong></div>`,
#             },
#             load: async (query, callback) => {
#                 try {
#                     const res = await fetch(this.config.autocompleteUrl + '?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' } });
#                     const json = await res.json();
#                     callback(json.data || []);
#                 } catch (e) {
#                     callback();
#                 }
#             },
#             onChange: (value) => {
#                 this.form.aset_id = value;
#                 this.checkDuplicate(value);
#                 this.queueDraft();
#             },
#         });
# 
#         if (this.config.assetKey) {
#             this.select.addOption({ kode_sarpras: this.config.assetKey, nama_aset: this.config.assetLabel || '' });
#             this.select.setValue(this.config.assetKey, true);
#             this.checkDuplicate(this.config.assetKey);
#         }
# 
#         this.form.aset_id = this.select.getValue();
# 
#         ['judul_keluhan', 'deskripsi_temuan', 'lokasi_temuan', 'urgensi', 'dampak_operasi'].forEach((field) => {
#             this.$watch('form.' + field, () => this.queueDraft());
#         });
# 
#         this.$watch('offline', (value) => {
#             if (value) {
#                 this.saveDraft(true);
#                 this.draftNotice = 'Koneksi terputus. Laporan tersimpan sebagai Draft Offline di perangkat ini.';
#             } else if (this.draftAvailable) {
#                 this.syncDraft(true);
#             }
#         });
# 
#         this.loadDraft();
# 
#         this.draftTimer = setInterval(() => this.saveDraft(false), 20000);
#     },
# 
#     async checkDuplicate(value) {
#         this.duplicate = null;
#         this.confirmDuplicate = false;
# 
#         if (!value) {
#             return;
#         }
# 
#         try {
#             const res = await fetch(this.config.checkUrl + '?kode_sarpras=' + encodeURIComponent(value), { headers: { Accept: 'application/json' } });
# 
#             if (!res.ok) {
#                 return;
#             }
# 
#             const json = await res.json();
#             this.selectedAsset = json.aset;
#             this.duplicate = json.duplikat ? json.ticket : null;
#         } catch (e) {
#             // offline: lewati pemeriksaan server
#         }
#     },
# 
#     async handlePhoto(event, kind) {
#         const input = event.target;
# 
#         if (!input.files.length) {
#             return;
#         }
# 
#         this.photoBusy = true;
# 
#         try {
#             const { files } = await window.KAI.watermarkFiles(input, {
#                 nipp: this.config.nipp,
#                 nama: this.config.nama,
#                 kode_sarpras: this.form.aset_id || this.config.assetKey,
#             });
# 
#             const dataUrls = [];
# 
#             for (const file of files) {
#                 const dataUrl = await fileToDataUrl(file);
#                 if (dataUrl) {
#                     dataUrls.push(dataUrl);
#                 }
#             }
# 
#             this.photoData[kind] = dataUrls;
#             this.previews[kind] = dataUrls.length ? dataUrls : files.map((file) => URL.createObjectURL(file));
#             await this.saveDraft(true);
#         } finally {
#             this.photoBusy = false;
#         }
#     },
# 
#     draftPayload() {
#         const aset = this.form.aset_id || (this.select ? this.select.getValue() : null);
#         const photos = { awal: this.photoData.awal };
# 
#         return {
#             form: { ...this.form, aset_id: aset },
#             aset,
#             photos,
#             savedAt: Date.now(),
#         };
#     },
# 
#     hasContent(payload) {
#         if (!payload) {
#             return false;
#         }
# 
#         const f = payload.form || {};
# 
#         return Boolean(payload.aset)
#             || (payload.photos && (payload.photos.awal || []).length > 0)
#             || ['judul_keluhan', 'deskripsi_temuan', 'lokasi_temuan'].some((key) => (f[key] || '').trim() !== '');
#     },
# 
#     async saveDraft(force) {
#         if (!force && this.offline === false && !this.hasContent(this.draftPayload())) {
#             return;
#         }
# 
#         const payload = this.draftPayload();
# 
#         if (!this.hasContent(payload)) {
#             return;
#         }
# 
#         await saveDraftRecord(this.config.draftKey, payload);
#         this.draftAvailable = true;
#         this.draftHasPhotos = (payload.photos.awal || []).length > 0;
#     },
# 
#     queueDraft() {
#         clearTimeout(this.draftDebounce);
#         this.draftDebounce = setTimeout(() => this.saveDraft(true), 800);
#     },
# 
#     async loadDraft() {
#         try {
#             const record = await loadDraftRecord(this.config.draftKey);
# 
#             if (record && this.hasContent(record)) {
#                 this.pendingDraft = record;
#                 this.draftAvailable = true;
#                 this.draftHasPhotos = ((record.photos || {}).awal || []).length > 0;
#             }
#         } catch (e) {
#             this.draftAvailable = false;
#         }
#     },
# 
#     applyDraft(record) {
#         if (!record) {
#             return;
#         }
# 
#         this.form = { ...this.form, ...(record.form || {}) };
# 
#         const aset = record.aset || (record.form || {}).aset_id;
#         if (aset) {
#             this.select.addOption({ kode_sarpras: aset, nama_aset: '' });
#             this.select.setValue(aset, true);
#             this.form.aset_id = aset;
#         }
# 
#         const photos = ((record.photos || {}).awal || []);
#         if (photos.length) {
#             this.photoData.awal = photos;
#             this.previews.awal = photos;
#         }
#     },
# 
#     async restoreDraft() {
#         try {
#             const record = this.pendingDraft || await loadDraftRecord(this.config.draftKey);
#             this.applyDraft(record);
#             this.draftAvailable = false;
#             this.draftNotice = 'Draft dipulihkan. Periksa kembali sebelum mengirim.';
#         } catch (e) {
#             // draft rusak, abaikan
#         }
#     },
# 
#     buildFormData() {
#         const data = new FormData();
#         const aset = this.form.aset_id || (this.select ? this.select.getValue() : '');
# 
#         data.append('aset_id', aset || '');
#         data.append('judul_keluhan', this.form.judul_keluhan || '');
#         data.append('deskripsi_temuan', this.form.deskripsi_temuan || '');
#         data.append('lokasi_temuan', this.form.lokasi_temuan || '');
#         data.append('urgensi', this.form.urgensi || 'medium');
#         data.append('dampak_operasi', this.form.dampak_operasi || 'normal');
# 
#         if (this.confirmDuplicate) {
#             data.append('konfirmasi_duplikat', '1');
#         }
# 
#         (this.photoData.awal || []).forEach((dataUrl, index) => {
#             data.append('foto_awal', dataUrlToFile(dataUrl, `foto-awal-${index + 1}.jpg`));
#         });
# 
#         return data;
#     },
# 
#     async postTicket() {
#         const response = await fetch(this.config.submitUrl, {
#             method: 'POST',
#             headers: {
#                 Accept: 'application/json',
#                 'X-Requested-With': 'XMLHttpRequest',
#                 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
#             },
#             body: this.buildFormData(),
#         });
# 
#         const json = await response.json().catch(() => ({}));
# 
#         return { response, json };
#     },
# 
#     async submitForm() {
#         if (this.duplicate && !this.confirmDuplicate) {
#             return;
#         }
# 
#         if (this.photoBusy || this.submitting) {
#             return;
#         }
# 
#         this.submitErrors = [];
# 
#         if (!navigator.onLine) {
#             await this.saveDraft(true);
#             this.draftNotice = 'Koneksi terputus. Laporan tersimpan sebagai Draft Offline di perangkat ini.';
#             return;
#         }
# 
#         await this.saveDraft(true);
#         this.submitting = true;
# 
#         try {
#             const { response, json } = await this.postTicket();
# 
#             if (response.ok && json.redirect) {
#                 await removeDraftRecord(this.config.draftKey);
#                 window.location.href = json.redirect;
#                 return;
#             }
# 
#             if (response.status === 422) {
#                 this.submitErrors = Object.values(json.errors || {}).flat();
#                 this.draftNotice = 'Periksa kembali isian Anda. Draft tetap tersimpan di perangkat.';
#                 return;
#             }
# 
#             this.draftNotice = 'Gagal mengirim laporan. Tersimpan sebagai Draft Offline — kirim ulang saat koneksi stabil.';
#         } catch (e) {
#             this.draftNotice = 'Koneksi gagal. Laporan tersimpan sebagai Draft Offline di perangkat ini.';
#         } finally {
#             this.submitting = false;
#         }
#     },
# 
#     async syncDraft(auto) {
#         if (this.submitting) {
#             return;
#         }
# 
#         if (!navigator.onLine) {
#             this.draftNotice = 'Masih offline. Draft tetap tersimpan di perangkat.';
#             return;
#         }
# 
#         try {
#             const record = this.pendingDraft || await loadDraftRecord(this.config.draftKey);
# 
#             if (!record || !this.hasContent(record)) {
#                 this.draftNotice = 'Tidak ada draft tersimpan.';
#                 return;
#             }
# 
#             this.applyDraft(record);
#             this.pendingDraft = record;
#             this.submitting = true;
# 
#             const { response, json } = await this.postTicket();
# 
#             if (response.ok && json.redirect) {
#                 await removeDraftRecord(this.config.draftKey);
#                 window.location.href = json.redirect;
#                 return;
#             }
# 
#             if (response.status === 422) {
#                 this.submitErrors = Object.values(json.errors || {}).flat();
#                 this.draftNotice = 'Draft terkirim namun ditolak validasi. Periksa isian lalu kirim ulang.';
#                 return;
#             }
# 
#             this.draftNotice = 'Draft belum berhasil dikirim. Coba lagi nanti.';
#         } catch (e) {
#             this.draftNotice = 'Gagal mengirim draft. Periksa koneksi Anda.';
#         } finally {
#             this.submitting = false;
#             if (auto) {
#                 this.draftAvailable = true;
#             }
#         }
#     },
# 
#     openScanner() {
#         this.scannerOpen = true;
#         this.scannerError = '';
# 
#         this.$nextTick(async () => {
#             try {
#                 this.scanner = window.KAI.initScanner('qr-reader', {
#                     onDecode: (text) => {
#                         const key = window.KAI.extractAsetKey(text);
#                         this.select.addOption({ kode_sarpras: key, nama_aset: '' });
#                         this.select.setValue(key, true);
#                         this.form.aset_id = key;
#                         this.checkDuplicate(key);
#                         this.queueDraft();
#                         this.stopScanner();
#                     },
#                     onError: (err) => {
#                         this.scannerError = err && err.message ? err.message : '';
#                     },
#                 });
# 
#                 await this.scanner.start();
#             } catch (e) {
#                 this.scannerError = 'Kamera tidak dapat diakses. Gunakan pencarian manual.';
#             }
#         });
#     },
# 
#     async stopScanner() {
#         this.scannerOpen = false;
# 
#         if (this.scanner) {
#             await this.scanner.stop();
#         }
#     },
# }));
# 
# Alpine.data('qrScanner', () => ({
#     scanner: null,
#     error: '',
#     status: '',
#     scanUrl: '',
# 
#     async start() {
#         this.error = '';
#         this.status = 'Membuka kamera...';
# 
#         try {
#             this.scanner = window.KAI.initScanner('qr-reader', {
#                 onDecode: (text) => {
#                     this.status = 'QR terdeteksi, mengalihkan...';
#                     const key = window.KAI.extractAsetKey(text);
#                     window.location.href = this.scanUrl + '/' + encodeURIComponent(key);
#                 },
#                 onError: () => {},
#             });
# 
#             await this.scanner.start();
#             this.status = 'Memindai...';
#         } catch (e) {
#             this.error = 'Kamera tidak dapat diakses. Pastikan izin kamera diberikan dan akses via HTTPS atau localhost.';
#             this.status = '';
#         }
#     },
# 
#     async stop() {
#         if (this.scanner) {
#             await this.scanner.stop();
#         }
# 
#         this.status = 'Berhenti.';
#     },
# }));
# 

# ======================================================================
# FILE: resources/js/scan.js
# ======================================================================
# import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';
# 
# export function initScanner(elementId, { onDecode, onError } = {}) {
#     const scanner = new Html5Qrcode(elementId, {
#         formatsToSupport: [
#             Html5QrcodeSupportedFormats.QR_CODE,
#             Html5QrcodeSupportedFormats.CODE_128,
#         ],
#         verbose: false,
#     });
# 
#     let running = false;
# 
#     async function start() {
#         if (running) {
#             return;
#         }
# 
#         await scanner.start(
#             { facingMode: 'environment' },
#             { fps: 10, qrbox: { width: 240, height: 240 } },
#             (decoded) => {
#                 running = false;
#                 scanner.stop().catch(() => {}).finally(() => onDecode?.(decoded));
#             },
#             (error) => onError?.(error),
#         );
# 
#         running = true;
#     }
# 
#     async function stop() {
#         if (!running) {
#             return;
#         }
# 
#         running = false;
# 
#         try {
#             await scanner.stop();
#         } catch (e) {
#             // ignore
#         }
#     }
# 
#     return { start, stop };
# }
# 
# export function extractAsetKey(decoded) {
#     const raw = String(decoded || '').trim();
# 
#     try {
#         const url = new URL(raw);
#         const segments = url.pathname.split('/').filter(Boolean);
#         const last = segments[segments.length - 1];
# 
#         if (last) {
#             return decodeURIComponent(last);
#         }
#     } catch (e) {
#         // not a URL, use raw text
#     }
# 
#     return raw;
# }
# 

# ======================================================================
# FILE: resources/js/watermark.js
# ======================================================================
# function gpsText() {
#     return new Promise((resolve) => {
#         if (!navigator.geolocation) {
#             resolve({ text: 'GPS: tidak tersedia', coords: null });
#             return;
#         }
# 
#         let settled = false;
#         const timer = setTimeout(() => {
#             if (!settled) {
#                 settled = true;
#                 resolve({ text: 'GPS: tidak tersedia', coords: null });
#             }
#         }, 8000);
# 
#         navigator.geolocation.getCurrentPosition(
#             (pos) => {
#                 if (settled) {
#                     return;
#                 }
#                 settled = true;
#                 clearTimeout(timer);
#                 const lat = pos.coords.latitude.toFixed(6);
#                 const lng = pos.coords.longitude.toFixed(6);
#                 const acc = Math.round(pos.coords.accuracy);
#                 resolve({ text: `GPS: ${lat}, ${lng} (+-${acc}m)`, coords: `${lat},${lng}` });
#             },
#             () => {
#                 if (settled) {
#                     return;
#                 }
#                 settled = true;
#                 clearTimeout(timer);
#                 resolve({ text: 'GPS: tidak tersedia', coords: null });
#             },
#             { enableHighAccuracy: true, timeout: 7000, maximumAge: 60000 },
#         );
#     });
# }
# 
# function stamp() {
#     const now = new Date();
#     const pad = (n) => String(n).padStart(2, '0');
#     return `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
# }
# 
# function wrapText(ctx, text, maxWidth) {
#     const words = text.split(' ');
#     const lines = [];
#     let line = '';
# 
#     words.forEach((word) => {
#         const candidate = line ? `${line} ${word}` : word;
#         if (ctx.measureText(candidate).width > maxWidth && line) {
#             lines.push(line);
#             line = word;
#         } else {
#             line = candidate;
#         }
#     });
# 
#     if (line) {
#         lines.push(line);
#     }
# 
#     return lines;
# }
# 
# async function drawWatermark(file, meta) {
#     const bitmap = await createImageBitmap(file);
#     const maxEdge = 1600;
#     const scale = Math.min(1, maxEdge / Math.max(bitmap.width, bitmap.height));
#     const width = Math.round(bitmap.width * scale);
#     const height = Math.round(bitmap.height * scale);
# 
#     const canvas = document.createElement('canvas');
#     canvas.width = width;
#     canvas.height = height;
#     const ctx = canvas.getContext('2d');
#     ctx.drawImage(bitmap, 0, 0, width, height);
# 
#     const gps = await gpsText();
# 
#     const lines = [
#         `Waktu: ${meta.timestamp || stamp()}`,
#         `Petugas: ${meta.nipp || '-'} / ${meta.nama || '-'}`,
#         `Aset: ${meta.kode_sarpras || '-'}`,
#         gps.text,
#     ];
# 
#     const pad = Math.round(width * 0.018);
#     const fontSize = Math.max(12, Math.round(width * 0.026));
#     const lineHeight = Math.round(fontSize * 1.35);
#     const blockHeight = pad * 2 + lines.length * lineHeight;
# 
#     ctx.fillStyle = 'rgba(0, 0, 0, 0.62)';
#     ctx.fillRect(0, height - blockHeight, width, blockHeight);
# 
#     ctx.font = `${fontSize}px "Segoe UI", Arial, sans-serif`;
#     ctx.fillStyle = '#ffffff';
#     ctx.textBaseline = 'top';
# 
#     lines.forEach((line, index) => {
#         const wrapped = wrapText(ctx, line, width - pad * 2);
#         wrapped.forEach((part, partIndex) => {
#             ctx.fillText(part, pad, height - blockHeight + pad + (index * lineHeight) + (partIndex * fontSize * 0.15));
#         });
#     });
# 
#     const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.88));
# 
#     if (!blob) {
#         return file;
#     }
# 
#     const name = file.name.replace(/\.\w+$/, '') + '-wm.jpg';
# 
#     return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
# }
# 
# export async function watermarkFiles(input, meta) {
#     if (!input || !input.files || !input.files.length) {
#         return { files: [], dataTransfer: null };
#     }
# 
#     const stamped = [];
# 
#     for (const file of Array.from(input.files)) {
#         if (!file.type.startsWith('image/')) {
#             stamped.push(file);
#             continue;
#         }
# 
#         try {
#             stamped.push(await drawWatermark(file, { ...meta, timestamp: meta.timestamp || stamp() }));
#         } catch (e) {
#             stamped.push(file);
#         }
#     }
# 
#     const dataTransfer = new DataTransfer();
#     stamped.forEach((file) => dataTransfer.items.add(file));
#     input.files = dataTransfer.files;
# 
#     return { files: stamped, dataTransfer };
# }
# 

# ======================================================================
# FILE: resources/views/admin/unit-kerja/edit.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Edit Unit Kerja')
# 
# @section('content')
# <div class="space-y-5">
#     <div class="kai-page-head">
#         <div>
#             <p class="kai-eyebrow">Administrasi organisasi</p>
#             <h1 class="kai-page-title mt-1">Edit Unit Kerja</h1>
#             <p class="kai-page-subtitle">Perbarui informasi unit <span class="font-mono font-semibold text-kai-navy">{{ $unit->kode_unit }}</span>.</p>
#         </div>
#     </div>
# 
#     <form method="POST" action="{{ route('admin.unit-kerja.update', $unit) }}" class="space-y-4 kai-card p-5 sm:p-6">
#         @csrf
#         @method('PATCH')
# 
#         <div class="kai-divider-heading">Informasi unit</div>
#         <div class="grid gap-3 sm:grid-cols-2">
#             <div>
#                 <label class="kai-label" for="kode_unit">Kode unit</label>
#                 <input id="kode_unit" name="kode_unit" value="{{ old('kode_unit', $unit->kode_unit) }}" required maxlength="50"
#                        class="kai-field">
#                 @error('kode_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div>
#                 <label class="kai-label" for="nama_unit">Nama unit</label>
#                 <input id="nama_unit" name="nama_unit" value="{{ old('nama_unit', $unit->nama_unit) }}" required maxlength="150"
#                        class="kai-field">
#                 @error('nama_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div>
#                 <label class="kai-label" for="wilayah_daop">Wilayah</label>
#                 <input id="wilayah_daop" name="wilayah_daop" value="{{ old('wilayah_daop', $unit->wilayah_daop) }}" required maxlength="100"
#                        class="kai-field">
#                 @error('wilayah_daop') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div>
#                 <label class="kai-label" for="tipe_unit">Tipe unit</label>
#                 <select id="tipe_unit" name="tipe_unit" class="kai-field">
#                     @foreach ($tipe as $item)
#                         <option value="{{ $item }}" @selected(old('tipe_unit', $unit->tipe_unit) === $item)>{{ str_replace('_', ' ', $item) }}</option>
#                     @endforeach
#                 </select>
#                 @error('tipe_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#         </div>
# 
#         <div class="flex flex-wrap gap-2">
#             <button class="kai-btn kai-btn-primary">Simpan Perubahan</button>
#             <a href="{{ route('admin.unit-kerja.index') }}" class="kai-btn kai-btn-ghost">Batal</a>
#         </div>
#     </form>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/admin/unit-kerja/index.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Unit Kerja')
# 
# @section('content')
# <div class="space-y-5">
#     <div class="kai-page-head">
#         <div>
#             <p class="kai-eyebrow">Administrasi organisasi</p>
#             <h1 class="kai-page-title mt-1">Unit Kerja</h1>
#             <p class="kai-page-subtitle">Kelola struktur wilayah dan unit operasional PT Kereta Api Indonesia.</p>
#         </div>
#     </div>
# 
#     <form method="GET" action="{{ route('admin.unit-kerja.index') }}" class="kai-card flex gap-2 p-3">
#         <input name="q" value="{{ request('q') }}" placeholder="Cari kode, nama, atau wilayah"
#                class="kai-field">
#         <button class="kai-btn kai-btn-dark justify-center">Cari</button>
#     </form>
# 
#     <div class="grid gap-4 lg:grid-cols-3">
#         <div class="kai-table-wrap overflow-x-auto lg:col-span-2">
#             <table class="kai-table min-w-[700px]">
#                 <thead>
#                     <tr>
#                         <th class="px-4 py-2.5">Kode</th>
#                         <th class="px-4 py-2.5">Nama Unit</th>
#                         <th class="px-4 py-2.5">Tipe</th>
#                         <th class="px-4 py-2.5">Wilayah</th>
#                         <th class="px-4 py-2.5 text-right">User</th>
#                         <th class="px-4 py-2.5 text-right">Aset</th>
#                         <th class="px-4 py-2.5 text-right">Aksi</th>
#                     </tr>
#                 </thead>
#                 <tbody class="divide-y divide-kai-line">
#                     @forelse ($units as $unit)
#                         <tr>
#                             <td class="font-mono font-bold tracking-wide text-kai-navy">{{ $unit->kode_unit }}</td>
#                             <td class="font-semibold text-slate-700">{{ $unit->nama_unit }}</td>
#                             <td><span class="inline-flex rounded-full bg-kai-navy/5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-kai-navy">{{ str_replace('_', ' ', $unit->tipe_unit) }}</span></td>
#                             <td class="text-slate-600">{{ $unit->wilayah_daop }}</td>
#                             <td class="text-right tabular-nums">{{ $unit->users_count }}</td>
#                             <td class="text-right tabular-nums">{{ $unit->aset_sarpras_count }}</td>
#                             <td class="text-right">
#                                 <a href="{{ route('admin.unit-kerja.edit', $unit) }}" class="kai-btn kai-btn-ghost !px-3 !py-1.5 !text-xs">Edit</a>
#                             </td>
#                         </tr>
#                     @empty
#                         <tr><td colspan="7" class="px-4 py-8 text-center text-kai-muted">Tidak ada unit kerja.</td></tr>
#                     @endforelse
#                 </tbody>
#             </table>
#             <div class="border-t border-kai-line px-4 py-3">{{ $units->links() }}</div>
#         </div>
# 
#         <form method="POST" action="{{ route('admin.unit-kerja.store') }}" class="space-y-3 kai-card p-5">
#             @csrf
#             <div class="flex items-center gap-3 border-b border-kai-line pb-3">
#                 <span class="kai-icon-box"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01M9 12h.01M15 12h.01"/></svg></span>
#                 <div><h2 class="kai-section-title">Tambah Unit</h2><p class="mt-0.5 text-xs text-kai-muted">Daftarkan unit operasional baru.</p></div>
#             </div>
#             <label class="kai-label" for="kode_unit">Kode unit</label>
#             <input name="kode_unit" value="{{ old('kode_unit') }}" required maxlength="50" placeholder="Kode unit (mis. ST-BD)"
#                    class="kai-field">
#             @error('kode_unit') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
#             <label class="kai-label" for="nama_unit">Nama unit</label>
#             <input name="nama_unit" value="{{ old('nama_unit') }}" required maxlength="150" placeholder="Nama unit"
#                    class="kai-field">
#             @error('nama_unit') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
#             <label class="kai-label" for="wilayah_daop">Wilayah</label>
#             <input name="wilayah_daop" value="{{ old('wilayah_daop') }}" required maxlength="100" placeholder="Mis. Daop 2 Bandung"
#                    class="kai-field">
#             @error('wilayah_daop') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
#             <label class="kai-label" for="tipe_unit">Tipe unit</label>
#             <select name="tipe_unit" class="kai-field">
#                 @foreach ($tipe as $item)
#                     <option value="{{ $item }}" @selected(old('tipe_unit') === $item)>{{ str_replace('_', ' ', $item) }}</option>
#                 @endforeach
#             </select>
#             @error('tipe_unit') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
#             <button class="kai-btn kai-btn-primary w-full justify-center">Simpan Unit</button>
#         </form>
#     </div>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/admin/users/_form.blade.php
# ======================================================================
# @php
#     $isEdit = $user->exists;
#     $action = $isEdit ? route('admin.users.update', $user) : route('admin.users.store');
# @endphp
# <div class="space-y-5" x-data="{ role: @js(old('role', $user->role ?? 'tka')) }">
#     <div class="kai-page-head">
#         <div>
#             <p class="kai-eyebrow">Administrasi sistem</p>
#             <h1 class="kai-page-title mt-1">{{ $isEdit ? 'Pengaturan Pengguna' : 'Tambah Pengguna' }}</h1>
#             <p class="kai-page-subtitle">{{ $isEdit ? 'NIPP '.$user->nipp.' · Perbarui identitas, akses, dan penempatan.' : 'Buat akun petugas untuk mengakses sistem ticketing sarpras.' }}</p>
#         </div>
#     </div>
# 
#     <form method="POST" action="{{ $action }}" class="space-y-5 kai-card p-5 sm:p-6">
#         @csrf
#         @if ($isEdit)
#             @method('PATCH')
#         @endif
# 
#         <div class="kai-divider-heading">Identitas &amp; akses</div>
#         <div class="grid gap-x-4 gap-y-3 sm:grid-cols-2">
#             <div>
#                 <label class="kai-label" for="nipp">NIPP</label>
#                 <input id="nipp" name="nipp" value="{{ old('nipp', $user->nipp) }}" required maxlength="30"
#                        class="kai-field">
#                 @error('nipp') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div>
#                 <label class="kai-label" for="nama_lengkap">Nama lengkap</label>
#                 <input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" required maxlength="150"
#                        class="kai-field">
#                 @error('nama_lengkap') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div>
#                 <label class="kai-label" for="email">Email</label>
#                 <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255"
#                        class="kai-field">
#                 @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div>
#                 <label class="kai-label" for="no_hp">No. HP</label>
#                 <input id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" maxlength="20"
#                        class="kai-field">
#                 @error('no_hp') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div>
#                 <label class="kai-label" for="role">Hak akses</label>
#                 <select id="role" name="role" x-model="role" class="kai-field">
#                     @foreach ($roles as $role)
#                         <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ ucfirst($role) }}</option>
#                     @endforeach
#                 </select>
#                 @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div x-show="role === 'tka'" x-cloak>
#                 <label class="kai-label" for="spesialisasi_tka">Spesialisasi TKA</label>
#                 <input id="spesialisasi_tka" name="spesialisasi_tka" value="{{ old('spesialisasi_tka', $user->spesialisasi_tka) }}" maxlength="50"
#                        placeholder="Mekanik / Elektrik / Sinyal"
#                        class="kai-field">
#                 @error('spesialisasi_tka') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div class="sm:col-span-2">
#                 <label class="kai-label" for="unit_kerja_id">Unit kerja</label>
#                 <select id="unit_kerja_id" name="unit_kerja_id" class="kai-field">
#                     <option value="">- Pilih unit kerja -</option>
#                     @foreach ($units as $unit)
#                         <option value="{{ $unit->id }}" @selected((int) old('unit_kerja_id', $user->unit_kerja_id) === $unit->id)>{{ $unit->nama_unit }}</option>
#                     @endforeach
#                 </select>
#                 @error('unit_kerja_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div class="sm:col-span-2">
#                 <label class="kai-label" for="password">Password {{ $isEdit ? '(kosongkan bila tidak diubah)' : '' }}</label>
#                 <input id="password" name="password" type="password" minlength="8" @if (! $isEdit) required @endif
#                        class="kai-field">
#                 @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#         </div>
# 
#         <div class="flex flex-wrap gap-2">
#             <button class="kai-btn kai-btn-primary">Simpan Pengguna</button>
#             <a href="{{ route('admin.users.index') }}" class="kai-btn kai-btn-ghost">Batal</a>
#         </div>
#     </form>
# 
#     @if ($isEdit)
#         <div class="grid gap-4 lg:grid-cols-2">
#             <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="space-y-3 kai-card p-5">
#                 @csrf
#                 @method('PATCH')
#                 <div class="kai-divider-heading">Reset Password</div>
#                 <input name="password" type="password" minlength="8" required placeholder="Password baru (min. 8 karakter)"
#                        class="kai-field">
#                 <input name="password_confirmation" type="password" minlength="8" required placeholder="Ulangi password baru"
#                        class="kai-field">
#                 <button class="kai-btn kai-btn-dark">Reset Password</button>
#             </form>
# 
#             <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" class="space-y-3 kai-card p-5">
#                 @csrf
#                 @method('PATCH')
#                 <div class="kai-divider-heading">Status Akun</div>
#                 <p class="text-sm text-slate-500">Status saat ini:
#                     <b>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</b>. Akun nonaktif tidak dapat login.
#                 </p>
#                 <button class="kai-btn {{ $user->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
#                     {{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}
#                 </button>
#             </form>
#         </div>
#     @endif
# </div>
# 

# ======================================================================
# FILE: resources/views/admin/users/create.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Tambah User')
# 
# @section('content')
#     @include('admin.users._form')
# @endsection
# 

# ======================================================================
# FILE: resources/views/admin/users/edit.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Edit User')
# 
# @section('content')
#     @include('admin.users._form')
# @endsection
# 

# ======================================================================
# FILE: resources/views/admin/users/index.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Manajemen User')
# 
# @section('content')
# <div class="space-y-5">
#     <div class="kai-page-head">
#         <div>
#             <p class="kai-eyebrow">Administrasi sistem</p>
#             <h1 class="kai-page-title mt-1">Manajemen Pengguna</h1>
#             <p class="kai-page-subtitle">Kelola hak akses, status akun, dan penempatan unit kerja petugas.</p>
#         </div>
#         <a href="{{ route('admin.users.create') }}" class="kai-btn kai-btn-primary"><span class="text-base leading-none">+</span> Tambah Pengguna</a>
#     </div>
# 
#     <form method="GET" action="{{ route('admin.users.index') }}" class="kai-card flex flex-wrap gap-2 p-3">
#         <input name="q" value="{{ request('q') }}" placeholder="Cari NIPP, nama, atau email"
#                class="kai-field min-w-0 flex-1">
#         <select name="role" class="kai-field w-auto min-w-36">
#             <option value="">Semua role</option>
#             @foreach ($roles as $role)
#                 <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
#             @endforeach
#         </select>
#         <button class="kai-btn kai-btn-dark justify-center">Terapkan</button>
#     </form>
# 
#     <div class="kai-table-wrap overflow-x-auto">
#         <table class="kai-table min-w-[850px]">
#             <thead>
#                 <tr>
#                     <th class="px-4 py-2.5">NIPP</th>
#                     <th class="px-4 py-2.5">Nama</th>
#                     <th class="px-4 py-2.5">Role</th>
#                     <th class="px-4 py-2.5">Spesialisasi</th>
#                     <th class="px-4 py-2.5">Unit Kerja</th>
#                     <th class="px-4 py-2.5">Status</th>
#                     <th class="px-4 py-2.5 text-right">Aksi</th>
#                 </tr>
#             </thead>
#             <tbody class="divide-y divide-kai-line">
#                 @forelse ($users as $item)
#                     <tr class="{{ $item->is_active ? '' : 'opacity-60' }}">
#                         <td class="font-mono font-bold tracking-wide text-kai-navy">{{ $item->nipp }}</td>
#                         <td>
#                             <p class="font-semibold text-slate-800">{{ $item->nama_lengkap }}</p>
#                             <p class="mt-0.5 text-xs text-slate-400">{{ $item->email }}</p>
#                         </td>
#                         <td>
#                             <span class="inline-flex rounded-full bg-kai-navy/5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-kai-navy">{{ $item->role }}</span>
#                         </td>
#                         <td class="text-slate-600">{{ $item->spesialisasi_tka ?? '—' }}</td>
#                         <td class="max-w-56 text-slate-600">{{ $item->unitKerja?->nama_unit ?? '—' }}</td>
#                         <td>
#                             @if ($item->is_active)
#                                 <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-500"></span>Aktif</span>
#                             @else
#                                 <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500"><span class="size-1.5 rounded-full bg-slate-400"></span>Nonaktif</span>
#                             @endif
#                         </td>
#                         <td>
#                             <div class="flex items-center justify-end gap-2">
#                                 <a href="{{ route('admin.users.edit', $item) }}" class="kai-btn kai-btn-ghost !px-3 !py-1.5 !text-xs">Kelola</a>
#                                 <form method="POST" action="{{ route('admin.users.toggle-active', $item) }}">
#                                     @csrf
#                                     @method('PATCH')
#                                     <button class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $item->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
#                                         {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
#                                     </button>
#                                 </form>
#                             </div>
#                         </td>
#                     </tr>
#                 @empty
#                     <tr><td colspan="7" class="px-4 py-12 text-center text-kai-muted">Belum ada pengguna sesuai filter.</td></tr>
#                 @endforelse
#             </tbody>
#         </table>
#     </div>
# 
#     <div>{{ $users->links() }}</div>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/aset/_form.blade.php
# ======================================================================
# <div class="grid gap-4 sm:grid-cols-2">
#     <div>
#         <label for="kode_sarpras" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kode Sarpras</label>
#         <input id="kode_sarpras" name="kode_sarpras" required maxlength="50" value="{{ old('kode_sarpras', $asset->kode_sarpras) }}" placeholder="Contoh: CC206-13-01" class="kai-field font-mono">
#     </div>
# 
#     <div>
#         <label for="nama_aset" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Aset</label>
#         <input id="nama_aset" name="nama_aset" required maxlength="150" value="{{ old('nama_aset', $asset->nama_aset) }}" placeholder="Nama sarana / prasarana" class="kai-field">
#     </div>
# 
#     <div>
#         <label for="kategori_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</label>
#         <select id="kategori_id" name="kategori_id" required class="kai-field">
#             <option value="">Pilih kategori</option>
#             @foreach ($kategoris as $kategori)
#                 <option value="{{ $kategori->id }}" @selected((int) old('kategori_id', $asset->kategori_id) === (int) $kategori->id)>
#                     {{ $kategori->kode_kategori }} · {{ $kategori->nama_kategori }}
#                 </option>
#             @endforeach
#         </select>
#     </div>
# 
#     <div>
#         <label for="unit_induk_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Unit Kerja Induk</label>
#         <select id="unit_induk_id" name="unit_induk_id" required class="kai-field">
#             @foreach ($units as $unit)
#                 <option value="{{ $unit->id }}" @selected((int) old('unit_induk_id', $asset->unit_induk_id ?? auth()->user()->unit_kerja_id) === (int) $unit->id)>
#                     {{ $unit->kode_unit }} · {{ $unit->nama_unit }}
#                 </option>
#             @endforeach
#         </select>
#     </div>
# 
#     <div>
#         <label for="kode_rangkaian" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kode Rangkaian (opsional)</label>
#         <input id="kode_rangkaian" name="kode_rangkaian" maxlength="50" value="{{ old('kode_rangkaian', $asset->kode_rangkaian) }}" placeholder="Contoh: KA-ARGO-01" class="kai-field font-mono">
#     </div>
# 
#     <div>
#         <label for="status_kondisi" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status Kondisi</label>
#         <select id="status_kondisi" name="status_kondisi" required class="kai-field">
#             @foreach ([
#                 'bagus' => 'Bagus (Siap Operasi)',
#                 'cacat_minor' => 'Cacat Minor',
#                 'butuh_perbaikan' => 'Butuh Perbaikan',
#                 'dalam_perbaikan' => 'Dalam Perbaikan',
#                 'afkir' => 'Afkir (Nonaktif)',
#             ] as $val => $label)
#                 <option value="{{ $val }}" @selected(old('status_kondisi', $asset->status_kondisi) === $val)>{{ $label }}</option>
#             @endforeach
#         </select>
#     </div>
# 
#     <div class="sm:col-span-2">
#         <label for="jadwal_perawatan_berikutnya" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jadwal Perawatan Berikutnya</label>
#         <input id="jadwal_perawatan_berikutnya" name="jadwal_perawatan_berikutnya" type="date" value="{{ old('jadwal_perawatan_berikutnya', $asset->jadwal_perawatan_berikutnya?->format('Y-m-d')) }}" class="kai-field">
#     </div>
# 
#     <div class="sm:col-span-2">
#         <label for="spesifikasi_singkat" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Spesifikasi Singkat</label>
#         <textarea id="spesifikasi_singkat" name="spesifikasi_singkat" rows="3" maxlength="2000" class="kai-field">{{ old('spesifikasi_singkat', $asset->spesifikasi_singkat) }}</textarea>
#     </div>
# </div>
# 

# ======================================================================
# FILE: resources/views/aset/create.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Tambah Aset')
# 
# @section('content')
# <div class="mx-auto max-w-3xl space-y-5">
#     <div>
#         <p class="kai-eyebrow">Master data sarpras</p>
#         <h1 class="kai-page-title mt-1">Tambah Aset Baru</h1>
#         <p class="kai-page-subtitle">QR token dibuat otomatis setelah aset disimpan.</p>
#     </div>
# 
#     <form method="POST" action="{{ route('aset.store') }}" class="kai-card space-y-5 p-5 sm:p-6">
#         @csrf
#         @include('aset._form')
# 
#         <div class="flex justify-end gap-2 border-t border-kai-line pt-4">
#             <a href="{{ route('aset.index') }}" class="kai-btn kai-btn-ghost">Batal</a>
#             <button type="submit" class="kai-btn kai-btn-primary">Simpan Aset</button>
#         </div>
#     </form>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/aset/edit.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Edit Aset')
# 
# @section('content')
# <div class="mx-auto max-w-3xl space-y-5">
#     <div>
#         <p class="kai-eyebrow">Master data sarpras</p>
#         <h1 class="kai-page-title mt-1">Edit Aset · {{ $asset->kode_sarpras }}</h1>
#         <p class="kai-page-subtitle">Perbarui informasi inventaris, status kondisi, atau jadwal perawatan.</p>
#     </div>
# 
#     <form method="POST" action="{{ route('aset.update', $asset) }}" class="kai-card space-y-5 p-5 sm:p-6">
#         @csrf
#         @method('PATCH')
#         @include('aset._form')
# 
#         <div class="flex justify-end gap-2 border-t border-kai-line pt-4">
#             <a href="{{ route('aset.show', $asset) }}" class="kai-btn kai-btn-ghost">Batal</a>
#             <button type="submit" class="kai-btn kai-btn-primary">Simpan Perubahan</button>
#         </div>
#     </form>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/aset/index.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Daftar Aset')
# 
# @section('content')
# <div x-data="{ q: @js(request('q', '')), ids: [], all: false, importOpen: false }" class="space-y-6">
#     <div class="kai-page-head">
#         <div>
#             <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
#                 Master Data Sarpras
#             </div>
#             <h1 class="kai-page-title mt-2">Aset Sarana &amp; Prasarana</h1>
#             <p class="kai-page-subtitle">Inventarisasi armada, fasilitas stasiun, jalur, dan pencetakan label QR Code.</p>
#         </div>
#         @if (in_array(auth()->user()->role, ['admin', 'manajemen'], true))
#             <div class="flex flex-wrap gap-2.5">
#                 <a href="{{ route('aset.create') }}" class="kai-btn kai-btn-primary shadow-sm">
#                     <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
#                     Tambah Aset
#                 </a>
#                 <a href="{{ route('aset.template-import') }}" class="kai-btn kai-btn-ghost">
#                     <svg class="size-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 15v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"/></svg>
#                     Template Excel
#                 </a>
#                 <button type="button" x-on:click="importOpen = true" class="kai-btn kai-btn-dark">
#                     <svg class="size-4 text-orange-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 16V4m0 0L8 8m4-4 4 4M5 14v5h14v-5"/></svg>
#                     Import Excel
#                 </button>
#             </div>
#         @endif
#     </div>
# 
#     @if (session('import_stats'))
#         @php($stats = session('import_stats'))
#         <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm text-sky-900 shadow-sm">
#             <p class="font-bold">Ringkasan Import Data Excel</p>
#             <p class="mt-1">{{ $stats['imported'] }} aset berhasil ditambahkan · {{ count($stats['duplicates']) }} duplikat dilewati · {{ count($stats['errors']) }} baris perlu dicek.</p>
#         </div>
#     @endif
# 
#     {{-- Filter Search --}}
#     <form method="GET" action="{{ route('aset.index') }}" class="kai-card flex flex-col gap-3 p-3.5 sm:flex-row">
#         <div class="relative min-w-0 flex-1">
#             <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-kai-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
#             <input name="q" x-model="q" value="{{ request('q') }}" placeholder="Cari kode sarpras, nama aset, atau tipe spesifikasi..." class="kai-field pl-9.5">
#         </div>
#         <button class="kai-btn kai-btn-dark justify-center sm:min-w-32">
#             Cari Aset
#         </button>
#     </form>
# 
#     {{-- Batch Action Cetak QR Form --}}
#     <form method="GET" action="{{ route('aset.cetak-qr') }}" target="_blank">
#         <div class="kai-table-wrap">
#             <div class="flex items-center justify-between border-b border-kai-line bg-slate-50/80 px-4 py-3">
#                 <div class="flex items-center gap-2">
#                     <input type="checkbox" x-model="all" x-on:change="ids = all ? {{ $assets->pluck('id') }} : []" class="size-4 rounded border-slate-300 text-kai-orange focus:ring-kai-orange">
#                     <span class="text-xs font-semibold text-slate-700">Pilih Semua di Halaman Ini</span>
#                 </div>
#                 <div>
#                     <button type="submit" class="kai-btn kai-btn-ghost text-xs" :disabled="ids.length === 0">
#                         <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
#                         Cetak QR Terpilih (<span x-text="ids.length"></span>)
#                     </button>
#                 </div>
#             </div>
#             <table class="kai-table">
#                 <thead>
#                     <tr>
#                         <th class="w-10"></th>
#                         <th>Kode Sarpras</th>
#                         <th>Nama Aset</th>
#                         <th>Kategori</th>
#                         <th>Unit Kerja</th>
#                         <th>Kondisi</th>
#                         <th class="text-right">Aksi</th>
#                     </tr>
#                 </thead>
#                 <tbody>
#                     @forelse ($assets as $aset)
#                         <tr class="hover:bg-slate-50/70">
#                             <td>
#                                 <input type="checkbox" name="ids[]" value="{{ $aset->id }}" x-model="ids" class="size-4 rounded border-slate-300 text-kai-orange focus:ring-kai-orange">
#                             </td>
#                             <td>
#                                 <span class="font-mono text-xs font-bold text-kai-navy">{{ $aset->kode_sarpras }}</span>
#                             </td>
#                             <td>
#                                 <div class="font-semibold text-slate-900">{{ $aset->nama_aset }}</div>
#                                 @if($aset->kode_rangkaian)
#                                     <div class="text-[11px] text-kai-muted">Rangkaian: {{ $aset->kode_rangkaian }}</div>
#                                 @endif
#                             </td>
#                             <td>{{ $aset->kategori?->nama_kategori }}</td>
#                             <td>{{ $aset->unitInduk?->nama_unit ?? '-' }}</td>
#                             <td>
#                                 @include('partials.status-pill', ['status' => $aset->status_kondisi])
#                             </td>
#                             <td class="text-right">
#                                 <a href="{{ route('aset.show', $aset) }}" class="inline-flex items-center gap-1 text-xs font-bold text-kai-orange hover:text-kai-orange-deep">
#                                     Detail
#                                     <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
#                                 </a>
#                             </td>
#                         </tr>
#                     @empty
#                         <tr>
#                             <td colspan="7" class="px-4 py-12 text-center text-kai-muted">Belum ada aset terdaftar.</td>
#                         </tr>
#                     @endforelse
#                 </tbody>
#             </table>
#         </div>
#     </form>
# 
#     <div>{{ $assets->links() }}</div>
# 
#     {{-- Import Modal --}}
#     <div x-show="importOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
#         <div class="kai-card max-w-md w-full p-6" x-on:click.outside="importOpen = false">
#             <h3 class="text-lg font-bold text-kai-navy">Import Data Aset</h3>
#             <p class="mt-1 text-xs text-kai-muted">Upload berkas Excel (.xlsx) dengan kolom kode_sarpras, nama_aset, kategori, kondisi, dll.</p>
#             <form method="POST" action="{{ route('aset.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
#                 @csrf
#                 <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="kai-field text-xs">
#                 <div class="flex justify-end gap-2">
#                     <button type="button" x-on:click="importOpen = false" class="kai-btn kai-btn-ghost">Batal</button>
#                     <button type="submit" class="kai-btn kai-btn-primary">Upload &amp; Proses</button>
#                 </div>
#             </form>
#         </div>
#     </div>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/aset/pdf/qr-labels.blade.php
# ======================================================================
# <!DOCTYPE html>
# <html lang="id">
# <head>
#     <meta charset="utf-8">
#     <title>Label QR Aset</title>
#     <style>
#         @page { margin: 12mm; }
#         body { font-family: DejaVu Sans, Arial, sans-serif; color: #1e293b; font-size: 9px; }
#         .header { margin-bottom: 6px; }
#         .header .brand { font-size: 12px; font-weight: bold; color: #252271; }
#         .header .meta { font-size: 8px; color: #64748b; }
#         table.grid { width: 100%; border-collapse: collapse; }
#         table.grid td { width: 33.33%; padding: 4px; vertical-align: top; }
#         .label {
#             border: 1px dashed #94a3b8;
#             border-radius: 6px;
#             padding: 6px 5px;
#             text-align: center;
#             page-break-inside: avoid;
#         }
#         .label .kode { font-family: DejaVu Sans Mono, monospace; font-size: 10px; font-weight: bold; color: #111827; }
#         .label .nama { font-size: 8px; color: #334155; margin-top: 1px; }
#         .label .unit { font-size: 7px; color: #64748b; margin-top: 1px; }
#         .label img { width: 110px; height: 110px; }
#     </style>
# </head>
# <body>
#     <div class="header">
#         <div class="brand">PT KERETA API INDONESIA (PERSERO) &middot; Label QR Sarpras</div>
#         <div class="meta">Dicetak oleh {{ $printedBy }} &middot; {{ $printedAt }} &middot; {{ $labels->count() }} label</div>
#     </div>
# 
#     <table class="grid">
#         @foreach ($labels->chunk(3) as $row)
#             <tr>
#                 @foreach ($row as $label)
#                     <td>
#                         <div class="label">
#                             <img src="data:image/png;base64,{{ $label['qr'] }}" alt="QR {{ $label['kode_sarpras'] }}">
#                             <div class="kode">{{ $label['kode_sarpras'] }}</div>
#                             <div class="nama">{{ $label['nama_aset'] }}</div>
#                             <div class="unit">{{ $label['unit'] ?? '-' }}</div>
#                         </div>
#                     </td>
#                 @endforeach
#                 @for ($i = $row->count(); $i < 3; $i++)
#                     <td></td>
#                 @endfor
#             </tr>
#         @endforeach
#     </table>
# </body>
# </html>
# 

# ======================================================================
# FILE: resources/views/aset/qr.blade.php
# ======================================================================
# <!DOCTYPE html>
# <html lang="id">
# <head>
#     <meta charset="utf-8">
#     <meta name="viewport" content="width=device-width, initial-scale=1">
#     <meta name="csrf-token" content="{{ csrf_token() }}">
#     <meta name="theme-color" content="#0f172a">
#     <link rel="manifest" href="{{ asset('manifest.json') }}">
#     <title>{{ $asset->kode_sarpras }} Ã‚Â· KAI Sarpras</title>
#     @vite(['resources/css/app.css', 'resources/js/app.js'])
# </head>
# <body class="min-h-screen bg-kai-mist text-slate-800">
#     <header class="bg-slate-900 px-4 py-3 text-white">
#         <div class="mx-auto flex max-w-3xl items-center justify-between gap-2">
#             <div class="flex items-center gap-2">
#                 <span class="grid size-9 place-items-center rounded-lg bg-orange-500 font-black">KAI</span>
#                 <div>
#                     <p class="text-xs uppercase tracking-wide text-slate-400">Scan QR Sarpras</p>
#                     <p class="text-sm font-semibold">{{ $asset->kode_sarpras }}</p>
#                 </div>
#             </div>
#             @auth
#                 <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold">Dashboard</a>
#             @else
#                 <a href="{{ route('login') }}" class="rounded-lg bg-orange-500 px-3 py-2 text-xs font-bold">Masuk</a>
#             @endauth
#         </div>
#     </header>
# 
#     <main class="mx-auto max-w-3xl space-y-4 px-4 py-5">
#         <section class="kai-card p-5">
#             <div class="flex items-start justify-between gap-3">
#                 <div>
#                     <p class="font-mono text-lg font-black">{{ $asset->kode_sarpras }}</p>
#                     <p class="text-sm text-slate-600">{{ $asset->nama_aset }}</p>
#                 </div>
#                 @include('partials.status-pill', ['status' => $asset->status_kondisi])
#             </div>
# 
#             <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
#                 <div><dt class="text-xs uppercase text-slate-400">Kategori</dt><dd>{{ $asset->kategori?->nama_kategori }}</dd></div>
#                 <div><dt class="text-xs uppercase text-slate-400">Unit induk</dt><dd>{{ $asset->unitInduk?->nama_unit }}</dd></div>
#                 <div><dt class="text-xs uppercase text-slate-400">Rangkaian</dt><dd>{{ $asset->kode_rangkaian ?: '-' }}</dd></div>
#                 <div><dt class="text-xs uppercase text-slate-400">Perawatan berikutnya</dt><dd>{{ $asset->jadwal_perawatan_berikutnya?->format('d M Y') ?? '-' }}</dd></div>
#             </dl>
# 
#             @if ($asset->spesifikasi_singkat)
#                 <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">{{ $asset->spesifikasi_singkat }}</p>
#             @endif
#         </section>
# 
#         @if ($activeTicket)
#             <section class="rounded-xl border border-rose-200 bg-rose-50 p-4">
#                 <p class="text-sm font-bold text-rose-700">Perhatian: tiket aktif</p>
#                 <p class="mt-1 text-sm text-rose-700">{{ $activeTicket->nomor_tiket }} Ã‚Â· {{ ucfirst(str_replace('_', ' ', $activeTicket->status_tiket)) }} Ã‚Â· {{ $activeTicket->judul_keluhan }}</p>
#             </section>
#         @endif
# 
#         @auth
#             <section class="grid gap-2 sm:grid-cols-2">
#                 @if (auth()->user()->role === 'tka')
#                     <a href="{{ route('tickets.create', ['aset' => $asset->kode_sarpras]) }}" class="rounded-xl bg-orange-500 px-4 py-3 text-center text-sm font-bold text-white">+ Laporkan Kerusakan</a>
#                 @endif
#                 @if (auth()->user()->role === 'tka')
#                     <a href="{{ route('inspeksi.create', ['aset' => $asset->kode_sarpras]) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-sm font-semibold">Mulai Inspeksi Rutin</a>
#                 @endif
#                 <a href="{{ route('aset.show', $asset) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-center text-sm font-semibold">Detail & Riwayat</a>
#             </section>
#         @else
#             <section class="kai-card p-5 text-center">
#                 <p class="text-sm text-slate-600">Masuk dengan NIPP untuk melaporkan kerusakan atau memulai inspeksi.</p>
#                 <a href="{{ route('login') }}" class="mt-3 inline-block rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-bold text-white">Masuk</a>
#             </section>
#         @endauth
#     </main>
# </body>
# </html>
# 
# 
# 

# ======================================================================
# FILE: resources/views/aset/show.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Detail Aset')
# 
# @section('content')
# <div class="space-y-6">
#     <div class="kai-page-head">
#         <div>
#             <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
#                 Detail Inventaris
#             </div>
#             <h1 class="kai-page-title mt-2">{{ $asset->kode_sarpras }}</h1>
#             <p class="kai-page-subtitle">{{ $asset->nama_aset }} · {{ $asset->unitInduk?->nama_unit }}</p>
#         </div>
#         <div class="flex flex-wrap gap-2.5">
#             @if ($user->role === 'tka')
#                 <a href="{{ route('tickets.create', ['aset' => $asset->kode_sarpras]) }}" class="kai-btn kai-btn-primary">
#                     <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
#                     Buat Tiket
#                 </a>
#             @endif
#             @if (in_array($user->role, ['admin', 'manajemen'], true))
#                 <a href="{{ route('aset.edit', $asset) }}" class="kai-btn kai-btn-dark">
#                     <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
#                     Edit Aset
#                 </a>
#             @endif
#             @if ($user->role === 'tka')
#                 <a href="{{ route('inspeksi.create', ['aset' => $asset->kode_sarpras]) }}" class="kai-btn kai-btn-ghost">
#                     Inspeksi Aset Ini
#                 </a>
#             @endif
#         </div>
#     </div>
# 
#     @if ($activeTicket)
#         <div class="flex items-start justify-between gap-4 rounded-xl border border-rose-200 bg-rose-50 p-4 shadow-sm">
#             <div>
#                 <p class="text-sm font-bold text-rose-800">Aset ini memiliki tiket penanganan aktif</p>
#                 <p class="mt-1 text-xs text-rose-700">
#                     <span class="font-mono font-bold">{{ $activeTicket->nomor_tiket }}</span> · Status: <strong>{{ ucfirst(str_replace('_', ' ', $activeTicket->status_tiket)) }}</strong> · {{ $activeTicket->judul_keluhan }}
#                 </p>
#             </div>
#             <a href="{{ route('tickets.show', $activeTicket) }}" class="kai-btn bg-rose-600 text-white text-xs hover:bg-rose-700">
#                 Lihat Tiket
#             </a>
#         </div>
#     @endif
# 
#     {{-- Info Card --}}
#     <div class="kai-card p-6">
#         <div class="flex items-center justify-between border-b border-kai-line pb-4">
#             <div>
#                 <span class="text-xs font-semibold uppercase tracking-wider text-kai-muted">Spesifikasi &amp; Identitas</span>
#                 <p class="text-lg font-bold text-kai-navy">{{ $asset->nama_aset }}</p>
#             </div>
#             @include('partials.status-pill', ['status' => $asset->status_kondisi])
#         </div>
# 
#         <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
#             <div>
#                 <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Kategori</dt>
#                 <dd class="mt-1 font-semibold text-slate-800">{{ $asset->kategori?->nama_kategori }}</dd>
#             </div>
#             <div>
#                 <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Kelompok</dt>
#                 <dd class="mt-1 font-semibold text-slate-800">{{ ucfirst($asset->kategori?->kelompok_aset ?? '-') }}</dd>
#             </div>
#             <div>
#                 <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Unit Kerja Induk</dt>
#                 <dd class="mt-1 font-semibold text-slate-800">{{ $asset->unitInduk?->nama_unit ?? '-' }}</dd>
#             </div>
#             <div>
#                 <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Kode Rangkaian</dt>
#                 <dd class="mt-1 font-mono font-semibold text-slate-800">{{ $asset->kode_rangkaian ?: '-' }}</dd>
#             </div>
#             <div>
#                 <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">Jadwal Perawatan</dt>
#                 <dd class="mt-1 font-semibold text-slate-800">{{ $asset->jadwal_perawatan_berikutnya?->format('d M Y') ?? '-' }}</dd>
#             </div>
#             <div>
#                 <dt class="text-xs font-bold uppercase tracking-wider text-kai-muted">QR Token</dt>
#                 <dd class="mt-1 font-mono text-xs text-slate-600">{{ substr($asset->qr_token, 0, 8) }}...</dd>
#             </div>
#         </dl>
# 
#         @if ($asset->spesifikasi_singkat)
#             <div class="mt-5 rounded-lg bg-slate-50 p-4 border border-slate-100">
#                 <p class="text-xs font-bold uppercase tracking-wider text-kai-muted mb-1">Catatan Spesifikasi</p>
#                 <p class="text-sm text-slate-700 leading-relaxed">{{ $asset->spesifikasi_singkat }}</p>
#             </div>
#         @endif
#     </div>
# 
#     {{-- Riwayat Tiket --}}
#     <section class="kai-card overflow-hidden">
#         <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
#             <h2 class="kai-section-title text-base">Riwayat Tiket Penanganan</h2>
#             <span class="text-xs text-kai-muted">{{ $history->count() }} tiket terakhir</span>
#         </header>
#         <ul class="divide-y divide-kai-line">
#             @forelse ($history as $item)
#                 <li class="flex items-center justify-between gap-4 px-5 py-3.5 transition hover:bg-slate-50/80">
#                     <div class="min-w-0">
#                         <a href="{{ route('tickets.show', $item) }}" class="font-mono text-sm font-bold text-kai-navy hover:text-kai-orange">
#                             {{ $item->nomor_tiket }}
#                         </a>
#                         <p class="truncate text-xs text-slate-600">{{ $item->judul_keluhan }}</p>
#                         <p class="mt-0.5 text-[11px] text-kai-muted">Teknisi: {{ $item->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</p>
#                     </div>
#                     <div class="flex flex-col items-end gap-1">
#                         @include('partials.status-pill', ['status' => $item->status_tiket])
#                         <span class="text-[11px] text-slate-400">{{ $item->created_at?->format('d M Y H:i') }}</span>
#                     </div>
#                 </li>
#             @empty
#                 <li class="px-5 py-8 text-center text-sm text-kai-muted">Belum ada riwayat tiket untuk aset ini.</li>
#             @endforelse
#         </ul>
#     </section>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/auth/login.blade.php
# ======================================================================
# <!DOCTYPE html>
# <html lang="id" class="h-full">
# <head>
#     <meta charset="utf-8">
#     <meta name="viewport" content="width=device-width, initial-scale=1">
#     <meta name="csrf-token" content="{{ csrf_token() }}">
#     <meta name="theme-color" content="#2d2b70">
#     <title>Masuk · KAI Sarpras Ticketing</title>
#     <link rel="preconnect" href="https://fonts.googleapis.com">
#     <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
#     <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800;900&display=swap" rel="stylesheet">
#     @vite(['resources/css/app.css'])
# </head>
# <body class="min-h-screen !bg-none bg-white text-slate-900 antialiased selection:bg-[#f26924] selection:text-white">
#     <div class="grid min-h-screen lg:grid-cols-12">
# 
#         {{-- Left Panel: Official KAI Brand Showcase --}}
#         <section class="relative flex flex-col justify-between overflow-hidden bg-gradient-to-br from-[#2d2b70] via-[#23215c] to-[#171543] p-8 text-white sm:p-12 lg:col-span-7 lg:p-16">
#             {{-- Top KAI Orange Bar --}}
#             <div class="absolute inset-x-0 top-0 h-1.5 bg-[#f26924]"></div>
# 
#             {{-- Subtle Geometric Speed-Line Accent (KAI Rail Motif) --}}
#             <svg class="pointer-events-none absolute -bottom-16 -right-16 h-96 w-96 text-white/[0.04]" viewBox="0 0 200 200" fill="none">
#                 <path d="M20 180L180 20M60 180L180 60M100 180L180 100" stroke="currentColor" stroke-width="14" stroke-linecap="round"/>
#             </svg>
# 
#             {{-- Brand Header --}}
#             <div class="relative z-10 flex items-center gap-4">
#                 <span class="font-['Poppins'] text-3xl font-black italic tracking-tight text-white">K<span class="text-[#f26924]">A</span>I</span>
#                 <span class="h-6 w-px bg-white/25"></span>
#                 <div>
#                     <p class="text-[11px] font-semibold uppercase tracking-widest text-slate-300">PT Kereta Api Indonesia (Persero)</p>
#                     <p class="font-['Poppins'] text-sm font-bold text-white">Sarpras Ticketing</p>
#                 </div>
#             </div>
# 
#             {{-- Hero Copy --}}
#             <div class="relative z-10 my-12 max-w-xl lg:my-0">
#                 <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-[#ff9f6d]">
#                     <span class="size-2 rounded-full bg-[#f26924]"></span>
#                     Portal Operasional Sarana &amp; Prasarana
#                 </span>
# 
#                 <h1 class="mt-5 font-['Poppins'] text-3xl font-bold leading-snug tracking-normal text-white sm:text-4xl lg:text-[42px] lg:leading-[1.2]">
#                     Pemeliharaan Sarana &amp; Prasarana Kereta Api Terpadu
#                 </h1>
# 
#                 <p class="mt-4 text-base leading-relaxed text-slate-200">
#                     Sistem pelaporan temuan lapangan, inspeksi rutin berbasis QR Code, dan pemantauan kesiapan armada secara real-time.
#                 </p>
#             </div>
# 
#             {{-- Bottom Highlights --}}
#             <div class="relative z-10 grid grid-cols-3 gap-6 border-t border-white/15 pt-6 text-sm">
#                 <div>
#                     <p class="font-['Poppins'] text-base font-bold text-white">Inspeksi QR</p>
#                     <p class="mt-0.5 text-xs text-slate-300">Pelaporan cepat dari depo &amp; lintas</p>
#                 </div>
#                 <div>
#                     <p class="font-['Poppins'] text-base font-bold text-white">Kontrol SLA</p>
#                     <p class="mt-0.5 text-xs text-slate-300">Eskalasi otomatis tiket kritis</p>
#                 </div>
#                 <div>
#                     <p class="font-['Poppins'] text-base font-bold text-white">Laporan Resmi</p>
#                     <p class="mt-0.5 text-xs text-slate-300">Ekspor rekap Excel &amp; PDF KAI</p>
#                 </div>
#             </div>
#         </section>
# 
#         {{-- Right Panel: Clean White Login Form --}}
#         <section class="flex flex-col justify-between bg-white px-6 py-10 sm:px-12 lg:col-span-5 lg:px-14 lg:py-16">
#             <div class="hidden lg:block"></div>
# 
#             <div class="mx-auto w-full max-w-sm">
#                 <div class="h-1 w-12 rounded-full bg-[#f26924]"></div>
#                 <h2 class="mt-5 font-['Poppins'] text-2xl font-bold text-[#2d2b70]">Masuk ke Aplikasi</h2>
#                 <p class="mt-1.5 text-sm text-slate-500">Masukkan NIPP dan kata sandi kepegawaian Anda.</p>
# 
#                 <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
#                     @csrf
# 
#                     <div>
#                         <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-[#2d2b70]" for="nipp">NIPP</label>
#                         <div class="relative">
#                             <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
#                                 <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
#                             </span>
#                             <input id="nipp" name="nipp" value="{{ old('nipp') }}" inputmode="numeric" autocomplete="username" placeholder="Masukkan NIPP"
#                                    class="w-full rounded-lg border border-slate-300 bg-slate-50/70 py-3 pl-10 pr-4 text-sm font-medium text-slate-900 placeholder:text-slate-400 transition focus:border-[#f26924] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#f26924]/20" required autofocus>
#                         </div>
#                         @error('nipp') <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
#                     </div>
# 
#                     <div>
#                         <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-[#2d2b70]" for="password">Kata Sandi</label>
#                         <div class="relative">
#                             <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
#                                 <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
#                             </span>
#                             <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi"
#                                    class="w-full rounded-lg border border-slate-300 bg-slate-50/70 py-3 pl-10 pr-10 text-sm font-medium text-slate-900 placeholder:text-slate-400 transition focus:border-[#f26924] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#f26924]/20" required>
#                             <button type="button" aria-label="Tampilkan kata sandi"
#                                     onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';"
#                                     class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-[#2d2b70]">
#                                 <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
#                             </button>
#                         </div>
#                         @error('password') <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
#                     </div>
# 
#                     <div class="flex items-center justify-between">
#                         <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600 select-none">
#                             <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-[#f26924] focus:ring-[#f26924]">
#                             Ingat sesi saya
#                         </label>
#                     </div>
# 
#                     <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#f26924] py-3 font-['Poppins'] text-sm font-semibold text-white shadow-sm transition hover:bg-[#d95311] active:scale-[0.99]">
#                         <span>Masuk</span>
#                         <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
#                     </button>
#                 </form>
#             </div>
# 
#             <footer class="mt-10 text-center text-xs text-slate-400 lg:text-left">
#                 &copy; {{ date('Y') }} PT Kereta Api Indonesia (Persero).
#             </footer>
#         </section>
# 
#     </div>
# </body>
# </html>
# 

# ======================================================================
# FILE: resources/views/auth/password.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Ubah Password')
# 
# @section('content')
# <div class="mx-auto max-w-lg space-y-5">
#     <div>
#         <p class="kai-eyebrow">Keamanan akun</p>
#         <h1 class="kai-page-title mt-1">Ubah Password</h1>
#         <p class="kai-page-subtitle">Perbarui password akun NIPP {{ auth()->user()->nipp }} secara berkala.</p>
#     </div>
# 
#     <form method="POST" action="{{ route('password.update') }}" class="kai-card space-y-4 p-5 sm:p-6">
#         @csrf
#         @method('PATCH')
# 
#         <div>
#             <label for="current_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Password saat ini</label>
#             <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="kai-field">
#         </div>
# 
#         <div>
#             <label for="password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Password baru (minimal 8 karakter)</label>
#             <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="kai-field">
#         </div>
# 
#         <div>
#             <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Konfirmasi password baru</label>
#             <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="kai-field">
#         </div>
# 
#         <div class="flex justify-end gap-2 border-t border-kai-line pt-4">
#             <a href="{{ route('dashboard') }}" class="kai-btn kai-btn-ghost">Kembali</a>
#             <button type="submit" class="kai-btn kai-btn-primary">Simpan Password</button>
#         </div>
#     </form>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/dashboard.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Dashboard')
# 
# @section('content')
# <div class="space-y-6">
#     {{-- Hero Section --}}
#     <section class="kai-hero px-6 py-8 sm:px-8 sm:py-10">
#         <div class="relative z-[1] flex flex-wrap items-center justify-between gap-6">
#             <div class="max-w-2xl">
#                 <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-orange-200 backdrop-blur-sm">
#                     <span class="size-2 rounded-full bg-kai-orange"></span>
#                     PORTAL OPERASIONAL SARPRAS
#                 </div>
#                 <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl lg:text-4xl">
#                     Selamat datang, {{ $user->nama_lengkap }}
#                 </h1>
#                 <p class="mt-2 text-sm text-slate-200">
#                     {{ $user->unitKerja?->wilayah_daop }} <span class="mx-1 text-white/40">/</span> {{ $user->unitKerja?->nama_unit }} <span class="mx-1 text-white/40">/</span> <span class="rounded bg-white/15 px-2 py-0.5 text-xs font-bold uppercase tracking-wider text-orange-300">{{ $user->role }}</span>
#                 </p>
#             </div>
#             <div class="flex flex-wrap items-center gap-2.5">
#                 @if ($user->role === 'tka')
#                 <a href="{{ route('tickets.create') }}" class="kai-btn kai-btn-primary shadow-lg shadow-orange-950/20">
#                     <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
#                     Buat Laporan
#                 </a>
#                 @endif
#                 <a href="{{ route('scan.index') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">
#                     <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
#                     Scan QR Aset
#                 </a>
#                 @if ($user->role === 'tka')
#                 <a href="{{ route('inspeksi.create') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">
#                     <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
#                     Inspeksi Harian
#                 </a>
#                 @endif
#             </div>
#         </div>
#     </section>
# 
#     {{-- Stat Cards Grid --}}
#     <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
#         @foreach ([
#             [
#                 'label' => 'Tiket Aktif',
#                 'value' => $stats['aktif'],
#                 'accent' => false,
#                 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>'
#             ],
#             [
#                 'label' => 'Prioritas Kritis',
#                 'value' => $stats['critical'],
#                 'accent' => true,
#                 'icon' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>'
#             ],
#             [
#                 'label' => 'Menunggu Tutup',
#                 'value' => $stats['resolved'],
#                 'accent' => false,
#                 'icon' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/>'
#             ],
#             [
#                 'label' => 'Total Aset',
#                 'value' => $stats['aset'],
#                 'accent' => false,
#                 'icon' => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>'
#             ],
#             [
#                 'label' => 'Butuh Perbaikan',
#                 'value' => $stats['butuh_perbaikan'],
#                 'accent' => true,
#                 'icon' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>'
#             ],
#             [
#                 'label' => 'Inspeksi Hari Ini',
#                 'value' => $stats['inspeksi_hari_ini'],
#                 'accent' => false,
#                 'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'
#             ],
#         ] as $card)
#             <div class="kai-stat-card {{ $card['accent'] ? 'accent' : '' }} flex flex-col justify-between">
#                 <div class="flex items-center justify-between">
#                     <p class="text-[11px] font-bold uppercase tracking-wider {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-muted' }}">
#                         {{ $card['label'] }}
#                     </p>
#                     <div class="size-6 text-slate-400 {{ $card['accent'] ? '!text-kai-orange' : '' }}">
#                         <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">{!! $card['icon'] !!}</svg>
#                     </div>
#                 </div>
#                 <p class="mt-3 text-3xl font-extrabold tracking-tight {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-navy' }}">
#                     {{ $card['value'] }}
#                 </p>
#             </div>
#         @endforeach
#     </div>
# 
#     {{-- Main Content Section: Prioritas Penanganan --}}
#     <section class="kai-card overflow-hidden">
#         <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
#             <div class="flex items-center gap-2.5">
#                 <span class="size-2 rounded-full bg-kai-orange"></span>
#                 <h2 class="kai-section-title text-base font-bold text-kai-navy">Prioritas Penanganan</h2>
#             </div>
#             <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-kai-orange hover:text-kai-orange-deep">
#                 Lihat Semua Tiket
#                 <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
#             </a>
#         </header>
# 
#         <div class="divide-y divide-kai-line/80">
#             @forelse ($tickets as $ticket)
#                 <a href="{{ route('tickets.show', $ticket) }}" class="flex items-center justify-between gap-4 px-5 py-4 transition-colors hover:bg-slate-50/80">
#                     <div class="flex items-start gap-3.5 min-w-0">
#                         <span class="mt-0.5 shrink-0 rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
#                             {{ $ticket->urgensi === 'critical' ? 'bg-rose-100 text-rose-700 ring-1 ring-rose-200' : ($ticket->urgensi === 'high' ? 'bg-orange-100 text-orange-700 ring-1 ring-orange-200' : 'bg-slate-100 text-slate-700') }}">
#                             {{ $ticket->urgensi }}
#                         </span>
#                         <div class="min-w-0">
#                             <p class="truncate text-sm font-bold text-kai-navy group-hover:text-kai-orange">{{ $ticket->judul_keluhan }}</p>
#                             <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-kai-muted">
#                                 <span class="font-mono font-medium text-slate-700">{{ $ticket->nomor_tiket }}</span>
#                                 <span>·</span>
#                                 <span>{{ $ticket->aset?->kode_sarpras }} - {{ $ticket->aset?->nama_aset }}</span>
#                                 <span>·</span>
#                                 <span>Teknisi: {{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</span>
#                             </div>
#                         </div>
#                     </div>
#                     <div class="flex shrink-0 items-center gap-3">
#                         @include('partials.status-pill', ['status' => $ticket->status_tiket])
#                         <span class="text-xs text-kai-muted">{{ $ticket->created_at?->diffForHumans() }}</span>
#                     </div>
#                 </a>
#             @empty
#                 <div class="px-5 py-12 text-center">
#                     <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
#                         <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
#                     </div>
#                     <p class="mt-3 text-sm font-bold text-kai-navy">Tidak ada tiket aktif</p>
#                     <p class="mt-1 text-xs text-kai-muted">Semua keluhan sarana & prasarana saat ini telah tertangani dengan baik.</p>
#                 </div>
#             @endforelse
#         </div>
#     </section>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/inspeksi/create.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Inspeksi Baru')
# 
# @section('content')
# <div class="space-y-4" x-data="{ hasil: {} }">
#     <div>
#         <h1 class="text-xl font-bold text-kai-navy">Checklist Inspeksi Harian</h1>
#         <p class="text-sm text-slate-500">Isi hasil per item. Item cacat / tidak laik otomatis membuat tiket.</p>
#     </div>
# 
#     @if ($asset)
#         <div class="kai-card p-4">
#             <p class="font-mono text-sm font-bold">{{ $asset->kode_sarpras }}</p>
#             <p class="text-sm text-slate-600">{{ $asset->nama_aset }}</p>
#             <p class="text-xs text-slate-400">{{ $asset->unitInduk?->nama_unit }}</p>
#         </div>
#     @endif
# 
#     <form method="POST" action="{{ route('inspeksi.store') }}" class="space-y-4">
#         @csrf
#         <section class="space-y-3 kai-card p-4">
#             <div>
#                 <label class="mb-1 block text-sm font-semibold" for="aset_id">Kode sarpras</label>
#                 <input id="aset_id" name="aset_id" required value="{{ old('aset_id', $asset?->kode_sarpras) }}" placeholder="CC206-13-01"
#                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm">
#                 @error('aset_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
#             </div>
#             <div class="grid gap-3 sm:grid-cols-2">
#                 <div>
#                     <label class="mb-1 block text-sm font-semibold" for="shift">Shift</label>
#                     <select id="shift" name="shift" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
#                         <option value="pagi" @selected(old('shift', 'pagi') === 'pagi')>Pagi</option>
#                         <option value="siang" @selected(old('shift') === 'siang')>Siang</option>
#                         <option value="malam" @selected(old('shift') === 'malam')>Malam</option>
#                     </select>
#                 </div>
#                 <div>
#                     <label class="mb-1 block text-sm font-semibold" for="lokasi">Lokasi</label>
#                     <input id="lokasi" name="lokasi" value="{{ old('lokasi', $asset?->unitInduk?->nama_unit) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
#                 </div>
#             </div>
#             <div>
#                 <label class="mb-1 block text-sm font-semibold" for="catatan">Catatan umum</label>
#                 <textarea id="catatan" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">{{ old('catatan') }}</textarea>
#             </div>
#         </section>
# 
#         <section class="kai-card overflow-hidden">
#             <h2 class="border-b border-slate-100 px-4 py-3 text-sm font-bold uppercase tracking-wide text-slate-600">Item checklist</h2>
#             <ul class="divide-y divide-slate-100">
#                 @foreach ($checklist as $index => $item)
#                     <li class="px-4 py-3">
#                         <p class="mb-2 text-sm font-semibold">{{ $index + 1 }}. {{ $item }}</p>
#                         <div class="flex flex-wrap gap-3 text-xs font-semibold">
#                             @foreach (['baik' => 'Baik', 'cacat_minor' => 'Cacat', 'tidak_laik' => 'Tidak laik'] as $value => $label)
#                                 <label class="flex items-center gap-1.5">
#                                     <input type="radio" name="hasil[{{ $index }}]" value="{{ $value }}"
#                                            @checked(old('hasil.'.$index, 'baik') === $value) x-on:change="hasil[{{ $index }}] = '{{ $value }}'"
#                                            class="size-3.5">
#                                     {{ $label }}
#                                 </label>
#                             @endforeach
#                         </div>
#                         <input name="keterangan[{{ $index }}]" value="{{ old('keterangan.'.$index) }}" placeholder="Keterangan (wajib jika cacat/tidak laik)"
#                                class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
#                     </li>
#                 @endforeach
#             </ul>
#         </section>
# 
#         <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
#             Item yang ditandai <b>cacat</b> atau <b>tidak laik</b> akan membuat tiket baru dengan sumber <b>inspeksi_rutin</b>. Tiket tidak akan dibuat jika sudah ada tiket aktif dengan keluhan yang sama pada aset tersebut.
#         </div>
# 
#         <div class="flex gap-2">
#             <button class="rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-bold text-white">Simpan Inspeksi</button>
#             <a href="{{ route('inspeksi.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-500">Batal</a>
#         </div>
#     </form>
# </div>
# @endsection
# 
# 
# 

# ======================================================================
# FILE: resources/views/inspeksi/index.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Inspeksi Rutin')
# 
# @section('content')
# <div class="space-y-6">
#     <div class="kai-page-head">
#         <div>
#             <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
#                 Preventive Maintenance
#             </div>
#             <h1 class="kai-page-title mt-2">Inspeksi Rutin Sarpras</h1>
#             <p class="kai-page-subtitle">Checklist harian TKA untuk verifikasi fisik aset sarana dan prasarana.</p>
#             <p class="mt-2 text-sm text-slate-600">Gunakan inspeksi untuk pemeriksaan berkala. Temuan cacat atau tidak laik dapat membuat tiket otomatis; untuk masalah yang sudah diketahui, gunakan menu Tiket.</p>
#         </div>
#         @if (auth()->user()->role === 'tka')
#         <div>
#             <a href="{{ route('inspeksi.create') }}" class="kai-btn kai-btn-primary shadow-sm">
#                 <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
#                 Inspeksi Baru
#             </a>
#         </div>
#         @endif
#     </div>
# 
#     <div class="space-y-3">
#         @forelse ($inspections as $item)
#             <a href="{{ route('inspeksi.show', $item) }}" class="group block kai-card p-4.5 transition hover:border-kai-orange/40 hover:shadow-md">
#                 <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
#                     <div class="min-w-0 space-y-1.5">
#                         <div class="flex flex-wrap items-center gap-2">
#                             <span class="rounded bg-kai-navy/10 px-2 py-0.5 font-mono text-xs font-bold text-kai-navy">
#                                 {{ $item->nomor_inspeksi }}
#                             </span>
#                             <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
#                                 Shift {{ $item->shift }}
#                             </span>
#                             <span class="text-xs text-kai-muted">
#                                 {{ $item->tanggal_inspeksi?->format('d M Y') }}
#                             </span>
#                         </div>
#                         <h2 class="text-base font-bold text-kai-navy transition group-hover:text-kai-orange">
#                             {{ $item->aset?->kode_sarpras }} - {{ $item->aset?->nama_aset }}
#                         </h2>
#                         <div class="flex flex-wrap items-center gap-2 text-xs text-kai-muted">
#                             <span>Petugas TKA: <strong class="text-slate-800">{{ $item->tka?->nama_lengkap }}</strong></span>
#                             <span>•</span>
#                             <span>Unit: {{ $item->aset?->unitKerja?->nama_unit }}</span>
#                         </div>
#                     </div>
#                     <div class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-100 pt-2 sm:border-0 sm:pt-0">
#                         @include('partials.status-pill', ['status' => $item->status])
#                     </div>
#                 </div>
#             </a>
#         @empty
#             <div class="kai-card px-4 py-16 text-center">
#                 <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
#                     <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
#                 </div>
#                 <p class="mt-3 text-base font-bold text-kai-navy">Belum ada data inspeksi</p>
#                 <p class="mt-1 text-xs text-kai-muted">Lakukan inspeksi harian checklist sarpras secara berkala.</p>
#             </div>
#         @endforelse
#     </div>
# 
#     <div>{{ $inspections->links() }}</div>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/inspeksi/show.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', $inspection->nomor_inspeksi)
# 
# @section('content')
# <div class="space-y-4">
#     <div class="kai-card p-5">
#         <p class="font-mono text-xs text-slate-400">{{ $inspection->nomor_inspeksi }}</p>
#         <h1 class="text-lg font-bold text-kai-navy">{{ $inspection->aset?->kode_sarpras }} - {{ $inspection->aset?->nama_aset }}</h1>
#         <p class="text-sm text-slate-500">Shift {{ $inspection->shift }} - {{ $inspection->tanggal_inspeksi?->format('d M Y') }} - {{ $inspection->tka?->nama_lengkap }}</p>
#         @if ($inspection->catatan)
#             <p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">{{ $inspection->catatan }}</p>
#         @endif
#     </div>
# 
#     <section class="kai-card overflow-hidden">
#         <h2 class="border-b border-slate-100 px-4 py-3 text-sm font-bold uppercase tracking-wide text-slate-600">Hasil checklist</h2>
#         <ul class="divide-y divide-slate-100">
#             @foreach ($inspection->details as $detail)
#                 <li class="flex items-start justify-between gap-3 px-4 py-3">
#                     <div class="min-w-0">
#                         <p class="text-sm font-medium text-slate-700">{{ $detail->item_checklist }}</p>
#                         @if ($detail->keterangan)
#                             <p class="text-xs text-slate-500">{{ $detail->keterangan }}</p>
#                         @endif
#                         @if ($detail->ticket)
#                             <a href="{{ route('tickets.show', $detail->ticket) }}" class="text-xs font-semibold text-orange-600">Tiket: {{ $detail->ticket->nomor_tiket }}</a>
#                         @endif
#                     </div>
#                     <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold uppercase
#                         {{ $detail->hasil === 'baik' ? 'bg-emerald-100 text-emerald-700' : ($detail->hasil === 'tidak_laik' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
#                         {{ str_replace('_', ' ', $detail->hasil) }}
#                     </span>
#                 </li>
#             @endforeach
#         </ul>
#     </section>
# 
#     <a href="{{ route('inspeksi.index') }}" class="inline-block rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Kembali ke daftar</a>
# </div>
# @endsection
# 
# 
# 

# ======================================================================
# FILE: resources/views/layouts/app.blade.php
# ======================================================================
# <!DOCTYPE html>
# <html lang="id">
# <head>
#     <meta charset="utf-8">
#     <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
#     <meta name="csrf-token" content="{{ csrf_token() }}">
#     <meta name="theme-color" content="#2d2b70">
#     <title>@yield('title', 'Dashboard') · KAI Sarpras</title>
#     <link rel="preconnect" href="https://fonts.googleapis.com">
#     <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
#     <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,300;0,14..32,400;0,14..32,500;0,14..32,600;0,14..32,700;1,14..32,700&family=Poppins:wght@600;700;800;900&display=swap" rel="stylesheet">
#     <link rel="manifest" href="{{ asset('manifest.json') }}">
#     <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
#     @vite(['resources/css/app.css', 'resources/js/app.js'])
#     @stack('head')
# </head>
# <body class="min-h-screen bg-kai-mist antialiased">
# <div x-data="{ offline: !navigator.onLine, mobileMenu: false }" x-on:online.window="offline = false" x-on:offline.window="offline = true" class="min-h-screen">
# 
#     {{-- Offline banner --}}
#     <div x-show="offline" x-cloak class="relative z-50 flex items-center justify-center gap-2 bg-amber-500 px-4 py-2 text-center text-xs font-bold text-white">
#         <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 1l22 22M16.72 11.06A10.94 10.94 0 0 1 19 12.55M5 12.55a10.94 10.94 0 0 1 5.17-2.39M10.71 5.05A16 16 0 0 1 22.56 9M1.42 9a15.91 15.91 0 0 1 4.7-2.88M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>
#         Mode offline · draft tiket dapat tersimpan di perangkat
#     </div>
# 
#     {{-- Top bar mobile --}}
#     <header class="sticky top-0 z-30 border-b border-white/10 bg-kai-navy text-white shadow-lg shadow-kai-navy/20 lg:hidden">
#         <div class="flex items-center justify-between gap-3 px-4 py-3">
#             <div class="flex items-center gap-3">
#                 {{-- KAI Logo badge --}}
#                 <div class="flex h-8 w-11 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20">
#                     <span class="text-sm font-black italic tracking-tighter text-white">K<span class="text-[#f26924]">A</span>I</span>
#                 </div>
#                 <div>
#                     <p class="text-[11px] font-bold leading-tight text-white">Sarpras Ticketing</p>
#                     <p class="text-[10px] text-white/60">{{ auth()->user()->nama_lengkap }}</p>
#                 </div>
#             </div>
#             <div class="flex items-center gap-2">
#                 <a href="{{ route('scan.index') }}" class="flex items-center gap-1.5 rounded-lg bg-kai-orange px-3 py-2 text-xs font-bold shadow-sm shadow-kai-orange/30 hover:bg-kai-orange-deep">
#                     <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
#                     Scan
#                 </a>
#                 <form method="POST" action="{{ route('logout') }}">
#                     @csrf
#                     <button class="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-xs font-semibold hover:bg-white/10">Keluar</button>
#                 </form>
#             </div>
#         </div>
#     </header>
# 
#     <div class="mx-auto flex max-w-[1600px]">
#         {{-- Sidebar desktop --}}
#         <aside class="hidden w-72 shrink-0 flex-col lg:sticky lg:top-0 lg:flex lg:h-screen">
#             {{-- Brand header --}}
#             <div class="relative flex items-center gap-3 overflow-hidden bg-kai-navy px-5 py-5">
#                 {{-- Decorative circles --}}
#                 <span class="pointer-events-none absolute -right-10 -top-10 size-32 rounded-full border-[20px] border-white/[0.04]"></span>
#                 <span class="pointer-events-none absolute -bottom-8 -right-4 size-20 rounded-full border-[12px] border-kai-orange/10"></span>
#                 {{-- KAI badge --}}
#                 <div class="relative flex h-10 w-14 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20 shadow-inner">
#                     <span class="text-lg font-black italic tracking-tighter text-white">K<span class="text-[#f26924]">A</span>I</span>
#                 </div>
#                 <div class="min-w-0">
#                     <p class="text-[13px] font-bold leading-tight text-white">Sarpras Ticketing</p>
#                     <p class="text-[11px] leading-snug text-white/55">PT Kereta Api Indonesia</p>
#                 </div>
#             </div>
# 
#             {{-- User card --}}
#             <div class="flex items-center gap-3 border-b border-white/5 bg-kai-navy/90 px-5 py-3.5">
#                 {{-- Avatar initials --}}
#                 <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-kai-orange/15 ring-1 ring-kai-orange/30">
#                     <span class="text-xs font-bold text-kai-orange">{{ strtoupper(substr(auth()->user()->nama_lengkap, 0, 2)) }}</span>
#                 </div>
#                 <div class="min-w-0 flex-1">
#                     <p class="truncate text-sm font-semibold leading-tight text-white">{{ auth()->user()->nama_lengkap }}</p>
#                     <p class="text-[11px] text-white/50">NIPP {{ auth()->user()->nipp }}</p>
#                 </div>
#                 <span class="shrink-0 rounded-md bg-kai-orange/20 px-2 py-0.5 text-[10px] font-black uppercase tracking-wide text-kai-orange">{{ auth()->user()->role }}</span>
#             </div>
# 
#             {{-- Unit info --}}
#             <div class="border-b border-slate-100 bg-slate-50 px-5 py-2.5">
#                 <p class="truncate text-[11px] text-kai-muted">{{ auth()->user()->unitKerja?->wilayah_daop }} · {{ auth()->user()->unitKerja?->nama_unit }}</p>
#             </div>
# 
#             {{-- Navigation --}}
#             <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Navigasi utama">
#                 @php
#                     $links = [
#                         [
#                             'route'  => 'dashboard',
#                             'label'  => 'Dashboard',
#                             'active' => request()->routeIs('dashboard'),
#                             'icon'   => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
#                         ],
#                         [
#                             'route'  => 'tickets.index',
#                             'label'  => 'Tiket',
#                             'active' => request()->routeIs('tickets.*'),
#                             'icon'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
#                         ],
#                         [
#                             'route'  => 'inspeksi.index',
#                             'label'  => 'Inspeksi Rutin',
#                             'active' => request()->routeIs('inspeksi.*'),
#                             'icon'   => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
#                         ],
#                         [
#                             'route'  => 'aset.index',
#                             'label'  => 'Aset Sarpras',
#                             'active' => request()->routeIs('aset.index', 'aset.show', 'aset.create', 'aset.edit'),
#                             'icon'   => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
#                         ],
#                         [
#                             'route'  => 'reports.index',
#                             'label'  => 'Pusat Laporan',
#                             'active' => request()->routeIs('reports.*'),
#                             'icon'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
#                         ],
#                     ];
#                     if (auth()->user()->role === 'admin') {
#                         $links[] = [
#                             'route'  => 'admin.users.index',
#                             'label'  => 'Manajemen User',
#                             'active' => request()->routeIs('admin.users.*'),
#                             'icon'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
#                         ];
#                         $links[] = [
#                             'route'  => 'admin.unit-kerja.index',
#                             'label'  => 'Unit Kerja',
#                             'active' => request()->routeIs('admin.unit-kerja.*'),
#                             'icon'   => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
#                         ];
#                     }
#                 @endphp
# 
#                 @foreach ($links as $link)
#                     @continue($link['route'] === 'reports.index' && auth()->user()->role === 'tka')
#                     <a href="{{ route($link['route']) }}" class="kai-nav-link {{ $link['active'] ? 'is-active' : '' }}">
#                         <svg class="size-[18px] shrink-0 {{ $link['active'] ? 'text-kai-orange' : 'text-kai-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">{!! $link['icon'] !!}</svg>
#                         {{ $link['label'] }}
#                     </a>
#                 @endforeach
# 
#                 <div class="my-3 border-t border-slate-100"></div>
# 
#                 <a href="{{ route('scan.index') }}" class="kai-nav-link {{ request()->routeIs('scan.*') ? 'is-active' : '' }}">
#                     <svg class="size-[18px] shrink-0 {{ request()->routeIs('scan.*') ? 'text-kai-orange' : 'text-kai-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
#                     Pindai QR Aset
#                 </a>
#             </nav>
# 
#             {{-- Sidebar footer --}}
#             <div class="border-t border-slate-100 bg-slate-50 p-4 space-y-2">
#                 <a href="{{ route('password.edit') }}" class="kai-nav-link text-xs hover:bg-slate-100">
#                     <svg class="size-4 shrink-0 text-kai-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
#                     Ubah Password
#                 </a>
#                 <form method="POST" action="{{ route('logout') }}">
#                     @csrf
#                     <button type="submit" class="kai-nav-link w-full text-xs text-rose-600 hover:bg-rose-50 hover:text-rose-700">
#                         <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
#                         Keluar
#                     </button>
#                 </form>
#             </div>
#         </aside>
# 
#         {{-- Main content --}}
#         <main class="min-w-0 flex-1 px-4 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-14 lg:pt-8">
#             {{-- Flash messages --}}
#             @if (session('status'))
#                 <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-sm">
#                     <svg class="mt-0.5 size-4 shrink-0 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
#                     <span>{{ session('status') }}</span>
#                 </div>
#             @endif
# 
#             @if ($errors->any())
#                 <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800 shadow-sm">
#                     <svg class="mt-0.5 size-4 shrink-0 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
#                     <div>
#                         <p class="font-semibold">Periksa kembali data Anda:</p>
#                         <ul class="mt-1 list-disc pl-4 space-y-0.5">
#                             @foreach ($errors->all() as $error)
#                                 <li>{{ $error }}</li>
#                             @endforeach
#                         </ul>
#                     </div>
#                 </div>
#             @endif
# 
#             @yield('content')
#         </main>
#     </div>
# 
#     {{-- Bottom nav mobile --}}
#     <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_20px_rgba(37,34,113,0.08)] backdrop-blur-md lg:hidden">
#         <div class="grid grid-cols-5 divide-x divide-slate-100">
#             @php
#                 $mobile = [
#                     ['route' => 'dashboard',      'label' => 'Beranda',   'active' => request()->routeIs('dashboard'),    'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
#                     ['route' => 'tickets.index',  'label' => 'Tiket',     'active' => request()->routeIs('tickets.*'),    'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>'],
#                     ['route' => 'inspeksi.index', 'label' => 'Inspeksi',  'active' => request()->routeIs('inspeksi.*'),   'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
#                     ['route' => 'aset.index',     'label' => 'Aset',      'active' => request()->routeIs('aset.*'),       'icon' => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>'],
#                     ['route' => 'scan.index',     'label' => 'Scan QR',   'active' => request()->routeIs('scan.*'),       'icon' => '<path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/>'],
#                 ];
#             @endphp
#             @foreach ($mobile as $item)
#                 <a href="{{ route($item['route']) }}"
#                    class="flex flex-col items-center justify-center gap-1 py-2.5 text-[10px] font-semibold transition-colors {{ $item['active'] ? 'text-kai-orange' : 'text-kai-muted' }}">
#                     <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $item['active'] ? '2.2' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round">{!! $item['icon'] !!}</svg>
#                     {{ $item['label'] }}
#                 </a>
#             @endforeach
#         </div>
#     </nav>
# 
#     <div class="fixed bottom-20 right-3 z-30 flex flex-col gap-2 lg:hidden">
#         @if (in_array(auth()->user()->role, ['admin', 'manajemen']))
#             <a href="{{ route('reports.index') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Laporan</a>
#         @endif
#         @if (auth()->user()->role === 'admin')
#             <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Pengguna</a>
#             <a href="{{ route('admin.unit-kerja.index') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Unit</a>
#         @endif
#         <a href="{{ route('password.edit') }}" class="rounded-lg bg-kai-navy px-3 py-2 text-xs font-semibold text-white shadow">Password</a>
#     </div>
# 
# </div>
# @stack('scripts')
# <script>
#     if ('serviceWorker' in navigator) {
#         window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {}));
#     }
# </script>
# </body>
# </html>
# 

# ======================================================================
# FILE: resources/views/mail/ticket.blade.php
# ======================================================================
# <!DOCTYPE html>
# <html lang="id">
# <head><meta charset="utf-8"><title>{{ $judul }}</title></head>
# <body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
#     <div style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0">
#         <div style="background:#0f172a;padding:16px 22px;color:#ffffff">
#             <p style="margin:0;font-size:11px;letter-spacing:1px;color:#94a3b8">PT KERETA API INDONESIA (PERSERO)</p>
#             <p style="margin:4px 0 0;font-size:16px;font-weight:bold">Sistem Ticketing Sarana &amp; Prasarana</p>
#         </div>
#         <div style="padding:22px">
#             <p style="margin:0 0 6px;font-size:12px;text-transform:uppercase;color:#f97316;font-weight:bold">{{ $tipe }}</p>
#             <h1 style="margin:0 0 10px;font-size:17px">{{ $judul }}</h1>
#             <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#334155">{{ $keterangan }}</p>
# 
#             <table style="width:100%;border-collapse:collapse;font-size:13px">
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b;width:130px">Nomor tiket</td>
#                     <td style="padding:6px 0;font-weight:bold">{{ $ticket->nomor_tiket }}</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Aset</td>
#                     <td style="padding:6px 0">{{ $ticket->aset?->kode_sarpras }} - {{ $ticket->aset?->nama_aset }}</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Pelapor</td>
#                     <td style="padding:6px 0">{{ $ticket->pelapor?->nama_lengkap }} (NIPP {{ $ticket->pelapor?->nipp }})</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Teknisi</td>
#                     <td style="padding:6px 0">{{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Urgensi</td>
#                     <td style="padding:6px 0">{{ strtoupper($ticket->urgensi) }}</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Dampak operasi</td>
#                     <td style="padding:6px 0">{{ str_replace('_', ' ', $ticket->dampak_operasi) }}</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Status</td>
#                     <td style="padding:6px 0">{{ str_replace('_', ' ', $ticket->status_tiket) }}</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Batas SLA</td>
#                     <td style="padding:6px 0">{{ $ticket->batas_sla?->format('d M Y H:i') ?? '-' }}</td>
#                 </tr>
#                 <tr>
#                     <td style="padding:6px 0;color:#64748b">Lokasi</td>
#                     <td style="padding:6px 0">{{ $ticket->lokasi_temuan }}</td>
#                 </tr>
#             </table>
# 
#             <a href="{{ route('tickets.show', $ticket) }}"
#                style="display:inline-block;margin-top:18px;background:#f97316;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:13px;font-weight:bold">
#                 Buka tiket di aplikasi
#             </a>
#         </div>
#         <div style="padding:14px 22px;background:#f8fafc;color:#94a3b8;font-size:11px">
#             Email otomatis dari Sistem Ticketing Sarpras KAI. Jangan balas email ini.
#         </div>
#     </div>
# </body>
# </html>
# 

# ======================================================================
# FILE: resources/views/manajemen/dashboard.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Dashboard Eksekutif')
# 
# @section('content')
# <div class="space-y-6">
#     <section class="kai-hero px-6 py-8 sm:px-8 sm:py-9">
#         <div class="relative z-[1] flex flex-wrap items-center justify-between gap-6">
#             <div>
#                 <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-orange-200 backdrop-blur-sm">
#                     <span class="size-2 rounded-full bg-kai-orange"></span>
#                     PUSAT KENDALI EKSEKUTIF
#                 </div>
#                 <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-3xl lg:text-4xl">Dashboard Eksekutif</h1>
#                 <p class="mt-2 text-sm text-slate-200">{{ $user->unitKerja?->nama_unit ?? 'Seluruh Wilayah Daop' }} <span class="mx-1 text-white/40">/</span> Periode: {{ $summary['periode'] }}</p>
#             </div>
#             <div class="flex flex-wrap items-center gap-2.5">
#                 <a href="{{ route('reports.index') }}" class="kai-btn border border-white/25 bg-white/10 text-white backdrop-blur-sm hover:bg-white/20">Pusat Laporan</a>
#                 <a href="{{ route('reports.excel') }}" class="kai-btn bg-white font-bold text-kai-navy hover:bg-orange-50">Unduh Excel</a>
#                 <a href="{{ route('reports.pdf') }}" class="kai-btn kai-btn-primary">Unduh PDF</a>
#             </div>
#         </div>
#     </section>
# 
#     {{-- Executive Summary Cards --}}
#     <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5">
#         @foreach ([
#             ['label' => 'Kesiapan Total', 'value' => $summary['kesiapan_total'].'%', 'accent' => true, 'sub' => 'Kesiapan operasi armada'],
#             ['label' => 'Total Aset', 'value' => $summary['total_aset'], 'accent' => false, 'sub' => 'Inventaris terdata'],
#             ['label' => 'Aset Perlu Perbaikan', 'value' => $summary['aset_perlu'], 'accent' => true, 'sub' => 'Butuh tindakan teknis'],
#             ['label' => 'Tiket Aktif', 'value' => $summary['tiket_aktif'], 'accent' => false, 'sub' => 'Dalam proses pengerjaan'],
#             ['label' => 'SLA Terlampaui', 'value' => $summary['sla_terlampaui'], 'accent' => $summary['sla_terlampaui'] > 0, 'sub' => 'Perlu eskalasi segera'],
#         ] as $card)
#             <div class="kai-stat-card {{ $card['accent'] ? 'accent' : '' }}">
#                 <p class="text-[11px] font-bold uppercase tracking-wider {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-muted' }}">{{ $card['label'] }}</p>
#                 <p class="mt-2 text-3xl font-extrabold tracking-tight {{ $card['accent'] ? 'text-kai-orange-deep' : 'text-kai-navy' }}">{{ $card['value'] }}</p>
#                 <p class="mt-1 text-[11px] text-kai-muted">{{ $card['sub'] }}</p>
#             </div>
#         @endforeach
#     </div>
# 
#     {{-- Charts Section --}}
#     <div
#         data-kai-charts
#         data-categories='@json($readinessKategori)'
#         data-circuits='@json($readinessRangkaian)'
#         data-trend='@json($trend)'
#         class="grid gap-5 lg:grid-cols-2"
#     >
#         <section class="kai-card p-5 lg:col-span-2">
#             <h2 class="kai-section-title text-base">Kesiapan Operasi per Kategori</h2>
#             <p class="mt-0.5 mb-3 text-xs text-kai-muted">Komposisi aset siap operasi, perlu perbaikan, dan afkir.</p>
#             <div class="h-64"><canvas id="chart-kategori"></canvas></div>
#         </section>
# 
#         <section class="kai-card p-5">
#             <h2 class="kai-section-title text-base">Kesiapan per Rangkaian</h2>
#             <p class="mt-0.5 mb-3 text-xs text-kai-muted">Persentase aset bagus pada tiap kode rangkaian.</p>
#             <div class="h-64"><canvas id="chart-rangkaian"></canvas></div>
#         </section>
# 
#         <section class="kai-card p-5">
#             <h2 class="kai-section-title text-base">Tren Tiket 6 Bulan Terakhir</h2>
#             <p class="mt-0.5 mb-3 text-xs text-kai-muted">Perbandingan tiket masuk vs tiket terselesaikan (closed).</p>
#             <div class="h-64"><canvas id="chart-trend"></canvas></div>
#         </section>
#     </div>
# 
#     {{-- MTTR & Breakdown --}}
#     <div class="grid gap-5 lg:grid-cols-3">
#         <section class="kai-card p-5">
#             <h2 class="kai-section-title text-base">Waktu Pemulihan (MTTR)</h2>
#             <p class="mt-0.5 text-xs text-kai-muted">Rata-rata waktu penyelesaian sejak teknisi mulai kerja.</p>
#             <p class="mt-4 text-4xl font-extrabold text-kai-navy">{{ $mttr['akhir'] }} <span class="text-sm font-semibold text-kai-muted">Jam</span></p>
#             <dl class="mt-4 space-y-2 divide-y divide-slate-100 text-xs">
#                 <div class="flex justify-between pt-2"><dt class="text-kai-muted">Dari laporan masuk</dt><dd class="font-bold text-kai-navy">{{ $mttr['dari_lapor'] }} jam</dd></div>
#                 <div class="flex justify-between pt-2"><dt class="text-kai-muted">Tercepat</dt><dd class="font-bold text-kai-navy">{{ $mttr['tercepat_jam'] }} jam</dd></div>
#                 <div class="flex justify-between pt-2"><dt class="text-kai-muted">Terlama</dt><dd class="font-bold text-kai-navy">{{ $mttr['terlama_jam'] }} jam</dd></div>
#             </dl>
#         </section>
# 
#         <section class="kai-card p-5 lg:col-span-2">
#             <h2 class="kai-section-title text-base mb-3">Top 10 aset paling sering bermasalah</h2>
#             <div class="kai-table-wrap">
#                 <table class="kai-table">
#                     <thead>
#                         <tr>
#                             <th>Kode Sarpras</th>
#                             <th>Nama Aset</th>
#                             <th>Rangkaian</th>
#                             <th class="text-right">Total Tiket</th>
#                             <th class="text-right">Aktif</th>
#                         </tr>
#                     </thead>
#                     <tbody>
#                         @forelse ($topAssets as $row)
#                             <tr>
#                                 <td class="font-mono font-bold text-kai-navy">{{ $row['kode'] }}</td>
#                                 <td class="font-medium text-slate-800">{{ $row['nama'] }}</td>
#                                 <td>{{ $row['rangkaian'] ?? '-' }}</td>
#                                 <td class="text-right font-bold text-kai-navy">{{ $row['jumlah'] }}</td>
#                                 <td class="text-right {{ $row['aktif'] > 0 ? 'font-bold text-rose-600' : 'text-slate-400' }}">{{ $row['aktif'] }}</td>
#                             </tr>
#                         @empty
#                             <tr><td colspan="5" class="py-6 text-center text-kai-muted">Belum ada data kerusakan aset.</td></tr>
#                         @endforelse
#                     </tbody>
#                 </table>
#             </div>
#         </section>
#     </div>
# 
#     {{-- Pending Part Section --}}
#     <section class="kai-card overflow-hidden">
#         <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
#             <div class="flex items-center gap-2">
#                 <span class="size-2 rounded-full bg-kai-orange"></span>
#                 <h2 class="kai-section-title text-base font-bold text-kai-navy">Daftar Tiket Tertahan Suku Cadang (Pending Part)</h2>
#             </div>
#             <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-800">{{ $pendingCount }} tiket</span>
#         </header>
#         <div class="kai-table-wrap !border-0 !rounded-none !shadow-none">
#             <table class="kai-table">
#                 <thead>
#                     <tr>
#                         <th>Nomor Tiket</th>
#                         <th>Kode Sarpras</th>
#                         <th>Keterangan Pending Part</th>
#                         <th>Tertahan</th>
#                         <th>Unit Kerja</th>
#                     </tr>
#                 </thead>
#                 <tbody>
#                     @forelse ($pendingParts as $part)
#                         <tr>
#                             <td class="font-mono font-bold text-kai-navy">
#                                 <a href="{{ route('tickets.show', $part['id']) }}" class="hover:text-kai-orange hover:underline">{{ $part['nomor_tiket'] }}</a>
#                             </td>
#                             <td class="font-mono text-slate-700">{{ $part['kode_sarpras'] }}</td>
#                             <td class="text-slate-700">{{ \Illuminate\Support\Str::limit($part['keterangan'] ?? '-', 60) }}</td>
#                             <td>
#                                 <span class="rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-bold text-orange-700 ring-1 ring-orange-200">{{ $part['durasi'] }}</span>
#                             </td>
#                             <td class="text-slate-600">{{ $part['unit'] ?? '-' }}</td>
#                         </tr>
#                     @empty
#                         <tr><td colspan="5" class="py-8 text-center text-kai-muted">Tidak ada tiket tertahan suku cadang.</td></tr>
#                     @endforelse
#                 </tbody>
#             </table>
#         </div>
#     </section>
# 
#     {{-- Temuan Kritis & Eskalasi Aktif --}}
#     <section class="kai-card overflow-hidden">
#         <header class="flex items-center justify-between border-b border-kai-line bg-slate-50/70 px-5 py-4">
#             <div class="flex items-center gap-2">
#                 <span class="size-2 rounded-full bg-rose-500"></span>
#                 <h2 class="kai-section-title text-base font-bold text-kai-navy">Temuan Kritis &amp; Eskalasi Aktif</h2>
#             </div>
#             <a href="{{ route('tickets.index') }}" class="text-xs font-bold text-kai-orange hover:text-kai-orange-deep">Semua tiket</a>
#         </header>
#         <div class="divide-y divide-kai-line">
#             @forelse ($kritis as $ticket)
#                 <a href="{{ route('tickets.show', $ticket) }}" class="flex items-start gap-3.5 px-5 py-4 transition-colors hover:bg-slate-50/80">
#                     <span class="mt-0.5 shrink-0 rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
#                         {{ $ticket->is_escalated ? 'bg-orange-100 text-orange-700 ring-1 ring-orange-200' : 'bg-rose-100 text-rose-700 ring-1 ring-rose-200' }}">
#                         {{ $ticket->is_escalated ? 'Eskalasi' : 'Critical' }}
#                     </span>
#                     <div class="min-w-0 flex-1">
#                         <p class="truncate text-sm font-bold text-kai-navy">{{ $ticket->judul_keluhan }}</p>
#                         <p class="mt-1 text-xs text-kai-muted">
#                             {{ $ticket->nomor_tiket }} · {{ $ticket->aset?->kode_sarpras }} · {{ str_replace('_', ' ', $ticket->status_tiket) }} · Teknisi: {{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}
#                         </p>
#                     </div>
#                     <span class="shrink-0 text-xs text-kai-muted">{{ $ticket->batas_sla?->diffForHumans() }}</span>
#                 </a>
#             @empty
#                 <div class="px-5 py-10 text-center text-sm text-kai-muted">Tidak ada temuan critical aktif.</div>
#             @endforelse
#         </div>
#     </section>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/partials/status-pill.blade.php
# ======================================================================
# @php
#     $tone = match ($status ?? '') {
#         'bagus' => 'bg-emerald-100 text-emerald-700',
#         'cacat_minor' => 'bg-amber-100 text-amber-700',
#         'butuh_perbaikan' => 'bg-rose-100 text-rose-700',
#         'dalam_perbaikan' => 'bg-sky-100 text-sky-700',
#         'afkir' => 'bg-slate-200 text-slate-600',
#         default => 'bg-slate-100 text-slate-600',
#     };
# @endphp
# <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase {{ $tone }}">
#     {{ str_replace('_', ' ', $status ?? '-') }}
# </span>
# 

# ======================================================================
# FILE: resources/views/reports/index.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Pusat Laporan Eksekutif')
# 
# @section('content')
# <div class="space-y-6">
#     <div class="kai-page-head">
#         <div>
#             <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
#                 Executive Reporting
#             </div>
#             <h1 class="kai-page-title mt-2">Pusat Laporan Sarpras</h1>
#             <p class="kai-page-subtitle">Rekapitulasi kesiapan armada, analisis MTTR, audit kepatuhan SLA, dan ekspor berkas resmi.</p>
#         </div>
#     </div>
# 
#     {{-- Filter Form --}}
#     <form method="GET" action="{{ route('reports.index') }}" class="kai-card grid grid-cols-1 gap-4 p-4 sm:grid-cols-4">
#         <div>
#             <label for="dari" class="kai-label">Dari Tanggal</label>
#             <input id="dari" name="dari" type="date" value="{{ request('dari') }}" class="kai-field">
#         </div>
#         <div>
#             <label for="sampai" class="kai-label">Sampai Tanggal</label>
#             <input id="sampai" name="sampai" type="date" value="{{ request('sampai') }}" class="kai-field">
#         </div>
#         <div>
#             <label for="status" class="kai-label">Status Tiket</label>
#             <select id="status" name="status" class="kai-field">
#                 <option value="">Semua Status</option>
#                 @foreach (['open', 'assigned', 'in_progress', 'pending_part', 'resolved', 'closed', 'rejected'] as $st)
#                     <option value="{{ $st }}" @selected(request('status') === $st)>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
#                 @endforeach
#             </select>
#         </div>
#         <div class="flex items-end">
#             <button type="submit" class="kai-btn kai-btn-dark w-full justify-center">
#                 <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
#                 Terapkan Filter
#             </button>
#         </div>
#     </form>
#     <p class="text-sm text-slate-600">Filter berlaku untuk sheet Data Tiket &amp; SLA di Excel dan daftar tiket kritis di PDF. Ringkasan, kesiapan, MTTR, pending part, dan log menggunakan seluruh data yang dapat Anda akses.</p>
# 
#     @php($filterQuery = array_filter(request()->only(['dari', 'sampai', 'status'])))
# 
#     {{-- Export Cards --}}
#     <div class="grid gap-4 sm:grid-cols-2">
#         <div class="kai-card p-5 transition hover:shadow-md sm:p-6">
#             <div class="flex items-start gap-4">
#                 <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200">
#                     <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
#                 </div>
#                 <div>
#                     <h2 class="kai-section-title text-base font-bold text-kai-navy">Laporan Excel Multi-Sheet</h2>
#                     <p class="mt-1 text-xs text-kai-muted">
#                         Terdiri dari 4 Sheet: Rekapitulasi Kondisi Aset, Data Tiket & SLA, Pending Part Suku Cadang, dan Log Aktivitas Lengkap.
#                     </p>
#                     <a href="{{ route('reports.excel', $filterQuery) }}" class="kai-btn kai-btn-dark mt-4">
#                         <svg class="size-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
#                         Unduh Berkas .xlsx
#                     </a>
#                 </div>
#             </div>
#         </div>
# 
#         <div class="kai-card p-5 transition hover:shadow-md sm:p-6">
#             <div class="flex items-start gap-4">
#                 <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-200">
#                     <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M10 12h4"/><path d="M10 16h4"/></svg>
#                 </div>
#                 <div>
#                     <h2 class="kai-section-title text-base font-bold text-kai-navy">Laporan Eksekutif PDF</h2>
#                     <p class="mt-1 text-xs text-kai-muted">
#                         Dokumen resmi berkop PT Kereta Api Indonesia (Persero) lengkap dengan statistik kesiapan, temuan kritis, dan kolom tanda tangan.
#                     </p>
#                     <a href="{{ route('reports.pdf', $filterQuery) }}" class="kai-btn kai-btn-primary mt-4">
#                         <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
#                         Unduh Berkas .pdf
#                     </a>
#                 </div>
#             </div>
#         </div>
#     </div>
# 
#     {{-- Ringkasan Metrik --}}
#     <section class="kai-card p-5 sm:p-6">
#         <h2 class="kai-section-title text-base font-bold text-kai-navy mb-4">Ringkasan Indikator Kesiapan Operasi</h2>
#         <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
#             @foreach ([
#                 ['Total Aset', $summary['total_aset'], false],
#                 ['Kesiapan Armada', $summary['kesiapan_total'].'%', true],
#                 ['Tiket Aktif', $summary['tiket_aktif'], false],
#                 ['Kritis Aktif', $summary['tiket_critical_aktif'], true],
#                 ['Eskalasi Insiden', $summary['tiket_eskalasi'], false],
#                 ['SLA Terlampaui', $summary['sla_terlampaui'], true],
#                 ['MTTR Rata-rata', $mttr['akhir'].' Jam', false],
#                 ['Tiket Closed', $summary['tiket_closed'], false],
#             ] as $row)
#                 <div class="kai-card p-3.5 {{ $row[2] ? 'border-orange-200 bg-orange-50/40' : 'bg-slate-50/60' }}">
#                     <p class="text-[10px] font-bold uppercase tracking-wider {{ $row[2] ? 'text-kai-orange-deep' : 'text-kai-muted' }}">{{ $row[0] }}</p>
#                     <p class="mt-1.5 text-xl font-extrabold tracking-tight {{ $row[2] ? 'text-kai-orange-deep' : 'text-kai-navy' }}">{{ $row[1] }}</p>
#                 </div>
#             @endforeach
#         </div>
# 
#         <div class="mt-6 border-t border-slate-100 pt-5">
#             <h3 class="kai-section-title text-sm mb-3">Kesiapan Berdasarkan Kategori Sarpras</h3>
#             <div class="kai-table-wrap">
#                 <table class="kai-table">
#                     <thead>
#                         <tr>
#                             <th>Kategori</th>
#                             <th class="text-right">Total Aset</th>
#                             <th class="text-right">Kondisi Bagus</th>
#                             <th class="text-right">Perlu Perbaikan</th>
#                             <th class="text-right">Tingkat Kesiapan</th>
#                         </tr>
#                     </thead>
#                     <tbody>
#                         @foreach ($readinessKategori as $row)
#                             <tr>
#                                 <td class="font-semibold text-kai-navy">{{ $row['nama'] }}</td>
#                                 <td class="text-right">{{ $row['total'] }}</td>
#                                 <td class="text-right font-medium text-emerald-700">{{ $row['bagus'] }}</td>
#                                 <td class="text-right font-medium text-rose-700">{{ $row['perlu'] }}</td>
#                                 <td class="text-right">
#                                     <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold {{ $row['kesiapan'] >= 85 ? 'text-emerald-700' : 'text-kai-orange' }}">
#                                         {{ $row['kesiapan'] }}%
#                                     </span>
#                                 </td>
#                             </tr>
#                         @endforeach
#                     </tbody>
#                 </table>
#             </div>
#         </div>
#     </section>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/reports/pdf/laporan.blade.php
# ======================================================================
# <!DOCTYPE html>
# <html lang="id">
# <head>
#     <meta charset="utf-8">
#     <title>Laporan Eksekutif Sarana & Prasarana</title>
#     <style>
#         @page { margin: 22mm 16mm 18mm 16mm; }
#         * { box-sizing: border-box; }
#         body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #0f172a; }
#         .kop { border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
#         .kop table { width: 100%; border-collapse: collapse; }
#         .kop td { vertical-align: middle; }
#         .logo { width: 54px; height: 54px; background: #f97316; color: #fff; text-align: center; font-weight: bold; font-size: 20px; line-height: 54px; border-radius: 8px; }
#         .kop h1 { margin: 0; font-size: 14px; letter-spacing: .5px; }
#         .kop h2 { margin: 2px 0 0; font-size: 11px; font-weight: normal; color: #475569; }
#         .title { text-align: center; margin: 14px 0 4px; }
#         .title h3 { margin: 0; font-size: 13px; text-transform: uppercase; text-decoration: underline; }
#         .title p { margin: 3px 0 0; font-size: 9px; color: #64748b; }
#         h4 { font-size: 10px; text-transform: uppercase; background: #0f172a; color: #fff; padding: 4px 6px; margin: 14px 0 6px; }
#         table.data { width: 100%; border-collapse: collapse; }
#         table.data th, table.data td { border: 1px solid #cbd5e1; padding: 3px 5px; font-size: 8.5px; }
#         table.data th { background: #f1f5f9; text-align: left; }
#         .stats { width: 100%; border-collapse: collapse; margin-top: 4px; }
#         .stats td { width: 25%; padding: 5px; border: 1px solid #cbd5e1; }
#         .stats .label { font-size: 8px; text-transform: uppercase; color: #64748b; }
#         .stats .value { font-size: 14px; font-weight: bold; }
#         .muted { color: #64748b; font-size: 8px; }
#         .sign { margin-top: 26px; width: 100%; }
#         .sign table { width: 100%; border-collapse: collapse; }
#         .sign td { width: 50%; text-align: center; font-size: 9px; padding-top: 4px; }
#         .sign .space { height: 52px; }
#         .sign .name { font-weight: bold; text-decoration: underline; }
#         .page-break { page-break-before: always; }
#         .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5px; color: #94a3b8; text-align: center; }
#     </style>
# </head>
# <body>
#     <div class="footer">
#         Dokumen internal PT Kereta Api Indonesia (Persero) - Dibuat {{ $generatedAt }}
#     </div>
# 
#     <div class="kop">
#         <table>
#             <tr>
#                 <td style="width:64px"><div class="logo">KAI</div></td>
#                 <td>
#                     <h1>PT KERETA API INDONESIA (PERSERO)</h1>
#                     <h2>Sistem Ticketing Pemeliharaan Sarana dan Prasarana</h2>
#                     <h2 style="font-size:9px">Unit: {{ $user->unitKerja?->nama_unit ?? 'Seluruh Unit' }} Â· {{ $user->unitKerja?->wilayah_daop ?? 'Nasional' }}</h2>
#                 </td>
#             </tr>
#         </table>
#     </div>
# 
#     <div class="title">
#         <h3>Laporan Eksekutif Pemeliharaan Sarpras</h3>
#         <p>Periode {{ $summary['periode'] }} Â· Disusun oleh {{ $user->nama_lengkap }} (NIPP {{ $user->nipp }})</p>
#     </div>
# 
#     <h4>1. Ringkasan Statistik</h4>
#     <table class="stats">
#         <tr>
#             <td><div class="label">Total Aset</div><div class="value">{{ $summary['total_aset'] }}</div></td>
#             <td><div class="label">Kesiapan Operasi</div><div class="value">{{ $summary['kesiapan_total'] }}%</div></td>
#             <td><div class="label">Aset Perlu Perbaikan</div><div class="value">{{ $summary['aset_perlu'] }}</div></td>
#             <td><div class="label">Aset Afkir</div><div class="value">{{ $summary['aset_afkir'] }}</div></td>
#         </tr>
#         <tr>
#             <td><div class="label">Tiket Aktif</div><div class="value">{{ $summary['tiket_aktif'] }}</div></td>
#             <td><div class="label">Critical Aktif</div><div class="value">{{ $summary['tiket_critical_aktif'] }}</div></td>
#             <td><div class="label">Tiket Eskalasi</div><div class="value">{{ $summary['tiket_eskalasi'] }}</div></td>
#             <td><div class="label">SLA Terlampaui</div><div class="value">{{ $summary['sla_terlampaui'] }}</div></td>
#         </tr>
#     </table>
# 
#     <h4>2. Kesiapan Operasi per Kategori</h4>
#     <table class="data">
#         <thead>
#             <tr><th>Kategori</th><th>Total</th><th>Bagus</th><th>Perlu Perbaikan</th><th>Afkir</th><th>Kesiapan</th></tr>
#         </thead>
#         <tbody>
#             @forelse ($readinessKategori as $row)
#                 <tr>
#                     <td>{{ $row['nama'] }}</td>
#                     <td>{{ $row['total'] }}</td>
#                     <td>{{ $row['bagus'] }}</td>
#                     <td>{{ $row['perlu'] }}</td>
#                     <td>{{ $row['afkir'] }}</td>
#                     <td>{{ $row['kesiapan'] }}%</td>
#                 </tr>
#             @empty
#                 <tr><td colspan="6" class="muted">Belum ada data aset.</td></tr>
#             @endforelse
#         </tbody>
#     </table>
# 
#     @if (! empty($readinessRangkaian))
#         <h4>3. Kesiapan Operasi per Rangkaian</h4>
#         <table class="data">
#             <thead>
#                 <tr><th>Kode Rangkaian</th><th>Total Aset</th><th>Bagus</th><th>Kesiapan</th></tr>
#             </thead>
#             <tbody>
#                 @foreach ($readinessRangkaian as $row)
#                     <tr>
#                         <td>{{ $row['rangkaian'] }}</td>
#                         <td>{{ $row['total'] }}</td>
#                         <td>{{ $row['bagus'] }}</td>
#                         <td>{{ $row['kesiapan'] }}%</td>
#                     </tr>
#                 @endforeach
#             </tbody>
#         </table>
#     @endif
# 
#     <h4>4. Kinerja Teknisi (MTTR)</h4>
#     <table class="stats">
#         <tr>
#             <td><div class="label">MTTR rata-rata</div><div class="value">{{ $mttr['akhir'] }} jam</div></td>
#             <td><div class="label">Rata-rata dari laporan</div><div class="value">{{ $mttr['dari_lapor'] }} jam</div></td>
#             <td><div class="label">Tercepat</div><div class="value">{{ $mttr['tercepat_jam'] }} jam</div></td>
#             <td><div class="label">Sampel tiket selesai</div><div class="value">{{ $mttr['sampel'] }}</div></td>
#         </tr>
#     </table>
# 
#     @if (! empty($topAssets))
#         <h4>5. Top 10 Aset Paling Sering Bermasalah</h4>
#         <table class="data">
#             <thead><tr><th>#</th><th>Kode Sarpras</th><th>Nama Aset</th><th>Rangkaian</th><th>Jumlah Tiket</th><th>Aktif</th></tr></thead>
#             <tbody>
#                 @foreach ($topAssets as $index => $asset)
#                     <tr>
#                         <td>{{ $index + 1 }}</td>
#                         <td>{{ $asset['kode'] }}</td>
#                         <td>{{ $asset['nama'] }}</td>
#                         <td>{{ $asset['rangkaian'] ?? '-' }}</td>
#                         <td>{{ $asset['jumlah'] }}</td>
#                         <td>{{ $asset['aktif'] }}</td>
#                     </tr>
#                 @endforeach
#             </tbody>
#         </table>
#     @endif
# 
#     <div class="page-break"></div>
# 
#     <h4>6. Temuan Critical & Eskalasi Aktif</h4>
#     <table class="data">
#         <thead>
#             <tr><th>No. Tiket</th><th>Aset</th><th>Judul</th><th>Urgensi</th><th>Dampak</th><th>Status</th><th>Teknisi</th><th>Batas SLA</th></tr>
#         </thead>
#         <tbody>
#             @forelse ($criticalTickets as $ticket)
#                 <tr>
#                     <td>{{ $ticket->nomor_tiket }}</td>
#                     <td>{{ $ticket->aset?->kode_sarpras }}</td>
#                     <td>{{ $ticket->judul_keluhan }}</td>
#                     <td>{{ $ticket->urgensi }}{{ $ticket->is_escalated ? ' (Eskalasi)' : '' }}</td>
#                     <td>{{ str_replace('_', ' ', $ticket->dampak_operasi) }}</td>
#                     <td>{{ str_replace('_', ' ', $ticket->status_tiket) }}</td>
#                     <td>{{ $ticket->teknisi?->nama_lengkap ?? '-' }}</td>
#                     <td>{{ $ticket->batas_sla?->format('d M Y H:i') ?? '-' }}</td>
#                 </tr>
#             @empty
#                 <tr><td colspan="8" class="muted">Tidak ada temuan critical aktif pada periode ini.</td></tr>
#             @endforelse
#         </tbody>
#     </table>
# 
#     <div class="sign">
#         <table>
#             <tr>
#                 <td>
#                     Disusun oleh,
#                     <div class="space"></div>
#                     <div class="name">{{ $user->nama_lengkap }}</div>
#                     <div>NIPP {{ $user->nipp }}</div>
#                     <div class="muted">{{ strtoupper($user->role) }}</div>
#                 </td>
#                 <td>
#                     Disahkan oleh,
#                     <div class="space"></div>
#                     <div class="name">{{ $signer?->nama_lengkap ?? '................................' }}</div>
#                     <div>NIPP {{ $signer?->nipp ?? '................' }}</div>
#                     <div class="muted">Manajemen / Kepala Unit</div>
#                 </td>
#             </tr>
#         </table>
#     </div>
# </body>
# </html>
# 
# 
# 

# ======================================================================
# FILE: resources/views/scan/index.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Pindai QR')
# 
# @section('content')
# <div x-data="qrScanner({ scanUrl: @js(url('/scan')) })" class="space-y-4">
#     <div>
#         <h1 class="text-xl font-bold text-kai-navy">Pindai QR Aset</h1>
#         <p class="text-sm text-slate-500">Arahkan kamera ke stiker QR pada aset.</p>
#     </div>
# 
#     <div id="qr-reader" class="overflow-hidden rounded-xl border border-slate-300 bg-black"></div>
# 
#     <p x-show="error" x-text="error" x-cloak class="text-sm text-rose-600"></p>
#     <p x-show="status" x-text="status" class="text-sm text-slate-600"></p>
# 
#     <div class="flex flex-wrap gap-2">
#         <button type="button" x-on:click="start" class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-bold text-white">Mulai kamera</button>
#         <button type="button" x-on:click="stop" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Berhenti</button>
#     </div>
# 
#     <div class="kai-card p-4">
#         <label class="mb-1 block text-sm font-semibold" for="manual">Input kode sarpras manual</label>
#         <form method="GET" action="{{ route('aset.index') }}" class="flex gap-2">
#             <input id="manual" name="q" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm">
#             <button class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Cari</button>
#         </form>
#     </div>
# 
#     
# </div>
# @endsection
# 
# 
# 
# 

# ======================================================================
# FILE: resources/views/tickets/create.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Buat Tiket')
# 
# @section('content')
# <div
#     x-data="ticketForm({
#         autocompleteUrl: @js(route('aset.autocomplete')),
#         checkUrl: @js(route('tickets.check-active')),
#         submitUrl: @js(route('tickets.store')),
#         assetKey: @js(old('aset_id', $asset?->kode_sarpras)),
#         assetLabel: @js($asset ? $asset->kode_sarpras.' - '.$asset->nama_aset : null),
#         nipp: @js($user->nipp),
#         nama: @js($user->nama_lengkap),
#         draftKey: @js('kai.draft.ticket.'.$user->id),
#     })"
#     class="space-y-4"
# >
#     <div x-show="offline" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">
#         Koneksi terputus. Isian dan foto tersimpan otomatis sebagai <b>Draft Offline</b> di perangkat ini.
#     </div>
# 
#     <div x-show="draftNotice" x-cloak class="rounded-xl border border-sky-300 bg-sky-50 p-3 text-sm text-sky-900">
#         <p x-text="draftNotice"></p>
#         <ul x-show="submitErrors.length" class="mt-1 list-disc pl-5 text-xs">
#             <template x-for="error in submitErrors" :key="error">
#                 <li x-text="error"></li>
#             </template>
#         </ul>
#     </div>
# 
#     <div class="kai-page-head">
#         <div>
#             <p class="kai-eyebrow">Layanan pemeliharaan sarpras</p>
#             <h1 class="kai-page-title mt-1">Buat Laporan Temuan</h1>
#             <p class="kai-page-subtitle">Pelapor: <span class="font-semibold text-kai-navy">{{ $user->nama_lengkap }}</span> · NIPP {{ $user->nipp }}</p>
#         </div>
#         <button type="button" x-on:click="openScanner" class="kai-btn kai-btn-dark">
#             <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7V4h3M20 7V4h-3M4 17v3h3M20 17v3h-3"/><rect x="8" y="8" width="8" height="8" rx="1"/></svg>
#             Scan QR Aset
#         </button>
#     </div>
# 
#     @if ($activeTicket)
#         <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
#             Perhatian: aset ini sudah punya tiket aktif <b>{{ $activeTicket->nomor_tiket }}</b> ({{ $activeTicket->status_tiket }}).
#         </div>
#     @endif
# 
#     <div id="scan-overlay" x-show="scannerOpen" x-cloak class="fixed inset-0 z-50 flex flex-col bg-black/90 p-4 sm:items-center sm:justify-center">
#         <div class="w-full max-w-sm">
#             <div class="mb-2 flex items-center justify-between text-white">
#                 <p class="text-sm font-bold">Arahkan kamera ke QR aset</p>
#                 <button type="button" x-on:click="stopScanner" class="rounded border border-white/30 px-2 py-1 text-xs">Tutup</button>
#             </div>
#             <div id="qr-reader" class="overflow-hidden rounded-xl bg-white"></div>
#             <p x-show="scannerError" x-text="scannerError" class="mt-2 text-center text-xs text-rose-300"></p>
#             <p class="mt-2 text-center text-xs text-slate-400">QR aset dari label atau URL stiker dapat dipindai.</p>
#         </div>
#     </div>
# 
#     <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data"
#           x-on:submit.prevent="submitForm()" class="space-y-4">
#         @csrf
# 
#         <section class="space-y-4 kai-card p-5 sm:p-6">
#             <div class="kai-divider-heading">Informasi temuan</div>
#             <div>
#                 <label class="kai-label" for="aset-select">Kode / nama aset <span class="text-orange-600">*</span></label>
#                 <select id="aset-select" name="aset_id" class="kai-field"></select>
#                 @error('aset_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
# 
#                 <template x-if="selectedAsset">
#                     <div class="mt-2 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
#                         <p class="font-semibold text-slate-800" x-text="selectedAsset.kode_sarpras + ' - ' + selectedAsset.nama_aset"></p>
#                         <p x-text="selectedAsset.unit + ' - kondisi: ' + selectedAsset.status_kondisi"></p>
#                     </div>
#                 </template>
# 
#                 <template x-if="duplicate">
#                     <div class="mt-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
#                         <p class="font-bold">Tiket aktif terdeteksi</p>
#                         <p x-text="duplicate.nomor_tiket + ' (' + duplicate.status_tiket + ') - ' + duplicate.judul_keluhan"></p>
#                         <a class="mt-1 inline-block font-semibold underline" x-bind:href="duplicate.url">Buka tiket tersebut</a>
#                         <label class="mt-2 flex items-center gap-2 font-semibold">
#                             <input type="checkbox" name="konfirmasi_duplikat" value="1" x-model="confirmDuplicate" class="size-4 rounded border-rose-300">
#                             Tetap buat tiket baru
#                         </label>
#                     </div>
#                 </template>
#             </div>
# 
#             <div>
#                 <label class="kai-label" for="judul_keluhan">Judul keluhan <span class="text-orange-600">*</span></label>
#                 <input id="judul_keluhan" name="judul_keluhan" x-model="form.judul_keluhan" maxlength="200" required placeholder="Ringkas masalah yang ditemukan"
#                        class="kai-field">
#             </div>
# 
#             <div>
#                 <label class="kai-label" for="deskripsi_temuan">Deskripsi temuan <span class="text-orange-600">*</span></label>
#                 <textarea id="deskripsi_temuan" name="deskripsi_temuan" x-model="form.deskripsi_temuan" rows="4" required maxlength="3000" placeholder="Jelaskan kondisi, gejala, dan tindakan awal bila ada..."
#                           class="kai-field resize-y"></textarea>
#             </div>
# 
#             <div>
#                 <label class="kai-label" for="lokasi_temuan">Lokasi temuan <span class="text-orange-600">*</span></label>
#                 <input id="lokasi_temuan" name="lokasi_temuan" x-model="form.lokasi_temuan" required maxlength="200" placeholder="Contoh: Depo Lokomotif, jalur 3"
#                        class="kai-field">
#             </div>
# 
#             <div class="grid gap-3 sm:grid-cols-2">
#                 <div>
#                     <label class="kai-label" for="urgensi">Tingkat urgensi</label>
#                     <select id="urgensi" name="urgensi" x-model="form.urgensi" class="kai-field">
#                         <option value="low">Low</option>
#                         <option value="medium">Medium</option>
#                         <option value="high">High</option>
#                         <option value="critical">Critical</option>
#                     </select>
#                 </div>
#                 <div>
#                     <label class="kai-label" for="dampak_operasi">Dampak operasi</label>
#                     <select id="dampak_operasi" name="dampak_operasi" x-model="form.dampak_operasi" class="kai-field">
#                         <option value="normal">Normal</option>
#                         <option value="pembatasan_kecepatan">Pembatasan kecepatan</option>
#                         <option value="siap_operasi_terbatas">Siap operasi terbatas</option>
#                         <option value="tidak_laik_operasi">Tidak laik operasi</option>
#                     </select>
#                 </div>
#             </div>
#         </section>
# 
#         <section class="kai-card p-5 sm:p-6">
#             <div class="kai-divider-heading">Dokumentasi lapangan</div>
#             <label class="kai-label mt-4" for="foto_awal">Foto awal <span class="font-normal text-kai-muted">(watermark otomatis)</span></label>
#             <input id="foto_awal" type="file" accept="image/*"
#                     x-on:change="handlePhoto($event, 'awal')"
#                     class="kai-field border-dashed py-3">
#             <label for="foto_kamera" class="kai-btn kai-btn-dark mt-3 inline-flex cursor-pointer">Ambil Foto dari Kamera</label>
#             <input id="foto_kamera" type="file" accept="image/*" capture="environment" class="sr-only"
#                    x-on:change="handlePhoto($event, 'awal')">
#             <p class="mt-2 text-xs text-kai-muted">Di ponsel, tombol kamera membuka kamera belakang jika didukung perangkat.</p>
#             <p class="mt-2 flex items-center gap-2 text-xs text-kai-muted"><span class="kai-status-dot"></span>Watermark mencatat waktu, petugas, kode aset, dan koordinat GPS.</p>
#             <div class="mt-2 flex flex-wrap gap-2">
#                 <template x-for="src in previews.awal" :key="src">
#                     <img x-bind:src="src" class="size-20 rounded-lg object-cover border border-slate-200" alt="Pratinjau foto awal">
#                 </template>
#             </div>
#             <p x-show="photoBusy" x-cloak class="text-xs text-slate-500">Menyiapkan watermark foto...</p>
#         </section>
# 
#         <div x-show="draftAvailable" x-cloak class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
#             <span>Ditemukan draft tersimpan<span x-show="draftHasPhotos"> (termasuk foto)</span>.</span>
#             <div class="flex gap-2">
#                 <button type="button" x-on:click="restoreDraft()" class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white">Pulihkan</button>
#                 <button type="button" x-on:click="syncDraft(false)" :disabled="submitting" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-50">Kirim Draft Tersimpan</button>
#             </div>
#         </div>
# 
#         <div class="flex flex-wrap gap-2">
#             <button type="submit" :disabled="photoBusy || submitting || (duplicate && !confirmDuplicate)"
#                     class="rounded-lg bg-orange-500 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50">
#                 <span x-show="!submitting">Kirim Tiket</span>
#                 <span x-show="submitting" x-cloak>Mengirim...</span>
#             </button>
#             <button type="button" x-on:click="saveDraft(true)" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold">Simpan Draft</button>
#             <a href="{{ route('tickets.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-500">Batal</a>
#         </div>
#         <p class="text-xs text-slate-400">Isian dan foto ber-watermark tersimpan otomatis di perangkat (IndexedDB) setiap mengetik, dan dikirim ulang saat koneksi pulih.</p>
#     </form>
# </div>
# @endsection
# 
# 
# 
# 
# 

# ======================================================================
# FILE: resources/views/tickets/index.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', 'Daftar Tiket')
# 
# @section('content')
# <div class="space-y-6">
#     <div class="kai-page-head">
#         <div>
#             <div class="inline-flex items-center gap-2 rounded-full bg-kai-orange/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-kai-orange">
#                 Manajemen Insiden
#             </div>
#             <h1 class="kai-page-title mt-2">Daftar Tiket Sarpras</h1>
#             <p class="kai-page-subtitle">Pantau progres penanganan kerusakan, eskalasi, dan pemenuhan SLA.</p>
#             <p class="mt-2 text-sm text-slate-600">Gunakan tiket untuk melaporkan masalah yang sudah ditemukan. Untuk pemeriksaan berkala, gunakan menu Inspeksi Rutin.</p>
#         </div>
#         @if (auth()->user()->role === 'tka')
#         <div>
#             <a href="{{ route('tickets.create') }}" class="kai-btn kai-btn-primary shadow-sm">
#                 <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
#                 Buat Tiket Baru
#             </a>
#         </div>
#         @endif
#     </div>
# 
#     {{-- Filter Bar --}}
#     <form method="GET" class="kai-card flex flex-col gap-3 p-3.5 sm:flex-row">
#         <div class="relative min-w-0 flex-1">
#             <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-kai-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
#             <input name="q" value="{{ request('q') }}" placeholder="Cari nomor tiket, judul keluhan, atau kode aset..."
#                    class="kai-field pl-9.5">
#         </div>
#         <div class="sm:w-56">
#             <select name="status" class="kai-field">
#                 <option value="aktif" @selected($active === 'aktif')>Tiket Aktif</option>
#                 <option value="selesai" @selected($active === 'selesai')>Selesai / Ditolak</option>
#                 <option value="semua" @selected($active === 'semua')>Semua Tiket</option>
#             </select>
#         </div>
#         <button class="kai-btn kai-btn-dark justify-center">
#             <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
#             Filter
#         </button>
#     </form>
# 
#     {{-- Tiket List --}}
#     <div class="space-y-3">
#         @forelse ($tickets as $ticket)
#             <a href="{{ route('tickets.show', $ticket) }}" class="group block kai-card p-4.5 transition hover:border-kai-orange/40 hover:shadow-md">
#                 <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
#                     <div class="min-w-0 space-y-1.5">
#                         <div class="flex flex-wrap items-center gap-2">
#                             <span class="rounded bg-kai-navy/10 px-2 py-0.5 font-mono text-xs font-bold text-kai-navy">
#                                 {{ $ticket->nomor_tiket }}
#                             </span>
#                             <span class="rounded px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
#                                 {{ $ticket->urgensi === 'critical' ? 'bg-rose-100 text-rose-700 ring-1 ring-rose-200' : ($ticket->urgensi === 'high' ? 'bg-orange-100 text-orange-700 ring-1 ring-orange-200' : 'bg-slate-100 text-slate-700') }}">
#                                 {{ $ticket->urgensi }}
#                             </span>
#                             @if ($ticket->isSlaBreached())
#                                 <span class="rounded bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-700 ring-1 ring-rose-300">
#                                     SLA Lewat
#                                 </span>
#                             @endif
#                         </div>
#                         <h2 class="text-base font-bold text-kai-navy transition group-hover:text-kai-orange">
#                             {{ $ticket->judul_keluhan }}
#                         </h2>
#                         <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-kai-muted">
#                             <span class="font-medium text-slate-800">{{ $ticket->aset?->kode_sarpras }}</span>
#                             <span>•</span>
#                             <span>{{ $ticket->aset?->nama_aset }}</span>
#                             <span>•</span>
#                             <span>Unit: {{ $ticket->aset?->unitInduk?->nama_unit }}</span>
#                             <span>•</span>
#                             <span>Teknisi: <strong class="text-slate-800">{{ $ticket->teknisi?->nama_lengkap ?? 'Belum ditugaskan' }}</strong></span>
#                         </div>
#                     </div>
#                     <div class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-100 pt-2 sm:flex-col sm:items-end sm:border-0 sm:pt-0">
#                         @include('partials.status-pill', ['status' => $ticket->status_tiket])
#                         <span class="text-xs text-slate-400">{{ $ticket->created_at?->diffForHumans() }}</span>
#                     </div>
#                 </div>
#             </a>
#         @empty
#             <div class="kai-card px-4 py-16 text-center">
#                 <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
#                     <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
#                 </div>
#                 <p class="mt-3 text-base font-bold text-kai-navy">Belum ada tiket</p>
#                 <p class="mt-1 text-xs text-kai-muted">Tidak ditemukan tiket berdasarkan kriteria pencarian.</p>
#             </div>
#         @endforelse
#     </div>
# 
#     <div>{{ $tickets->links() }}</div>
# </div>
# @endsection
# 

# ======================================================================
# FILE: resources/views/tickets/show.blade.php
# ======================================================================
# @extends('layouts.app')
# 
# @section('title', $ticket->nomor_tiket)
# 
# @section('content')
# <div class="space-y-4">
#     <div class="kai-card p-5">
#         <div class="flex flex-wrap items-start justify-between gap-3">
#             <div>
#                 <p class="font-mono text-xs text-slate-400">{{ $ticket->nomor_tiket }}</p>
#                 <h1 class="text-lg font-bold text-kai-navy">{{ $ticket->judul_keluhan }}</h1>
#                 <p class="text-sm text-slate-500">{{ $ticket->aset?->kode_sarpras }} - {{ $ticket->aset?->nama_aset }}</p>
#             </div>
#             <div class="flex flex-col items-end gap-1">
#                 @include('partials.status-pill', ['status' => $ticket->status_tiket])
#                 <span class="text-[10px] font-bold uppercase {{ $ticket->urgensi === 'critical' ? 'text-rose-600' : 'text-slate-500' }}">{{ $ticket->urgensi }}</span>
#             </div>
#         </div>
# 
#         <dl class="mt-4 grid grid-cols-2 gap-3 text-sm lg:grid-cols-4">
#             @foreach ([
#                 ['Sumber', str_replace('_', ' ', $ticket->sumber_tiket)],
#                 ['Pelapor', $ticket->pelapor?->nama_lengkap],
#                 ['Teknisi', $ticket->teknisi?->nama_lengkap ?? '-'],
#                 ['Dampak operasi', str_replace('_', ' ', $ticket->dampak_operasi)],
#                 ['Lokasi', $ticket->lokasi_temuan],
#                 ['Batas SLA', $ticket->batas_sla?->format('d M Y H:i') ?? '-'],
#                 ['Mulai kerja', $ticket->waktu_mulai_kerja?->format('d M Y H:i') ?? '-'],
#                 ['Selesai dikerjakan (resolved)', $ticket->waktu_resolved?->format('d M Y H:i') ?? '-'],
#                 ['Diverifikasi / ditutup', $ticket->waktu_closed?->format('d M Y H:i') ?? '-'],
#             ] as $row)
#                 <div>
#                     <dt class="text-xs uppercase text-slate-400">{{ $row[0] }}</dt>
#                     <dd class="font-medium text-slate-700">{{ $row[1] }}</dd>
#                 </div>
#             @endforeach
#         </dl>
# 
#         <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $ticket->deskripsi_temuan }}</div>
# 
#         @if ($ticket->keterangan_pending_part)
#             <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Pending part: {{ $ticket->keterangan_pending_part }}</p>
#         @endif
#         @if ($ticket->alasan_penolakan)
#             <p class="mt-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">Alasan penolakan: {{ $ticket->alasan_penolakan }}</p>
#         @endif
# 
#         <div class="mt-4 grid gap-3 sm:grid-cols-2">
#             @foreach (['foto_awal' => 'Foto awal', 'foto_akhir' => 'Foto akhir'] as $field => $label)
#                 @if ($ticket->{$field})
#                     <figure>
#                         <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ticket->{$field}) }}" alt="{{ $label }}" class="w-full rounded-lg border border-slate-200 object-cover">
#                         <figcaption class="mt-1 text-xs text-slate-500">{{ $label }}</figcaption>
#                     </figure>
#                 @endif
#             @endforeach
#         </div>
#     </div>
# 
#     @if ($activeTicket)
#         <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
#             Ada tiket aktif lain untuk aset ini: <b>{{ $activeTicket->nomor_tiket }}</b>.
#         </div>
#     @endif
# 
#     @php
#         $nextStep = match ($ticket->status_tiket) {
#             'open' => 'Admin menugaskan tiket kepada teknisi atau menolak laporan.',
#             'assigned' => 'Teknisi yang ditugaskan memulai pekerjaan dengan mengubah status ke In progress.',
#             'in_progress' => 'Teknisi melanjutkan pekerjaan, memilih Pending part jika menunggu suku cadang, atau Resolved setelah selesai.',
#             'pending_part' => 'Teknisi melanjutkan pekerjaan saat suku cadang tersedia atau menandai Resolved jika pekerjaan sudah selesai.',
#             'resolved' => 'Admin atau manajemen memverifikasi hasil dan memilih Closed, atau mengembalikan tiket ke In progress.',
#             'closed' => 'Tiket telah diverifikasi dan ditutup.',
#             'rejected' => 'Tiket telah ditolak.',
#             default => 'Periksa riwayat tiket untuk informasi lebih lanjut.',
#         };
#     @endphp
#     <section class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
#         <h2 class="font-bold">Langkah berikutnya</h2>
#         <p class="mt-1">{{ $nextStep }}</p>
#         @if (empty($availableTransitions) && ! in_array($ticket->status_tiket, ['closed', 'rejected'], true))
#             <p class="mt-1 text-xs">Tidak ada perubahan status yang tersedia untuk akun Anda saat ini.</p>
#         @endif
#     </section>
# 
#     @if (! empty($availableTransitions))
#         <section class="kai-card p-4">
#             <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-600">Ubah status</h2>
#             <form method="POST" action="{{ route('tickets.status', $ticket) }}" enctype="multipart/form-data"
#                   x-data="{ busy: false, status: @js(old('status_tiket', $availableTransitions[0])) }" x-on:submit.prevent="busy = true; window.KAI.watermarkFiles($refs.foto, { nipp: @js(auth()->user()->nipp), nama: @js(auth()->user()->nama_lengkap), kode_sarpras: @js($ticket->aset->kode_sarpras) }).then(() => { busy = false; $el.submit(); })"
#                   class="space-y-3">
#                 @csrf
#                 @method('PATCH')
#                 <div class="grid gap-3 sm:grid-cols-2">
#                     <select name="status_tiket" x-model="status" required class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
#                         @foreach ($availableTransitions as $transition)
#                             <option value="{{ $transition }}">{{ match ($transition) {
#                                 'assigned' => 'Assigned (tugaskan / alihkan)',
#                                 'in_progress' => $ticket->status_tiket === 'resolved' ? 'In progress (Reopen)' : 'In progress',
#                                 'pending_part' => 'Pending part',
#                                 'resolved' => 'Resolved',
#                                 'closed' => 'Closed (verifikasi akhir)',
#                                 'rejected' => 'Rejected',
#                             } }}</option>
#                         @endforeach
#                     </select>
#                     <input name="catatan" placeholder="Catatan aktivitas" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
#                 </div>
#                 @if (auth()->user()->role === 'admin')
#                     <div x-show="status === 'assigned'" x-cloak>
#                         <select name="teknisi_id" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
#                             <option value="">Pilih teknisi TKA</option>
#                             @foreach ($teknisiList as $teknisi)
#                                 <option value="{{ $teknisi->id }}" @selected((int) $ticket->teknisi_id === (int) $teknisi->id)>{{ $teknisi->nama_lengkap }} ({{ $teknisi->nipp }})</option>
#                             @endforeach
#                         </select>
#                     </div>
#                 @endif
#                 <div x-show="status === 'pending_part'" x-cloak><input name="keterangan_pending_part" placeholder="Keterangan pending part" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></div>
#                 <div x-show="status === 'rejected'" x-cloak><input name="alasan_penolakan" placeholder="Alasan penolakan" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></div>
#                 <input x-ref="foto" id="foto_akhir" name="foto_akhir" type="file" accept="image/*" capture="environment"
#                        class="w-full rounded-lg border border-dashed border-slate-300 px-3 py-2.5 text-sm">
#                 <button x-bind:disabled="busy" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50">Simpan status</button>
#             </form>
#         </section>
#     @endif
# 
#     @if (auth()->user()->role === 'tka' && $ticket->status_tiket === 'in_progress' && (int) $ticket->teknisi_id === auth()->id())
#         <section class="kai-card p-4">
#             <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-600">Oper Shift (Handover)</h2>
#             @if ($teknisiList->isEmpty())
#                 <p class="text-sm text-slate-500">Belum ada TKA lain di unit ini.</p>
#             @else
#                 <form method="POST" action="{{ route('tickets.handover', $ticket) }}" class="space-y-3">
#                     @csrf
#                     <select name="ke_teknisi_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
#                         <option value="">Pilih teknisi tujuan</option>
#                         @foreach ($teknisiList as $teknisi)
#                             <option value="{{ $teknisi->id }}">{{ $teknisi->nama_lengkap }} ({{ $teknisi->nipp }})</option>
#                         @endforeach
#                     </select>
#                     <textarea name="progres_terakhir" rows="3" required placeholder="Progres pekerjaan terakhir" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></textarea>
#                     <button class="rounded-lg bg-orange-500 px-4 py-2.5 text-sm font-bold text-white">Serahkan</button>
#                 </form>
#             @endif
#         </section>
#     @endif
# 
#     @php
#         $pendingHandover = $ticket->handovers->firstWhere('status_handover', 'menunggu_terima');
#     @endphp
#     @if ($pendingHandover && $pendingHandover->ke_teknisi_id === auth()->id())
#         <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
#             <p class="text-sm font-semibold text-emerald-800">Anda menerima handover dari {{ $pendingHandover->dariTeknisi?->nama_lengkap }}</p>
#             <p class="mt-1 text-xs text-emerald-700">Progres: {{ $pendingHandover->progres_terakhir }}</p>
#             <form method="POST" action="{{ route('tickets.handover.accept', $ticket) }}" class="mt-2">
#                 @csrf
#                 <button class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white">Terima tiket</button>
#             </form>
#         </section>
#     @endif
# 
#     <section class="kai-card overflow-hidden">
#         <h2 class="border-b border-slate-100 px-4 py-3 text-sm font-bold uppercase tracking-wide text-slate-600">Audit trail</h2>
#         <ul class="divide-y divide-slate-100">
#             @forelse ($ticket->logs as $log)
#                 <li class="flex items-start gap-3 px-4 py-3">
#                     <span class="mt-1.5 size-2 shrink-0 rounded-full bg-orange-400"></span>
#                     <div class="min-w-0 flex-1">
#                         <p class="text-sm text-slate-700">{{ $log->catatan_aktivitas }}</p>
#                         <p class="text-xs text-slate-400">
#                             {{ $log->user?->nama_lengkap }} - {{ $log->created_at?->format('d M Y H:i') }}
#                             @if ($log->status_sebelum || $log->status_sesudah)
#                                 - {{ $log->status_sebelum ?? '-' }} &rarr; {{ $log->status_sesudah }}
#                             @endif
#                         </p>
#                     </div>
#                 </li>
#             @empty
#                 <li class="px-4 py-4 text-sm text-slate-500">Belum ada aktivitas.</li>
#             @endforelse
#         </ul>
#     </section>
# </div>
# @endsection
# 
# 
# 

# ======================================================================
# FILE: resources/views/welcome.blade.php
# ======================================================================
# <!DOCTYPE html>
# <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
#     <head>
#         <meta charset="utf-8">
#         <meta name="viewport" content="width=device-width, initial-scale=1">
# 
#         <title>{{ config('app.name', 'Laravel') }}</title>
# 
#         @fonts
# 
#         <!-- Styles / Scripts -->
#         @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
#             @vite(['resources/css/app.css', 'resources/js/app.js'])
#         @else
#             <style>
#                 /*! tailwindcss v4.0.7 | MIT License | https://tailwindcss.com */ @layer properties{@supports (((-webkit-hyphens:none)) and (not (margin-trim:inline))) or ((-moz-orient:inline) and (not (color:rgb(from red r g b)))){*,:before,:after,::backdrop{--tw-translate-x:0;--tw-translate-y:0;--tw-translate-z:0;--tw-rotate-x:initial;--tw-rotate-y:initial;--tw-rotate-z:initial;--tw-skew-x:initial;--tw-skew-y:initial;--tw-space-x-reverse:0;--tw-border-style:solid;--tw-leading:initial;--tw-font-weight:initial;--tw-tracking:initial;--tw-shadow:0 0 #0000;--tw-shadow-color:initial;--tw-shadow-alpha:100%;--tw-inset-shadow:0 0 #0000;--tw-inset-shadow-color:initial;--tw-inset-shadow-alpha:100%;--tw-ring-color:initial;--tw-ring-shadow:0 0 #0000;--tw-inset-ring-color:initial;--tw-inset-ring-shadow:0 0 #0000;--tw-ring-inset:initial;--tw-ring-offset-width:0px;--tw-ring-offset-color:#fff;--tw-ring-offset-shadow:0 0 #0000;--tw-blur:initial;--tw-brightness:initial;--tw-contrast:initial;--tw-grayscale:initial;--tw-hue-rotate:initial;--tw-invert:initial;--tw-opacity:initial;--tw-saturate:initial;--tw-sepia:initial;--tw-drop-shadow:initial;--tw-drop-shadow-color:initial;--tw-drop-shadow-alpha:100%;--tw-drop-shadow-size:initial;--tw-duration:initial;--tw-ease:initial;--tw-content:""}}}@layer theme{:root,:host{--font-sans:"Instrument Sans", ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";--font-serif:ui-serif, Georgia, Cambria, "Times New Roman", Times, serif;--font-mono:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;--color-red-50:oklch(97.1% .013 17.38);--color-red-100:oklch(93.6% .032 17.717);--color-red-200:oklch(88.5% .062 18.334);--color-red-300:oklch(80.8% .114 19.571);--color-red-400:oklch(70.4% .191 22.216);--color-red-500:oklch(63.7% .237 25.331);--color-red-600:oklch(57.7% .245 27.325);--color-red-700:oklch(50.5% .213 27.518);--color-red-800:oklch(44.4% .177 26.899);--color-red-900:oklch(39.6% .141 25.723);--color-red-950:oklch(25.8% .092 26.042);--color-orange-50:oklch(98% .016 73.684);--color-orange-100:oklch(95.4% .038 75.164);--color-orange-200:oklch(90.1% .076 70.697);--color-orange-300:oklch(83.7% .128 66.29);--color-orange-400:oklch(75% .183 55.934);--color-orange-500:oklch(70.5% .213 47.604);--color-orange-600:oklch(64.6% .222 41.116);--color-orange-700:oklch(55.3% .195 38.402);--color-orange-800:oklch(47% .157 37.304);--color-orange-900:oklch(40.8% .123 38.172);--color-orange-950:oklch(26.6% .079 36.259);--color-amber-50:oklch(98.7% .022 95.277);--color-amber-100:oklch(96.2% .059 95.617);--color-amber-200:oklch(92.4% .12 95.746);--color-amber-300:oklch(87.9% .169 91.605);--color-amber-400:oklch(82.8% .189 84.429);--color-amber-500:oklch(76.9% .188 70.08);--color-amber-600:oklch(66.6% .179 58.318);--color-amber-700:oklch(55.5% .163 48.998);--color-amber-800:oklch(47.3% .137 46.201);--color-amber-900:oklch(41.4% .112 45.904);--color-amber-950:oklch(27.9% .077 45.635);--color-yellow-50:oklch(98.7% .026 102.212);--color-yellow-100:oklch(97.3% .071 103.193);--color-yellow-200:oklch(94.5% .129 101.54);--color-yellow-300:oklch(90.5% .182 98.111);--color-yellow-400:oklch(85.2% .199 91.936);--color-yellow-500:oklch(79.5% .184 86.047);--color-yellow-600:oklch(68.1% .162 75.834);--color-yellow-700:oklch(55.4% .135 66.442);--color-yellow-800:oklch(47.6% .114 61.907);--color-yellow-900:oklch(42.1% .095 57.708);--color-yellow-950:oklch(28.6% .066 53.813);--color-lime-50:oklch(98.6% .031 120.757);--color-lime-100:oklch(96.7% .067 122.328);--color-lime-200:oklch(93.8% .127 124.321);--color-lime-300:oklch(89.7% .196 126.665);--color-lime-400:oklch(84.1% .238 128.85);--color-lime-500:oklch(76.8% .233 130.85);--color-lime-600:oklch(64.8% .2 131.684);--color-lime-700:oklch(53.2% .157 131.589);--color-lime-800:oklch(45.3% .124 130.933);--color-lime-900:oklch(40.5% .101 131.063);--color-lime-950:oklch(27.4% .072 132.109);--color-green-50:oklch(98.2% .018 155.826);--color-green-100:oklch(96.2% .044 156.743);--color-green-200:oklch(92.5% .084 155.995);--color-green-300:oklch(87.1% .15 154.449);--color-green-400:oklch(79.2% .209 151.711);--color-green-500:oklch(72.3% .219 149.579);--color-green-600:oklch(62.7% .194 149.214);--color-green-700:oklch(52.7% .154 150.069);--color-green-800:oklch(44.8% .119 151.328);--color-green-900:oklch(39.3% .095 152.535);--color-green-950:oklch(26.6% .065 152.934);--color-emerald-50:oklch(97.9% .021 166.113);--color-emerald-100:oklch(95% .052 163.051);--color-emerald-200:oklch(90.5% .093 164.15);--color-emerald-300:oklch(84.5% .143 164.978);--color-emerald-400:oklch(76.5% .177 163.223);--color-emerald-500:oklch(69.6% .17 162.48);--color-emerald-600:oklch(59.6% .145 163.225);--color-emerald-700:oklch(50.8% .118 165.612);--color-emerald-800:oklch(43.2% .095 166.913);--color-emerald-900:oklch(37.8% .077 168.94);--color-emerald-950:oklch(26.2% .051 172.552);--color-teal-50:oklch(98.4% .014 180.72);--color-teal-100:oklch(95.3% .051 180.801);--color-teal-200:oklch(91% .096 180.426);--color-teal-300:oklch(85.5% .138 181.071);--color-teal-400:oklch(77.7% .152 181.912);--color-teal-500:oklch(70.4% .14 182.503);--color-teal-600:oklch(60% .118 184.704);--color-teal-700:oklch(51.1% .096 186.391);--color-teal-800:oklch(43.7% .078 188.216);--color-teal-900:oklch(38.6% .063 188.416);--color-teal-950:oklch(27.7% .046 192.524);--color-cyan-50:oklch(98.4% .019 200.873);--color-cyan-100:oklch(95.6% .045 203.388);--color-cyan-200:oklch(91.7% .08 205.041);--color-cyan-300:oklch(86.5% .127 207.078);--color-cyan-400:oklch(78.9% .154 211.53);--color-cyan-500:oklch(71.5% .143 215.221);--color-cyan-600:oklch(60.9% .126 221.723);--color-cyan-700:oklch(52% .105 223.128);--color-cyan-800:oklch(45% .085 224.283);--color-cyan-900:oklch(39.8% .07 227.392);--color-cyan-950:oklch(30.2% .056 229.695);--color-sky-50:oklch(97.7% .013 236.62);--color-sky-100:oklch(95.1% .026 236.824);--color-sky-200:oklch(90.1% .058 230.902);--color-sky-300:oklch(82.8% .111 230.318);--color-sky-400:oklch(74.6% .16 232.661);--color-sky-500:oklch(68.5% .169 237.323);--color-sky-600:oklch(58.8% .158 241.966);--color-sky-700:oklch(50% .134 242.749);--color-sky-800:oklch(44.3% .11 240.79);--color-sky-900:oklch(39.1% .09 240.876);--color-sky-950:oklch(29.3% .066 243.157);--color-blue-50:oklch(97% .014 254.604);--color-blue-100:oklch(93.2% .032 255.585);--color-blue-200:oklch(88.2% .059 254.128);--color-blue-300:oklch(80.9% .105 251.813);--color-blue-400:oklch(70.7% .165 254.624);--color-blue-500:oklch(62.3% .214 259.815);--color-blue-600:oklch(54.6% .245 262.881);--color-blue-700:oklch(48.8% .243 264.376);--color-blue-800:oklch(42.4% .199 265.638);--color-blue-900:oklch(37.9% .146 265.522);--color-blue-950:oklch(28.2% .091 267.935);--color-indigo-50:oklch(96.2% .018 272.314);--color-indigo-100:oklch(93% .034 272.788);--color-indigo-200:oklch(87% .065 274.039);--color-indigo-300:oklch(78.5% .115 274.713);--color-indigo-400:oklch(67.3% .182 276.935);--color-indigo-500:oklch(58.5% .233 277.117);--color-indigo-600:oklch(51.1% .262 276.966);--color-indigo-700:oklch(45.7% .24 277.023);--color-indigo-800:oklch(39.8% .195 277.366);--color-indigo-900:oklch(35.9% .144 278.697);--color-indigo-950:oklch(25.7% .09 281.288);--color-violet-50:oklch(96.9% .016 293.756);--color-violet-100:oklch(94.3% .029 294.588);--color-violet-200:oklch(89.4% .057 293.283);--color-violet-300:oklch(81.1% .111 293.571);--color-violet-400:oklch(70.2% .183 293.541);--color-violet-500:oklch(60.6% .25 292.717);--color-violet-600:oklch(54.1% .281 293.009);--color-violet-700:oklch(49.1% .27 292.581);--color-violet-800:oklch(43.2% .232 292.759);--color-violet-900:oklch(38% .189 293.745);--color-violet-950:oklch(28.3% .141 291.089);--color-purple-50:oklch(97.7% .014 308.299);--color-purple-100:oklch(94.6% .033 307.174);--color-purple-200:oklch(90.2% .063 306.703);--color-purple-300:oklch(82.7% .119 306.383);--color-purple-400:oklch(71.4% .203 305.504);--color-purple-500:oklch(62.7% .265 303.9);--color-purple-600:oklch(55.8% .288 302.321);--color-purple-700:oklch(49.6% .265 301.924);--color-purple-800:oklch(43.8% .218 303.724);--color-purple-900:oklch(38.1% .176 304.987);--color-purple-950:oklch(29.1% .149 302.717);--color-fuchsia-50:oklch(97.7% .017 320.058);--color-fuchsia-100:oklch(95.2% .037 318.852);--color-fuchsia-200:oklch(90.3% .076 319.62);--color-fuchsia-300:oklch(83.3% .145 321.434);--color-fuchsia-400:oklch(74% .238 322.16);--color-fuchsia-500:oklch(66.7% .295 322.15);--color-fuchsia-600:oklch(59.1% .293 322.896);--color-fuchsia-700:oklch(51.8% .253 323.949);--color-fuchsia-800:oklch(45.2% .211 324.591);--color-fuchsia-900:oklch(40.1% .17 325.612);--color-fuchsia-950:oklch(29.3% .136 325.661);--color-pink-50:oklch(97.1% .014 343.198);--color-pink-100:oklch(94.8% .028 342.258);--color-pink-200:oklch(89.9% .061 343.231);--color-pink-300:oklch(82.3% .12 346.018);--color-pink-400:oklch(71.8% .202 349.761);--color-pink-500:oklch(65.6% .241 354.308);--color-pink-600:oklch(59.2% .249 .584);--color-pink-700:oklch(52.5% .223 3.958);--color-pink-800:oklch(45.9% .187 3.815);--color-pink-900:oklch(40.8% .153 2.432);--color-pink-950:oklch(28.4% .109 3.907);--color-rose-50:oklch(96.9% .015 12.422);--color-rose-100:oklch(94.1% .03 12.58);--color-rose-200:oklch(89.2% .058 10.001);--color-rose-300:oklch(81% .117 11.638);--color-rose-400:oklch(71.2% .194 13.428);--color-rose-500:oklch(64.5% .246 16.439);--color-rose-600:oklch(58.6% .253 17.585);--color-rose-700:oklch(51.4% .222 16.935);--color-rose-800:oklch(45.5% .188 13.697);--color-rose-900:oklch(41% .159 10.272);--color-rose-950:oklch(27.1% .105 12.094);--color-slate-50:oklch(98.4% .003 247.858);--color-slate-100:oklch(96.8% .007 247.896);--color-slate-200:oklch(92.9% .013 255.508);--color-slate-300:oklch(86.9% .022 252.894);--color-slate-400:oklch(70.4% .04 256.788);--color-slate-500:oklch(55.4% .046 257.417);--color-slate-600:oklch(44.6% .043 257.281);--color-slate-700:oklch(37.2% .044 257.287);--color-slate-800:oklch(27.9% .041 260.031);--color-slate-900:oklch(20.8% .042 265.755);--color-slate-950:oklch(12.9% .042 264.695);--color-gray-50:oklch(98.5% .002 247.839);--color-gray-100:oklch(96.7% .003 264.542);--color-gray-200:oklch(92.8% .006 264.531);--color-gray-300:oklch(87.2% .01 258.338);--color-gray-400:oklch(70.7% .022 261.325);--color-gray-500:oklch(55.1% .027 264.364);--color-gray-600:oklch(44.6% .03 256.802);--color-gray-700:oklch(37.3% .034 259.733);--color-gray-800:oklch(27.8% .033 256.848);--color-gray-900:oklch(21% .034 264.665);--color-gray-950:oklch(13% .028 261.692);--color-zinc-50:oklch(98.5% 0 0);--color-zinc-100:oklch(96.7% .001 286.375);--color-zinc-200:oklch(92% .004 286.32);--color-zinc-300:oklch(87.1% .006 286.286);--color-zinc-400:oklch(70.5% .015 286.067);--color-zinc-500:oklch(55.2% .016 285.938);--color-zinc-600:oklch(44.2% .017 285.786);--color-zinc-700:oklch(37% .013 285.805);--color-zinc-800:oklch(27.4% .006 286.033);--color-zinc-900:oklch(21% .006 285.885);--color-zinc-950:oklch(14.1% .005 285.823);--color-neutral-50:oklch(98.5% 0 0);--color-neutral-100:oklch(97% 0 0);--color-neutral-200:oklch(92.2% 0 0);--color-neutral-300:oklch(87% 0 0);--color-neutral-400:oklch(70.8% 0 0);--color-neutral-500:oklch(55.6% 0 0);--color-neutral-600:oklch(43.9% 0 0);--color-neutral-700:oklch(37.1% 0 0);--color-neutral-800:oklch(26.9% 0 0);--color-neutral-900:oklch(20.5% 0 0);--color-neutral-950:oklch(14.5% 0 0);--color-stone-50:oklch(98.5% .001 106.423);--color-stone-100:oklch(97% .001 106.424);--color-stone-200:oklch(92.3% .003 48.717);--color-stone-300:oklch(86.9% .005 56.366);--color-stone-400:oklch(70.9% .01 56.259);--color-stone-500:oklch(55.3% .013 58.071);--color-stone-600:oklch(44.4% .011 73.639);--color-stone-700:oklch(37.4% .01 67.558);--color-stone-800:oklch(26.8% .007 34.298);--color-stone-900:oklch(21.6% .006 56.043);--color-stone-950:oklch(14.7% .004 49.25);--color-black:#000;--color-white:#fff;--spacing:.25rem;--breakpoint-sm:40rem;--breakpoint-md:48rem;--breakpoint-lg:64rem;--breakpoint-xl:80rem;--breakpoint-2xl:96rem;--container-3xs:16rem;--container-2xs:18rem;--container-xs:20rem;--container-sm:24rem;--container-md:28rem;--container-lg:32rem;--container-xl:36rem;--container-2xl:42rem;--container-3xl:48rem;--container-4xl:56rem;--container-5xl:64rem;--container-6xl:72rem;--container-7xl:80rem;--text-xs:.75rem;--text-xs--line-height:calc(1 / .75);--text-sm:.875rem;--text-sm--line-height:calc(1.25 / .875);--text-base:1rem;--text-base--line-height: 1.5 ;--text-lg:1.125rem;--text-lg--line-height:calc(1.75 / 1.125);--text-xl:1.25rem;--text-xl--line-height:calc(1.75 / 1.25);--text-2xl:1.5rem;--text-2xl--line-height:calc(2 / 1.5);--text-3xl:1.875rem;--text-3xl--line-height: 1.2 ;--text-4xl:2.25rem;--text-4xl--line-height:calc(2.5 / 2.25);--text-5xl:3rem;--text-5xl--line-height:1;--text-6xl:3.75rem;--text-6xl--line-height:1;--text-7xl:4.5rem;--text-7xl--line-height:1;--text-8xl:6rem;--text-8xl--line-height:1;--text-9xl:8rem;--text-9xl--line-height:1;--font-weight-thin:100;--font-weight-extralight:200;--font-weight-light:300;--font-weight-normal:400;--font-weight-medium:500;--font-weight-semibold:600;--font-weight-bold:700;--font-weight-extrabold:800;--font-weight-black:900;--tracking-tighter:-.05em;--tracking-tight:-.025em;--tracking-normal:0em;--tracking-wide:.025em;--tracking-wider:.05em;--tracking-widest:.1em;--leading-tight:1.25;--leading-snug:1.375;--leading-normal:1.5;--leading-relaxed:1.625;--leading-loose:2;--radius-xs:.125rem;--radius-sm:.25rem;--radius-md:.375rem;--radius-lg:.5rem;--radius-xl:.75rem;--radius-2xl:1rem;--radius-3xl:1.5rem;--radius-4xl:2rem;--shadow-2xs:0 1px #0000000d;--shadow-xs:0 1px 2px 0 #0000000d;--shadow-sm:0 1px 3px 0 #0000001a, 0 1px 2px -1px #0000001a;--shadow-md:0 4px 6px -1px #0000001a, 0 2px 4px -2px #0000001a;--shadow-lg:0 10px 15px -3px #0000001a, 0 4px 6px -4px #0000001a;--shadow-xl:0 20px 25px -5px #0000001a, 0 8px 10px -6px #0000001a;--shadow-2xl:0 25px 50px -12px #00000040;--inset-shadow-2xs:inset 0 1px #0000000d;--inset-shadow-xs:inset 0 1px 1px #0000000d;--inset-shadow-sm:inset 0 2px 4px #0000000d;--drop-shadow-xs:0 1px 1px #0000000d;--drop-shadow-sm:0 1px 2px #00000026;--drop-shadow-md:0 3px 3px #0000001f;--drop-shadow-lg:0 4px 4px #00000026;--drop-shadow-xl:0 9px 7px #0000001a;--drop-shadow-2xl:0 25px 25px #00000026;--ease-in:cubic-bezier(.4, 0, 1, 1);--ease-out:cubic-bezier(0, 0, .2, 1);--ease-in-out:cubic-bezier(.4, 0, .2, 1);--animate-spin:spin 1s linear infinite;--animate-ping:ping 1s cubic-bezier(0, 0, .2, 1) infinite;--animate-pulse:pulse 2s cubic-bezier(.4, 0, .6, 1) infinite;--animate-bounce:bounce 1s infinite;--blur-xs:4px;--blur-sm:8px;--blur-md:12px;--blur-lg:16px;--blur-xl:24px;--blur-2xl:40px;--blur-3xl:64px;--perspective-dramatic:100px;--perspective-near:300px;--perspective-normal:500px;--perspective-midrange:800px;--perspective-distant:1200px;--aspect-video:16 / 9;--default-transition-duration:.15s;--default-transition-timing-function:cubic-bezier(.4, 0, .2, 1);--default-font-family:var(--font-sans);--default-mono-font-family:var(--font-mono)}}@layer base{*,:after,:before,::backdrop{box-sizing:border-box;border:0 solid;margin:0;padding:0}::file-selector-button{box-sizing:border-box;border:0 solid;margin:0;padding:0}html,:host{-webkit-text-size-adjust:100%;tab-size:4;line-height:1.5;font-family:var(--default-font-family,ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji");font-feature-settings:var(--default-font-feature-settings,normal);font-variation-settings:var(--default-font-variation-settings,normal);-webkit-tap-highlight-color:transparent}hr{height:0;color:inherit;border-top-width:1px}abbr:where([title]){-webkit-text-decoration:underline dotted;text-decoration:underline dotted}h1,h2,h3,h4,h5,h6{font-size:inherit;font-weight:inherit}a{color:inherit;-webkit-text-decoration:inherit;text-decoration:inherit}b,strong{font-weight:bolder}code,kbd,samp,pre{font-family:var(--default-mono-font-family,ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace);font-feature-settings:var(--default-mono-font-feature-settings,normal);font-variation-settings:var(--default-mono-font-variation-settings,normal);font-size:1em}small{font-size:80%}sub,sup{vertical-align:baseline;font-size:75%;line-height:0;position:relative}sub{bottom:-.25em}sup{top:-.5em}table{text-indent:0;border-color:inherit;border-collapse:collapse}:-moz-focusring{outline:auto}progress{vertical-align:baseline}summary{display:list-item}ol,ul,menu{list-style:none}img,svg,video,canvas,audio,iframe,embed,object{vertical-align:middle;display:block}img,video{max-width:100%;height:auto}button,input,select,optgroup,textarea{font:inherit;font-feature-settings:inherit;font-variation-settings:inherit;letter-spacing:inherit;color:inherit;opacity:1;background-color:#0000;border-radius:0}::file-selector-button{font:inherit;font-feature-settings:inherit;font-variation-settings:inherit;letter-spacing:inherit;color:inherit;opacity:1;background-color:#0000;border-radius:0}:where(select:is([multiple],[size])) optgroup{font-weight:bolder}:where(select:is([multiple],[size])) optgroup option{padding-inline-start:20px}::file-selector-button{margin-inline-end:4px}::placeholder{opacity:1}@supports (not ((-webkit-appearance:-apple-pay-button))) or (contain-intrinsic-size:1px){::placeholder{color:currentColor}@supports (color:color-mix(in lab,red,red)){::placeholder{color:color-mix(in oklab,currentcolor 50%,transparent)}}}textarea{resize:vertical}::-webkit-search-decoration{-webkit-appearance:none}::-webkit-date-and-time-value{min-height:1lh;text-align:inherit}::-webkit-datetime-edit{display:inline-flex}::-webkit-datetime-edit-fields-wrapper{padding:0}::-webkit-datetime-edit{padding-block:0}::-webkit-datetime-edit-year-field{padding-block:0}::-webkit-datetime-edit-month-field{padding-block:0}::-webkit-datetime-edit-day-field{padding-block:0}::-webkit-datetime-edit-hour-field{padding-block:0}::-webkit-datetime-edit-minute-field{padding-block:0}::-webkit-datetime-edit-second-field{padding-block:0}::-webkit-datetime-edit-millisecond-field{padding-block:0}::-webkit-datetime-edit-meridiem-field{padding-block:0}::-webkit-calendar-picker-indicator{line-height:1}:-moz-ui-invalid{box-shadow:none}button,input:where([type=button],[type=reset],[type=submit]){appearance:button}::file-selector-button{appearance:button}::-webkit-inner-spin-button{height:auto}::-webkit-outer-spin-button{height:auto}[hidden]:where(:not([hidden=until-found])){display:none!important}}@layer components;@layer utilities{.absolute{position:absolute}.fixed{position:fixed}.relative{position:relative}.static{position:static}.inset-0{inset:calc(var(--spacing) * 0)}.start{inset-inline-start:var(--spacing)}.top-0{top:calc(var(--spacing) * 0)}.right-0{right:calc(var(--spacing) * 0)}.container{width:100%}@media(min-width:40rem){.container{max-width:40rem}}@media(min-width:48rem){.container{max-width:48rem}}@media(min-width:64rem){.container{max-width:64rem}}@media(min-width:80rem){.container{max-width:80rem}}@media(min-width:96rem){.container{max-width:96rem}}.mx-auto{margin-inline:auto}.-mt-\[6\.6rem\]{margin-top:-6.6rem}.-mt-px{margin-top:-1px}.mt-2{margin-top:calc(var(--spacing) * 2)}.mt-4{margin-top:calc(var(--spacing) * 4)}.mt-6{margin-top:calc(var(--spacing) * 6)}.mt-8{margin-top:calc(var(--spacing) * 8)}.mr-2{margin-right:calc(var(--spacing) * 2)}.-mb-px{margin-bottom:-1px}.mb-1{margin-bottom:calc(var(--spacing) * 1)}.mb-2{margin-bottom:calc(var(--spacing) * 2)}.mb-4{margin-bottom:calc(var(--spacing) * 4)}.mb-6{margin-bottom:calc(var(--spacing) * 6)}.-ml-8{margin-left:calc(var(--spacing) * -8)}.-ml-px{margin-left:-1px}.ml-1{margin-left:calc(var(--spacing) * 1)}.ml-2{margin-left:calc(var(--spacing) * 2)}.ml-4{margin-left:calc(var(--spacing) * 4)}.ml-12{margin-left:calc(var(--spacing) * 12)}.contents{display:contents}.flex{display:flex}.grid{display:grid}.hidden{display:none}.inline-block{display:inline-block}.inline-flex{display:inline-flex}.table{display:table}.aspect-\[335\/364\]{aspect-ratio:335/364}.h-1{height:calc(var(--spacing) * 1)}.h-1\.5{height:calc(var(--spacing) * 1.5)}.h-2{height:calc(var(--spacing) * 2)}.h-2\.5{height:calc(var(--spacing) * 2.5)}.h-3{height:calc(var(--spacing) * 3)}.h-3\.5{height:calc(var(--spacing) * 3.5)}.h-5{height:calc(var(--spacing) * 5)}.h-8{height:calc(var(--spacing) * 8)}.h-14{height:calc(var(--spacing) * 14)}.h-14\.5{height:calc(var(--spacing) * 14.5)}.h-16{height:calc(var(--spacing) * 16)}.min-h-screen{min-height:100vh}.w-1{width:calc(var(--spacing) * 1)}.w-1\.5{width:calc(var(--spacing) * 1.5)}.w-2{width:calc(var(--spacing) * 2)}.w-2\.5{width:calc(var(--spacing) * 2.5)}.w-3{width:calc(var(--spacing) * 3)}.w-3\.5{width:calc(var(--spacing) * 3.5)}.w-5{width:calc(var(--spacing) * 5)}.w-8{width:calc(var(--spacing) * 8)}.w-\[438px\]{width:438px}.w-auto{width:auto}.w-full{width:100%}.max-w-6xl{max-width:var(--container-6xl)}.max-w-\[335px\]{max-width:335px}.max-w-none{max-width:none}.max-w-xl{max-width:var(--container-xl)}.flex-1{flex:1}.shrink-0{flex-shrink:0}.translate-y-0{--tw-translate-y:calc(var(--spacing) * 0);translate:var(--tw-translate-x) var(--tw-translate-y)}.transform{transform:var(--tw-rotate-x,) var(--tw-rotate-y,) var(--tw-rotate-z,) var(--tw-skew-x,) var(--tw-skew-y,)}.cursor-default{cursor:default}.cursor-not-allowed{cursor:not-allowed}.grid-cols-1{grid-template-columns:repeat(1,minmax(0,1fr))}.flex-col{flex-direction:column}.flex-col-reverse{flex-direction:column-reverse}.items-center{align-items:center}.justify-between{justify-content:space-between}.justify-center{justify-content:center}.justify-end{justify-content:flex-end}.justify-items-center{justify-items:center}.gap-2{gap:calc(var(--spacing) * 2)}.gap-3{gap:calc(var(--spacing) * 3)}.gap-4{gap:calc(var(--spacing) * 4)}:where(.space-x-1>:not(:last-child)){--tw-space-x-reverse:0;margin-inline-start:calc(calc(var(--spacing) * 1) * var(--tw-space-x-reverse));margin-inline-end:calc(calc(var(--spacing) * 1) * calc(1 - var(--tw-space-x-reverse)))}.overflow-hidden{overflow:hidden}.rounded-full{border-radius:3.40282e38px}.rounded-md{border-radius:var(--radius-md)}.rounded-sm{border-radius:var(--radius-sm)}.rounded-t-lg{border-top-left-radius:var(--radius-lg);border-top-right-radius:var(--radius-lg)}.rounded-l-md{border-top-left-radius:var(--radius-md);border-bottom-left-radius:var(--radius-md)}.rounded-r-md{border-top-right-radius:var(--radius-md);border-bottom-right-radius:var(--radius-md)}.rounded-br-lg{border-bottom-right-radius:var(--radius-lg)}.rounded-bl-lg{border-bottom-left-radius:var(--radius-lg)}.border{border-style:var(--tw-border-style);border-width:1px}.border-t{border-top-style:var(--tw-border-style);border-top-width:1px}.border-r{border-right-style:var(--tw-border-style);border-right-width:1px}.border-\[\#19140035\]{border-color:#19140035}.border-\[\#e3e3e0\]{border-color:#e3e3e0}.border-black{border-color:var(--color-black)}.border-gray-200{border-color:var(--color-gray-200)}.border-gray-300{border-color:var(--color-gray-300)}.border-gray-400{border-color:var(--color-gray-400)}.border-transparent{border-color:#0000}.bg-\[\#1b1b18\]{background-color:#1b1b18}.bg-\[\#FDFDFC\]{background-color:#fdfdfc}.bg-\[\#dbdbd7\]{background-color:#dbdbd7}.bg-\[\#fff2f2\]{background-color:#fff2f2}.bg-gray-100{background-color:var(--color-gray-100)}.bg-gray-200{background-color:var(--color-gray-200)}.bg-white{background-color:var(--color-white)}.p-6{padding:calc(var(--spacing) * 6)}.px-2{padding-inline:calc(var(--spacing) * 2)}.px-4{padding-inline:calc(var(--spacing) * 4)}.px-5{padding-inline:calc(var(--spacing) * 5)}.px-6{padding-inline:calc(var(--spacing) * 6)}.py-1{padding-block:calc(var(--spacing) * 1)}.py-1\.5{padding-block:calc(var(--spacing) * 1.5)}.py-2{padding-block:calc(var(--spacing) * 2)}.py-4{padding-block:calc(var(--spacing) * 4)}.pt-8{padding-top:calc(var(--spacing) * 8)}.pb-6{padding-bottom:calc(var(--spacing) * 6)}.pb-12{padding-bottom:calc(var(--spacing) * 12)}.text-center{text-align:center}.text-lg{font-size:var(--text-lg);line-height:var(--tw-leading,var(--text-lg--line-height))}.text-sm{font-size:var(--text-sm);line-height:var(--tw-leading,var(--text-sm--line-height))}.text-\[13px\]{font-size:13px}.leading-5{--tw-leading:calc(var(--spacing) * 5);line-height:calc(var(--spacing) * 5)}.leading-7{--tw-leading:calc(var(--spacing) * 7);line-height:calc(var(--spacing) * 7)}.leading-\[20px\]{--tw-leading:20px;line-height:20px}.leading-normal{--tw-leading:var(--leading-normal);line-height:var(--leading-normal)}.font-medium{--tw-font-weight:var(--font-weight-medium);font-weight:var(--font-weight-medium)}.font-semibold{--tw-font-weight:var(--font-weight-semibold);font-weight:var(--font-weight-semibold)}.tracking-wider{--tw-tracking:var(--tracking-wider);letter-spacing:var(--tracking-wider)}.text-\[\#1B1B18\],.text-\[\#1b1b18\]{color:#1b1b18}.text-\[\#706f6c\]{color:#706f6c}.text-\[\#F3BEC7\]{color:#f3bec7}.text-\[\#F8B803\]{color:#f8b803}.text-\[\#F53003\],.text-\[\#f53003\]{color:#f53003}.text-gray-200{color:var(--color-gray-200)}.text-gray-300{color:var(--color-gray-300)}.text-gray-400{color:var(--color-gray-400)}.text-gray-500{color:var(--color-gray-500)}.text-gray-600{color:var(--color-gray-600)}.text-gray-700{color:var(--color-gray-700)}.text-gray-800{color:var(--color-gray-800)}.text-gray-900{color:var(--color-gray-900)}.text-white{color:var(--color-white)}.uppercase{text-transform:uppercase}.underline{text-decoration-line:underline}.underline-offset-4{text-underline-offset:4px}.antialiased{-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}.opacity-100{opacity:1}.mix-blend-color{mix-blend-mode:color}.mix-blend-darken{mix-blend-mode:darken}.mix-blend-hard-light{mix-blend-mode:hard-light}.mix-blend-multiply{mix-blend-mode:multiply}.shadow{--tw-shadow:0 1px 3px 0 var(--tw-shadow-color,#0000001a), 0 1px 2px -1px var(--tw-shadow-color,#0000001a);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.shadow-\[0px_0px_1px_0px_rgba\(0\,0\,0\,0\.03\)\,0px_1px_2px_0px_rgba\(0\,0\,0\,0\.06\)\]{--tw-shadow:0px 0px 1px 0px var(--tw-shadow-color,#00000008), 0px 1px 2px 0px var(--tw-shadow-color,#0000000f);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.shadow-\[inset_0px_0px_0px_1px_rgba\(26\,26\,0\,0\.16\)\]{--tw-shadow:inset 0px 0px 0px 1px var(--tw-shadow-color,#1a1a0029);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.shadow-sm{--tw-shadow:0 1px 3px 0 var(--tw-shadow-color,#0000001a), 0 1px 2px -1px var(--tw-shadow-color,#0000001a);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.ring-gray-300{--tw-ring-color:var(--color-gray-300)}.filter{filter:var(--tw-blur,) var(--tw-brightness,) var(--tw-contrast,) var(--tw-grayscale,) var(--tw-hue-rotate,) var(--tw-invert,) var(--tw-saturate,) var(--tw-sepia,) var(--tw-drop-shadow,)}.transition{transition-property:color,background-color,border-color,outline-color,text-decoration-color,fill,stroke,--tw-gradient-from,--tw-gradient-via,--tw-gradient-to,opacity,box-shadow,transform,translate,scale,rotate,filter,-webkit-backdrop-filter,backdrop-filter,display,content-visibility,overlay,pointer-events;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-all{transition-property:all;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.transition-opacity{transition-property:opacity;transition-timing-function:var(--tw-ease,var(--default-transition-timing-function));transition-duration:var(--tw-duration,var(--default-transition-duration))}.delay-200{transition-delay:.2s}.delay-300{transition-delay:.3s}.delay-400{transition-delay:.4s}.duration-150{--tw-duration:.15s;transition-duration:.15s}.duration-750{--tw-duration:.75s;transition-duration:.75s}.ease-in-out{--tw-ease:var(--ease-in-out);transition-timing-function:var(--ease-in-out)}.\[--stroke-color\:\#1B1B18\]{--stroke-color:#1b1b18}.not-has-\[nav\]\:hidden:not(:has(:is(nav))){display:none}.before\:absolute:before{content:var(--tw-content);position:absolute}.before\:top-0:before{content:var(--tw-content);top:calc(var(--spacing) * 0)}.before\:top-1\/2:before{content:var(--tw-content);top:50%}.before\:bottom-0:before{content:var(--tw-content);bottom:calc(var(--spacing) * 0)}.before\:bottom-1\/2:before{content:var(--tw-content);bottom:50%}.before\:left-\[0\.4rem\]:before{content:var(--tw-content);left:.4rem}.before\:border-l:before{content:var(--tw-content);border-left-style:var(--tw-border-style);border-left-width:1px}.before\:border-\[\#e3e3e0\]:before{content:var(--tw-content);border-color:#e3e3e0}@media(hover:hover){.hover\:border-\[\#1915014a\]:hover{border-color:#1915014a}.hover\:border-\[\#19140035\]:hover{border-color:#19140035}.hover\:border-black:hover{border-color:var(--color-black)}.hover\:bg-black:hover{background-color:var(--color-black)}.hover\:bg-gray-100:hover{background-color:var(--color-gray-100)}.hover\:text-gray-400:hover{color:var(--color-gray-400)}.hover\:text-gray-700:hover{color:var(--color-gray-700)}}.focus\:border-blue-300:focus{border-color:var(--color-blue-300)}.focus\:ring:focus{--tw-ring-shadow:var(--tw-ring-inset,) 0 0 0 calc(1px + var(--tw-ring-offset-width)) var(--tw-ring-color,currentcolor);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.focus\:outline-none:focus{--tw-outline-style:none;outline-style:none}.active\:bg-gray-100:active{background-color:var(--color-gray-100)}.active\:text-gray-500:active{color:var(--color-gray-500)}.active\:text-gray-700:active{color:var(--color-gray-700)}.active\:text-gray-800:active{color:var(--color-gray-800)}@media(min-width:40rem){.sm\:flex{display:flex}.sm\:hidden{display:none}.sm\:flex-1{flex:1}.sm\:items-center{align-items:center}.sm\:justify-between{justify-content:space-between}.sm\:justify-start{justify-content:flex-start}.sm\:gap-2{gap:calc(var(--spacing) * 2)}.sm\:px-6{padding-inline:calc(var(--spacing) * 6)}.sm\:pt-0{padding-top:calc(var(--spacing) * 0)}}@media(min-width:64rem){.lg\:mt-10{margin-top:calc(var(--spacing) * 10)}.lg\:mb-0{margin-bottom:calc(var(--spacing) * 0)}.lg\:mb-6{margin-bottom:calc(var(--spacing) * 6)}.lg\:-ml-px{margin-left:-1px}.lg\:ml-0{margin-left:calc(var(--spacing) * 0)}.lg\:block{display:block}.lg\:aspect-auto{aspect-ratio:auto}.lg\:w-\[438px\]{width:438px}.lg\:max-w-4xl{max-width:var(--container-4xl)}.lg\:grow{flex-grow:1}.lg\:flex-row{flex-direction:row}.lg\:justify-center{justify-content:center}.lg\:rounded-t-none{border-top-left-radius:0;border-top-right-radius:0}.lg\:rounded-tl-lg{border-top-left-radius:var(--radius-lg)}.lg\:rounded-r-lg{border-top-right-radius:var(--radius-lg);border-bottom-right-radius:var(--radius-lg)}.lg\:rounded-br-none{border-bottom-right-radius:0}.lg\:p-8{padding:calc(var(--spacing) * 8)}.lg\:p-20{padding:calc(var(--spacing) * 20)}.lg\:px-8{padding-inline:calc(var(--spacing) * 8)}.lg\:pb-10{padding-bottom:calc(var(--spacing) * 10)}}.rtl\:flex-row-reverse:where(:dir(rtl),[dir=rtl],[dir=rtl] *){flex-direction:row-reverse}@media(prefers-color-scheme:dark){.dark\:border-\[\#3E3E3A\]{border-color:#3e3e3a}.dark\:border-\[\#eeeeec\]{border-color:#eeeeec}.dark\:border-gray-600{border-color:var(--color-gray-600)}.dark\:bg-\[\#0a0a0a\]{background-color:#0a0a0a}.dark\:bg-\[\#1D0002\]{background-color:#1d0002}.dark\:bg-\[\#3E3E3A\]{background-color:#3e3e3a}.dark\:bg-\[\#161615\]{background-color:#161615}.dark\:bg-\[\#eeeeec\]{background-color:#eeeeec}.dark\:bg-gray-700{background-color:var(--color-gray-700)}.dark\:bg-gray-800{background-color:var(--color-gray-800)}.dark\:bg-gray-900{background-color:var(--color-gray-900)}.dark\:text-\[\#1C1C1A\]{color:#1c1c1a}.dark\:text-\[\#4B0600\]{color:#4b0600}.dark\:text-\[\#391800\]{color:#391800}.dark\:text-\[\#733000\]{color:#733000}.dark\:text-\[\#A1A09A\]{color:#a1a09a}.dark\:text-\[\#EDEDEC\]{color:#ededec}.dark\:text-\[\#F61500\]{color:#f61500}.dark\:text-\[\#FF4433\]{color:#f43}.dark\:text-black{color:var(--color-black)}.dark\:text-gray-200{color:var(--color-gray-200)}.dark\:text-gray-300{color:var(--color-gray-300)}.dark\:text-gray-400{color:var(--color-gray-400)}.dark\:text-gray-600{color:var(--color-gray-600)}.dark\:mix-blend-hard-light{mix-blend-mode:hard-light}.dark\:mix-blend-normal{mix-blend-mode:normal}.dark\:shadow-\[inset_0px_0px_0px_1px_\#fffaed2d\]{--tw-shadow:inset 0px 0px 0px 1px var(--tw-shadow-color,#fffaed2d);box-shadow:var(--tw-inset-shadow),var(--tw-inset-ring-shadow),var(--tw-ring-offset-shadow),var(--tw-ring-shadow),var(--tw-shadow)}.dark\:\[--stroke-color\:\#FF750F\]{--stroke-color:#ff750f}.dark\:before\:border-\[\#3E3E3A\]:before{content:var(--tw-content);border-color:#3e3e3a}@media(hover:hover){.dark\:hover\:border-\[\#3E3E3A\]:hover{border-color:#3e3e3a}.dark\:hover\:border-\[\#62605b\]:hover{border-color:#62605b}.dark\:hover\:border-white:hover{border-color:var(--color-white)}.dark\:hover\:bg-gray-900:hover{background-color:var(--color-gray-900)}.dark\:hover\:bg-white:hover{background-color:var(--color-white)}.dark\:hover\:text-gray-200:hover{color:var(--color-gray-200)}.dark\:hover\:text-gray-300:hover{color:var(--color-gray-300)}}.dark\:focus\:border-blue-700:focus{border-color:var(--color-blue-700)}.dark\:focus\:border-blue-800:focus{border-color:var(--color-blue-800)}.dark\:active\:bg-gray-700:active{background-color:var(--color-gray-700)}.dark\:active\:text-gray-300:active{color:var(--color-gray-300)}}@starting-style{.starting\:opacity-0{opacity:0}}@media(prefers-reduced-motion:no-preference){@starting-style{.motion-safe\:starting\:-translate-x-\[26px\]{--tw-translate-x: -26px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:-translate-x-\[51px\]{--tw-translate-x: -51px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:-translate-x-\[78px\]{--tw-translate-x: -78px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:-translate-x-\[102px\]{--tw-translate-x: -102px ;translate:var(--tw-translate-x) var(--tw-translate-y)}}@starting-style{.motion-safe\:starting\:translate-y-6{--tw-translate-y:calc(var(--spacing) * 6);translate:var(--tw-translate-x) var(--tw-translate-y)}}}}@property --tw-translate-x{syntax:"*";inherits:false;initial-value:0}@property --tw-translate-y{syntax:"*";inherits:false;initial-value:0}@property --tw-translate-z{syntax:"*";inherits:false;initial-value:0}@property --tw-rotate-x{syntax:"*";inherits:false}@property --tw-rotate-y{syntax:"*";inherits:false}@property --tw-rotate-z{syntax:"*";inherits:false}@property --tw-skew-x{syntax:"*";inherits:false}@property --tw-skew-y{syntax:"*";inherits:false}@property --tw-space-x-reverse{syntax:"*";inherits:false;initial-value:0}@property --tw-border-style{syntax:"*";inherits:false;initial-value:solid}@property --tw-leading{syntax:"*";inherits:false}@property --tw-font-weight{syntax:"*";inherits:false}@property --tw-tracking{syntax:"*";inherits:false}@property --tw-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-shadow-color{syntax:"*";inherits:false}@property --tw-shadow-alpha{syntax:"<percentage>";inherits:false;initial-value:100%}@property --tw-inset-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-inset-shadow-color{syntax:"*";inherits:false}@property --tw-inset-shadow-alpha{syntax:"<percentage>";inherits:false;initial-value:100%}@property --tw-ring-color{syntax:"*";inherits:false}@property --tw-ring-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-inset-ring-color{syntax:"*";inherits:false}@property --tw-inset-ring-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-ring-inset{syntax:"*";inherits:false}@property --tw-ring-offset-width{syntax:"<length>";inherits:false;initial-value:0}@property --tw-ring-offset-color{syntax:"*";inherits:false;initial-value:#fff}@property --tw-ring-offset-shadow{syntax:"*";inherits:false;initial-value:0 0 #0000}@property --tw-blur{syntax:"*";inherits:false}@property --tw-brightness{syntax:"*";inherits:false}@property --tw-contrast{syntax:"*";inherits:false}@property --tw-grayscale{syntax:"*";inherits:false}@property --tw-hue-rotate{syntax:"*";inherits:false}@property --tw-invert{syntax:"*";inherits:false}@property --tw-opacity{syntax:"*";inherits:false}@property --tw-saturate{syntax:"*";inherits:false}@property --tw-sepia{syntax:"*";inherits:false}@property --tw-drop-shadow{syntax:"*";inherits:false}@property --tw-drop-shadow-color{syntax:"*";inherits:false}@property --tw-drop-shadow-alpha{syntax:"<percentage>";inherits:false;initial-value:100%}@property --tw-drop-shadow-size{syntax:"*";inherits:false}@property --tw-duration{syntax:"*";inherits:false}@property --tw-ease{syntax:"*";inherits:false}@property --tw-content{syntax:"*";inherits:false;initial-value:""}@keyframes spin{to{transform:rotate(360deg)}}@keyframes ping{75%,to{opacity:0;transform:scale(2)}}@keyframes pulse{50%{opacity:.5}}@keyframes bounce{0%,to{animation-timing-function:cubic-bezier(.8,0,1,1);transform:translateY(-25%)}50%{animation-timing-function:cubic-bezier(0,0,.2,1);transform:none}}
#             </style>
#         @endif
#     </head>
#     <body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] flex p-6 lg:p-8 items-center lg:justify-center min-h-screen flex-col">
#         <header class="w-full lg:max-w-4xl max-w-[335px] text-sm mb-6 not-has-[nav]:hidden">
#             @if (Route::has('login'))
#                 <nav class="flex items-center justify-end gap-4">
#                     @auth
#                         <a
#                             href="{{ url('/dashboard') }}"
#                             class="inline-block px-5 py-1.5 dark:text-[#EDEDEC] border-[#19140035] hover:border-[#1915014a] border text-[#1b1b18] dark:border-[#3E3E3A] dark:hover:border-[#62605b] rounded-sm text-sm leading-normal"
#                         >
#                             Dashboard
#                         </a>
#                     @else
#                         <a
#                             href="{{ route('login') }}"
#                             class="inline-block px-5 py-1.5 dark:text-[#EDEDEC] text-[#1b1b18] border border-transparent hover:border-[#19140035] dark:hover:border-[#3E3E3A] rounded-sm text-sm leading-normal"
#                         >
#                             Log in
#                         </a>
# 
#                         @if (Route::has('register'))
#                             <a
#                                 href="{{ route('register') }}"
#                                 class="inline-block px-5 py-1.5 dark:text-[#EDEDEC] border-[#19140035] hover:border-[#1915014a] border text-[#1b1b18] dark:border-[#3E3E3A] dark:hover:border-[#62605b] rounded-sm text-sm leading-normal">
#                                 Register
#                             </a>
#                         @endif
#                     @endauth
#                 </nav>
#             @endif
#         </header>
#         <div class="flex items-center justify-center w-full transition-opacity opacity-100 duration-750 lg:grow starting:opacity-0">
#             <main class="flex max-w-[335px] w-full flex-col-reverse lg:max-w-4xl lg:flex-row">
#                 <div class="text-[13px] leading-[20px] flex-1 p-6 pb-6 lg:p-20 lg:pb-10 bg-white dark:bg-[#161615] dark:text-[#EDEDEC] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] rounded-bl-lg rounded-br-lg lg:rounded-tl-lg lg:rounded-br-none">
#                     <h1 class="mb-1 font-medium">Let's get started</h1>
#                     <p class="mb-2 text-[#706f6c] dark:text-[#A1A09A]">With so many options available to you,<br /> we suggest you start with the following:</p>
#                     <ul class="flex flex-col mb-4 lg:mb-6">
#                         <li class="flex items-center gap-4 py-2 relative before:border-l before:border-[#e3e3e0] dark:before:border-[#3E3E3A] before:top-1/2 before:bottom-0 before:left-[0.4rem] before:absolute">
#                             <span class="relative py-1 bg-white dark:bg-[#161615]">
#                                 <span class="flex items-center justify-center rounded-full bg-[#FDFDFC] dark:bg-[#161615] shadow-[0px_0px_1px_0px_rgba(0,0,0,0.03),0px_1px_2px_0px_rgba(0,0,0,0.06)] w-3.5 h-3.5 border dark:border-[#3E3E3A] border-[#e3e3e0]">
#                                     <span class="rounded-full bg-[#dbdbd7] dark:bg-[#3E3E3A] w-1.5 h-1.5"></span>
#                                 </span>
#                             </span>
#                             <span>
#                                 Read the
#                                 <a href="https://laravel.com/docs" target="_blank" class="inline-flex items-center space-x-1 font-medium underline underline-offset-4 text-[#f53003] dark:text-[#FF4433] ml-1">
#                                     <span>Documentation</span>
#                                     <svg
#                                         width="10"
#                                         height="11"
#                                         viewBox="0 0 10 11"
#                                         fill="none"
#                                         xmlns="http://www.w3.org/2000/svg"
#                                         class="w-2.5 h-2.5"
#                                     >
#                                         <path
#                                             d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001"
#                                             stroke="currentColor"
#                                             stroke-linecap="square"
#                                         />
#                                     </svg>
#                                 </a>
#                             </span>
#                         </li>
#                         <li class="flex items-center gap-4 py-2 relative before:border-l before:border-[#e3e3e0] dark:before:border-[#3E3E3A] before:bottom-1/2 before:top-0 before:left-[0.4rem] before:absolute">
#                             <span class="relative py-1 bg-white dark:bg-[#161615]">
#                                 <span class="flex items-center justify-center rounded-full bg-[#FDFDFC] dark:bg-[#161615] shadow-[0px_0px_1px_0px_rgba(0,0,0,0.03),0px_1px_2px_0px_rgba(0,0,0,0.06)] w-3.5 h-3.5 border dark:border-[#3E3E3A] border-[#e3e3e0]">
#                                     <span class="rounded-full bg-[#dbdbd7] dark:bg-[#3E3E3A] w-1.5 h-1.5"></span>
#                                 </span>
#                             </span>
#                             <span>
#                                 Watch video tutorials at
#                                 <a href="https://laracasts.com" target="_blank" class="inline-flex items-center space-x-1 font-medium underline underline-offset-4 text-[#f53003] dark:text-[#FF4433] ml-1">
#                                     <span>Laracasts</span>
#                                     <svg
#                                         width="10"
#                                         height="11"
#                                         viewBox="0 0 10 11"
#                                         fill="none"
#                                         xmlns="http://www.w3.org/2000/svg"
#                                         class="w-2.5 h-2.5"
#                                     >
#                                         <path
#                                             d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001"
#                                             stroke="currentColor"
#                                             stroke-linecap="square"
#                                         />
#                                     </svg>
#                                 </a>
#                             </span>
#                         </li>
#                     </ul>
#                     <ul class="flex gap-3 text-sm leading-normal">
#                         <li>
#                             <a href="https://cloud.laravel.com" target="_blank" class="inline-block dark:bg-[#eeeeec] dark:border-[#eeeeec] dark:text-[#1C1C1A] dark:hover:bg-white dark:hover:border-white hover:bg-black hover:border-black px-5 py-1.5 bg-[#1b1b18] rounded-sm border border-black text-white text-sm leading-normal">
#                                 Deploy now
#                             </a>
#                         </li>
#                     </ul>
# 
#                     <p class="mt-6 lg:mt-10 text-[#706f6c] dark:text-[#A1A09A]">
#                         v{{ app()->version() }}
#                         <a href="https://github.com/laravel/framework/blob/13.x/CHANGELOG.md" target="_blank" class="inline-flex items-center space-x-1 font-medium underline underline-offset-4 text-[#f53003] dark:text-[#FF4433] ml-1">
#                             <span>View changelog</span>
#                             <svg
#                                 width="10"
#                                 height="11"
#                                 viewBox="0 0 10 11"
#                                 fill="none"
#                                 xmlns="http://www.w3.org/2000/svg"
#                                 class="w-2.5 h-2.5"
#                             >
#                                 <path
#                                     d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001"
#                                     stroke="currentColor"
#                                     stroke-linecap="square"
#                                 />
#                             </svg>
#                         </a>
#                     </p>
#                 </div>
#                 <div class="bg-[#fff2f2] dark:bg-[#1D0002] relative lg:-ml-px -mb-px lg:mb-0 rounded-t-lg lg:rounded-t-none lg:rounded-r-lg aspect-[335/364] lg:aspect-auto w-full lg:w-[438px] shrink-0 overflow-hidden">
#                     {{-- Laravel Logo --}}
#                     <svg class="w-full text-[#F53003] dark:text-[#F61500] transition-all translate-y-0 opacity-100 max-w-none duration-750 starting:opacity-0 motion-safe:starting:translate-y-6" viewBox="0 0 438 104" fill="none" xmlns="http://www.w3.org/2000/svg">
#                         <path d="M17.2036 -3H0V102.197H49.5189V86.7187H17.2036V-3Z" fill="currentColor" />
#                         <path d="M110.256 41.6337C108.061 38.1275 104.945 35.3731 100.905 33.3681C96.8667 31.3647 92.8016 30.3618 88.7131 30.3618C83.4247 30.3618 78.5885 31.3389 74.201 33.2923C69.8111 35.2456 66.0474 37.928 62.9059 41.3333C59.7643 44.7401 57.3198 48.6726 55.5754 53.1293C53.8287 57.589 52.9572 62.274 52.9572 67.1813C52.9572 72.1925 53.8287 76.8995 55.5754 81.3069C57.3191 85.7173 59.7636 89.6241 62.9059 93.0293C66.0474 96.4361 69.8119 99.1155 74.201 101.069C78.5885 103.022 83.4247 103.999 88.7131 103.999C92.8016 103.999 96.8667 102.997 100.905 100.994C104.945 98.9911 108.061 96.2359 110.256 92.7282V102.195H126.563V32.1642H110.256V41.6337ZM108.76 75.7472C107.762 78.4531 106.366 80.8078 104.572 82.8112C102.776 84.8161 100.606 86.4183 98.0637 87.6206C95.5202 88.823 92.7004 89.4238 89.6103 89.4238C86.5178 89.4238 83.7252 88.823 81.2324 87.6206C78.7388 86.4183 76.5949 84.8161 74.7998 82.8112C73.004 80.8078 71.6319 78.4531 70.6856 75.7472C69.7356 73.0421 69.2644 70.1868 69.2644 67.1821C69.2644 64.1758 69.7356 61.3205 70.6856 58.6154C71.6319 55.9102 73.004 53.5571 74.7998 51.5522C76.5949 49.5495 78.738 47.9451 81.2324 46.7427C83.7252 45.5404 86.5178 44.9396 89.6103 44.9396C92.7012 44.9396 95.5202 45.5404 98.0637 46.7427C100.606 47.9451 102.776 49.5487 104.572 51.5522C106.367 53.5571 107.762 55.9102 108.76 58.6154C109.756 61.3205 110.256 64.1758 110.256 67.1821C110.256 70.1868 109.756 73.0421 108.76 75.7472Z" fill="currentColor" />
#                         <path d="M242.805 41.6337C240.611 38.1275 237.494 35.3731 233.455 33.3681C229.416 31.3647 225.351 30.3618 221.262 30.3618C215.974 30.3618 211.138 31.3389 206.75 33.2923C202.36 35.2456 198.597 37.928 195.455 41.3333C192.314 44.7401 189.869 48.6726 188.125 53.1293C186.378 57.589 185.507 62.274 185.507 67.1813C185.507 72.1925 186.378 76.8995 188.125 81.3069C189.868 85.7173 192.313 89.6241 195.455 93.0293C198.597 96.4361 202.361 99.1155 206.75 101.069C211.138 103.022 215.974 103.999 221.262 103.999C225.351 103.999 229.416 102.997 233.455 100.994C237.494 98.9911 240.611 96.2359 242.805 92.7282V102.195H259.112V32.1642H242.805V41.6337ZM241.31 75.7472C240.312 78.4531 238.916 80.8078 237.122 82.8112C235.326 84.8161 233.156 86.4183 230.614 87.6206C228.07 88.823 225.251 89.4238 222.16 89.4238C219.068 89.4238 216.275 88.823 213.782 87.6206C211.289 86.4183 209.145 84.8161 207.35 82.8112C205.554 80.8078 204.182 78.4531 203.236 75.7472C202.286 73.0421 201.814 70.1868 201.814 67.1821C201.814 64.1758 202.286 61.3205 203.236 58.6154C204.182 55.9102 205.554 53.5571 207.35 51.5522C209.145 49.5495 211.288 47.9451 213.782 46.7427C216.275 45.5404 219.068 44.9396 222.16 44.9396C225.251 44.9396 228.07 45.5404 230.614 46.7427C233.156 47.9451 235.326 49.5487 237.122 51.5522C238.917 53.5571 240.312 55.9102 241.31 58.6154C242.306 61.3205 242.806 64.1758 242.806 67.1821C242.805 70.1868 242.305 73.0421 241.31 75.7472Z" fill="currentColor" />
#                         <path d="M438 -3H421.694V102.197H438V-3Z" fill="currentColor" />
#                         <path d="M139.43 102.197H155.735V48.2834H183.712V32.1665H139.43V102.197Z" fill="currentColor" />
#                         <path d="M324.49 32.1665L303.995 85.794L283.498 32.1665H266.983L293.748 102.197H314.242L341.006 32.1665H324.49Z" fill="currentColor" />
#                         <path d="M376.571 30.3656C356.603 30.3656 340.797 46.8497 340.797 67.1828C340.797 89.6597 356.094 104 378.661 104C391.29 104 399.354 99.1488 409.206 88.5848L398.189 80.0226C398.183 80.031 389.874 90.9895 377.468 90.9895C363.048 90.9895 356.977 79.3111 356.977 73.269H411.075C413.917 50.1328 398.775 30.3656 376.571 30.3656ZM357.02 61.0967C357.145 59.7487 359.023 43.3761 376.442 43.3761C393.861 43.3761 395.978 59.7464 396.099 61.0967H357.02Z" fill="currentColor" />
#                     </svg>
# 
#                     {{-- 13 --}}
#                     <svg class="w-[438px] max-w-none relative -mt-[6.6rem] -ml-8 lg:ml-0 [--stroke-color:#1B1B18] dark:[--stroke-color:#FF750F]" viewBox="0 0 440 392" fill="none" xmlns="http://www.w3.org/2000/svg">
#                         <g class="mix-blend-darken dark:mix-blend-normal transition-all delay-300 opacity-100 duration-750 starting:opacity-0 text-[#1B1B18] dark:text-black">
#                             <mask id="path-1-mask" maskUnits="userSpaceOnUse" x="-0.328613" y="103" width="338" height="299" fill="black">
#                                 <rect fill="white" x="-0.328613" y="103" width="338" height="299"/>
#                                 <path d="M234.936 400.8C204.136 400.8 178.936 392.4 159.336 375.6C140.136 358.8 130.536 337 130.536 310.2H200.736C200.736 318.2 203.736 324.8 209.736 330C215.736 335.2 223.736 337.8 233.736 337.8C243.336 337.8 251.136 335 257.136 329.4C263.536 323.8 266.736 316.6 266.736 307.8C266.736 299.8 263.936 293.2 258.336 288C252.736 282.8 245.536 280.2 236.736 280.2H199.536V218.4H236.736C243.536 218.4 249.336 216 254.136 211.2C258.936 206.4 261.336 200.4 261.336 193.2C261.336 184.8 258.736 178.2 253.536 173.4C248.336 168.6 241.736 166.2 233.736 166.2C226.536 166.2 220.336 168.4 215.136 172.8C210.336 177.2 207.936 182.8 207.936 189.6H141.336C141.336 164.8 150.136 144.6 167.736 129C185.336 113 207.936 105 235.536 105C263.136 105 285.536 112.2 302.736 126.6C320.336 141 329.136 160 329.136 183.6C329.136 200.8 324.536 214.8 315.336 225.6C306.136 236 294.336 243.2 279.936 247.2C297.136 252 310.736 260.2 320.736 271.8C331.136 283.4 336.336 298 336.336 315.6C336.336 340.4 326.936 360.8 308.136 376.8C289.336 392.8 264.936 400.8 234.936 400.8Z"/>
#                                 <path d="M26.8714 167.6H1.67139V105.2H94.6714V400.2H26.8714V167.6Z"/>
#                             </mask>
#                             <path d="M234.936 400.8C204.136 400.8 178.936 392.4 159.336 375.6C140.136 358.8 130.536 337 130.536 310.2H200.736C200.736 318.2 203.736 324.8 209.736 330C215.736 335.2 223.736 337.8 233.736 337.8C243.336 337.8 251.136 335 257.136 329.4C263.536 323.8 266.736 316.6 266.736 307.8C266.736 299.8 263.936 293.2 258.336 288C252.736 282.8 245.536 280.2 236.736 280.2H199.536V218.4H236.736C243.536 218.4 249.336 216 254.136 211.2C258.936 206.4 261.336 200.4 261.336 193.2C261.336 184.8 258.736 178.2 253.536 173.4C248.336 168.6 241.736 166.2 233.736 166.2C226.536 166.2 220.336 168.4 215.136 172.8C210.336 177.2 207.936 182.8 207.936 189.6H141.336C141.336 164.8 150.136 144.6 167.736 129C185.336 113 207.936 105 235.536 105C263.136 105 285.536 112.2 302.736 126.6C320.336 141 329.136 160 329.136 183.6C329.136 200.8 324.536 214.8 315.336 225.6C306.136 236 294.336 243.2 279.936 247.2C297.136 252 310.736 260.2 320.736 271.8C331.136 283.4 336.336 298 336.336 315.6C336.336 340.4 326.936 360.8 308.136 376.8C289.336 392.8 264.936 400.8 234.936 400.8Z" fill="currentColor"/>
#                             <path d="M26.8714 167.6H1.67139V105.2H94.6714V400.2H26.8714V167.6Z" fill="currentColor"/>
#                             <path d="M234.936 400.8C204.136 400.8 178.936 392.4 159.336 375.6C140.136 358.8 130.536 337 130.536 310.2H200.736C200.736 318.2 203.736 324.8 209.736 330C215.736 335.2 223.736 337.8 233.736 337.8C243.336 337.8 251.136 335 257.136 329.4C263.536 323.8 266.736 316.6 266.736 307.8C266.736 299.8 263.936 293.2 258.336 288C252.736 282.8 245.536 280.2 236.736 280.2H199.536V218.4H236.736C243.536 218.4 249.336 216 254.136 211.2C258.936 206.4 261.336 200.4 261.336 193.2C261.336 184.8 258.736 178.2 253.536 173.4C248.336 168.6 241.736 166.2 233.736 166.2C226.536 166.2 220.336 168.4 215.136 172.8C210.336 177.2 207.936 182.8 207.936 189.6H141.336C141.336 164.8 150.136 144.6 167.736 129C185.336 113 207.936 105 235.536 105C263.136 105 285.536 112.2 302.736 126.6C320.336 141 329.136 160 329.136 183.6C329.136 200.8 324.536 214.8 315.336 225.6C306.136 236 294.336 243.2 279.936 247.2C297.136 252 310.736 260.2 320.736 271.8C331.136 283.4 336.336 298 336.336 315.6C336.336 340.4 326.936 360.8 308.136 376.8C289.336 392.8 264.936 400.8 234.936 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-1-mask)"/>
#                             <path d="M26.8714 167.6H1.67139V105.2H94.6714V400.2H26.8714V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-1-mask)"/>
#                         </g>
# 
#                         <g class="transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[26px] text-[#F3BEC7] dark:text-[#4B0600]">
#                             <mask id="path-2-mask" maskUnits="userSpaceOnUse" x="25.3357" y="103" width="338" height="299" fill="black">
#                                 <rect fill="white" x="25.3357" y="103" width="338" height="299"/>
#                                 <path d="M260.6 400.8C229.8 400.8 204.6 392.4 185 375.6C165.8 358.8 156.2 337 156.2 310.2H226.4C226.4 318.2 229.4 324.8 235.4 330C241.4 335.2 249.4 337.8 259.4 337.8C269 337.8 276.8 335 282.8 329.4C289.2 323.8 292.4 316.6 292.4 307.8C292.4 299.8 289.6 293.2 284 288C278.4 282.8 271.2 280.2 262.4 280.2H225.2V218.4H262.4C269.2 218.4 275 216 279.8 211.2C284.6 206.4 287 200.4 287 193.2C287 184.8 284.4 178.2 279.2 173.4C274 168.6 267.4 166.2 259.4 166.2C252.2 166.2 246 168.4 240.8 172.8C236 177.2 233.6 182.8 233.6 189.6H167C167 164.8 175.8 144.6 193.4 129C211 113 233.6 105 261.2 105C288.8 105 311.2 112.2 328.4 126.6C346 141 354.8 160 354.8 183.6C354.8 200.8 350.2 214.8 341 225.6C331.8 236 320 243.2 305.6 247.2C322.8 252 336.4 260.2 346.4 271.8C356.8 283.4 362 298 362 315.6C362 340.4 352.6 360.8 333.8 376.8C315 392.8 290.6 400.8 260.6 400.8Z"/>
#                                 <path d="M52.5357 167.6H27.3357V105.2H120.336V400.2H52.5357V167.6Z"/>
#                             </mask>
#                             <path d="M260.6 400.8C229.8 400.8 204.6 392.4 185 375.6C165.8 358.8 156.2 337 156.2 310.2H226.4C226.4 318.2 229.4 324.8 235.4 330C241.4 335.2 249.4 337.8 259.4 337.8C269 337.8 276.8 335 282.8 329.4C289.2 323.8 292.4 316.6 292.4 307.8C292.4 299.8 289.6 293.2 284 288C278.4 282.8 271.2 280.2 262.4 280.2H225.2V218.4H262.4C269.2 218.4 275 216 279.8 211.2C284.6 206.4 287 200.4 287 193.2C287 184.8 284.4 178.2 279.2 173.4C274 168.6 267.4 166.2 259.4 166.2C252.2 166.2 246 168.4 240.8 172.8C236 177.2 233.6 182.8 233.6 189.6H167C167 164.8 175.8 144.6 193.4 129C211 113 233.6 105 261.2 105C288.8 105 311.2 112.2 328.4 126.6C346 141 354.8 160 354.8 183.6C354.8 200.8 350.2 214.8 341 225.6C331.8 236 320 243.2 305.6 247.2C322.8 252 336.4 260.2 346.4 271.8C356.8 283.4 362 298 362 315.6C362 340.4 352.6 360.8 333.8 376.8C315 392.8 290.6 400.8 260.6 400.8Z" fill="currentColor"/>
#                             <path d="M52.5357 167.6H27.3357V105.2H120.336V400.2H52.5357V167.6Z" fill="currentColor"/>
#                             <path d="M260.6 400.8C229.8 400.8 204.6 392.4 185 375.6C165.8 358.8 156.2 337 156.2 310.2H226.4C226.4 318.2 229.4 324.8 235.4 330C241.4 335.2 249.4 337.8 259.4 337.8C269 337.8 276.8 335 282.8 329.4C289.2 323.8 292.4 316.6 292.4 307.8C292.4 299.8 289.6 293.2 284 288C278.4 282.8 271.2 280.2 262.4 280.2H225.2V218.4H262.4C269.2 218.4 275 216 279.8 211.2C284.6 206.4 287 200.4 287 193.2C287 184.8 284.4 178.2 279.2 173.4C274 168.6 267.4 166.2 259.4 166.2C252.2 166.2 246 168.4 240.8 172.8C236 177.2 233.6 182.8 233.6 189.6H167C167 164.8 175.8 144.6 193.4 129C211 113 233.6 105 261.2 105C288.8 105 311.2 112.2 328.4 126.6C346 141 354.8 160 354.8 183.6C354.8 200.8 350.2 214.8 341 225.6C331.8 236 320 243.2 305.6 247.2C322.8 252 336.4 260.2 346.4 271.8C356.8 283.4 362 298 362 315.6C362 340.4 352.6 360.8 333.8 376.8C315 392.8 290.6 400.8 260.6 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-2-mask)"/>
#                             <path d="M52.5357 167.6H27.3357V105.2H120.336V400.2H52.5357V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-2-mask)"/>
#                         </g>
#                         
#                         <g class="mix-blend-color dark:mix-blend-hard-light transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[51px] text-[#F8B803] dark:text-[#391800]">
#                             <mask id="path-3-mask" maskUnits="userSpaceOnUse" x="51" y="103" width="338" height="299" fill="black">
#                                 <rect fill="white" x="51" y="103" width="338" height="299"/>
#                                 <path d="M286.264 400.8C255.464 400.8 230.264 392.4 210.664 375.6C191.464 358.8 181.864 337 181.864 310.2H252.064C252.064 318.2 255.064 324.8 261.064 330C267.064 335.2 275.064 337.8 285.064 337.8C294.664 337.8 302.464 335 308.464 329.4C314.864 323.8 318.064 316.6 318.064 307.8C318.064 299.8 315.264 293.2 309.664 288C304.064 282.8 296.864 280.2 288.064 280.2H250.864V218.4H288.064C294.864 218.4 300.664 216 305.464 211.2C310.264 206.4 312.664 200.4 312.664 193.2C312.664 184.8 310.064 178.2 304.864 173.4C299.664 168.6 293.064 166.2 285.064 166.2C277.864 166.2 271.664 168.4 266.464 172.8C261.664 177.2 259.264 182.8 259.264 189.6H192.664C192.664 164.8 201.464 144.6 219.064 129C236.664 113 259.264 105 286.864 105C314.464 105 336.864 112.2 354.064 126.6C371.664 141 380.464 160 380.464 183.6C380.464 200.8 375.864 214.8 366.664 225.6C357.464 236 345.664 243.2 331.264 247.2C348.464 252 362.064 260.2 372.064 271.8C382.464 283.4 387.664 298 387.664 315.6C387.664 340.4 378.264 360.8 359.464 376.8C340.664 392.8 316.264 400.8 286.264 400.8Z"/>
#                                 <path d="M78.2 167.6H53V105.2H146V400.2H78.2V167.6Z"/>
#                             </mask>
#                             <path d="M286.264 400.8C255.464 400.8 230.264 392.4 210.664 375.6C191.464 358.8 181.864 337 181.864 310.2H252.064C252.064 318.2 255.064 324.8 261.064 330C267.064 335.2 275.064 337.8 285.064 337.8C294.664 337.8 302.464 335 308.464 329.4C314.864 323.8 318.064 316.6 318.064 307.8C318.064 299.8 315.264 293.2 309.664 288C304.064 282.8 296.864 280.2 288.064 280.2H250.864V218.4H288.064C294.864 218.4 300.664 216 305.464 211.2C310.264 206.4 312.664 200.4 312.664 193.2C312.664 184.8 310.064 178.2 304.864 173.4C299.664 168.6 293.064 166.2 285.064 166.2C277.864 166.2 271.664 168.4 266.464 172.8C261.664 177.2 259.264 182.8 259.264 189.6H192.664C192.664 164.8 201.464 144.6 219.064 129C236.664 113 259.264 105 286.864 105C314.464 105 336.864 112.2 354.064 126.6C371.664 141 380.464 160 380.464 183.6C380.464 200.8 375.864 214.8 366.664 225.6C357.464 236 345.664 243.2 331.264 247.2C348.464 252 362.064 260.2 372.064 271.8C382.464 283.4 387.664 298 387.664 315.6C387.664 340.4 378.264 360.8 359.464 376.8C340.664 392.8 316.264 400.8 286.264 400.8Z" fill="currentColor"/>
#                             <path d="M78.2 167.6H53V105.2H146V400.2H78.2V167.6Z" fill="currentColor"/>
#                             <path d="M286.264 400.8C255.464 400.8 230.264 392.4 210.664 375.6C191.464 358.8 181.864 337 181.864 310.2H252.064C252.064 318.2 255.064 324.8 261.064 330C267.064 335.2 275.064 337.8 285.064 337.8C294.664 337.8 302.464 335 308.464 329.4C314.864 323.8 318.064 316.6 318.064 307.8C318.064 299.8 315.264 293.2 309.664 288C304.064 282.8 296.864 280.2 288.064 280.2H250.864V218.4H288.064C294.864 218.4 300.664 216 305.464 211.2C310.264 206.4 312.664 200.4 312.664 193.2C312.664 184.8 310.064 178.2 304.864 173.4C299.664 168.6 293.064 166.2 285.064 166.2C277.864 166.2 271.664 168.4 266.464 172.8C261.664 177.2 259.264 182.8 259.264 189.6H192.664C192.664 164.8 201.464 144.6 219.064 129C236.664 113 259.264 105 286.864 105C314.464 105 336.864 112.2 354.064 126.6C371.664 141 380.464 160 380.464 183.6C380.464 200.8 375.864 214.8 366.664 225.6C357.464 236 345.664 243.2 331.264 247.2C348.464 252 362.064 260.2 372.064 271.8C382.464 283.4 387.664 298 387.664 315.6C387.664 340.4 378.264 360.8 359.464 376.8C340.664 392.8 316.264 400.8 286.264 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-3-mask)"/>
#                             <path d="M78.2 167.6H53V105.2H146V400.2H78.2V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-3-mask)"/>
#                         </g>
#                         
#                         <g class="mix-blend-multiply dark:mix-blend-normal transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[78px] text-[#F3BEC7] dark:text-[#733000]">
#                             <mask id="path-4-mask" maskUnits="userSpaceOnUse" x="76.6643" y="103" width="338" height="299" fill="black">
#                                 <rect fill="white" x="76.6643" y="103" width="338" height="299"/>
#                                 <path d="M311.929 400.8C281.129 400.8 255.929 392.4 236.329 375.6C217.129 358.8 207.529 337 207.529 310.2H277.729C277.729 318.2 280.729 324.8 286.729 330C292.729 335.2 300.729 337.8 310.729 337.8C320.329 337.8 328.129 335 334.129 329.4C340.529 323.8 343.729 316.6 343.729 307.8C343.729 299.8 340.929 293.2 335.329 288C329.729 282.8 322.529 280.2 313.729 280.2H276.529V218.4H313.729C320.529 218.4 326.329 216 331.129 211.2C335.929 206.4 338.329 200.4 338.329 193.2C338.329 184.8 335.729 178.2 330.529 173.4C325.329 168.6 318.729 166.2 310.729 166.2C303.529 166.2 297.329 168.4 292.129 172.8C287.329 177.2 284.929 182.8 284.929 189.6H218.329C218.329 164.8 227.129 144.6 244.729 129C262.329 113 284.929 105 312.529 105C340.129 105 362.529 112.2 379.729 126.6C397.329 141 406.129 160 406.129 183.6C406.129 200.8 401.529 214.8 392.329 225.6C383.129 236 371.329 243.2 356.929 247.2C374.129 252 387.729 260.2 397.729 271.8C408.129 283.4 413.329 298 413.329 315.6C413.329 340.4 403.929 360.8 385.129 376.8C366.329 392.8 341.929 400.8 311.929 400.8Z"/>
#                                 <path d="M103.864 167.6H78.6643V105.2H171.664V400.2H103.864V167.6Z"/>
#                             </mask>
#                             <path d="M311.929 400.8C281.129 400.8 255.929 392.4 236.329 375.6C217.129 358.8 207.529 337 207.529 310.2H277.729C277.729 318.2 280.729 324.8 286.729 330C292.729 335.2 300.729 337.8 310.729 337.8C320.329 337.8 328.129 335 334.129 329.4C340.529 323.8 343.729 316.6 343.729 307.8C343.729 299.8 340.929 293.2 335.329 288C329.729 282.8 322.529 280.2 313.729 280.2H276.529V218.4H313.729C320.529 218.4 326.329 216 331.129 211.2C335.929 206.4 338.329 200.4 338.329 193.2C338.329 184.8 335.729 178.2 330.529 173.4C325.329 168.6 318.729 166.2 310.729 166.2C303.529 166.2 297.329 168.4 292.129 172.8C287.329 177.2 284.929 182.8 284.929 189.6H218.329C218.329 164.8 227.129 144.6 244.729 129C262.329 113 284.929 105 312.529 105C340.129 105 362.529 112.2 379.729 126.6C397.329 141 406.129 160 406.129 183.6C406.129 200.8 401.529 214.8 392.329 225.6C383.129 236 371.329 243.2 356.929 247.2C374.129 252 387.729 260.2 397.729 271.8C408.129 283.4 413.329 298 413.329 315.6C413.329 340.4 403.929 360.8 385.129 376.8C366.329 392.8 341.929 400.8 311.929 400.8Z" fill="currentColor"/>
#                             <path d="M103.864 167.6H78.6643V105.2H171.664V400.2H103.864V167.6Z" fill="currentColor"/>
#                             <path d="M311.929 400.8C281.129 400.8 255.929 392.4 236.329 375.6C217.129 358.8 207.529 337 207.529 310.2H277.729C277.729 318.2 280.729 324.8 286.729 330C292.729 335.2 300.729 337.8 310.729 337.8C320.329 337.8 328.129 335 334.129 329.4C340.529 323.8 343.729 316.6 343.729 307.8C343.729 299.8 340.929 293.2 335.329 288C329.729 282.8 322.529 280.2 313.729 280.2H276.529V218.4H313.729C320.529 218.4 326.329 216 331.129 211.2C335.929 206.4 338.329 200.4 338.329 193.2C338.329 184.8 335.729 178.2 330.529 173.4C325.329 168.6 318.729 166.2 310.729 166.2C303.529 166.2 297.329 168.4 292.129 172.8C287.329 177.2 284.929 182.8 284.929 189.6H218.329C218.329 164.8 227.129 144.6 244.729 129C262.329 113 284.929 105 312.529 105C340.129 105 362.529 112.2 379.729 126.6C397.329 141 406.129 160 406.129 183.6C406.129 200.8 401.529 214.8 392.329 225.6C383.129 236 371.329 243.2 356.929 247.2C374.129 252 387.729 260.2 397.729 271.8C408.129 283.4 413.329 298 413.329 315.6C413.329 340.4 403.929 360.8 385.129 376.8C366.329 392.8 341.929 400.8 311.929 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-4-mask)"/>
#                             <path d="M103.864 167.6H78.6643V105.2H171.664V400.2H103.864V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-4-mask)"/>
#                         </g>
#                         
#                         <g class="mix-blend-hard-light transition-all delay-400 opacity-100 duration-750 starting:opacity-0 motion-safe:starting:-translate-x-[102px] text-[#F3BEC7] dark:text-[#4B0600]">
#                             <mask id="path-5-mask" maskUnits="userSpaceOnUse" x="102.329" y="103" width="338" height="299" fill="black">
#                                 <rect fill="white" x="102.329" y="103" width="338" height="299"/>
#                                 <path d="M337.593 400.8C306.793 400.8 281.593 392.4 261.993 375.6C242.793 358.8 233.193 337 233.193 310.2H303.393C303.393 318.2 306.393 324.8 312.393 330C318.393 335.2 326.393 337.8 336.393 337.8C345.993 337.8 353.793 335 359.793 329.4C366.193 323.8 369.393 316.6 369.393 307.8C369.393 299.8 366.593 293.2 360.993 288C355.393 282.8 348.193 280.2 339.393 280.2H302.193V218.4H339.393C346.193 218.4 351.993 216 356.793 211.2C361.593 206.4 363.993 200.4 363.993 193.2C363.993 184.8 361.393 178.2 356.193 173.4C350.993 168.6 344.393 166.2 336.393 166.2C329.193 166.2 322.993 168.4 317.793 172.8C312.993 177.2 310.593 182.8 310.593 189.6H243.993C243.993 164.8 252.793 144.6 270.393 129C287.993 113 310.593 105 338.193 105C365.793 105 388.193 112.2 405.393 126.6C422.993 141 431.793 160 431.793 183.6C431.793 200.8 427.193 214.8 417.993 225.6C408.793 236 396.993 243.2 382.593 247.2C399.793 252 413.393 260.2 423.393 271.8C433.793 283.4 438.993 298 438.993 315.6C438.993 340.4 429.593 360.8 410.793 376.8C391.993 392.8 367.593 400.8 337.593 400.8Z"/>
#                                 <path d="M129.529 167.6H104.329V105.2H197.329V400.2H129.529V167.6Z"/>
#                             </mask>
#                             <path d="M337.593 400.8C306.793 400.8 281.593 392.4 261.993 375.6C242.793 358.8 233.193 337 233.193 310.2H303.393C303.393 318.2 306.393 324.8 312.393 330C318.393 335.2 326.393 337.8 336.393 337.8C345.993 337.8 353.793 335 359.793 329.4C366.193 323.8 369.393 316.6 369.393 307.8C369.393 299.8 366.593 293.2 360.993 288C355.393 282.8 348.193 280.2 339.393 280.2H302.193V218.4H339.393C346.193 218.4 351.993 216 356.793 211.2C361.593 206.4 363.993 200.4 363.993 193.2C363.993 184.8 361.393 178.2 356.193 173.4C350.993 168.6 344.393 166.2 336.393 166.2C329.193 166.2 322.993 168.4 317.793 172.8C312.993 177.2 310.593 182.8 310.593 189.6H243.993C243.993 164.8 252.793 144.6 270.393 129C287.993 113 310.593 105 338.193 105C365.793 105 388.193 112.2 405.393 126.6C422.993 141 431.793 160 431.793 183.6C431.793 200.8 427.193 214.8 417.993 225.6C408.793 236 396.993 243.2 382.593 247.2C399.793 252 413.393 260.2 423.393 271.8C433.793 283.4 438.993 298 438.993 315.6C438.993 340.4 429.593 360.8 410.793 376.8C391.993 392.8 367.593 400.8 337.593 400.8Z" fill="currentColor"/>
#                             <path d="M129.529 167.6H104.329V105.2H197.329V400.2H129.529V167.6Z" fill="currentColor"/>
#                             <path d="M337.593 400.8C306.793 400.8 281.593 392.4 261.993 375.6C242.793 358.8 233.193 337 233.193 310.2H303.393C303.393 318.2 306.393 324.8 312.393 330C318.393 335.2 326.393 337.8 336.393 337.8C345.993 337.8 353.793 335 359.793 329.4C366.193 323.8 369.393 316.6 369.393 307.8C369.393 299.8 366.593 293.2 360.993 288C355.393 282.8 348.193 280.2 339.393 280.2H302.193V218.4H339.393C346.193 218.4 351.993 216 356.793 211.2C361.593 206.4 363.993 200.4 363.993 193.2C363.993 184.8 361.393 178.2 356.193 173.4C350.993 168.6 344.393 166.2 336.393 166.2C329.193 166.2 322.993 168.4 317.793 172.8C312.993 177.2 310.593 182.8 310.593 189.6H243.993C243.993 164.8 252.793 144.6 270.393 129C287.993 113 310.593 105 338.193 105C365.793 105 388.193 112.2 405.393 126.6C422.993 141 431.793 160 431.793 183.6C431.793 200.8 427.193 214.8 417.993 225.6C408.793 236 396.993 243.2 382.593 247.2C399.793 252 413.393 260.2 423.393 271.8C433.793 283.4 438.993 298 438.993 315.6C438.993 340.4 429.593 360.8 410.793 376.8C391.993 392.8 367.593 400.8 337.593 400.8Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-5-mask)"/>
#                             <path d="M129.529 167.6H104.329V105.2H197.329V400.2H129.529V167.6Z" stroke="var(--stroke-color)" stroke-width="2.4" mask="url(#path-5-mask)"/>
#                         </g>
#                     </svg>
#                     <div class="absolute inset-0 rounded-t-lg lg:rounded-t-none lg:rounded-r-lg shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"></div>
#                 </div>
#             </main>
#         </div>
# 
#         @if (Route::has('login'))
#             <div class="h-14.5 hidden lg:block"></div>
#         @endif
#     </body>
# </html>
# 

# ======================================================================
# FILE: routes/console.php
# ======================================================================
# <?php
# 
# use Illuminate\Foundation\Inspiring;
# use Illuminate\Support\Facades\Artisan;
# use Illuminate\Support\Facades\Schedule;
# 
# Artisan::command('inspire', function () {
#     $this->comment(Inspiring::quote());
# })->purpose('Display an inspiring quote');
# 
# Schedule::command('tickets:escalate-critical')
#     ->everyThirtyMinutes()
#     ->withoutOverlapping()
#     ->onOneServer();
# 

# ======================================================================
# FILE: routes/web.php
# ======================================================================
# <?php
# 
# use App\Http\Controllers\Admin\UnitKerjaController;
# use App\Http\Controllers\Admin\UserManagementController;
# use App\Http\Controllers\AsetController;
# use App\Http\Controllers\Auth\LoginController;
# use App\Http\Controllers\Auth\PasswordController;
# use App\Http\Controllers\DashboardController;
# use App\Http\Controllers\InspeksiController;
# use App\Http\Controllers\QrController;
# use App\Http\Controllers\ReportController;
# use App\Http\Controllers\TicketController;
# use Illuminate\Support\Facades\Route;
# 
# Route::get('/scan/{token}', [AsetController::class, 'byQr'])->name('aset.qr.public');
# Route::get('/qr/{token}.svg', [QrController::class, 'svg'])->name('aset.qr.svg');
# 
# Route::middleware('guest')->group(function () {
#     Route::get('/login', [LoginController::class, 'show'])->name('login');
#     Route::post('/login', [LoginController::class, 'store'])->name('login.store');
# });
# 
# Route::middleware('auth')->group(function () {
#     Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
#     Route::get('/profil/password', [PasswordController::class, 'edit'])->name('password.edit');
#     Route::patch('/profil/password', [PasswordController::class, 'update'])->name('password.update');
#     Route::get('/', DashboardController::class)->name('dashboard');
# 
#     Route::get('/aset', [AsetController::class, 'index'])->name('aset.index');
#     Route::get('/aset/baru', [AsetController::class, 'create'])->middleware('role:admin,manajemen')->name('aset.create');
#     Route::post('/aset', [AsetController::class, 'store'])->middleware('role:admin,manajemen')->name('aset.store');
#     Route::get('/aset/template-import', [AsetController::class, 'templateImport'])->middleware('role:admin,manajemen')->name('aset.template-import');
#     Route::get('/aset/cetak-qr', [AsetController::class, 'cetakQr'])->middleware('role:admin,manajemen')->name('aset.cetak-qr');
#     Route::post('/aset/import', [AsetController::class, 'importExcel'])->middleware('role:admin,manajemen')->name('aset.import');
#     Route::get('/aset/{aset}/edit', [AsetController::class, 'edit'])->middleware('role:admin,manajemen')->name('aset.edit');
#     Route::patch('/aset/{aset}', [AsetController::class, 'update'])->middleware('role:admin,manajemen')->name('aset.update');
#     Route::get('/aset/{aset}', [AsetController::class, 'show'])->name('aset.show');
#     Route::get('/api/aset/autocomplete', [AsetController::class, 'autocomplete'])->name('aset.autocomplete');
#     Route::get('/api/tiket/cek-aktif', [TicketController::class, 'checkActive'])->name('tickets.check-active');
#     Route::post('/api/unggah-foto', [TicketController::class, 'uploadWatermarked'])->name('tickets.upload-photo');
# 
#     Route::get('/tiket', [TicketController::class, 'index'])->name('tickets.index');
#     Route::get('/tiket/baru', [TicketController::class, 'create'])->middleware('role:tka')->name('tickets.create');
#     Route::post('/tiket', [TicketController::class, 'store'])->middleware('role:tka')->name('tickets.store');
#     Route::get('/tiket/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
#     Route::patch('/tiket/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
#     Route::post('/tiket/{ticket}/handover', [TicketController::class, 'handover'])->name('tickets.handover');
#     Route::post('/tiket/{ticket}/handover/terima', [TicketController::class, 'acceptHandover'])->name('tickets.handover.accept');
# 
#     Route::get('/inspeksi', [InspeksiController::class, 'index'])->name('inspeksi.index');
#     Route::get('/inspeksi/baru', [InspeksiController::class, 'create'])->middleware('role:tka')->name('inspeksi.create');
#     Route::post('/inspeksi', [InspeksiController::class, 'store'])->middleware('role:tka')->name('inspeksi.store');
#     Route::get('/inspeksi/{inspeksi}', [InspeksiController::class, 'show'])->name('inspeksi.show');
# 
#     Route::get('/pindai', function () {
#         return view('scan.index');
#     })->name('scan.index');
# 
#     Route::middleware('role:admin,manajemen')->group(function () {
#         Route::get('/laporan/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
#         Route::get('/laporan/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
#         Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
#     });
# 
#     Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
#         Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
#         Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
#         Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
#         Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
#         Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
#         Route::patch('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
#         Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
# 
#         Route::get('/unit-kerja', [UnitKerjaController::class, 'index'])->name('unit-kerja.index');
#         Route::post('/unit-kerja', [UnitKerjaController::class, 'store'])->name('unit-kerja.store');
#         Route::get('/unit-kerja/{unit}/edit', [UnitKerjaController::class, 'edit'])->name('unit-kerja.edit');
#         Route::patch('/unit-kerja/{unit}', [UnitKerjaController::class, 'update'])->name('unit-kerja.update');
#     });
# });
# 

# ======================================================================
# FILE: tests/Feature/ExampleTest.php
# ======================================================================
# <?php
# 
# namespace Tests\Feature;
# 
# use Tests\TestCase;
# 
# class ExampleTest extends TestCase
# {
#     public function test_guests_are_redirected_to_login(): void
#     {
#         $this->get('/')->assertRedirect('/login');
#     }
# 
#     public function test_login_screen_renders(): void
#     {
#         $this->get('/login')->assertOk()->assertSee('NIPP');
#     }
# }
# 

# ======================================================================
# FILE: tests/Feature/ManagementFeaturesTest.php
# ======================================================================
# <?php
# 
# namespace Tests\Feature;
# 
# use App\Mail\TicketNotification;
# use App\Models\AsetSarpras;
# use App\Models\EmailNotification;
# use App\Models\KategoriSarpras;
# use App\Models\Ticket;
# use App\Models\UnitKerja;
# use App\Models\User;
# use App\Services\TicketService;
# use Illuminate\Foundation\Testing\RefreshDatabase;
# use Illuminate\Support\Facades\Hash;
# use Illuminate\Support\Facades\Mail;
# use Illuminate\Support\Facades\Queue;
# use Tests\TestCase;
# 
# class ManagementFeaturesTest extends TestCase
# {
#     use RefreshDatabase;
# 
#     private function unit(string $kode = 'PUSAT', string $tipe = 'pusat'): UnitKerja
#     {
#         return UnitKerja::query()->create([
#             'kode_unit' => $kode,
#             'nama_unit' => 'Unit '.$kode,
#             'wilayah_daop' => 'Daop 1 Jakarta',
#             'tipe_unit' => $tipe,
#         ]);
#     }
# 
#     private function user(string $nipp, string $role, UnitKerja $unit, string $password = 'rahasia123'): User
#     {
#         return User::query()->create([
#             'nipp' => $nipp,
#             'nama_lengkap' => 'Petugas '.$nipp,
#             'email' => $nipp.'@kai.test',
#             'no_hp' => '0812000000',
#             'password' => Hash::make($password),
#             'role' => $role,
#             'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
#             'unit_kerja_id' => $unit->id,
#             'is_active' => true,
#         ]);
#     }
# 
#     private function asset(UnitKerja $unit, string $kode = 'CC206-13-01'): AsetSarpras
#     {
#         $kategori = KategoriSarpras::query()->firstOrCreate(
#             ['kode_kategori' => 'LOK'],
#             ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif diesel.']
#         );
# 
#         return AsetSarpras::query()->create([
#             'kode_sarpras' => $kode,
#             'nama_aset' => 'Lokomotif '.$kode,
#             'kategori_id' => $kategori->id,
#             'unit_induk_id' => $unit->id,
#             'kode_rangkaian' => 'CC206-13',
#             'status_kondisi' => 'bagus',
#             'qr_token' => (string) \Illuminate\Support\Str::uuid(),
#         ]);
#     }
# 
#     public function test_manajemen_sees_executive_dashboard_with_analytics(): void
#     {
#         $pusat = $this->unit();
#         $manajemen = $this->user('30001', 'manajemen', $pusat);
#         $tka = $this->user('20001', 'tka', $pusat);
#         $asset = $this->asset($pusat);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Rem blong',
#             'deskripsi_temuan' => 'Rem tidak pakem.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'critical',
#             'dampak_operasi' => 'tidak_laik_operasi',
#         ])->assertRedirect();
# 
#         $this->actingAs($manajemen)->get('/')
#             ->assertOk()
#             ->assertSee('Dashboard Eksekutif')
#             ->assertSee('Kesiapan Operasi')
#             ->assertSee('MTTR')
#             ->assertSee('Top 10 aset paling sering bermasalah');
#     }
# 
#     public function test_admin_exports_excel_multisheet(): void
#     {
#         $pusat = $this->unit();
#         $admin = $this->user('10001', 'admin', $pusat);
#         $tka = $this->user('20001', 'tka', $pusat);
#         $asset = $this->asset($pusat);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Temuan untuk ekspor',
#             'deskripsi_temuan' => 'Deskripsi.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'medium',
#             'dampak_operasi' => 'normal',
#         ]);
# 
#         $response = $this->actingAs($admin)->get('/laporan/excel');
# 
#         $response->assertOk();
#         $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
#         $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
# 
#         $file = $response->baseResponse->getFile()->getPathname();
#         $this->assertGreaterThan(1000, filesize($file));
#         $this->assertSame('PK', substr(file_get_contents($file), 0, 2));
#     }
# 
#     public function test_admin_exports_pdf_report(): void
#     {
#         $pusat = $this->unit();
#         $admin = $this->user('10001', 'admin', $pusat);
#         $manajemen = $this->user('30001', 'manajemen', $pusat);
#         $tka = $this->user('20001', 'tka', $pusat);
#         $asset = $this->asset($pusat);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Temuan critical',
#             'deskripsi_temuan' => 'Deskripsi.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'critical',
#             'dampak_operasi' => 'tidak_laik_operasi',
#         ]);
# 
#         $response = $this->actingAs($admin)->get('/laporan/pdf');
# 
#         $response->assertOk();
#         $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
# 
#         $content = $response->getContent();
#         $this->assertStringStartsWith('%PDF-', $content);
#         $this->assertGreaterThan(5000, strlen($content));
#         $this->assertNotNull($manajemen->nipp);
#     }
# 
#     public function test_tka_cannot_export_reports(): void
#     {
#         $pusat = $this->unit();
#         $tka = $this->user('20001', 'tka', $pusat);
# 
#         $this->actingAs($tka)->get('/laporan/excel')->assertForbidden();
#         $this->actingAs($tka)->get('/laporan/pdf')->assertForbidden();
#     }
# 
#     public function test_critical_ticket_queues_emails_to_manajemen_and_admin(): void
#     {
#         Queue::fake();
# 
#         $pusat = $this->unit();
#         $admin = $this->user('10001', 'admin', $pusat);
#         $manajemen = $this->user('30001', 'manajemen', $pusat);
#         $tka = $this->user('20001', 'tka', $pusat);
#         $asset = $this->asset($pusat);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Kebakaran kompresor',
#             'deskripsi_temuan' => 'Asap keluar dari kompresor.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'critical',
#             'dampak_operasi' => 'tidak_laik_operasi',
#         ])->assertRedirect();
# 
#         Queue::assertPushed(\App\Jobs\SendTicketNotification::class);
#         Queue::assertPushed(\App\Jobs\SendTicketNotification::class, 3);
# 
#         $this->assertDatabaseHas('email_notifications', ['user_id' => $manajemen->id, 'tipe' => 'critical_baru']);
#         $this->assertDatabaseHas('email_notifications', ['user_id' => $admin->id, 'tipe' => 'critical_baru']);
#         $this->assertDatabaseHas('email_notifications', ['user_id' => $tka->id, 'tipe' => 'assigned']);
#     }
# 
#     public function test_notification_job_sends_mailable_via_log_mailer(): void
#     {
#         $pusat = $this->unit();
#         $tka = $this->user('20001', 'tka', $pusat);
#         $asset = $this->asset($pusat);
# 
#         $notification = EmailNotification::query()->create([
#             'ticket_id' => null,
#             'user_id' => $tka->id,
#             'to_email' => $tka->email,
#             'tipe' => 'assigned',
#             'subject' => 'Uji email',
#             'body' => 'Isi uji',
#             'status' => 'pending',
#         ]);
# 
#         $ticket = Ticket::query()->create([
#             'nomor_tiket' => 'TKT-20261120-9001',
#             'aset_id' => $asset->id,
#             'pelapor_id' => $tka->id,
#             'teknisi_id' => $tka->id,
#             'sumber_tiket' => 'laporan_temuan',
#             'judul_keluhan' => 'Uji',
#             'deskripsi_temuan' => 'Uji',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'low',
#             'dampak_operasi' => 'normal',
#             'status_tiket' => 'assigned',
#         ]);
# 
#         $notification->forceFill(['ticket_id' => $ticket->id])->save();
# 
#         Mail::fake();
# 
#         (new \App\Jobs\SendTicketNotification($notification->id))->handle();
# 
#         Mail::assertSent(TicketNotification::class, function (TicketNotification $mail) use ($tka) {
#             return $mail->hasTo($tka->email);
#         });
# 
#         $this->assertDatabaseHas('email_notifications', ['id' => $notification->id, 'status' => 'sent']);
#     }
# 
#     public function test_scheduled_command_escalates_stale_critical_open_tickets(): void
#     {
#         Queue::fake();
# 
#         $pusat = $this->unit();
#         $manajemen = $this->user('30001', 'manajemen', $pusat);
#         $admin = $this->user('10001', 'admin', $pusat);
#         $asset = $this->asset($pusat);
# 
#         $ticket = Ticket::query()->create([
#             'nomor_tiket' => 'TKT-20261120-9100',
#             'aset_id' => $asset->id,
#             'pelapor_id' => $admin->id,
#             'sumber_tiket' => 'laporan_temuan',
#             'judul_keluhan' => 'Critical terbengkalai',
#             'deskripsi_temuan' => 'Belum ditangani.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'critical',
#             'dampak_operasi' => 'tidak_laik_operasi',
#             'status_tiket' => 'open',
#         ]);
# 
#         $ticket->forceFill(['created_at' => now()->subHours(3)])->saveQuietly();
# 
#         $fresh = Ticket::query()->create([
#             'nomor_tiket' => 'TKT-20261120-9101',
#             'aset_id' => $asset->id,
#             'pelapor_id' => $admin->id,
#             'sumber_tiket' => 'laporan_temuan',
#             'judul_keluhan' => 'Critical baru',
#             'deskripsi_temuan' => 'Baru.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'critical',
#             'dampak_operasi' => 'tidak_laik_operasi',
#             'status_tiket' => 'open',
#         ]);
# 
#         $this->artisan('tickets:escalate-critical')->assertSuccessful();
# 
#         $this->assertTrue($ticket->refresh()->is_escalated);
#         $this->assertFalse($fresh->refresh()->is_escalated);
#         $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'status_sesudah' => 'open']);
#         Queue::assertPushed(\App\Jobs\SendTicketNotification::class);
#         $this->assertDatabaseHas('email_notifications', ['user_id' => $manajemen->id, 'tipe' => 'eskalasi']);
#     }
# 
#     public function test_schedule_is_registered_every_thirty_minutes(): void
#     {
#         $schedule = app(\Illuminate\Console\Scheduling\Schedule::class)->events();
# 
#         $this->assertTrue(collect($schedule)->contains(
#             fn ($event) => str_contains($event->command, 'tickets:escalate-critical')
#                 && $event->expression === '*/30 * * * *'
#         ));
#     }
# }
# 
# 
# 

# ======================================================================
# FILE: tests/Feature/OperationalFeaturesTest.php
# ======================================================================
# <?php
# 
# namespace Tests\Feature;
# 
# use App\Models\AsetSarpras;
# use App\Models\KategoriSarpras;
# use App\Models\Ticket;
# use App\Models\UnitKerja;
# use App\Models\User;
# use Illuminate\Foundation\Testing\RefreshDatabase;
# use Illuminate\Http\UploadedFile;
# use Illuminate\Support\Facades\Hash;
# use Illuminate\Support\Facades\Storage;
# use Illuminate\Support\Str;
# use Maatwebsite\Excel\Concerns\FromArray;
# use Maatwebsite\Excel\Facades\Excel;
# use Tests\TestCase;
# 
# class OperationalFeaturesTest extends TestCase
# {
#     use RefreshDatabase;
# 
#     private function unit(string $kode = 'DEPO-LOK-JNG', string $tipe = 'depo_sarana'): UnitKerja
#     {
#         return UnitKerja::query()->create([
#             'kode_unit' => $kode,
#             'nama_unit' => 'Unit '.$kode,
#             'wilayah_daop' => 'Daop 1 Jakarta',
#             'tipe_unit' => $tipe,
#         ]);
#     }
# 
#     private function kategori(string $kode = 'LOK'): KategoriSarpras
#     {
#         return KategoriSarpras::query()->firstOrCreate(
#             ['kode_kategori' => $kode],
#             ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif diesel.']
#         );
#     }
# 
#     private function user(string $nipp, string $role, UnitKerja $unit, string $password = 'rahasia123'): User
#     {
#         return User::query()->create([
#             'nipp' => $nipp,
#             'nama_lengkap' => 'Petugas '.$nipp,
#             'email' => $nipp.'@kai.test',
#             'no_hp' => '0812000000',
#             'password' => Hash::make($password),
#             'role' => $role,
#             'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
#             'unit_kerja_id' => $unit->id,
#             'is_active' => true,
#         ]);
#     }
# 
#     private function asset(UnitKerja $unit, string $kode = 'CC206-13-01'): AsetSarpras
#     {
#         return AsetSarpras::query()->create([
#             'kode_sarpras' => $kode,
#             'nama_aset' => 'Lokomotif '.$kode,
#             'kategori_id' => $this->kategori()->id,
#             'unit_induk_id' => $unit->id,
#             'kode_rangkaian' => 'CC206-13',
#             'status_kondisi' => 'bagus',
#             'qr_token' => (string) Str::uuid(),
#         ]);
#     }
# 
#     private function importFile(array $rows): UploadedFile
#     {
#         $export = new class($rows) implements FromArray
#         {
#             public function __construct(private array $rows) {}
# 
#             public function array(): array
#             {
#                 return $this->rows;
#             }
#         };
# 
#         $name = 'uji-import-'.uniqid().'.xlsx';
#         Excel::store($export, $name, 'local');
#         $path = Storage::disk('local')->path($name);
# 
#         return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
#     }
# 
#     public function test_admin_imports_assets_from_excel_and_skips_duplicates(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
#         $this->asset($unit, 'CC206-13-01');
# 
#         $rows = [
#             ['kode_sarpras', 'nama_aset', 'kode_kategori', 'kode_unit_induk', 'kode_rangkaian', 'spesifikasi_singkat', 'status_kondisi'],
#             ['CC206-99-01', 'Lokomotif CC206 99 01', 'LOK', 'DEPO-LOK-JNG', 'CC206-99', 'Diesel elektrik', 'bagus'],
#             ['CC206-99-02', 'Lokomotif CC206 99 02', 'LOK', 'DEPO-LOK-JNG', 'CC206-99', 'Diesel elektrik', 'cacat_minor'],
#             ['CC206-13-01', 'Lokomotif Duplikat', 'LOK', 'DEPO-LOK-JNG', 'CC206-13', 'Duplikat', 'bagus'],
#             ['CC206-99-03', 'Kategori Salah', 'XYZ', 'DEPO-LOK-JNG', '', '', 'bagus'],
#         ];
# 
#         $file = $this->importFile($rows);
# 
#         $response = $this->actingAs($admin)->post('/aset/import', ['file' => $file]);
# 
#         $response->assertRedirect();
#         $response->assertSessionHas('status');
#         $response->assertSessionHas('import_stats', fn ($stats) => $stats['imported'] === 2
#             && count($stats['duplicates']) === 1
#             && count($stats['errors']) === 1);
# 
#         $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'CC206-99-01', 'status_kondisi' => 'bagus']);
#         $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'CC206-99-02', 'status_kondisi' => 'cacat_minor']);
#         $this->assertDatabaseMissing('aset_sarpras', ['kode_sarpras' => 'CC206-99-03']);
# 
#         $imported = AsetSarpras::query()->where('kode_sarpras', 'CC206-99-01')->firstOrFail();
#         $this->assertNotEmpty($imported->qr_token);
#         $this->assertSame(3, AsetSarpras::query()->count());
# 
#         @unlink(Storage::disk('local')->path($file->getFilename()));
#     }
# 
#     public function test_template_import_download_returns_excel_file(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
# 
#         $response = $this->actingAs($admin)->get('/aset/template-import');
# 
#         $response->assertOk();
#         $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
#         $this->assertStringContainsString('template-import-aset', $response->headers->get('Content-Disposition'));
#     }
# 
#     public function test_admin_prints_bulk_qr_labels_pdf(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
#         $assetA = $this->asset($unit, 'CC206-13-01');
#         $assetB = $this->asset($unit, 'CC206-13-02');
# 
#         $response = $this->actingAs($admin)->get('/aset/cetak-qr?ids[]='.$assetA->id.'&ids[]='.$assetB->id);
# 
#         $response->assertOk();
#         $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
#         $this->assertStringStartsWith('%PDF-', $response->getContent());
#     }
# 
#     public function test_cetak_qr_requires_selection(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
# 
#         $this->actingAs($admin)->get('/aset/cetak-qr')->assertSessionHasErrors('ids');
#     }
# 
#     public function test_asset_import_and_bulk_qr_are_admin_only(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $manajemen = $this->user('30001', 'manajemen', $unit, 'manajemen123');
#         $asset = $this->asset($unit);
# 
#         $this->actingAs($tka)->get('/aset/template-import')->assertForbidden();
#         $this->actingAs($tka)->get('/aset/cetak-qr?ids[]='.$asset->id)->assertForbidden();
# 
#         $this->actingAs($manajemen)->get('/aset/template-import')->assertOk();
#         $this->actingAs($manajemen)->get('/aset/cetak-qr?ids[]='.$asset->id)->assertOk();
# 
#         $this->actingAs($tka)->post('/aset/import', [])->assertForbidden();
#     }
# 
#     public function test_manajemen_can_import_assets_from_excel(): void
#     {
#         $pusat = $this->unit('PUSAT', 'pusat');
#         $manajemen = $this->user('30001', 'manajemen', $pusat, 'manajemen123');
#         $this->kategori('LOK');
# 
#         $rows = [
#             ['kode_sarpras', 'nama_aset', 'kode_kategori', 'kode_unit_induk', 'kode_rangkaian', 'spesifikasi_singkat', 'status_kondisi'],
#             ['KRT-IMP-01', 'Kereta Import 01', 'LOK', 'PUSAT', '', 'Data uji import manajemen', 'bagus'],
#         ];
# 
#         $file = $this->importFile($rows);
# 
#         $response = $this->actingAs($manajemen)->post('/aset/import', ['file' => $file]);
# 
#         $response->assertRedirect();
#         $response->assertSessionHas('import_stats', fn ($stats) => $stats['imported'] === 1);
# 
#         $this->assertDatabaseHas('aset_sarpras', ['kode_sarpras' => 'KRT-IMP-01']);
# 
#         @unlink(Storage::disk('local')->path($file->getFilename()));
#     }
# 
#     public function test_admin_creates_user_who_can_login(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
# 
#         $this->actingAs($admin)->post('/admin/users', [
#             'nipp' => '40001',
#             'nama_lengkap' => 'Teknisi Baru',
#             'email' => 'teknisi.baru@kai.test',
#             'no_hp' => '081299990001',
#             'role' => 'tka',
#             'spesialisasi_tka' => 'Elektrik',
#             'unit_kerja_id' => $unit->id,
#             'password' => 'passwordbaru1',
#         ])->assertRedirect(route('admin.users.index'));
# 
#         $created = User::query()->where('nipp', '40001')->firstOrFail();
#         $this->assertSame('tka', $created->role);
#         $this->assertTrue($created->is_active);
#         $this->assertTrue(Hash::check('passwordbaru1', $created->password));
# 
#         auth()->logout();
#         $this->flushSession();
# 
#         $this->post('/login', ['nipp' => '40001', 'password' => 'passwordbaru1'])->assertRedirect('/');
#         $this->assertAuthenticatedAs($created);
#     }
# 
#     public function test_admin_updates_user_role_and_resets_password(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
#         $target = $this->user('20001', 'tka', $unit);
# 
#         $this->actingAs($admin)->patch('/admin/users/'.$target->id, [
#             'nipp' => '20001',
#             'nama_lengkap' => 'Nama Diubah',
#             'email' => $target->email,
#             'no_hp' => '0812000001',
#             'role' => 'admin',
#             'spesialisasi_tka' => null,
#             'unit_kerja_id' => $unit->id,
#         ])->assertRedirect(route('admin.users.index'));
# 
#         $target->refresh();
#         $this->assertSame('admin', $target->role);
#         $this->assertSame('Nama Diubah', $target->nama_lengkap);
#         $this->assertTrue(Hash::check('rahasia123', $target->password), 'Password lama harus tetap bila dikosongkan.');
# 
#         $this->actingAs($admin)->patch('/admin/users/'.$target->id.'/reset-password', [
#             'password' => 'passwordbaru2',
#             'password_confirmation' => 'passwordbaru2',
#         ])->assertRedirect();
# 
#         $this->assertTrue(Hash::check('passwordbaru2', $target->refresh()->password));
#     }
# 
#     public function test_admin_toggles_user_active_and_inactive_cannot_login(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
#         $target = $this->user('20001', 'tka', $unit);
# 
#         $this->actingAs($admin)->patch('/admin/users/'.$target->id.'/toggle-active')->assertRedirect();
#         $this->assertFalse($target->refresh()->is_active);
# 
#         auth()->logout();
#         $this->flushSession();
# 
#         $this->post('/login', ['nipp' => '20001', 'password' => 'rahasia123'])->assertSessionHasErrors('nipp');
#         $this->assertGuest();
# 
#         $this->actingAs($admin)->patch('/admin/users/'.$target->id.'/toggle-active')->assertRedirect();
#         $this->assertTrue($target->refresh()->is_active);
#     }
# 
#     public function test_admin_cannot_deactivate_own_account(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
# 
#         $this->actingAs($admin)->patch('/admin/users/'.$admin->id.'/toggle-active')->assertSessionHasErrors('user');
#         $this->assertTrue($admin->refresh()->is_active);
#     }
# 
#     public function test_admin_manages_unit_kerja(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
# 
#         $this->actingAs($admin)->post('/admin/unit-kerja', [
#             'kode_unit' => 'ST-BD',
#             'nama_unit' => 'Stasiun Bandung',
#             'wilayah_daop' => 'Daop 2 Bandung',
#             'tipe_unit' => 'stasiun',
#         ])->assertRedirect(route('admin.unit-kerja.index'));
# 
#         $created = UnitKerja::query()->where('kode_unit', 'ST-BD')->firstOrFail();
# 
#         $this->actingAs($admin)->post('/admin/unit-kerja', [
#             'kode_unit' => 'ST-BD',
#             'nama_unit' => 'Duplikat',
#             'wilayah_daop' => 'Daop 2 Bandung',
#             'tipe_unit' => 'stasiun',
#         ])->assertSessionHasErrors('kode_unit');
# 
#         $this->actingAs($admin)->patch('/admin/unit-kerja/'.$created->id, [
#             'kode_unit' => 'ST-BD',
#             'nama_unit' => 'Stasiun Bandung Kota',
#             'wilayah_daop' => 'Daop 2 Bandung',
#             'tipe_unit' => 'stasiun',
#         ])->assertRedirect(route('admin.unit-kerja.index'));
# 
#         $this->assertSame('Stasiun Bandung Kota', $created->refresh()->nama_unit);
#     }
# 
#     public function test_non_admin_cannot_access_admin_pages(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $manajemen = $this->user('30001', 'manajemen', $unit, 'manajemen123');
# 
#         foreach ([$tka, $manajemen] as $user) {
#             $this->actingAs($user)->get('/admin/users')->assertForbidden();
#             $this->actingAs($user)->get('/admin/users/create')->assertForbidden();
#             $this->actingAs($user)->get('/admin/unit-kerja')->assertForbidden();
#         }
#     }
# 
#     public function test_pending_part_tickets_shown_on_management_dashboard_and_excel(): void
#     {
#         $pusat = $this->unit('PUSAT', 'pusat');
#         $manajemen = $this->user('30001', 'manajemen', $pusat, 'manajemen123');
#         $admin = $this->user('10001', 'admin', $pusat);
#         $tka = $this->user('20001', 'tka', $pusat);
#         $asset = $this->asset($pusat);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Bearing aus',
#             'deskripsi_temuan' => 'Bearing berbunyi.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'high',
#             'dampak_operasi' => 'normal',
#         ])->assertRedirect();
# 
#         $ticket = Ticket::query()->firstOrFail();
# 
#         $this->actingAs($tka)->patch('/tiket/'.$ticket->id.'/status', [
#             'status_tiket' => 'pending_part',
#             'keterangan_pending_part' => 'Menunggu bearing SKF 6208 dari gudang pusat.',
#         ])->assertRedirect();
# 
#         $this->assertSame('pending_part', $ticket->refresh()->status_tiket);
# 
#         $this->actingAs($manajemen)->get('/')
#             ->assertOk()
#             ->assertSee('Daftar Tiket Tertahan Suku Cadang')
#             ->assertSee($ticket->nomor_tiket)
#             ->assertSee('Menunggu bearing SKF 6208');
# 
#         $response = $this->actingAs($admin)->get('/laporan/excel');
#         $response->assertOk();
#         $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
#     }
# }
# 

# ======================================================================
# FILE: tests/Feature/SecurityAndImprovementsTest.php
# ======================================================================
# <?php
# 
# namespace Tests\Feature;
# 
# use App\Exceptions\TicketActionException;
# use App\Models\AsetSarpras;
# use App\Models\InspeksiRutin;
# use App\Models\KategoriSarpras;
# use App\Models\Ticket;
# use App\Models\UnitKerja;
# use App\Models\User;
# use App\Services\TicketService;
# use Illuminate\Foundation\Testing\RefreshDatabase;
# use Illuminate\Support\Facades\Hash;
# use Illuminate\Support\Facades\Queue;
# use Illuminate\Support\Str;
# use Tests\TestCase;
# 
# class SecurityAndImprovementsTest extends TestCase
# {
#     use RefreshDatabase;
# 
#     private function unit(string $kode = 'DEPO-A', string $tipe = 'depo_sarana'): UnitKerja
#     {
#         return UnitKerja::query()->create([
#             'kode_unit' => $kode,
#             'nama_unit' => 'Unit '.$kode,
#             'wilayah_daop' => 'Daop 1 Jakarta',
#             'tipe_unit' => $tipe,
#         ]);
#     }
# 
#     private function kategori(): KategoriSarpras
#     {
#         return KategoriSarpras::query()->firstOrCreate(
#             ['kode_kategori' => 'LOK'],
#             ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif.']
#         );
#     }
# 
#     private function user(string $nipp, string $role, UnitKerja $unit): User
#     {
#         return User::query()->create([
#             'nipp' => $nipp,
#             'nama_lengkap' => 'Petugas '.$nipp,
#             'email' => $nipp.'@kai.test',
#             'password' => Hash::make('rahasia123'),
#             'role' => $role,
#             'unit_kerja_id' => $unit->id,
#             'is_active' => true,
#         ]);
#     }
# 
#     private function asset(UnitKerja $unit, string $kode = 'CC206-01'): AsetSarpras
#     {
#         return AsetSarpras::query()->create([
#             'kode_sarpras' => $kode,
#             'nama_aset' => 'Aset '.$kode,
#             'kategori_id' => $this->kategori()->id,
#             'unit_induk_id' => $unit->id,
#             'status_kondisi' => 'bagus',
#             'qr_token' => (string) Str::uuid(),
#         ]);
#     }
# 
#     public function test_state_machine_blocks_invalid_jump_and_allows_reopen(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
#         $manajemen = $this->user('30001', 'manajemen', $this->unit('PUSAT', 'pusat'));
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $service = app(TicketService::class);
# 
#         // Admin creates ticket -> status 'open'
#         $ticket = $service->create($admin, $asset, [
#             'judul_keluhan' => 'AC Mati',
#             'deskripsi_temuan' => 'AC tidak dingin',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'medium',
#             'dampak_operasi' => 'normal',
#         ]);
# 
#         // Jumping directly from open -> resolved must fail
#         $this->expectException(TicketActionException::class);
#         $service->transition($admin, $ticket, 'resolved');
#     }
# 
#     public function test_manajemen_can_reopen_resolved_ticket_across_units(): void
#     {
#         $unit = $this->unit();
#         $pusat = $this->unit('PUSAT', 'pusat');
#         $manajemen = $this->user('30001', 'manajemen', $pusat);
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $service = app(TicketService::class);
#         $ticket = $service->create($tka, $asset, [
#             'judul_keluhan' => 'Pintu macet',
#             'deskripsi_temuan' => 'Engsel seret',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'medium',
#             'dampak_operasi' => 'normal',
#         ]);
# 
#         $service->transition($tka, $ticket, 'in_progress');
#         $service->transition($tka, $ticket, 'resolved', ['catatan' => 'Sudah dilumasi']);
# 
#         $this->actingAs($manajemen)->patch("/tiket/{$ticket->id}/status", [
#             'status_tiket' => 'in_progress',
#             'catatan' => 'Masih macet saat uji coba',
#         ])->assertRedirect();
# 
#         $ticket->refresh();
#         $this->assertSame('in_progress', $ticket->status_tiket);
#         $this->assertNull($ticket->waktu_resolved);
#     }
# 
#     public function test_handover_queues_notification_for_target_technician(): void
#     {
#         Queue::fake();
#         $unit = $this->unit();
#         $tkaA = $this->user('20001', 'tka', $unit);
#         $tkaB = $this->user('20002', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $service = app(TicketService::class);
#         $ticket = $service->create($tkaA, $asset, [
#             'judul_keluhan' => 'Lampu redup',
#             'deskripsi_temuan' => 'Tegangan turun',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'low',
#             'dampak_operasi' => 'normal',
#         ]);
#         $service->transition($tkaA, $ticket, 'in_progress');
#         $service->handover($tkaA, $ticket, $tkaB->id, 'Cek kabel utama');
# 
#         $this->assertDatabaseHas('email_notifications', [
#             'ticket_id' => $ticket->id,
#             'user_id' => $tkaB->id,
#             'tipe' => 'handover',
#         ]);
#     }
# 
#     public function test_admin_inspection_and_qr_authorization_are_unit_scoped(): void
#     {
#         $unitA = $this->unit('DEPO-A');
#         $unitB = $this->unit('DEPO-B');
#         $adminA = $this->user('10001', 'admin', $unitA);
#         $tkaA = $this->user('20001', 'tka', $unitA);
#         $tkaB = $this->user('20002', 'tka', $unitB);
#         $assetA = $this->asset($unitA, 'LOK-A');
#         $assetB = $this->asset($unitB, 'LOK-B');
# 
#         $inspeksiA = InspeksiRutin::query()->create([
#             'nomor_inspeksi' => 'INS-20261125-0001',
#             'aset_id' => $assetA->id,
#             'tka_id' => $tkaA->id,
#             'tanggal_inspeksi' => now()->toDateString(),
#             'shift' => 'pagi',
#             'status' => 'selesai',
#         ]);
# 
#         $inspeksiB = InspeksiRutin::query()->create([
#             'nomor_inspeksi' => 'INS-20261125-0002',
#             'aset_id' => $assetB->id,
#             'tka_id' => $tkaB->id,
#             'tanggal_inspeksi' => now()->toDateString(),
#             'shift' => 'pagi',
#             'status' => 'selesai',
#         ]);
# 
#         $this->actingAs($adminA)->get("/inspeksi/{$inspeksiA->id}")->assertOk();
#         $this->actingAs($adminA)->get("/inspeksi/{$inspeksiB->id}")->assertForbidden();
#         $this->actingAs($adminA)->get('/aset/cetak-qr?ids[]='.$assetB->id)->assertForbidden();
#     }
# 
#     public function test_login_rate_limiter_blocks_after_five_failed_attempts(): void
#     {
#         $unit = $this->unit();
#         $this->user('20001', 'tka', $unit);
# 
#         for ($i = 0; $i < 5; $i++) {
#             $this->post('/login', ['nipp' => '20001', 'password' => 'salah'])->assertSessionHasErrors('nipp');
#         }
# 
#         $response = $this->post('/login', ['nipp' => '20001', 'password' => 'rahasia123']);
#         $response->assertSessionHasErrors('nipp');
#         $this->assertGuest();
#     }
# 
#     public function test_user_can_change_own_password(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
# 
#         $this->actingAs($tka)->patch('/profil/password', [
#             'current_password' => 'rahasia123',
#             'password' => 'baru123456',
#             'password_confirmation' => 'baru123456',
#         ])->assertRedirect();
# 
#         $this->assertTrue(Hash::check('baru123456', $tka->refresh()->password));
#     }
# 
#     public function test_admin_can_create_and_edit_asset_in_own_unit(): void
#     {
#         $unitA = $this->unit('DEPO-A');
#         $unitB = $this->unit('DEPO-B');
#         $adminA = $this->user('10001', 'admin', $unitA);
#         $kategori = $this->kategori();
#         $assetB = $this->asset($unitB, 'LOK-B');
# 
#         $this->actingAs($adminA)->post('/aset', [
#             'kode_sarpras' => 'K3-01',
#             'nama_aset' => 'Kereta Ekonomi 01',
#             'kategori_id' => $kategori->id,
#             'unit_induk_id' => $unitB->id, // should be forced to unitA
#             'status_kondisi' => 'bagus',
#         ])->assertRedirect();
# 
#         $created = AsetSarpras::query()->where('kode_sarpras', 'K3-01')->firstOrFail();
#         $this->assertSame($unitA->id, (int) $created->unit_induk_id);
# 
#         $this->actingAs($adminA)->patch("/aset/{$created->id}", [
#             'kode_sarpras' => 'K3-01',
#             'nama_aset' => 'Kereta Ekonomi 01 Rev',
#             'kategori_id' => $kategori->id,
#             'unit_induk_id' => $unitA->id,
#             'status_kondisi' => 'afkir',
#         ])->assertRedirect();
# 
#         $this->assertSame('afkir', $created->refresh()->status_kondisi);
#         $this->actingAs($adminA)->get("/aset/{$assetB->id}/edit")->assertForbidden();
#     }
# 
#     public function test_reports_support_date_and_status_filters(): void
#     {
#         $pusat = $this->unit('PUSAT', 'pusat');
#         $admin = $this->user('10001', 'admin', $pusat);
# 
#         $this->actingAs($admin)->get('/laporan?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
#         $this->actingAs($admin)->get('/laporan/excel?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
#         $this->actingAs($admin)->get('/laporan/pdf?dari=2026-11-01&sampai=2026-11-30&status=open')->assertOk();
#     }
# }
# 

# ======================================================================
# FILE: tests/Feature/TicketFlowTest.php
# ======================================================================
# <?php
# 
# namespace Tests\Feature;
# 
# use App\Http\Controllers\InspeksiController;
# use App\Models\AsetSarpras;
# use App\Models\KategoriSarpras;
# use App\Models\Ticket;
# use App\Models\UnitKerja;
# use App\Models\User;
# use Illuminate\Foundation\Testing\RefreshDatabase;
# use Illuminate\Support\Facades\Hash;
# use Illuminate\Support\Str;
# use Tests\TestCase;
# 
# class TicketFlowTest extends TestCase
# {
#     use RefreshDatabase;
# 
#     private function unit(string $kode = 'DEPO-LOK'): UnitKerja
#     {
#         return UnitKerja::query()->create([
#             'kode_unit' => $kode,
#             'nama_unit' => 'Depo Lokomotif '.$kode,
#             'wilayah_daop' => 'Daop 1 Jakarta',
#             'tipe_unit' => 'depo_sarana',
#         ]);
#     }
# 
#     private function user(string $nipp, string $role, UnitKerja $unit, string $password = 'rahasia123'): User
#     {
#         return User::query()->create([
#             'nipp' => $nipp,
#             'nama_lengkap' => 'Petugas '.$nipp,
#             'email' => $nipp.'@kai.test',
#             'no_hp' => '0812000000',
#             'password' => Hash::make($password),
#             'role' => $role,
#             'spesialisasi_tka' => $role === 'tka' ? 'Mekanik' : null,
#             'unit_kerja_id' => $unit->id,
#             'is_active' => true,
#         ]);
#     }
# 
#     private function asset(UnitKerja $unit, string $kode = 'CC206-13-01'): AsetSarpras
#     {
#         $kategori = KategoriSarpras::query()->firstOrCreate(
#             ['kode_kategori' => 'LOK'],
#             ['nama_kategori' => 'Lokomotif', 'kelompok_aset' => 'sarana', 'deskripsi' => 'Lokomotif diesel.']
#         );
# 
#         return AsetSarpras::query()->create([
#             'kode_sarpras' => $kode,
#             'nama_aset' => 'Lokomotif '.$kode,
#             'kategori_id' => $kategori->id,
#             'unit_induk_id' => $unit->id,
#             'kode_rangkaian' => 'CC206-13',
#             'spesifikasi_singkat' => 'Diesel elektrik 1500 HP',
#             'jadwal_perawatan_berikutnya' => now()->addMonth()->toDateString(),
#             'status_kondisi' => 'bagus',
#             'qr_token' => (string) Str::uuid(),
#         ]);
#     }
# 
#     public function test_ticket_list_displays_unit_and_sla_for_active_and_completed_tickets(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Rem bermasalah',
#             'deskripsi_temuan' => 'Perlu diperiksa.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'medium',
#             'dampak_operasi' => 'normal',
#         ])->assertRedirect();
# 
#         $ticket = Ticket::query()->firstOrFail();
#         $ticket->forceFill(['batas_sla' => now()->subHour()])->save();
# 
#         $this->get('/tiket')->assertOk()->assertSee('Rem bermasalah')->assertSee($unit->nama_unit)->assertSee('SLA Lewat');
# 
#         $ticket->forceFill(['batas_sla' => now()->addHour()])->save();
#         $this->get('/tiket')->assertOk()->assertDontSee('SLA Lewat');
# 
#         $ticket->forceFill(['batas_sla' => null])->save();
#         $this->get('/tiket')->assertOk()->assertDontSee('SLA Lewat');
# 
#         $ticket->forceFill(['status_tiket' => 'closed', 'batas_sla' => now()->subHour(), 'waktu_closed' => now()->subHours(2)])->save();
#         $this->get('/tiket?status=selesai')->assertOk()->assertDontSee('SLA Lewat');
# 
#         $ticket->forceFill(['waktu_closed' => now()])->save();
#         $this->get('/tiket?status=selesai')->assertOk()->assertSee('SLA Lewat');
#     }
# 
#     public function test_only_technicians_can_access_and_create_tickets(): void
#     {
#         $unit = $this->unit();
#         $technician = $this->user('20001', 'tka', $unit);
#         $admin = $this->user('10001', 'admin', $unit);
#         $management = $this->user('30001', 'manajemen', $unit);
# 
#         $this->actingAs($technician)->get('/tiket/baru')->assertOk()->assertSee('Ambil Foto dari Kamera')->assertSee('capture="environment"', false);
# 
#         foreach ([$admin, $management] as $user) {
#             $this->actingAs($user)->get('/tiket/baru')->assertForbidden();
#             $this->post('/tiket', [])->assertForbidden();
#             $this->get('/tiket')->assertOk()->assertDontSee('Buat Tiket Baru');
#         }
#     }
# 
#     public function test_ticket_details_show_only_valid_transitions_for_each_role(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $management = $this->user('30001', 'manajemen', $unit);
#         $asset = $this->asset($unit);
#         $this->actingAs($tka)->post('/tiket', ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Periksa rem', 'deskripsi_temuan' => 'Perlu pemeriksaan.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'medium', 'dampak_operasi' => 'normal']);
#         $ticket = Ticket::query()->firstOrFail();
# 
#         $this->get("/tiket/{$ticket->id}")->assertOk()->assertSee('Langkah berikutnya')->assertSee('value="in_progress"', false)->assertDontSee('value="resolved"', false);
#         $ticket->forceFill(['status_tiket' => 'open'])->save();
#         $this->actingAs($management)->get("/tiket/{$ticket->id}")->assertOk()->assertDontSee('Simpan status')->assertSee('Tidak ada perubahan status');
# 
#         $ticket->forceFill(['status_tiket' => 'resolved', 'waktu_resolved' => now()])->save();
#         $this->get("/tiket/{$ticket->id}")->assertOk()->assertSee('value="closed"', false)->assertSee('value="in_progress"', false)->assertSee('Selesai dikerjakan (resolved)')->assertSee('Diverifikasi / ditutup');
#     }
# 
#     public function test_login_uses_nipp_instead_of_email(): void
#     {
#         $unit = $this->unit();
#         $user = $this->user('20001', 'tka', $unit);
# 
#         $this->post('/login', ['nipp' => '20001', 'password' => 'salah'])->assertSessionHasErrors('nipp');
#         $this->post('/login', ['nipp' => '20001', 'password' => 'rahasia123'])->assertRedirect('/');
#         $this->assertAuthenticatedAs($user);
#     }
# 
#     public function test_inactive_user_cannot_login(): void
#     {
#         $unit = $this->unit();
#         $user = $this->user('20002', 'tka', $unit);
#         $user->forceFill(['is_active' => false])->save();
# 
#         $this->post('/login', ['nipp' => '20002', 'password' => 'rahasia123'])->assertSessionHasErrors('nipp');
#         $this->assertGuest();
#     }
# 
#     public function test_tka_creates_ticket_and_tidak_laik_marks_asset(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Rem blong',
#             'deskripsi_temuan' => 'Tekanan rem turun drastis.',
#             'lokasi_temuan' => 'Jalur 3',
#             'urgensi' => 'critical',
#             'dampak_operasi' => 'tidak_laik_operasi',
#         ])->assertRedirect();
# 
#         $ticket = Ticket::query()->firstOrFail();
# 
#         $this->assertMatchesRegularExpression('/^TKT-\d{8}-\d{4}$/', $ticket->nomor_tiket);
#         $this->assertSame('assigned', $ticket->status_tiket);
#         $this->assertSame($tka->id, $ticket->teknisi_id);
#         $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
#         $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id, 'status_sesudah' => 'assigned']);
#     }
# 
#     public function test_duplicate_check_returns_active_ticket(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Temuan pertama',
#             'deskripsi_temuan' => 'Deteksi awal.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'medium',
#             'dampak_operasi' => 'normal',
#         ]);
# 
#         $ticket = Ticket::query()->firstOrFail();
# 
#         $this->actingAs($tka)
#             ->getJson('/api/tiket/cek-aktif?kode_sarpras='.$asset->kode_sarpras)
#             ->assertOk()
#             ->assertJsonPath('duplikat', true)
#             ->assertJsonPath('ticket.nomor_tiket', $ticket->nomor_tiket);
#     }
# 
#     public function test_duplicate_ticket_requires_server_side_confirmation(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
#         $data = ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Temuan', 'deskripsi_temuan' => 'Periksa aset.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'medium', 'dampak_operasi' => 'normal'];
# 
#         $this->actingAs($tka)->post('/tiket', $data)->assertRedirect();
#         $this->post('/tiket', $data)->assertSessionHasErrors('konfirmasi_duplikat');
#         $this->assertDatabaseCount('tickets', 1);
#         $this->post('/tiket', [...$data, 'konfirmasi_duplikat' => '1'])->assertSessionHasNoErrors();
#         $this->assertDatabaseCount('tickets', 2);
#     }
# 
#     public function test_inspection_requires_all_items_and_explanation_for_defects(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
#         $data = ['aset_id' => $asset->kode_sarpras, 'shift' => 'pagi', 'hasil' => ['baik']];
# 
#         $this->actingAs($tka)->post('/inspeksi', $data)->assertSessionHasErrors('hasil');
#         $data['hasil'] = array_fill(0, count(InspeksiController::CHECKLIST), 'baik');
#         $data['hasil'][0] = 'tidak_laik';
#         $this->post('/inspeksi', $data)->assertSessionHasErrors('keterangan.0');
#         $this->assertDatabaseCount('inspeksi_rutin', 0);
#     }
# 
#     public function test_inspection_does_not_mark_an_asset_with_an_active_ticket_as_good(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
#         $this->actingAs($tka)->post('/tiket', ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Perlu perbaikan', 'deskripsi_temuan' => 'Periksa aset.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'high', 'dampak_operasi' => 'tidak_laik_operasi']);
#         $this->post('/inspeksi', ['aset_id' => $asset->kode_sarpras, 'shift' => 'pagi', 'hasil' => array_fill(0, count(InspeksiController::CHECKLIST), 'baik')])->assertSessionHasNoErrors();
#         $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
#     }
# 
#     public function test_admin_ticket_list_is_limited_to_its_unit(): void
#     {
#         $unit = $this->unit();
#         $other = $this->unit('OTHER');
#         $admin = $this->user('10001', 'admin', $unit);
#         $otherTka = $this->user('20002', 'tka', $other);
#         $asset = $this->asset($other);
#         $this->actingAs($otherTka)->post('/tiket', ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Rahasia unit lain', 'deskripsi_temuan' => 'Temuan.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'medium', 'dampak_operasi' => 'normal']);
# 
#         $this->actingAs($admin)->get('/tiket')->assertOk()->assertDontSee('Rahasia unit lain');
#     }
# 
#     public function test_closing_one_ticket_does_not_mark_asset_good_when_another_is_active(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
#         $data = ['aset_id' => $asset->kode_sarpras, 'judul_keluhan' => 'Perlu perbaikan', 'deskripsi_temuan' => 'Periksa aset.', 'lokasi_temuan' => 'Depo', 'urgensi' => 'high', 'dampak_operasi' => 'tidak_laik_operasi'];
#         $this->actingAs($tka)->post('/tiket', $data);
#         $first = Ticket::query()->firstOrFail();
#         $this->post('/tiket', [...$data, 'konfirmasi_duplikat' => '1']);
#         $this->patch("/tiket/{$first->id}/status", ['status_tiket' => 'in_progress']);
#         $this->patch("/tiket/{$first->id}/status", ['status_tiket' => 'resolved']);
#         $this->actingAs($admin)->patch("/tiket/{$first->id}/status", ['status_tiket' => 'closed'])->assertSessionHasNoErrors();
# 
#         $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
#     }
# 
#     public function test_status_flow_resolved_then_closed_resets_asset(): void
#     {
#         $unit = $this->unit();
#         $admin = $this->user('10001', 'admin', $unit);
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $this->actingAs($tka)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Oli bocor',
#             'deskripsi_temuan' => 'Kebocoran minor.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'medium',
#             'dampak_operasi' => 'tidak_laik_operasi',
#         ]);
# 
#         $ticket = Ticket::query()->firstOrFail();
#         $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
# 
#         $this->actingAs($tka)->patch("/tiket/{$ticket->id}/status", [
#             'status_tiket' => 'in_progress',
#             'catatan' => 'Mulai kerja',
#         ])->assertRedirect();
# 
#         $this->actingAs($tka)->patch("/tiket/{$ticket->id}/status", [
#             'status_tiket' => 'resolved',
#             'catatan' => 'Oli diganti',
#         ])->assertRedirect();
# 
#         $this->actingAs($admin)->patch("/tiket/{$ticket->id}/status", [
#             'status_tiket' => 'closed',
#             'catatan' => 'Verifikasi selesai',
#         ])->assertRedirect();
# 
#         $this->assertSame('closed', $ticket->refresh()->status_tiket);
#         $this->assertSame('bagus', $asset->refresh()->status_kondisi);
#         $this->assertSame(4, $ticket->logs()->count());
#     }
# 
#     public function test_handover_between_tka(): void
#     {
#         $unit = $this->unit();
#         $tkaA = $this->user('20001', 'tka', $unit);
#         $tkaB = $this->user('20002', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $this->actingAs($tkaA)->post('/tiket', [
#             'aset_id' => $asset->kode_sarpras,
#             'judul_keluhan' => 'Kerusakan kompresor',
#             'deskripsi_temuan' => 'Kompresor berisik.',
#             'lokasi_temuan' => 'Depo',
#             'urgensi' => 'high',
#             'dampak_operasi' => 'normal',
#         ]);
# 
#         $ticket = Ticket::query()->firstOrFail();
#         $this->actingAs($tkaA)->patch("/tiket/{$ticket->id}/status", ['status_tiket' => 'in_progress']);
# 
#         $this->actingAs($tkaA)->post("/tiket/{$ticket->id}/handover", [
#             'ke_teknisi_id' => $tkaB->id,
#             'progres_terakhir' => 'Bongkar casing kompresor',
#         ])->assertRedirect();
# 
#         $this->assertDatabaseHas('ticket_handovers', [
#             'ticket_id' => $ticket->id,
#             'ke_teknisi_id' => $tkaB->id,
#             'status_handover' => 'menunggu_terima',
#         ]);
# 
#         $this->actingAs($tkaB)->post("/tiket/{$ticket->id}/handover/terima")->assertRedirect();
# 
#         $this->assertSame($tkaB->id, $ticket->refresh()->teknisi_id);
#         $this->assertDatabaseHas('ticket_handovers', ['ticket_id' => $ticket->id, 'status_handover' => 'diterima']);
#     }
# 
#     public function test_inspeksi_rutin_creates_ticket_on_cacat(): void
#     {
#         $unit = $this->unit();
#         $tka = $this->user('20001', 'tka', $unit);
#         $asset = $this->asset($unit);
# 
#         $hasil = [];
#         $checklist = InspeksiController::CHECKLIST;
# 
#         foreach ($checklist as $index => $item) {
#             $hasil[$index] = $index === 1 ? 'tidak_laik' : 'baik';
#         }
# 
#         $this->actingAs($tka)->post('/inspeksi', [
#             'aset_id' => $asset->kode_sarpras,
#             'shift' => 'pagi',
#             'lokasi' => 'Depo Lokomotif',
#             'hasil' => $hasil,
#             'keterangan' => [1 => 'Roda retak'],
#         ])->assertRedirect();
# 
#         $this->assertDatabaseCount('inspeksi_rutin', 1);
#         $this->assertDatabaseCount('inspeksi_detail', count($checklist));
# 
#         $ticket = Ticket::query()->where('sumber_tiket', 'inspeksi_rutin')->firstOrFail();
#         $this->assertSame('critical', $ticket->urgensi);
#         $this->assertSame('tidak_laik_operasi', $ticket->dampak_operasi);
#         $this->assertSame('butuh_perbaikan', $asset->refresh()->status_kondisi);
#         $this->assertDatabaseHas('inspeksi_detail', ['ticket_id' => $ticket->id, 'hasil' => 'tidak_laik']);
#     }
# 
#     public function test_manajemen_cannot_write_and_tka_cannot_see_other_unit_ticket(): void
#     {
#         $unitA = $this->unit('DEPO-A');
#         $unitB = $this->unit('DEPO-B');
#         $tkaA = $this->user('20001', 'tka', $unitA);
#         $tkaB = $this->user('20002', 'tka', $unitB);
#         $assetA = $this->asset($unitA, 'CC206-13-01');
# 
#         $this->actingAs($tkaA)->post('/tiket', [
#             'aset_id' => $assetA->kode_sarpras,
#             'judul_keluhan' => 'Temuan unit A',
#             'deskripsi_temuan' => 'Deskripsi.',
#             'lokasi_temuan' => 'Depo A',
#             'urgensi' => 'medium',
#             'dampak_operasi' => 'normal',
#         ]);
# 
#         $ticket = Ticket::query()->firstOrFail();
# 
#         $this->actingAs($tkaB)->get("/tiket/{$ticket->id}")->assertForbidden();
#         $this->actingAs($tkaB)->patch("/tiket/{$ticket->id}/status", ['status_tiket' => 'in_progress'])->assertForbidden();
# 
#         $this->actingAs($tkaB)->post('/tiket', [
#             'aset_id' => $assetA->kode_sarpras,
#             'judul_keluhan' => 'Silang unit',
#             'deskripsi_temuan' => 'Coba akses.',
#             'lokasi_temuan' => 'Depo A',
#             'urgensi' => 'low',
#             'dampak_operasi' => 'normal',
#         ])->assertNotFound();
#     }
# 
#     public function test_public_qr_page_works_without_login(): void
#     {
#         $unit = $this->unit();
#         $asset = $this->asset($unit);
# 
#         $this->get('/scan/'.$asset->qr_token)->assertOk()->assertSee($asset->kode_sarpras);
#     }
# 
#     public function test_qr_svg_route_renders(): void
#     {
#         $unit = $this->unit();
#         $asset = $this->asset($unit);
# 
#         $this->get('/qr/'.$asset->qr_token.'.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
#     }
# }
# 

# ======================================================================
# FILE: tests/TestCase.php
# ======================================================================
# <?php
# 
# namespace Tests;
# 
# use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
# 
# abstract class TestCase extends BaseTestCase
# {
#     //
# }
# 

# ======================================================================
# FILE: tests/Unit/ExampleTest.php
# ======================================================================
# <?php
# 
# namespace Tests\Unit;
# 
# use PHPUnit\Framework\TestCase;
# 
# class ExampleTest extends TestCase
# {
#     /**
#      * A basic test example.
#      */
#     public function test_that_true_is_true(): void
#     {
#         $this->assertTrue(true);
#     }
# }
# 

# ======================================================================
# FILE: vite.config.js
# ======================================================================
# import { defineConfig } from 'vite';
# import laravel from 'laravel-vite-plugin';
# import { bunny } from 'laravel-vite-plugin/fonts';
# import tailwindcss from '@tailwindcss/vite';
# 
# export default defineConfig({
#     plugins: [
#         laravel({
#             input: ['resources/css/app.css', 'resources/js/app.js'],
#             refresh: true,
#             fonts: [
#                 bunny('Instrument Sans', {
#                     weights: [400, 500, 600],
#                 }),
#             ],
#         }),
#         tailwindcss(),
#     ],
#     server: {
#         watch: {
#             ignored: ['**/storage/framework/views/**'],
#         },
#     },
# });
# 

