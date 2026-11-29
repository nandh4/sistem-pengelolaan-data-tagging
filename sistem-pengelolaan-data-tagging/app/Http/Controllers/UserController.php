<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Mencatat aktivitas user ke tabel lama.
     * Tetap dipertahankan untuk fitur Data Terakhir Diperbarui.
     */
    private function recordActivity($user, $activity, $description)
    {
        DB::table('user_activities')->insert([
            'user_id' => $user->id,
            'activity' => $activity,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Mencatat aktivitas user ke tabel riwayat gabungan.
     */
    private function recordUnifiedActivity($user, $activity, $description, $changes = null)
    {
        DB::table('activity_logs')->insert([
            'actor_id' => auth()->id(),
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'activity' => $activity,
            'description' => $description,
            'changes' => $changes !== null
                ? json_encode($changes, JSON_UNESCAPED_UNICODE)
                : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Menampilkan seluruh data user.
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Waktu aktivitas terakhir
        $lastUpdated = DB::table('user_activities')
            ->latest('created_at')
            ->value('created_at');

        // Filter berdasarkan role
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Pencarian nama atau username
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('username', 'like', '%' . $search . '%');
            });
        }

        // Daftar user dengan pagination
        $users = $query->orderBy('created_at', 'asc')
            ->paginate(20)
            ->withQueryString();

        // Mengambil pilihan role yang tersedia
        $roles = User::select('role')
            ->distinct()
            ->orderBy('role')
            ->pluck('role');

        return view('user.index', compact(
            'users',
            'roles',
            'lastUpdated'
        ));
    }

    /**
     * Menampilkan form tambah user.
     */
    public function create()
    {
        return view('user.create');
    }

    /**
     * Menyimpan user baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'unique:users,username'
            ],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'operator'])],
        ], [
            'name.required' => 'Nama lengkap wajib diisi',
            'username.required' => 'Username wajib diisi',
            'username.unique' => 'Username sudah digunakan',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'role.required' => 'Role wajib dipilih',
            'role.in' => 'Role yang dipilih tidak valid',
        ]);

        // Mengamankan password dengan hash
        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        // Mencatat aktivitas ke tabel lama
        $this->recordActivity(
            $user,
            'created',
            'Data user ditambahkan'
        );

        // Mencatat aktivitas ke tabel riwayat gabungan
        $this->recordUnifiedActivity(
            $user,
            'created',
            'Pengguna baru ditambahkan',
            [
                'new' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'role' => $user->role,
                ]
            ]
        );

        return redirect()
            ->route('user.index')
            ->with('success', 'Data user berhasil ditambahkan');
    }

    /**
     * Menampilkan form edit user.
     */
    public function edit($id)
    {
        $user = User::findOrFail($id);

        $recordLastUpdated = $user->updated_at ?? $user->created_at;

        return view('user.edit', compact(
            'user',
            'recordLastUpdated'
        ));
    }

    /**
     * Memperbarui data user.
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Mengambil data lama sebelum diperbarui
        $dataLama = [
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
        ];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:admin,operator',
        ]);

        // Menandai apakah password ikut diperbarui
        $passwordBerubah = !empty($validated['password']);

        // Password hanya diperbarui jika kolom diisi
        if ($passwordBerubah) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        // Mencatat aktivitas ke tabel lama
        $this->recordActivity(
            $user,
            'updated',
            'Data user diperbarui'
        );

        // Membandingkan data lama dan data baru
        $changes = [];

        foreach ($dataLama as $field => $oldValue) {
            $newValue = $user->$field;

            if ((string) $oldValue !== (string) $newValue) {
                $changes[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        // Password hanya dicatat status perubahannya, bukan nilainya
        if ($passwordBerubah) {
            $changes['password'] = [
                'old' => 'Password sebelumnya',
                'new' => 'Password diperbarui',
            ];
        }

        // Mencatat aktivitas ke tabel riwayat gabungan
        $this->recordUnifiedActivity(
            $user,
            'updated',
            'Data pengguna diperbarui',
            $changes
        );

        return redirect()
            ->route('user.index')
            ->with('success', 'Data user berhasil diperbarui');
    }

    /**
     * Menghapus user.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Mencegah admin menghapus akun sendiri
        if (auth()->id() === $user->id) {
            return redirect()
                ->route('user.index')
                ->with('error', 'Kamu tidak dapat menghapus akun sendiri');
        }

        // Menyimpan informasi user sebelum dihapus
        $dataLama = [
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
        ];

        // Catat aktivitas ke tabel lama
        $this->recordActivity(
            $user,
            'deleted',
            'Data user dihapus'
        );

        // Catat aktivitas ke tabel riwayat gabungan
        $this->recordUnifiedActivity(
            $user,
            'deleted',
            'Pengguna dihapus',
            [
                'old' => $dataLama
            ]
        );

        $user->delete();

        return redirect()
            ->route('user.index')
            ->with('success', 'Data user berhasil dihapus');
    }

    /**
     * Menampilkan form reset password user.
     */
    public function resetPasswordForm($id)
    {
        $user = User::findOrFail($id);

        $recordLastUpdated = $user->updated_at ?? $user->created_at;

        return view('user.reset-pw', compact(
            'user',
            'recordLastUpdated'
        ));
    }

    /**
     * Memproses reset password user.
     */
    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sesuai',
        ]);

        // Mengamankan password baru dengan hash
        $user->password = Hash::make($validated['password']);
        $user->save();

        // Mencatat aktivitas ke tabel lama
        $this->recordActivity(
            $user,
            'password_reset',
            'Password akun direset oleh admin'
        );

        // Mencatat aktivitas ke tabel riwayat gabungan
        // Tidak menyimpan nilai password
        $this->recordUnifiedActivity(
            $user,
            'password_reset',
            'Password akun direset',
            [
                'password' => 'Password berhasil diperbarui'
            ]
        );

        return redirect()
            ->route('user.index')
            ->with('success', 'Password akun ' . $user->name . ' berhasil direset.');
    }
}
