<?php

namespace Tests\Feature;

use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UserImportTest extends TestCase
{
    use RefreshDatabase;

    private function unit(): UnitKerja
    {
        return UnitKerja::query()->create([
            'kode_unit' => 'DEPO-KRT-YK',
            'nama_unit' => 'Depo Kereta Yogyakarta',
            'wilayah_daop' => 'Daop 6 Yogyakarta',
            'tipe_unit' => 'depo_sarana',
        ]);
    }

    private function admin(UnitKerja $unit): User
    {
        return User::query()->create([
            'nipp' => '10001', 'nama_lengkap' => 'Admin', 'email' => 'admin@kai.test',
            'password' => Hash::make('rahasia123'), 'role' => 'admin',
            'unit_kerja_id' => $unit->id, 'is_active' => true,
        ]);
    }

    /** @param array<int, array<int, mixed>> $rows */
    private function workbook(array $rows): string
    {
        $base = tempnam(sys_get_temp_dir(), 'kai-user-import-');
        @unlink($base);
        $path = $base.'.xlsx';
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Data User');
        $sheet->fromArray($rows, null, 'A1');
        (new Xlsx($book))->save($path);

        return $path;
    }

    private function upload(string $path)
    {
        return $this->post(route('admin.users.import'), [
            'file' => new UploadedFile($path, 'users.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ]);
    }

    public function test_template_contains_required_columns_and_petunjuk(): void
    {
        $unit = $this->unit();
        $this->actingAs($this->admin($unit))->get(route('admin.users.template-import'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_valid_import_creates_user_with_nipp_password_and_flag(): void
    {
        $unit = $this->unit();
        $path = $this->workbook([
            ['nipp', 'nama_lengkap', 'email', 'no_hp', 'role', 'unit_kerja', 'spesialisasi_tka'],
            ['40001', 'Andi Prasetyo', 'andi@kai.test', '081240004001', 'kupt', 'Depo Kereta Yogyakarta', 'Mekanik'],
        ]);

        try {
            $this->actingAs($this->admin($unit))->get(route('admin.users.index'))->assertOk()->assertSee('Unduh Template Excel');
            $this->upload($path)->assertSessionHasNoErrors()->assertRedirect();

            $user = User::query()->where('nipp', '40001')->firstOrFail();
            $this->assertTrue(Hash::check('40001', $user->password));
            $this->assertTrue($user->must_change_password);
            $this->assertSame('kupt', $user->role);
            $this->assertNull($user->spesialisasi_tka);
            $this->assertSame($unit->id, $user->unit_kerja_id);
        } finally {
            @unlink($path);
        }
    }

    public function test_invalid_rows_are_rejected_and_reported(): void
    {
        $unit = $this->unit();
        $admin = $this->admin($unit);
        User::query()->create([
            'nipp' => '40002', 'nama_lengkap' => '已有的', 'email' => 'existing@kai.test',
            'password' => Hash::make('x'), 'role' => 'tka', 'unit_kerja_id' => $unit->id, 'is_active' => true,
        ]);
        $path = $this->workbook([
            ['nipp', 'nama_lengkap', 'email', 'no_hp', 'role', 'unit_kerja', 'spesialisasi_tka'],
            ['40001', 'Valid User', 'valid@kai.test', '', 'tka', 'Depo Kereta Yogyakarta', 'Mekanik'],
            ['40002', 'Duplicate NIPP', 'other@kai.test', '', 'tka', 'Depo Kereta Yogyakarta', ''],
            ['40003', 'Bad Role', 'badrole@kai.test', '', 'manager', 'Depo Kereta Yogyakarta', ''],
            ['40004', 'Bad Unit', 'badunit@kai.test', '', 'tka', 'Unit Tidak Ada', ''],
            ['40005', 'Duplicate Email', 'valid@kai.test', '', 'dc', 'Depo Kereta Yogyakarta', ''],
            ['40006', 'Bad Email', 'not-an-email', '', 'dc', 'Depo Kereta Yogyakarta', ''],
        ]);

        try {
            $response = $this->actingAs($admin)->upload($path);
            $response->assertSessionHasNoErrors()->assertRedirect();
            $response->assertSessionHas('status', 'Impor selesai: 1 pengguna berhasil dibuat.');
            $errors = session('import_errors');
            $this->assertCount(5, $errors);
            $this->assertSame(3, $errors[0]['baris']);
            $this->assertStringContainsString('NIPP sudah terdaftar', $errors[0]['alasan']);
            $this->assertStringContainsString('Role tidak sah', $errors[1]['alasan']);
            $this->assertStringContainsString('Unit kerja tidak ditemukan', $errors[2]['alasan']);
            $this->assertStringContainsString('Email sudah terdaftar', $errors[3]['alasan']);
            $this->assertStringContainsString('Format email tidak sah', $errors[4]['alasan']);
            $this->assertSame('已有的', User::query()->where('nipp', '40002')->firstOrFail()->nama_lengkap);
            $this->assertDatabaseHas('users', ['nipp' => '40001', 'spesialisasi_tka' => 'Mekanik']);

            $this->actingAs($admin)->get(route('admin.users.index'))
                ->assertOk()
                ->assertSee('Baris 3:')
                ->assertSee('Role tidak sah');
        } finally {
            @unlink($path);
        }
    }

    public function test_imported_user_is_forced_to_change_password(): void
    {
        $unit = $this->unit();
        $user = User::query()->create([
            'nipp' => '60001', 'nama_lengkap' => 'Imported', 'email' => 'imported@kai.test',
            'password' => Hash::make('60001'), 'role' => 'tka', 'unit_kerja_id' => $unit->id,
            'is_active' => true, 'must_change_password' => true,
        ]);

        $this->post('/login', ['nipp' => '60001', 'password' => '60001'])
            ->assertRedirect(route('password.edit'));

        $this->actingAs($user)->get(route('tickets.index'))->assertRedirect(route('password.edit'));
        $this->get(route('password.edit'))->assertOk();
        $this->patch('/profil/password', [
            'current_password' => '60001',
            'password' => 'baru123456',
            'password_confirmation' => 'baru123456',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($user->refresh()->must_change_password);
        $this->assertTrue(Hash::check('baru123456', $user->password));
        $this->get(route('tickets.index'))->assertOk();
    }
}
