<?php

use App\Models\Admin;
use App\Models\Bidang;
use App\Models\Kehadiran;
use App\Models\Mahasiswa;
use App\Models\Mentor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createTestImageBase64(string $type = 'png', int $width = 100, int $height = 100): string
{
    $img = imagecreatetruecolor($width, $height);
    ob_start();
    if ($type === 'jpeg' || $type === 'jpg') {
        imagejpeg($img);
        $mime = 'image/jpeg';
    } else {
        imagepng($img);
        $mime = 'image/png';
    }
    $raw = ob_get_clean();
    imagedestroy($img);

    return 'data:'.$mime.';base64,'.base64_encode($raw);
}

function setupMahasiswaWithBidang(string $username = 'mhs_checkout_test'): array
{
    $bidang = Bidang::create(['nama_bidang' => 'APTIKA '.uniqid(), 'kuota' => 10]);

    $user = User::create([
        'username' => $username,
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);

    $mahasiswa = Mahasiswa::create([
        'user_id' => $user->id,
        'bidang_id' => $bidang->id,
        'nama' => 'Mahasiswa Test '.uniqid(),
        'nim' => 'NIM'.rand(1000, 9999),
        'asal_universitas' => 'Universitas Airlangga',
        'program_studi' => 'Sistem Informasi',
        'status_verifikasi' => 'disetujui',
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addMonths(3)->toDateString(),
    ]);

    return [$user, $mahasiswa, $bidang];
}

function setupMentorForBidang(Bidang $bidang, string $username = 'mentor_checkout_test'): array
{
    $user = User::create([
        'username' => $username,
        'password' => 'password123',
        'role' => 'mentor',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);

    $mentor = Mentor::create([
        'user_id' => $user->id,
        'bidang_id' => $bidang->id,
        'nama' => 'Mentor Pembimbing '.uniqid(),
        'nip' => 'NIP'.rand(10000, 99999),
    ]);

    return [$user, $mentor];
}

// 1. Mahasiswa cannot checkout before 15:00 WIB
test('1. mahasiswa cannot checkout before 1500 WIB', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 14:45:00'));
    [$user, $mahasiswa] = setupMahasiswaWithBidang('mhs_early');

    Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:30:00',
        'status' => 'hadir',
        'status_checkout' => 'not_checked_out',
    ]);

    $response = $this->actingAs($user)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('png'),
    ]);

    $response->assertSessionHasErrors('presensi');
    $kehadiran = Kehadiran::where('mahasiswa_id', $mahasiswa->id)->whereDate('tanggal', today())->first();
    expect($kehadiran->waktu_keluar)->toBeNull();
    expect($kehadiran->status_checkout)->toBe('not_checked_out');

    Carbon::setTestNow();
});

// 2. Mahasiswa can checkout normal between 15:00 and 17:00 WIB
test('2. mahasiswa can checkout normal between 1500 and 1700 WIB', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 16:15:00'));
    [$user, $mahasiswa] = setupMahasiswaWithBidang('mhs_normal');

    Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:45:00',
        'status' => 'hadir',
        'status_checkout' => 'not_checked_out',
    ]);

    $response = $this->actingAs($user)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('jpeg'),
        'koordinat_lat_checkout' => -7.3156,
        'koordinat_lng_checkout' => 112.7291,
        'nama_lokasi_checkout' => 'Diskominfo Prov. Jatim',
    ]);

    $response->assertRedirect(route('mahasiswa.presensi.index'));
    $response->assertSessionHas('success');

    $kehadiran = Kehadiran::where('mahasiswa_id', $mahasiswa->id)->whereDate('tanggal', today())->first();
    expect($kehadiran->waktu_keluar)->toBe('16:15:00');
    expect($kehadiran->status_checkout)->toBe('normal');
    expect($kehadiran->foto_checkout)->not->toBeNull();
    expect(Storage::disk('local')->exists($kehadiran->foto_checkout))->toBeTrue();

    Carbon::setTestNow();
});

