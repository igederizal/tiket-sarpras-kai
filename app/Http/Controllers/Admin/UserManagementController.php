<?php

namespace App\Http\Controllers\Admin;

use App\Exports\UserTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\UserImport;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class UserManagementController extends Controller
{
    private const ROLES = ['admin', 'management', 'kupt', 'tka', 'dc'];

    public function index(Request $request): View
    {
        $roleFilter = $request->string('role')->toString();
        $users = User::query()
            ->with('unitKerja:id,nama_unit')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q')->toString();
                $q->where(fn ($inner) => $inner
                    ->where('nipp', 'like', "%{$term}%")
                    ->orWhere('nama_lengkap', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->when(in_array($roleFilter, self::ROLES, true), fn ($q) => $q->where('role', $roleFilter))
            ->orderBy('nipp')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => self::ROLES,
        ]);
    }

    public function templateImport()
    {
        return Excel::download(new UserTemplateExport, 'template-import-user.xlsx');
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $import = new UserImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable) {
            return back()->withErrors(['file' => 'File tidak dapat dibaca. Pastikan format sesuai template Excel.']);
        }

        $stats = $import->stats();

        return back()
            ->with('status', "Impor selesai: {$stats['imported']} pengguna berhasil dibuat.")
            ->with('import_errors', $stats['errors']);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'user' => new User(['is_active' => true, 'role' => 'tka']),
            'units' => $this->units(),
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $data['is_active'] = true;
        $data['password'] = Hash::make($data['password']);

        $user = User::query()->create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Akun {$user->nama_lengkap} (NIPP {$user->nipp}) berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'units' => $this->units(),
            'roles' => self::ROLES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->rules($user));

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Data akun {$user->nama_lengkap} diperbarui.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        return back()->with('status', "Password {$user->nama_lengkap} berhasil direset.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return back()->with(
            'status',
            $user->is_active
                ? "Akun {$user->nama_lengkap} diaktifkan."
                : "Akun {$user->nama_lengkap} dinonaktifkan."
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?User $ignore = null): array
    {
        return [
            'nipp' => ['required', 'string', 'max:30', Rule::unique('users', 'nipp')->ignore($ignore?->id)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignore?->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(self::ROLES)],
            'spesialisasi_tka' => ['nullable', 'string', 'max:50'],
            'unit_kerja_id' => ['required', 'exists:unit_kerja,id'],
            'password' => [$ignore ? 'nullable' : 'required', 'string', 'min:8'],
        ];
    }

    private function units(): Collection
    {
        return UnitKerja::query()->orderBy('nama_unit')->get(['id', 'nama_unit', 'tipe_unit']);
    }
}
