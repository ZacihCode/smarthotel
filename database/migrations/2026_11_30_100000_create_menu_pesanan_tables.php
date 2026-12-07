<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) KAMAR: tambah qr_token + status hunian
        Schema::table('kamars', function (Blueprint $table) {
            $table->string('qr_token', 64)->nullable()->unique()->after('foto');
            $table->enum('status', ['available', 'occupied', 'maintenance'])
                ->default('available')->after('qr_token');
            $table->string('nomor_kamar', 20)->nullable()->after('nama_kamar');
        });

        // 2) RESERVASI: kaitkan ke petugas yang memproses + total tagihan
        Schema::table('reservasis', function (Blueprint $table) {
            $table->dateTime('waktu_check_in')->nullable()->after('status');
            $table->dateTime('waktu_check_out')->nullable()->after('waktu_check_in');
            $table->unsignedInteger('total_pesanan')->default(0)->after('total_harga');
            $table->unsignedInteger('total_tagihan')->default(0)->after('total_pesanan');
        });

        // 3) MENU MAKANAN
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('nama_menu');
            $table->string('kategori', 50)->default('Makanan');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('harga');
            $table->string('foto')->nullable();
            $table->boolean('tersedia')->default(true);
            $table->timestamps();
        });

        // 4) PESANAN MAKANAN
        //    reservasi_id dipakai untuk menggabungkan tagihan saat check-out
        Schema::create('pesanans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pesanan', 40)->unique();
            $table->foreignId('kamar_id')->constrained('kamars')->cascadeOnUpdate();
            $table->foreignId('reservasi_id')->nullable()
                ->constrained('reservasis')->nullOnDelete();
            $table->string('nama_tamu')->nullable();
            $table->unsignedInteger('total_harga')->default(0);
            $table->enum('status', ['pending', 'preparing', 'ready', 'delivered'])
                ->default('pending');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // 5) DETAIL PESANAN
        Schema::create('pesanan_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanans')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menus');
            $table->string('nama_menu');   // snapshot: harga menu bisa berubah
            $table->unsignedInteger('harga');
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });

        // 6) LOG API (bukti pertukaran data untuk laporan integrasi)
        Schema::create('api_logs', function (Blueprint $table) {
            $table->id();
            $table->string('method', 10);
            $table->string('endpoint', 255);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->string('sumber', 50)->nullable(); // HMS / KDS
            $table->unsignedInteger('durasi_ms')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_logs');
        Schema::dropIfExists('pesanan_details');
        Schema::dropIfExists('pesanans');
        Schema::dropIfExists('menus');

        Schema::table('reservasis', function (Blueprint $table) {
            $table->dropColumn(['waktu_check_in', 'waktu_check_out', 'total_pesanan', 'total_tagihan']);
        });

        Schema::table('kamars', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn(['qr_token', 'status', 'nomor_kamar']);
        });
    }
};
