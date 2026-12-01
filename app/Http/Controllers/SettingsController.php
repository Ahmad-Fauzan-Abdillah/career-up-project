<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateEmailRequest;
use App\Http\Requests\UpdateNotificationPreferenceRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Support\EmailHelper;
use App\Support\EmailVerificationSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('pages.pengaturan', [
            'user' => auth()->user(),
        ]);
    }

    public function editPassword(): View
    {
        return view('pages.pengaturan-password');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('new_password')),
        ]);

        return redirect()->route('pengaturan.index')
            ->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function verificationNotice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('beranda');
        }

        return view('pages.pengaturan-email', [
            'user' => $user,
            'maskedEmail' => EmailHelper::mask($user->email),
            'emailSuggestion' => session('email_suggestion') ?? EmailHelper::suggestEmail($user->email),
        ]);
    }

    public function emailStatus(): View
    {
        $user = auth()->user();

        return view('pages.pengaturan-email', [
            'user' => $user,
            'maskedEmail' => EmailHelper::mask($user->email),
            'emailSuggestion' => session('email_suggestion') ?? EmailHelper::suggestEmail($user->email),
        ]);
    }

    public function updateEmail(UpdateEmailRequest $request, EmailVerificationSender $verificationSender): RedirectResponse
    {
        $user = $request->user();
        $newEmail = $request->validated('email');

        $user->forceFill([
            'email' => $newEmail,
            'email_verified_at' => null,
        ])->save();

        $sent = $verificationSender->send($user);

        $redirect = redirect()->route('verification.notice')
            ->with('verification_email_sent', $sent);

        if ($sent) {
            $redirect->with('status', 'Link verifikasi dikirim ke '.EmailHelper::mask($newEmail).'.')
                ->with('verification_cooldown', 60);
        } else {
            $redirect->with('error', EmailVerificationSender::FAILURE_MESSAGE);
        }

        if ($suggestion = EmailHelper::suggestEmail($newEmail)) {
            $redirect->with('email_suggestion', $suggestion);
        }

        return $redirect;
    }

    public function updateNotificationPreference(UpdateNotificationPreferenceRequest $request): JsonResponse
    {
        $request->user()->update([
            'is_notification_active' => $request->validated('is_notification_active'),
        ]);

        return response()->json([
            'is_notification_active' => $request->user()->fresh()->is_notification_active,
        ]);
    }
}
