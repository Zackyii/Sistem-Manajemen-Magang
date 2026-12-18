<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        // 1. Rename Statistik & Tata Kelola SPBE -> Bidang Data dan Statistik (keep existing ID)
        $statistikExists = DB::table('bidang')
            ->where('nama_bidang', 'Bidang Data dan Statistik')
            ->exists();

        if (! $statistikExists) {
            DB::table('bidang')
                ->where('nama_bidang', 'Statistik & Tata Kelola SPBE')
                ->update([
                    'nama_bidang' => 'Bidang Data dan Statistik',
                    'kuota' => 8,
                    'updated_at' => $now,
                ]);
        }

        // 2. Standardize IKP name if still using '&'
        $ikpStandardExists = DB::table('bidang')
            ->where('nama_bidang', 'Informasi dan Komunikasi Publik (IKP)')
            ->exists();

        if (! $ikpStandardExists) {
            DB::table('bidang')
                ->where('nama_bidang', 'Informasi & Komunikasi Publik (IKP)')
                ->update([
                    'nama_bidang' => 'Informasi dan Komunikasi Publik (IKP)',
                    'kuota' => 8,
                    'updated_at' => $now,
                ]);
        }

        // 3. Add Bidang Persandian dan Keamanan Informasi (idempotent)
        $persandianExists = DB::table('bidang')
            ->where('nama_bidang', 'Bidang Persandian dan Keamanan Informasi')
            ->exists();

        if (! $persandianExists) {
            DB::table('bidang')->insert([
                'nama_bidang' => 'Bidang Persandian dan Keamanan Informasi',
                'deskripsi' => 'Pengelolaan keamanan informasi, persandian daerah, dan perlindungan aset siber pemerintah provinsi.',
                'kuota' => 8,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $now = now();

        DB::table('bidang')
            ->where('nama_bidang', 'Bidang Data dan Statistik')
            ->update([
                'nama_bidang' => 'Statistik & Tata Kelola SPBE',
                'kuota' => 6,
                'updated_at' => $now,
            ]);

        DB::table('bidang')
            ->where('nama_bidang', 'Informasi dan Komunikasi Publik (IKP)')
            ->update([
                'nama_bidang' => 'Informasi & Komunikasi Publik (IKP)',
                'updated_at' => $now,
            ]);

        // Only remove Persandian if it has no related historical records
        $persandian = DB::table('bidang')
            ->where('nama_bidang', 'Bidang Persandian dan Keamanan Informasi')
            ->first();

        if ($persandian) {
            $hasRelations = DB::table('mahasiswas')->where('bidang_id', $persandian->id)->exists()
                || DB::table('mentors')->where('bidang_id', $persandian->id)->exists()
                || DB::table('pengumuman')->where('bidang_id', $persandian->id)->exists()
                || DB::table('survey')->where('bidang_id', $persandian->id)->exists();

            if (! $hasRelations) {
                DB::table('bidang')->where('id', $persandian->id)->delete();
            }
        }
    }
};
