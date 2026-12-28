<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Vulnerability;

/** Profile Settings: ubah data akun, warna avatar, dan kata sandi pengguna yang sedang login. */
final class ProfileController extends Controller
{
    public function index(): void
    {
        $user = User::findById(Auth::id()) ?? Auth::user() ?? [];

        view('profile/settings', [
            'pageTitle' => 'Profile Settings',
            'user'      => $user,
            'stats'     => User::stats(Auth::id()),
            'recent'    => Vulnerability::recentByUser(Auth::id(), 5),
            'colors'    => avatar_colors(),
        ]);
    }

    public function update(): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $data = post_input(['name', 'username', 'email', 'avatar_color']);
        $validator = new Validator($data, [
            'name'         => 'required|min:3|max:100',
            'username'     => 'required|min:3|max:50|unique:users,username,' . Auth::id(),
            'email'        => 'required|email|max:120|unique:users,email,' . Auth::id(),
            'avatar_color' => 'required|in:' . implode(',', avatar_colors()),
        ]);
        $validator->validate();

        if ($validator->errors() !== []) {
            redirect_back_with_errors('/profile', $validator->errors(), $data);
        }

        User::updateProfile(Auth::id(), $data);
        Auth::refresh(User::findById(Auth::id()) ?? Auth::user());
        ActivityLog::log('update', 'user', Auth::id(), 'Memperbarui profil akun');
        flash('success', 'Profil berhasil diperbarui.');
        redirect('/profile');
    }

    public function updatePassword(): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $data = post_input(['current_password', 'new_password', 'new_password_confirmation']);
        $validator = new Validator($data, [
            'current_password' => 'required',
            'new_password'     => 'required|min:8|confirmed',
        ], [
            'new_password.min'       => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);
        $validator->validate();

        // User::findById sengaja tidak mengambil kolom password, jadi hash diambil lewat username.
        $user = User::findByIdentifier((string) (Auth::user()['username'] ?? ''));
        $errors = $validator->errors();
        if ($user === null || !password_verify($data['current_password'], (string) ($user['password'] ?? ''))) {
            $errors['current_password'] = 'Kata sandi saat ini salah.';
        }

        if ($errors !== []) {
            redirect_back_with_errors('/profile', $errors, []);
        }

        User::updatePassword(Auth::id(), password_hash($data['new_password'], PASSWORD_DEFAULT));
        ActivityLog::log('update', 'user', Auth::id(), 'Mengubah kata sandi');
        flash('success', 'Kata sandi berhasil diubah. Gunakan kata sandi baru pada login berikutnya.');
        redirect('/profile');
    }
}
