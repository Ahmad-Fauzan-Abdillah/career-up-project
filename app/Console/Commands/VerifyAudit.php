<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EmailHelper;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerifyAudit extends Command
{
    protected $signature = 'careerup:verify-audit {email}';

    protected $description = 'Audit status verifikasi email tanpa menampilkan token atau URL';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        $this->line('Pengguna ditemukan: '.($user ? 'ya' : 'tidak'));
        $this->line('ID: '.($user?->getKey() ?? '(tidak ada)'));
        $address = $user?->email ?? $email;
        $maskedEmail = substr_count($address, '@') === 1
            ? EmailHelper::mask($address)
            : '(format tidak valid)';
        $this->line('Email: '.$maskedEmail);
        $this->line('Status verifikasi: '.($user?->hasVerifiedEmail() ? 'terverifikasi' : ($user ? 'belum terverifikasi' : 'tidak diketahui')));
        $this->line('Dibuat: '.($user?->created_at?->toDateTimeString() ?? '(tidak tersedia)'));
        $this->line('Mailer: '.config('mail.default'));
        $this->line('Queue default: '.config('queue.default'));
        $this->line('Baris jobs: '.$this->tableCount('jobs'));
        $this->line('Baris failed_jobs: '.$this->tableCount('failed_jobs'));
        $this->line('Notifikasi verifikasi memakai antrean: '.(is_subclass_of(VerifyEmail::class, ShouldQueue::class) ? 'ya' : 'tidak'));

        if (! $user) {
            $diagnosis = 'Tidak ada akun dengan alamat email tersebut.';
        } elseif ($user->hasVerifiedEmail()) {
            $diagnosis = 'Email akun ini sudah terverifikasi.';
        } elseif (in_array(config('mail.default'), ['log', 'array'], true)) {
            $diagnosis = 'Akun belum terverifikasi dan mailer tidak mengirim ke kotak masuk; periksa log atau konfigurasi mailer.';
        } else {
            $diagnosis = 'Akun belum terverifikasi; pengiriman verifikasi berjalan langsung, periksa konfigurasi SMTP dan log aplikasi.';
        }

        $this->info('Diagnosis: '.$diagnosis);

        return self::SUCCESS;
    }

    private function tableCount(string $table): string
    {
        return Schema::hasTable($table) ? (string) DB::table($table)->count() : 'tabel tidak tersedia';
    }
}
