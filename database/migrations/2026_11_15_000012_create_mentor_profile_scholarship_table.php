<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menghubungkan alumni (mentor_profiles) dengan beasiswa yang pernah ia terima.
 * Satu alumni bisa beberapa beasiswa; satu beasiswa bisa punya beberapa alumni.
 * Dihapus otomatis kalau alumni atau beasiswanya dihapus.
 *
 * Catatan MySQL: nama indeks maksimal 64 karakter. Nama otomatis untuk indeks unik tabel ini
 * (65 karakter) ditolak MySQL, jadi dipakai nama pendek. SQLite tidak punya batas ini.
 */
return new class extends Migration
{
    private const TABLE = 'mentor_profile_scholarship';

    public function up(): void
    {
        // MySQL tidak membatalkan CREATE TABLE kalau langkah sesudahnya gagal. Kalau percobaan sebelumnya gagal di
        // tengah jalan, tabel baru yang masih kosong ini sisa percobaan itu dan aman dibuang lalu dibuat ulang.
        // Kalau sudah berisi, dianggap sudah dipakai dan dibiarkan.
        if (Schema::hasTable(self::TABLE)) {
            if (DB::table(self::TABLE)->exists()) {
                return;
            }

            Schema::drop(self::TABLE);
        }

        Schema::create(self::TABLE, function (Blueprint $table) {
            $table->id();
            $table->foreignId('mentor_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['mentor_profile_id', 'scholarship_id'], 'mps_alumni_beasiswa_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(self::TABLE);
    }
};
