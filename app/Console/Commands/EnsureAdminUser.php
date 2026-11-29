<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class EnsureAdminUser extends Command
{
    protected $signature = 'careerup:admin {--reset-password : Replace the existing admin password with ADMIN_PASSWORD}';

    protected $description = 'Create or synchronize the CareerUp admin account';

    public function handle(): int
    {
        try {
            self::syncFromConfig((bool) $this->option('reset-password'));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Admin account synchronized.');

        return self::SUCCESS;
    }

    public static function syncFromConfig(bool $resetPassword = false): User
    {
        $adminName = config('careerup.admin.name');
        $adminEmail = config('careerup.admin.email');
        $adminPassword = config('careerup.admin.password');

        $missing = [];

        if (! is_string($adminName) || trim($adminName) === '') {
            $missing[] = 'ADMIN_NAME';
        }

        if (! is_string($adminEmail) || trim($adminEmail) === '') {
            $missing[] = 'ADMIN_EMAIL';
        }

        if (! is_string($adminPassword) || trim($adminPassword) === '') {
            $missing[] = 'ADMIN_PASSWORD';
        }

        if ($missing !== []) {
            throw new InvalidArgumentException(
                'Admin configuration is incomplete. Set non-empty values for: '.implode(', ', $missing).'.'
            );
        }

        $adminName = trim($adminName);
        $adminEmail = trim($adminEmail);
        $adminExists = User::where('email', $adminEmail)->exists();

        $attributes = [
            'name' => $adminName,
            'role' => 'admin',
            'email_verified_at' => now(),
        ];

        if (! $adminExists || $resetPassword) {
            $attributes['password'] = Hash::make($adminPassword);
        }

        return User::updateOrCreate(
            ['email' => $adminEmail],
            $attributes,
        );
    }
}
