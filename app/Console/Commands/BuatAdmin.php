<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'tpaq:buat-admin';

    protected $description = 'Membuat akun admin (untuk komputer lokal)';

    public function handle(): int
    {
        $nama = $this->ask('Nama lengkap');
        $username = $this->ask('Username');
        if (User::where('username', $username)->exists()) {
            $this->error('Username sudah dipakai.');

            return self::FAILURE;
        }
        $password = $this->secret('Password (minimal 8 karakter)');
        if (strlen((string) $password) < 8) {
            $this->error('Password terlalu pendek.');

            return self::FAILURE;
        }

        User::create(['nama' => $nama, 'username' => $username, 'password' => $password, 'is_admin' => true, 'aktif' => true]);
        $this->info('Akun admin dibuat.');

        return self::SUCCESS;
    }
}
