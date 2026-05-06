<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTestCommand extends Command
{
    protected $signature = 'mail:test {email : Получатель тестового письма}';

    protected $description = 'Отправить тестовое письмо через текущий MAIL_MAILER (проверка SMTP и .env)';

    public function handle(): int
    {
        $to = $this->argument('email');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Некорректный email: '.$to);

            return self::FAILURE;
        }

        $mailer = config('mail.default');
        $from = config('mail.from.address');

        $this->info("Mailer: {$mailer}");
        $this->info("From: {$from}");

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->newLine();
            $this->error('Сейчас MAIL_MAILER='.$mailer.' — реальные письма НЕ отправляются.');
            $this->line('Текст письма попадёт только в storage/logs/laravel.log (или в память), не в почту.');
            $this->line('В .env на сервере выставьте MAIL_MAILER=smtp, заполните MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS, затем: php artisan config:clear');

            return self::FAILURE;
        }

        try {
            Mail::raw(
                "WoodStream — тест SMTP.\n\nВремя: ".now()->toIso8601String()."\nMailer: {$mailer}\n",
                function ($message) use ($to) {
                    $message->to($to)
                        ->subject('WoodStream: проверка почты');
                }
            );
        } catch (\Throwable $e) {
            $this->error('Ошибка отправки: '.$e->getMessage());
            $this->line($e->getTraceAsString());

            return self::FAILURE;
        }

        $this->info('Отправка выполнена. Проверьте ящик и папку «Спам».');

        return self::SUCCESS;
    }
}
