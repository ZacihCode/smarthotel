<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Tabel tamu sebagai entitas terpisah dari akun login
        Schema::create('tamus', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('nik', 20)->nullable()->unique();
            $table->string('no_hp', 25)->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->string('jenis_identitas', 20)->default('KTP');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // 2) Reservasi kini mengacu ke tamu, user_id hanya akun pemesan (boleh kosong)
        Schema::table('reservasis', function (Blueprint $table) {
            $table->foreignId('tamu_id')->nullable()->after('id')
                ->constrained('tamus')->nullOnDelete();
        });

        // 3) Pindahkan pemilik reservasi lama menjadi data tamu
        $reservasis = DB::table('reservasis')->get();

        foreach ($reservasis as $r) {
            $user = DB::table('users')->where('id', $r->user_id)->first();

            if (! $user) {
                continue;
            }

            $tamuId = DB::table('tamus')->where('email', $user->email)->value('id');

            if (! $tamuId) {
                $tamuId = DB::table('tamus')->insertGetId([
                    'nama'       => $user->name,
                    'email'      => $user->email,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('reservasis')->where('id', $r->id)->update(['tamu_id' => $tamuId]);
        }

        // 4) user_id tidak wajib lagi: tamu walk-in tidak perlu akun
        if (Schema::hasColumn('reservasis', 'user_id')) {
            DB::statement('ALTER TABLE reservasis MODIFY user_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        Schema::table('reservasis', function (Blueprint $table) {
            $table->dropForeign(['tamu_id']);
            $table->dropColumn('tamu_id');
        });

        Schema::dropIfExists('tamus');
    }
};
