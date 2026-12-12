<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        // SQLite hanya dipakai di komputer lokal. "php artisan serve" di Windows tidak meneruskan
        // variabel TEMP, sehingga SQLite gagal membuat file sementara di tengah transaksi.
        // Simpan file sementara di memori. Tidak berpengaruh pada MySQL di hosting.
        $this->app['events']->listen(\Illuminate\Database\Events\ConnectionEstablished::class, function ($e) {
            if ($e->connection->getDriverName() === 'sqlite') {
                $e->connection->statement('PRAGMA temp_store = MEMORY');
            }
        });
    }
}