// 3. Mahasiswa can submit late checkout between 17:00 and 21:00 WIB with reason and photo
test('3. mahasiswa can submit late checkout between 1700 and 2100 WIB with reason and photo', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 18:30:00'));
    [$user, $mahasiswa] = setupMahasiswaWithBidang('mhs_late');

    Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:50:00',
        'status' => 'hadir',
        'status_checkout' => 'not_checked_out',
    ]);

    $response = $this->actingAs($user)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('png'),
        'alasan_checkout_terlambat' => 'Menyelesaikan debugging modul integrasi SPBE lembur bersama tim bidang.',
    ]);

    $response->assertRedirect(route('mahasiswa.presensi.index'));
    $response->assertSessionHas('success');

    $kehadiran = Kehadiran::where('mahasiswa_id', $mahasiswa->id)->whereDate('tanggal', today())->first();
    expect($kehadiran->waktu_keluar)->toBe('18:30:00');
    expect($kehadiran->status_checkout)->toBe('terlambat_pending');
    expect($kehadiran->alasan_checkout_terlambat)->toBe('Menyelesaikan debugging modul integrasi SPBE lembur bersama tim bidang.');
    expect($kehadiran->checkout_decided_by)->toBeNull();
    expect($kehadiran->checkout_decided_at)->toBeNull();

    Carbon::setTestNow();
});

// 4. Mahasiswa cannot submit late checkout without reason
test('4. mahasiswa cannot submit late checkout without reason', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 17:45:00'));
    [$user, $mahasiswa] = setupMahasiswaWithBidang('mhs_no_reason');

    Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '08:15:00',
        'status' => 'terlambat',
        'status_checkout' => 'not_checked_out',
    ]);

    $response = $this->actingAs($user)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('png'),
        'alasan_checkout_terlambat' => '',
    ]);

    $response->assertSessionHasErrors('alasan_checkout_terlambat');
    $kehadiran = Kehadiran::where('mahasiswa_id', $mahasiswa->id)->whereDate('tanggal', today())->first();
    expect($kehadiran->status_checkout)->toBe('not_checked_out');

    Carbon::setTestNow();
});

// 5. Mahasiswa cannot submit checkout after 21:00 WIB
test('5. mahasiswa cannot submit checkout after 2100 WIB', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 21:15:00'));
    [$user, $mahasiswa] = setupMahasiswaWithBidang('mhs_too_late');

    Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:45:00',
        'status' => 'hadir',
        'status_checkout' => 'not_checked_out',
    ]);

    $response = $this->actingAs($user)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('png'),
        'alasan_checkout_terlambat' => 'Lupa checkout tepat waktu.',
    ]);

    $response->assertSessionHasErrors('presensi');
    $kehadiran = Kehadiran::where('mahasiswa_id', $mahasiswa->id)->whereDate('tanggal', today())->first();
    expect($kehadiran->waktu_keluar)->toBeNull();
    // Status kehadiran tetap hadir, tidak diubah jadi alpha
    expect($kehadiran->status)->toBe('hadir');
    expect($kehadiran->status_checkout)->toBe('not_checked_out');

    Carbon::setTestNow();
});

// 6. Mentor can approve late checkout
test('6. mentor can approve late checkout', function () {
    [$mhsUser, $mahasiswa, $bidang] = setupMahasiswaWithBidang('mhs_appr');
    [$mentorUser, $mentor] = setupMentorForBidang($bidang, 'mentor_appr');

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:45:00',
        'waktu_keluar' => '19:10:00',
        'status' => 'hadir',
        'status_checkout' => 'terlambat_pending',
        'alasan_checkout_terlambat' => 'Pendampingan server deployment hingga malam.',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-10 20:00:00'));

    $response = $this->actingAs($mentorUser)->post(route('mentor.presensi.setujui', $kehadiran), [
        'catatan_mentor_checkout' => 'Disetujui, konfirmasi pekerjaan valid.',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $fresh = $kehadiran->fresh();
    expect($fresh->status_checkout)->toBe('terlambat_disetujui');
    expect($fresh->waktu_keluar)->toBe('19:10:00'); // waktu pengajuan mahasiswa tidak berubah
    expect($fresh->checkout_decided_by)->toBe($mentor->id);
    expect($fresh->checkout_decided_at->format('H:i:s'))->toBe('20:00:00');
    expect($fresh->catatan_mentor_checkout)->toBe('Disetujui, konfirmasi pekerjaan valid.');

    Carbon::setTestNow();
});

// 7. Mentor rejection requires mandatory note
test('7. mentor rejection requires mandatory note', function () {
    [$mhsUser, $mahasiswa, $bidang] = setupMahasiswaWithBidang('mhs_rej_req');
    [$mentorUser, $mentor] = setupMentorForBidang($bidang, 'mentor_rej_req');

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:45:00',
        'waktu_keluar' => '18:50:00',
        'status' => 'hadir',
        'status_checkout' => 'terlambat_pending',
        'alasan_checkout_terlambat' => 'Alasan fiktif.',
    ]);

    $response = $this->actingAs($mentorUser)->post(route('mentor.presensi.tolak', $kehadiran), [
        'catatan_mentor_checkout' => '',
    ]);

    $response->assertSessionHasErrors('catatan_mentor_checkout');
    expect($kehadiran->fresh()->status_checkout)->toBe('terlambat_pending');
});

