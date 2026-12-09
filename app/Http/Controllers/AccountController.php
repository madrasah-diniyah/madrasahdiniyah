<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\User;
use App\Services\PenugasanWaliKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    const ROLE_LIST = [
        'admin' => 'Admin',
        'wali_murid' => 'Wali Kelas',
    ];

    const STATUS_LIST = ['Aktif', 'Nonaktif'];

    public function index(Request $request)
    {
        $query = User::query()->with('kelasDitugaskan');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->role !== 'Semua') {
            $query->where('role', $request->role);
        }

        if ($request->filled('status') && $request->status !== 'Semua') {
            $query->where('status', $request->status);
        }

        $accounts = $query->orderByDesc('id')->get();

        return view('akun.index', [
            'accounts' => $accounts,
            'roleList' => self::ROLE_LIST,
            'statusList' => self::STATUS_LIST,
            // Daftar kelas nyata (tingkat + rombel) beserta wali yang sedang memegangnya.
            'kelasList' => Kelas::with('wali:id,name,role,status')->orderBy('urutan')->get(),
            'search' => $request->search,
            'roleFilter' => $request->role ?? 'Semua',
            'statusFilter' => $request->status ?? 'Semua',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(array_keys(self::ROLE_LIST))],
            'status' => ['required', Rule::in(self::STATUS_LIST)],
            'kelas_id' => $this->aturanKelas($request),
        ], $this->pesan());

        $kelasId = $data['role'] === 'wali_murid' ? ($data['kelas_id'] ?? null) : null;
        unset($data['kelas_id']);

        $kelas = $kelasId ? Kelas::with('wali')->find($kelasId) : null;
        if ($kelas && ($pesan = PenugasanWaliKelas::cekKonflik(null, $kelas))) {
            return back()->withInput()->withErrors(['kelas_id' => $pesan]);
        }

        DB::transaction(function () use ($data, $kelas) {
            $user = User::create($data);

            if ($kelas) {
                PenugasanWaliKelas::pindahkan($user, $kelas);
            }
        });

        return redirect()->route('akun.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function update(Request $request, User $akun)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($akun->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($akun->id)],
            'password' => 'nullable|string|min:6',
            'role' => ['required', Rule::in(array_keys(self::ROLE_LIST))],
            'status' => ['required', Rule::in(self::STATUS_LIST)],
            'kelas_id' => $this->aturanKelas($request),
        ], $this->pesan());

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $kelasId = $data['role'] === 'wali_murid' ? ($data['kelas_id'] ?? null) : null;
        unset($data['kelas_id']);

        $kelas = $kelasId ? Kelas::with('wali')->find($kelasId) : null;
        if ($kelas && ($pesan = PenugasanWaliKelas::cekKonflik($akun, $kelas))) {
            return back()->withInput()->withErrors(['kelas_id' => $pesan]);
        }

        DB::transaction(function () use ($akun, $data, $kelas) {
            $akun->update($data);

            if ($kelas) {
                // Pindah kelas: penugasan lama dilepas, hanya satu penugasan aktif yang tersisa.
                PenugasanWaliKelas::pindahkan($akun, $kelas);
            } else {
                // Bukan Wali Kelas lagi, atau kelas dikosongkan: lepas penugasan lama.
                PenugasanWaliKelas::lepas($akun);
            }
        });

        return redirect()->route('akun.index')->with('success', 'Data akun berhasil diperbarui.');
    }

    public function destroy(User $akun)
    {
        if ($akun->id === Auth::id()) {
            return redirect()->route('akun.index')->with('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
        }

        // Penugasan kelas ikut terlepas (FK nullOnDelete), kelasnya sendiri tetap ada.
        $akun->delete();

        return redirect()->route('akun.index')->with('success', 'Akun berhasil dihapus.');
    }

    /** Kelas wajib dipilih untuk Wali Kelas yang Aktif; tepat satu kelas. */
    private function aturanKelas(Request $request): array
    {
        return [
            Rule::requiredIf(fn () => $request->input('role') === 'wali_murid' && $request->input('status') === 'Aktif'),
            'nullable',
            'integer',
            Rule::exists('kelas', 'id'),
        ];
    }

    private function pesan(): array
    {
        return [
            'kelas_id.required' => 'Pilih satu kelas untuk akun Wali Kelas.',
            'kelas_id.integer' => 'Kelas yang dipilih tidak valid.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'username.unique' => 'Username sudah dipakai akun lain.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ];
    }
}
