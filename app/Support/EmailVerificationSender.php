<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmailVerificationSender
{
    public const FAILURE_MESSAGE = 'Email gagal dikirim. Coba lagi beberapa saat lagi.';

    public function send(User $user): bool
    {
        $user->sendEmailVerificationNotification();

        return $user->verificationEmailWasSent();
    }

    public static function logFailure(User $user, Throwable $exception): void
    {
        Log::error('Email verifikasi gagal dikirim.', [
            'user_id' => $user->getKey(),
            'email_masked' => EmailHelper::mask($user->email),
            'exception_class' => $exception::class,
            'exception_message' => self::safeExceptionMessage($exception->getMessage()),
        ]);
    }

    private static function safeExceptionMessage(string $message): string
    {
        $message = preg_replace('~[a-z][a-z0-9+.-]*://[^\s<>"\']+~i', '[URL]', $message) ?? $message;
        $message = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[EMAIL]', $message) ?? $message;

        return preg_replace(
            '/((?:pass(?:word)?|secret|token|key|authorization)\s*[:=]\s*)[^\s,;]+/i',
            '$1[REDACTED]',
            $message,
        ) ?? $message;
    }
}