// 8. Rejected late checkout is strictly final and cannot be resubmitted
test('8. rejected late checkout is strictly final and cannot be resubmitted', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 19:00:00'));
    [$mhsUser, $mahasiswa, $bidang] = setupMahasiswaWithBidang('mhs_final_rej');
    [$mentorUser, $mentor] = setupMentorForBidang($bidang, 'mentor_final_rej');

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:45:00',
        'waktu_keluar' => '18:30:00',
        'status' => 'hadir',
        'status_checkout' => 'terlambat_pending',
        'alasan_checkout_terlambat' => 'Lembur tanpa konfirmasi.',
    ]);

    // Mentor menolak dengan alasan
    $resReject = $this->actingAs($mentorUser)->post(route('mentor.presensi.tolak', $kehadiran), [
        'catatan_mentor_checkout' => 'Tidak ada konfirmasi lembur dari koordinator bidang.',
    ]);
    $resReject->assertSessionHas('success');

    $fresh = $kehadiran->fresh();
    expect($fresh->status_checkout)->toBe('terlambat_ditolak');
    expect($fresh->waktu_keluar)->toBe('18:30:00'); // waktu pengajuan tetap disimpan untuk jejak audit
    expect($fresh->checkout_decided_by)->toBe($mentor->id);
    expect($fresh->catatan_mentor_checkout)->toBe('Tidak ada konfirmasi lembur dari koordinator bidang.');

    // Mahasiswa mencoba mengajukan ulang pada hari yang sama (misal pukul 19.30 WIB)
    Carbon::setTestNow(Carbon::parse('2026-11-10 19:30:00'));

    $resResubmit = $this->actingAs($mhsUser)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('png'),
        'alasan_checkout_terlambat' => 'Mencoba mengajukan ulang dengan alasan baru.',
    ]);

    $resResubmit->assertSessionHasErrors('presensi');
    expect($kehadiran->fresh()->status_checkout)->toBe('terlambat_ditolak');

    Carbon::setTestNow();
});

// 9. Mentor decision records neutral audit columns
test('9. mentor decision records neutral audit columns', function () {
    [$mhsUser, $mahasiswa, $bidang] = setupMahasiswaWithBidang('mhs_audit');
    [$mentorUser, $mentor] = setupMentorForBidang($bidang, 'mentor_audit');

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '08:00:00',
        'waktu_keluar' => '18:00:00',
        'status' => 'hadir',
        'status_checkout' => 'terlambat_pending',
        'alasan_checkout_terlambat' => 'Menyelesaikan laporan asistensi magang.',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-10 19:45:00'));

    $this->actingAs($mentorUser)->post(route('mentor.presensi.setujui', $kehadiran), [
        'catatan_mentor_checkout' => 'Diverifikasi oleh mentor.',
    ]);

    $fresh = $kehadiran->fresh();
    expect($fresh->checkout_decided_by)->toBe($mentor->id);
    expect($fresh->mentorDecidedBy->id)->toBe($mentor->id);
    expect($fresh->checkout_decided_at)->not->toBeNull();
    expect($fresh->checkout_decided_at->format('Y-m-d H:i:s'))->toBe('2026-11-10 19:45:00');

    Carbon::setTestNow();
});

