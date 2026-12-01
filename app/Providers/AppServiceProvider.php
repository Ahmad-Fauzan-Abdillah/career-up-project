<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\Subscription;
use App\Observers\ApplicationObserver;
use App\Observers\JobListingObserver;
use App\Observers\SubscriptionObserver;
use App\Payments\ManualPaymentGateway;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, ManualPaymentGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        App::setLocale('id');
        Model::preventLazyLoading(! $this->app->isProduction());

        VerifyEmail::toMailUsing(function ($notifiable, string $url): MailMessage {
            return (new MailMessage)
                ->subject('Verifikasi email CareerUp')
                ->greeting('Halo, '.$notifiable->name.'!')
                ->line('Terima kasih sudah mendaftar di CareerUp. Klik tombol di bawah untuk memverifikasi emailmu agar bisa mulai melamar.')
                ->action('Verifikasi email', $url)
                ->line('Link ini berlaku 60 menit.')
                ->line('Abaikan email ini jika kamu tidak membuat akun di CareerUp.')
                ->salutation('Salam, Tim CareerUp');
        });

        ResetPassword::toMailUsing(function ($notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Atur ulang kata sandi CareerUp')
                ->greeting('Halo, '.$notifiable->name.'!')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun CareerUp-mu.')
                ->action('Atur ulang kata sandi', $url)
                ->line('Link ini berlaku 60 menit.')
                ->line('Abaikan email ini jika kamu tidak meminta pengaturan ulang kata sandi.')
                ->salutation('Salam, Tim CareerUp');
        });

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(10)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        Application::observe(ApplicationObserver::class);
        JobListing::observe(JobListingObserver::class);
        Subscription::observe(SubscriptionObserver::class);
    }
}
