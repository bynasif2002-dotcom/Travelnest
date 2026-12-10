<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class SuperAdminPasswordController extends Controller
{
    public function requestForm()
    {
        return view('auth.super-admin-login', ['mode' => 'forgot']);
    }

    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if ($user?->isSuperAdmin() && $user->status === 'active') {
            Password::broker('users')->sendResetLink(
                ['email' => $user->email],
                function (User $eligibleUser, string $token) {
                    if (!$eligibleUser->isSuperAdmin() || $eligibleUser->status !== 'active') {
                        return Password::INVALID_USER;
                    }

                    $eligibleUser->sendPasswordResetNotification($token);

                    return Password::RESET_LINK_SENT;
                }
            );
        }

        return back()->with(
            'status',
            'If that email belongs to an active Super Admin account, password reset instructions will be sent.'
        );
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.super-admin-login', [
            'mode' => 'reset',
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:16', 'confirmed'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        if (!$user?->isSuperAdmin() || $user->status !== 'active') {
            return back()
                ->withErrors(['email' => 'This password reset link is invalid or expired.'])
                ->withInput($request->only('email'));
        }

        $status = Password::broker('users')->reset($data, function (User $resetUser, string $password) {
            abort_unless($resetUser->isSuperAdmin() && $resetUser->status === 'active', 403);

            $resetUser->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($resetUser));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('super-admin.login')
                ->with('status', 'Your password has been updated. Sign in with your new password.');
        }

        return back()
            ->withErrors(['email' => 'This password reset link is invalid, expired, or has already been used.'])
            ->withInput($request->only('email'));
    }
}
