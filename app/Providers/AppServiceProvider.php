<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Bridge\Mailjet\Transport\MailjetTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        Mail::extend('mailjet', function (array $config) {
            $factory = new MailjetTransportFactory(
                new EventDispatcher,
                HttpClient::create()
            );

            return $factory->create(new Dsn(
                'mailjet+api',
                'default',
                (string) ($config['key'] ?? ''),
                (string) ($config['secret'] ?? '')
            ));
        });

        $passwordResetUrl = static function ($notifiable, string $token): string {
            $template = (string) config('mail.password_reset.frontend_url', '');
            if ($template === '') {
                return rtrim((string) config('app.url'), '/').'/reset-password?token='.rawurlencode($token).'&email='.rawurlencode($notifiable->email);
            }

            return str_replace(
                ['{token}', '{email}'],
                [rawurlencode($token), rawurlencode($notifiable->email)],
                $template
            );
        };

        ResetPassword::createUrlUsing($passwordResetUrl);

        ResetPassword::toMailUsing(function ($notifiable, string $token) use ($passwordResetUrl) {
            $url = $passwordResetUrl($notifiable, $token);
            $expire = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
            $app = config('app.name', 'Workplace');

            return (new MailMessage)
                ->subject('Reset your '.$app.' password')
                ->greeting('Hello '.($notifiable->name ?: 'there').',')
                ->line('We received a request to reset the password for your account.')
                ->action('Choose a new password', $url)
                ->line('This link expires in '.$expire.' minutes. If you did not request a reset, you can ignore this email.')
                ->salutation('Thanks, '.$app);
        });
    }
}