// 10. Concurrent mentor decision is prevented by row-level lock & exception handling
test('10. concurrent mentor decision cannot be processed twice', function () {
    [$mhsUser, $mahasiswa, $bidang] = setupMahasiswaWithBidang('mhs_concurrent');
    [$mentorUser, $mentor] = setupMentorForBidang($bidang, 'mentor_concurrent');

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => today(),
        'waktu_masuk' => '08:00:00',
        'waktu_keluar' => '18:00:00',
        'status' => 'hadir',
        'status_checkout' => 'terlambat_pending',
        'alasan_checkout_terlambat' => 'Tugas lembur.',
    ]);

    // Eksekusi pertama: Berhasil
    $res1 = $this->actingAs($mentorUser)->post(route('mentor.presensi.setujui', $kehadiran), [
        'catatan_mentor_checkout' => 'Disetujui pertama kali.',
    ]);
    $res1->assertSessionHas('success');

    // Eksekusi kedua: Harus ditolak karena status bukan lagi terlambat_pending
    $res2 = $this->actingAs($mentorUser)->post(route('mentor.presensi.setujui', $kehadiran), [
        'catatan_mentor_checkout' => 'Mencoba memproses ulang.',
    ]);
    $res2->assertSessionHasErrors('approval');
});

// 11. Historical migration backfill integrity
test('11. historical migration backfill integrity maps statuses correctly', function () {
    [$mhsUser, $mahasiswa, $bidang] = setupMahasiswaWithBidang('mhs_backfill');

    // Buat data dengan format masa lalu
    $k1 = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => '2026-08-01',
        'waktu_masuk' => '07:45:00',
        'waktu_keluar' => '16:05:00',
        'status' => 'hadir',
    ]);

    $k2 = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => '2026-08-02',
        'waktu_masuk' => '03:07:00',
        'waktu_keluar' => '03:10:00', // di luar 15.00-17.00
        'status' => 'hadir',
    ]);

    $k3 = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => '2026-08-03',
        'waktu_masuk' => '07:45:00',
        'waktu_keluar' => null,
        'status' => 'hadir',
    ]);

    $k4 = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => '2026-08-04',
        'waktu_masuk' => null,
        'waktu_keluar' => null,
        'status' => 'izin',
    ]);

    $k5 = Kehadiran::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tanggal' => '2026-08-05',
        'waktu_masuk' => null,
        'waktu_keluar' => null,
        'status' => 'alpha',
    ]);

    // Jalankan logika backfill persis seperti migration
    DB::statement("
        UPDATE kehadiran
        SET status_checkout = CASE
            WHEN status IN ('izin', 'sakit', 'alpha') THEN 'not_required'
            WHEN waktu_keluar IS NULL THEN 'not_checked_out'
            WHEN waktu_keluar BETWEEN '15:00:00' AND '17:00:00' THEN 'normal'
            ELSE 'legacy_completed'
        END
        WHERE mahasiswa_id = {$mahasiswa->id}
    ");

    expect($k1->fresh()->status_checkout)->toBe('normal');
    expect($k2->fresh()->status_checkout)->toBe('legacy_completed');
    expect($k3->fresh()->status_checkout)->toBe('not_checked_out');
    expect($k4->fresh()->status_checkout)->toBe('not_required');
    expect($k5->fresh()->status_checkout)->toBe('not_required');
});

// 12. Checkout photo supports both JPEG and PNG mimes
test('12. checkout photo supports both JPEG and PNG mimes', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 15:30:00'));
    [$user1, $mhs1] = setupMahasiswaWithBidang('mhs_jpeg');
    [$user2, $mhs2] = setupMahasiswaWithBidang('mhs_png');

    Kehadiran::create(['mahasiswa_id' => $mhs1->id, 'tanggal' => today(), 'waktu_masuk' => '07:45:00', 'status' => 'hadir', 'status_checkout' => 'not_checked_out']);
    Kehadiran::create(['mahasiswa_id' => $mhs2->id, 'tanggal' => today(), 'waktu_masuk' => '07:45:00', 'status' => 'hadir', 'status_checkout' => 'not_checked_out']);

    // Kirim JPEG
    $resJpeg = $this->actingAs($user1)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('jpeg'),
    ]);
    $resJpeg->assertSessionHas('success');
    $k1 = Kehadiran::where('mahasiswa_id', $mhs1->id)->whereDate('tanggal', today())->first();
    expect($k1->foto_checkout)->toEndWith('.jpg');

    // Kirim PNG
    $resPng = $this->actingAs($user2)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => createTestImageBase64('png'),
    ]);
    $resPng->assertSessionHas('success');
    $k2 = Kehadiran::where('mahasiswa_id', $mhs2->id)->whereDate('tanggal', today())->first();
    expect($k2->foto_checkout)->toEndWith('.png');

    Carbon::setTestNow();
});

