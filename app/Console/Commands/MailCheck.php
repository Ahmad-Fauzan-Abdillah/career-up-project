<?php

namespace App\Console\Commands;

use App\Support\EmailHelper;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;

class MailCheck extends Command
{
    protected $signature = 'careerup:mail-check';

    protected $description = 'Tampilkan konfigurasi email CareerUp tanpa membuka kredensial';

    public function handle(): int
    {
        $mailer = (string) config('mail.default');
        $mailerConfig = config("mail.mailers.{$mailer}", []);
        $host = $mailerConfig['host'] ?? config('mail.mailers.smtp.host');
        $port = $mailerConfig['port'] ?? config('mail.mailers.smtp.port');
        $smtpHost = config('mail.mailers.smtp.host');
        $username = config('mail.mailers.smtp.username');
        $password = config('mail.mailers.smtp.password');
        $fromAddress = config('mail.from.address');

        if (is_string($host) && str_contains($host, '://')) {
            $host = parse_url($host, PHP_URL_HOST) ?: '(tidak tersedia)';
        }

        $this->line('Mailer: '.$mailer);
        $this->line('Host: '.($host ?: '(tidak tersedia)'));
        $this->line('Port: '.($port ?? '(tidak tersedia)'));
        $maskedFrom = is_string($fromAddress) && substr_count($fromAddress, '@') === 1
            ? EmailHelper::mask($fromAddress)
            : '(kosong atau format tidak valid)';
        $this->line('Pengirim: '.$maskedFrom);
        $appUrl = preg_replace('#(://)[^/@]+@#', '$1[REDACTED]@', (string) config('app.url'));
        $this->line('APP_URL: '.$appUrl);
        $this->line('Environment: '.app()->environment());
        $this->line('QUEUE_CONNECTION: '.config('queue.default'));

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("PERINGATAN: mailer '{$mailer}' tidak mengirim email ke kotak masuk.");
        }

        if ($this->isMissingOrExample($username)) {
            $this->warn('PERINGATAN: MAIL_USERNAME kosong atau masih berisi teks contoh.');
        }

        if ($this->isMissingOrExample($password)) {
            $this->warn('PERINGATAN: MAIL_PASSWORD kosong atau masih berisi teks contoh.');
        }

        if (
            is_string($smtpHost)
            && strtolower($smtpHost) === 'smtp.gmail.com'
            && is_string($username)
            && is_string($fromAddress)
            && strtolower(trim($username)) !== strtolower(trim($fromAddress))
        ) {
            $this->warn('PERINGATAN: MAIL_FROM_ADDRESS berbeda dari MAIL_USERNAME untuk smtp.gmail.com.');
        }

        if (app()->isProduction() && $this->isLocalUrl((string) config('app.url'))) {
            $this->warn('PERINGATAN: APP_URL masih menggunakan host lokal pada environment production.');
        }

        if (is_subclass_of(VerifyEmail::class, ShouldQueue::class)) {
            $this->warn('PERINGATAN: notifikasi verifikasi email masih mengimplementasikan ShouldQueue.');
        }

        return self::SUCCESS;
    }

    private function isMissingOrExample(mixed $value): bool
    {
        if (! is_string($value) || trim($value) === '') {
            return true;
        }

        $value = strtolower($value);

        return str_contains($value, 'alamat-gmail-anda') || str_contains($value, 'app-password');
    }

    private function isLocalUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === 'localhost'
            || $host === '127.0.0.1'
            || $host === '::1'
            || ! str_contains($host, '.')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.localhost');
    }
}
