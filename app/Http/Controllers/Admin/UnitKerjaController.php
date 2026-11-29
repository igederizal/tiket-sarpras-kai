<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitKerjaController extends Controller
{
    public const TIPE = ['pusat', 'daop_divre', 'depo_sarana', 'resort_prasarana', 'stasiun'];

    public function index(Request $request): View
    {
        $units = UnitKerja::query()
            ->withCount(['users', 'asetSarpras'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->toString();
                $q->where(fn ($inner) => $inner
                    ->where('kode_unit', 'like', "%{$term}%")
                    ->orWhere('nama_unit', 'like', "%{$term}%")
                    ->orWhere('wilayah_daop', 'like', "%{$term}%"));
            })
            ->orderBy('tipe_unit')
            ->orderBy('nama_unit')
            ->paginate(25)
            ->withQueryString();

        return view('admin.unit-kerja.index', [
            'units' => $units,
            'tipe' => self::TIPE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $unit = UnitKerja::query()->create($data);

        return redirect()
            ->route('admin.unit-kerja.index')
            ->with('status', "Unit kerja {$unit->nama_unit} ditambahkan.");
    }

    public function edit(UnitKerja $unit): View
    {
        return view('admin.unit-kerja.edit', [
            'unit' => $unit,
            'tipe' => self::TIPE,
        ]);
    }

    public function update(Request $request, UnitKerja $unit): RedirectResponse
    {
        $data = $request->validate($this->rules($unit));

        $unit->update($data);

        return redirect()
            ->route('admin.unit-kerja.index')
            ->with('status', "Unit kerja {$unit->nama_unit} diperbarui.");
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?UnitKerja $ignore = null): array
    {
        return [
            'kode_unit' => ['required', 'string', 'max:50', Rule::unique('unit_kerja', 'kode_unit')->ignore($ignore?->id)],
            'nama_unit' => ['required', 'string', 'max:150'],
            'wilayah_daop' => ['required', 'string', 'max:100'],
            'tipe_unit' => ['required', Rule::in(self::TIPE)],
        ];
    }
}