// 13. Checkout photo rejects invalid mime or corrupt binary
test('13. checkout photo rejects invalid mime or corrupt binary', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 15:30:00'));
    [$user, $mahasiswa] = setupMahasiswaWithBidang('mhs_fake_photo');

    Kehadiran::create(['mahasiswa_id' => $mahasiswa->id, 'tanggal' => today(), 'waktu_masuk' => '07:45:00', 'status' => 'hadir', 'status_checkout' => 'not_checked_out']);

    // Kirim text yang disamarkan sebagai base64 image
    $fakePayload = 'data:image/jpeg;base64,'.base64_encode('INI_BUKAN_GAMBAR_ASLI_TETAPI_HANYA_STRING_BIASA_UNTUK_TESTING_VALIDASI_SERVER');

    $res = $this->actingAs($user)->post(route('mahasiswa.presensi.check-out'), [
        'foto_checkout' => $fakePayload,
    ]);

    $res->assertSessionHasErrors('foto_checkout');
    Carbon::setTestNow();
});

// 14. Presensi file authorization access
test('14. presensi file authorization access enforces role and ownership', function () {
    [$userA, $mhsA, $bidangA] = setupMahasiswaWithBidang('mhs_owner');
    [$userB, $mhsB, $bidangB] = setupMahasiswaWithBidang('mhs_other');
    [$mentorUserA, $mentorA] = setupMentorForBidang($bidangA, 'mentor_owner');
    [$mentorUserB, $mentorB] = setupMentorForBidang($bidangB, 'mentor_other');

    $adminUser = User::create([
        'username' => 'admin_file_test',
        'password' => 'password123',
        'role' => 'admin',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);
    Admin::create(['user_id' => $adminUser->id, 'nama' => 'Admin File', 'nip' => '12345']);

    // Simpan file dummy di private disk
    $path = 'selfies/test_auth_'.uniqid().'.jpg';
    Storage::disk('local')->put($path, 'dummy_content');

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mhsA->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:45:00',
        'status' => 'hadir',
        'status_checkout' => 'normal',
        'foto_checkout' => $path,
    ]);

    // 1. Pemilik (Mahasiswa A) -> Diizinkan
    $this->actingAs($userA)->get(route('files.presensi', [$kehadiran, 'checkout']))->assertStatus(200);

    // 2. Mahasiswa lain (Mahasiswa B) -> Ditolak 403
    $this->actingAs($userB)->get(route('files.presensi', [$kehadiran, 'checkout']))->assertStatus(403);

    // 3. Mentor bidang A (pembimbing Mahasiswa A) -> Diizinkan
    $this->actingAs($mentorUserA)->get(route('files.presensi', [$kehadiran, 'checkout']))->assertStatus(200);

    // 4. Mentor bidang B (bukan pembimbing Mahasiswa A) -> Ditolak 403
    $this->actingAs($mentorUserB)->get(route('files.presensi', [$kehadiran, 'checkout']))->assertStatus(403);

    // 5. Admin -> Diizinkan
    $this->actingAs($adminUser)->get(route('files.presensi', [$kehadiran, 'checkout']))->assertStatus(200);
});

// 15. Rollback guard prevents accidental loss of checkout metadata
test('15. rollback guard prevents accidental loss of checkout metadata', function () {
    [$user, $mhs] = setupMahasiswaWithBidang('mhs_rollback_guard');

    Kehadiran::create([
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today(),
        'waktu_masuk' => '07:45:00',
        'waktu_keluar' => '16:00:00',
        'status' => 'hadir',
        'status_checkout' => 'normal',
    ]);

    $migration = require database_path('migrations/2026_11_10_000001_add_checkout_workflow_to_kehadiran_table.php');

    expect(fn () => $migration->down())
        ->toThrow(RuntimeException::class, 'Rollback DIBATALKAN demi keamanan data');
});
