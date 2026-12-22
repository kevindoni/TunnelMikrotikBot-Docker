<?php

namespace App\Http\Controllers;

use App\Rules\MatchOldPassword;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserPasswordProfileController extends Controller
{
    public function updateProfilePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', new MatchOldPassword],
            'new_password' => ['required', 'min:8', 'confirmed'],
        ]);

        $user = auth()->user();
        $user->password = Hash::make($request->new_password);
        $user->save();

        ActivityLogger::log('profile.password_changed', 'Mengganti password akun.', [
            'category' => 'profile',
            'subject' => $user,
        ]);

        return redirect()->route('profile.edit', $user)
            ->with('status', 'Password berhasil diperbarui.');
    }
}
