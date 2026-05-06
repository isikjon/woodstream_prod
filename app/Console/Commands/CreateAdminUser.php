<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create';
    protected $description = 'Create admin user with full access';

    public function handle()
    {
        $email = (string) $this->ask('Admin email', 'admin@example.com');
        $password = (string) $this->secret('Admin password');
        $name = (string) $this->ask('Admin name', 'Admin');

        if ($password === '') {
            $this->error('Password is required.');

            return Command::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->update([
                'name' => $name,
                'password' => Hash::make($password),
                'is_admin' => true,
            ]);
            $this->info('✅ Администратор обновлен!');
        } else {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'is_admin' => true,
            ]);
            $this->info('✅ Администратор создан!');
        }

        $this->newLine();
        $this->info('📧 Email: ' . $email);
        $this->info('🔑 Password: ' . $password);
        $this->info('👤 Name: ' . $name);
        $this->info('🔐 Admin: Да (полный доступ)');
        $this->newLine();
        $this->info('🌐 Админ-панель: /admin');

        return Command::SUCCESS;
    }
}
