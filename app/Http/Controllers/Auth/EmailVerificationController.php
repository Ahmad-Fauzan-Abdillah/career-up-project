<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\EmailHelper;
use App\Support\EmailVerificationSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class EmailVerificationController extends Controller
{
    public function resend(Request $request, EmailVerificationSender $verificationSender): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('beranda')->with('status', 'Emailmu sudah terverifikasi.');
        }

        $userId = (string) $user->getAuthIdentifier();
        $minuteKey = 'verification-resend:minute:'.$userId;
        $dailyKey = 'verification-resend:daily:'.$userId.':'.now()->toDateString();

        if (RateLimiter::tooManyAttempts($minuteKey, 1)) {
            return $this->throttledResponse(RateLimiter::availableIn($minuteKey), 'Tunggu');
        }

        if (RateLimiter::tooManyAttempts($dailyKey, 5)) {
            return $this->throttledResponse(
                RateLimiter::availableIn($dailyKey),
                'Batas kirim ulang hari ini tercapai. Coba lagi dalam',
            );
        }

        $secondsUntilEndOfDay = max(1, (int) now()->diffInSeconds(now()->endOfDay()));
        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($dailyKey, $secondsUntilEndOfDay);

        $sent = $verificationSender->send($user);
        $redirect = back()
            ->with('verification_email_sent', $sent)
            ->with('verification_cooldown', 60);

        return $sent
            ? $redirect->with('status', 'Link verifikasi dikirim ke '.EmailHelper::mask($user->email).'.')
            : $redirect->with('error', EmailVerificationSender::FAILURE_MESSAGE);
    }

    private function throttledResponse(int $seconds, string $prefix): RedirectResponse
    {
        $seconds = max(1, $seconds);
        $wait = $seconds >= 3600
            ? intdiv($seconds, 3600).' jam '.intdiv($seconds % 3600, 60).' menit'
            : ($seconds >= 60
                ? intdiv($seconds, 60).' menit '.($seconds % 60).' detik'
                : $seconds.' detik');

        return back()
            ->with('error', "{$prefix} {$wait}.")
            ->with('verification_email_sent', false)
            ->with('verification_cooldown', $seconds);
    }
}
