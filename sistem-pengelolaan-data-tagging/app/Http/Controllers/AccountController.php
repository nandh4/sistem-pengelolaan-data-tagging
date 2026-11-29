<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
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
     * Menampilkan halaman pengaturan akun.
     */
    public function settings()
    {
        $user = auth()->user();

        $recordLastUpdated = $user->updated_at ?? $user->created_at;

        return view('user.settings', compact(
            'user',
            'recordLastUpdated'
        ));
    }

    /**
     * Memperbarui pengaturan akun pengguna.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],

            'current_password' => [
                'nullable',
                'required_with:password',
                'string',
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],

        ], [
            'name.required' => 'Nama lengkap wajib diisi',

            'username.required' => 'Username wajib diisi',
            'username.unique' => 'Username sudah digunakan',

            'current_password.required_with' =>
                'Password saat ini wajib diisi jika ingin mengganti password',

            'password.min' => 'Password baru minimal 8 karakter',

            'password.confirmed' =>
                'Konfirmasi password baru tidak sesuai',
        ]);

        // Password hanya diperiksa jika password baru diisi.
        if ($request->filled('password')) {

            // Memeriksa apakah password lama benar.
            if (!Hash::check(
                $request->input('current_password', ''),
                $user->password
            )) {
                return back()
                    ->withErrors([
                        'current_password' => 'Password saat ini tidak sesuai',
                    ])
                    ->withInput($request->except([
                        'current_password',
                        'password',
                        'password_confirmation',
                    ]));
            }

            // Menyimpan password baru dalam bentuk hash.
            $user->password = Hash::make($validated['password']);

            // Mencatat waktu perubahan password.
            $user->password_changed_at = now();
        }

        // Memperbarui nama dan username.
        $user->name = $validated['name'];
        $user->username = $validated['username'];

        $user->save();

        $this->recordActivity(
            $user,
            'updated',
            'Pengaturan akun diperbarui'
        );

        return redirect()
            ->route('user.settings')
            ->with('success', 'Pengaturan akun berhasil diperbarui');
    }
}
