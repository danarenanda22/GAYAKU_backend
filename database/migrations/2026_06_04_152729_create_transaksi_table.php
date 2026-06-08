<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('transaksi_id');

            // Foreign key ke tabel users (users.id)
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');

            $table->json('data_penerima');
            $table->string('metode_pembayaran');
            $table->json('ringkasan_pesanan');
            $table->enum('status', [
                'pending',
                'dibayar',
                'diproses',
                'dikirim',
                'selesai',
                'dibatalkan'
            ])->default('pending');

            $table->string('kode_transaksi')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};