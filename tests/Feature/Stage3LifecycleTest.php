<?php

use App\Models\Admin;
use App\Models\Bidang;
use App\Models\Kehadiran;
use App\Models\KuotaRequest;
use App\Models\Mahasiswa;
use App\Models\Mentor;
use App\Models\Penilaian;
use App\Models\Tanggalan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function s3Admin(string $username = 's3_admin'): User
{
    $user = User::create([
        'username' => $username,
        'email' => "{$username}@kominfo.test",
        'password' => 'password123',
        'role' => 'admin',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);

    Admin::create([
        'user_id' => $user->id,
        'nama' => 'Admin S3',
        'nip' => '19800101'.rand(100, 999),
    ]);

    return $user;
}

function s3Mentor(?Bidang $bidang, string $username = 's3_mentor'): array
{
    $user = User::create([
        'username' => $username,
        'email' => "{$username}@kominfo.test",
        'password' => 'password123',
        'role' => 'mentor',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);

    $mentor = Mentor::create([
        'user_id' => $user->id,
        'bidang_id' => $bidang?->id,
        'nama' => 'Mentor '.$username,
        'nip' => '19850101'.rand(100, 999),
    ]);

    return [$user, $mentor];
}

function s3Mahasiswa(?Bidang $bidang, string $userStatus = 'active', string $verifStatus = 'disetujui', ?Mentor $mentor = null): array
{
    $uname = 's3_mhs_'.uniqid();
    $user = User::create([
        'username' => $uname,
        'email' => "{$uname}@kampus.ac.id",
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => $userStatus,
        'has_agreed_to_rules' => true,
    ]);

    $mhs = Mahasiswa::create([
        'user_id' => $user->id,
        'bidang_id' => $bidang?->id,
        'mentor_id' => $mentor?->id,
        'nama' => 'Mahasiswa '.$uname,
        'asal_universitas' => 'ITS',
        'program_studi' => 'Informatika',
        'status_verifikasi' => $verifStatus,
    ]);

    return [$user, $mhs];
}

// ─── 1. Bidang & Kuota ────────────────────────────────────────────────────────

test('bidang migration updates data dan statistik with preserved id and adds persandian without duplicates', function () {
    // Simulate pre-migration state inside test transaction
    Bidang::whereIn('nama_bidang', [
        'Bidang Data dan Statistik',
        'Bidang Persandian dan Keamanan Informasi',
    ])->delete();

    $oldBidang = Bidang::create([
        'nama_bidang' => 'Statistik & Tata Kelola SPBE',
        'kuota' => 6,
    ]);
    $oldId = $oldBidang->id;
    [, $mhs] = s3Mahasiswa($oldBidang, 'active', 'disetujui');

    $migration = require database_path('migrations/2026_11_25_000002_update_bidang_structure_for_stage3.php');
    $migration->up();
    // Run a second time to verify idempotency (no duplicates)
    $migration->up();

    $renamed = Bidang::findOrFail($oldId);
    expect($renamed->nama_bidang)->toBe('Bidang Data dan Statistik')
        ->and($renamed->kuota)->toBe(8)
        ->and($mhs->fresh()->bidang_id)->toBe($oldId);

    expect(Bidang::where('nama_bidang', 'Bidang Persandian dan Keamanan Informasi')->count())->toBe(1);
    $persandian = Bidang::where('nama_bidang', 'Bidang Persandian dan Keamanan Informasi')->firstOrFail();
    expect($persandian->kuota)->toBe(8);
});

test('kuota terisi only counts approved and active mahasiswa', function () {
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Uji Kuota', 'kuota' => 5]);

    s3Mahasiswa($bidang, 'active', 'disetujui');   // counted
    s3Mahasiswa($bidang, 'pending', 'pending');    // not counted
    s3Mahasiswa($bidang, 'rejected', 'ditolak');   // not counted
    s3Mahasiswa($bidang, 'inactive', 'disetujui'); // not counted

    expect($bidang->terisi)->toBe(1)
        ->and($bidang->sisa_kuota)->toBe(4);
});

test('superadmin can update kuota and cannot reduce below active mahasiswa count', function () {
    $admin = s3Admin();
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Kapasitas', 'kuota' => 5]);
    s3Mahasiswa($bidang, 'active', 'disetujui');
    s3Mahasiswa($bidang, 'active', 'disetujui');

    // Reduce below active (2) must fail
    $this->actingAs($admin)
        ->put(route('admin.bidang.update', $bidang), [
            'nama_bidang' => $bidang->nama_bidang,
            'kuota' => 1,
        ])
        ->assertSessionHasErrors('kuota');

    expect($bidang->fresh()->kuota)->toBe(5);

    // Update to valid value (4) must succeed
    $this->actingAs($admin)
        ->put(route('admin.bidang.update', $bidang), [
            'nama_bidang' => $bidang->nama_bidang,
            'kuota' => 4,
        ])
        ->assertRedirect(route('admin.bidang.index'));

    expect($bidang->fresh()->kuota)->toBe(4);
});

test('mentor cannot directly update bidang kuota and can submit kuota request for own bidang only', function () {
    $bidangA = Bidang::create(['nama_bidang' => 'Bidang A', 'kuota' => 5]);
    $bidangB = Bidang::create(['nama_bidang' => 'Bidang B', 'kuota' => 5]);
    [$mentorUser, $mentor] = s3Mentor($bidangA, 's3_mentor_a');

    // Direct PATCH endpoint no longer exists
    $this->actingAs($mentorUser)
        ->patch('/mentor/bidang/kuota', ['kuota' => 99])
        ->assertStatus(404);

    expect($bidangA->fresh()->kuota)->toBe(5);

    // Submit quota request (even if bidang_id B is injected in payload, server forces bidangA)
    $this->actingAs($mentorUser)
        ->post(route('mentor.kuota-requests.store'), [
            'bidang_id' => $bidangB->id,
            'requested_addition' => 3,
            'reason' => 'Proyek baru membutuhkan tambahan peserta.',
        ])
        ->assertRedirect(route('mentor.kuota-requests.index'));

    $req = KuotaRequest::firstOrFail();
    expect($req->bidang_id)->toBe($bidangA->id)
        ->and($req->mentor_id)->toBe($mentor->id)
        ->and($req->requested_addition)->toBe(3)
        ->and($req->status)->toBe('pending');
});

test('superadmin can approve and reject kuota request atomically and cannot reprocess', function () {
    $admin = s3Admin();
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Request', 'kuota' => 5]);
    [, $mentor] = s3Mentor($bidang, 's3_mentor_req');

    $req1 = KuotaRequest::create([
        'bidang_id' => $bidang->id,
        'mentor_id' => $mentor->id,
        'requested_addition' => 4,
        'reason' => 'Butuh tambahan 4 orang',
        'status' => 'pending',
    ]);

    // Approve with different approved_addition (2 instead of 4)
    $this->actingAs($admin)
        ->post(route('admin.kuota-requests.approve', $req1), [
            'approved_addition' => 2,
            'decision_note' => 'Disetujui 2 kursi.',
        ])
        ->assertRedirect(route('admin.kuota-requests.index'));

    expect($bidang->fresh()->kuota)->toBe(7)
        ->and($req1->fresh()->status)->toBe('approved')
        ->and($req1->fresh()->approved_addition)->toBe(2)
        ->and($req1->fresh()->decided_by)->toBe($admin->id);

    // Reprocessing must fail
    $this->actingAs($admin)
        ->post(route('admin.kuota-requests.approve', $req1), ['approved_addition' => 2])
        ->assertSessionHasErrors('status');

    expect($bidang->fresh()->kuota)->toBe(7);

    // Reject flow
    $req2 = KuotaRequest::create([
        'bidang_id' => $bidang->id,
        'mentor_id' => $mentor->id,
        'requested_addition' => 5,
        'reason' => 'Tambahan lagi',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.kuota-requests.reject', $req2), [
            'decision_note' => 'Ruangan belum mencukupi.',
        ])
        ->assertRedirect(route('admin.kuota-requests.index'));

    expect($req2->fresh()->status)->toBe('rejected')
        ->and($req2->fresh()->decision_note)->toBe('Ruangan belum mencukupi.')
        ->and($bidang->fresh()->kuota)->toBe(7);
});

// ─── 2. Penempatan & Mentor Personal ─────────────────────────────────────────

test('superadmin can update placement, move bidang, assign personal mentor, and validate mentor bidang match', function () {
    $admin = s3Admin();
    $bidangA = Bidang::create(['nama_bidang' => 'Bidang Place A', 'kuota' => 5]);
    $bidangB = Bidang::create(['nama_bidang' => 'Bidang Place B', 'kuota' => 5]);

    [, $mentorA] = s3Mentor($bidangA, 's3_p_mentor_a');
    [, $mentorB] = s3Mentor($bidangB, 's3_p_mentor_b');
    [, $mhs] = s3Mahasiswa(null, 'active', 'disetujui');

    // Cross-bidang mentor must fail
    $this->actingAs($admin)
        ->put(route('admin.mahasiswa.placement', $mhs), [
            'bidang_id' => $bidangA->id,
            'mentor_id' => $mentorB->id,
        ])
        ->assertSessionHasErrors('mentor_id');

    // Invalid date range (tanggal_mulai > tanggal_selesai) must fail
    $this->actingAs($admin)
        ->put(route('admin.mahasiswa.placement', $mhs), [
            'bidang_id' => $bidangA->id,
            'mentor_id' => $mentorA->id,
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-01',
        ])
        ->assertSessionHasErrors('tanggal_selesai');

    // Valid placement to Bidang A + Mentor A
    $this->actingAs($admin)
        ->put(route('admin.mahasiswa.placement', $mhs), [
            'bidang_id' => $bidangA->id,
            'mentor_id' => $mentorA->id,
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2027-01-31',
        ])
        ->assertRedirect(route('admin.mahasiswa.show', $mhs));

    $mhs->refresh();
    expect($mhs->bidang_id)->toBe($bidangA->id)
        ->and($mhs->mentor_id)->toBe($mentorA->id)
        ->and($mhs->tanggal_mulai->toDateString())->toBe('2026-11-01')
        ->and($mhs->tanggal_selesai->toDateString())->toBe('2027-01-31');

    // Moving to Bidang B while form still sends old mentorA_id clears incompatible mentorA safely
    $this->actingAs($admin)
        ->put(route('admin.mahasiswa.placement', $mhs), [
            'bidang_id' => $bidangB->id,
            'mentor_id' => $mentorA->id,
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2027-01-31',
        ])
        ->assertRedirect(route('admin.mahasiswa.show', $mhs));

    $mhs->refresh();
    expect($mhs->bidang_id)->toBe($bidangB->id)
        ->and($mhs->mentor_id)->toBeNull()
        ->and($mhs->statusHistories()->count())->toBe(2);

    // Assigning mentorB (same bidang) succeeds
    $this->actingAs($admin)
        ->put(route('admin.mahasiswa.placement', $mhs), [
            'bidang_id' => $bidangB->id,
            'mentor_id' => $mentorB->id,
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2027-01-31',
        ])
        ->assertRedirect(route('admin.mahasiswa.show', $mhs));

    expect($mhs->fresh()->mentor_id)->toBe($mentorB->id)
        ->and($mhs->statusHistories()->count())->toBe(3);
});

// ─── 3. Siklus Magang & Penonaktifan ──────────────────────────────────────────

test('command deactivates expired mahasiswa idempotently and skips null or ongoing dates', function () {
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Expiry', 'kuota' => 10]);

    // Expired yesterday -> must be deactivated
    [$uExpired, $mExpired] = s3Mahasiswa($bidang, 'active', 'disetujui');
    $mExpired->update([
        'tanggal_mulai' => now('Asia/Jakarta')->subMonths(3)->toDateString(),
        'tanggal_selesai' => now('Asia/Jakarta')->subDay()->toDateString(),
    ]);

    // Ongoing (ends tomorrow) -> must stay active
    [$uOngoing, $mOngoing] = s3Mahasiswa($bidang, 'active', 'disetujui');
    $mOngoing->update([
        'tanggal_mulai' => now('Asia/Jakarta')->subMonth()->toDateString(),
        'tanggal_selesai' => now('Asia/Jakarta')->addDay()->toDateString(),
    ]);

    // Null tanggal_selesai -> must stay active
    [$uNull] = s3Mahasiswa($bidang, 'active', 'disetujui');

    // Run command first time
    $this->artisan('mahasiswa:deactivate-expired')
        ->assertExitCode(0);

    expect($uExpired->fresh()->status)->toBe('inactive')
        ->and($mExpired->fresh()->deactivation_type)->toBe('automatic')
        ->and($mExpired->fresh()->deactivated_at)->not->toBeNull()
        ->and($uOngoing->fresh()->status)->toBe('active')
        ->and($uNull->fresh()->status)->toBe('active');

    $historyCount = $mExpired->statusHistories()->count();

    // Run command second time -> idempotent (no duplicate history)
    $this->artisan('mahasiswa:deactivate-expired')
        ->assertExitCode(0);

    expect($mExpired->statusHistories()->count())->toBe($historyCount);
});

test('superadmin can manually deactivate with mandatory reason, revoke sessions, and reactivate with validation', function () {
    $admin = s3Admin();
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Manual', 'kuota' => 2]);
    [$mhsUser, $mhs] = s3Mahasiswa($bidang, 'active', 'disetujui');

    $mhs->update([
        'tanggal_mulai' => now('Asia/Jakarta')->subMonth()->toDateString(),
        'tanggal_selesai' => now('Asia/Jakarta')->subDay()->toDateString(),
    ]);

    // Seed active DB session for user
    DB::table('sessions')->insert([
        'id' => 'sess_'.uniqid(),
        'user_id' => $mhsUser->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    // Deactivate without reason must fail
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.deactivate', $mhs), ['deactivation_reason' => ''])
        ->assertSessionHasErrors('deactivation_reason');

    // Deactivate with reason succeeds and revokes session
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.deactivate', $mhs), ['deactivation_reason' => 'Mengundurkan diri'])
        ->assertRedirect(route('admin.mahasiswa.show', $mhs));

    expect($mhsUser->fresh()->status)->toBe('inactive')
        ->and($mhs->fresh()->deactivation_type)->toBe('manual')
        ->and($mhs->fresh()->deactivation_reason)->toBe('Mengundurkan diri')
        ->and(DB::table('sessions')->where('user_id', $mhsUser->id)->count())->toBe(0);

    // Switch to guest before testing inactive login
    auth()->logout();

    // Inactive user cannot login
    $this->post(route('login.post'), [
        'username' => $mhsUser->username,
        'password' => 'password123',
    ])->assertSessionHasErrors('username');

    // Inactive user with existing session is blocked by RoleMiddleware
    $this->actingAs($mhsUser->fresh())
        ->get(route('mahasiswa.dashboard'))
        ->assertRedirect(route('login'));

    // Reactivate without extending expired tanggal_selesai must fail
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.reactivate', $mhs), ['reason' => 'Perpanjangan'])
        ->assertSessionHasErrors('tanggal_selesai');

    // Reactivate with new future tanggal_selesai succeeds
    $newEnd = now('Asia/Jakarta')->addMonth()->toDateString();
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.reactivate', $mhs), [
            'reason' => 'Perpanjangan disetujui',
            'tanggal_selesai' => $newEnd,
        ])
        ->assertRedirect(route('admin.mahasiswa.show', $mhs));

    expect($mhsUser->fresh()->status)->toBe('active')
        ->and($mhs->fresh()->deactivated_at)->toBeNull()
        ->and($mhs->fresh()->tanggal_selesai->toDateString())->toBe($newEnd);
});

// ─── 4. Penguatan Keamanan Mentor & Integrasi ────────────────────────────────

test('mentor cannot access logbook, assign task, or grade mahasiswa from another bidang', function () {
    $bidangA = Bidang::create(['nama_bidang' => 'Bidang Sec A', 'kuota' => 5]);
    $bidangB = Bidang::create(['nama_bidang' => 'Bidang Sec B', 'kuota' => 5]);

    [$mentorUserA, $mentorA] = s3Mentor($bidangA, 's3_sec_mentor_a');
    [, $mhsB] = s3Mahasiswa($bidangB, 'active', 'disetujui');

    $logbookB = Tanggalan::create([
        'mahasiswa_id' => $mhsB->id,
        'tanggal' => today()->toDateString(),
        'aktivitas_utama' => 'Rahasia Bidang B',
        'status_logbook' => 'submitted',
    ]);

    // 1. Logbook show cross-bidang -> 403
    $this->actingAs($mentorUserA)
        ->get(route('mentor.logbook.show', $logbookB))
        ->assertForbidden();

    // 2. Tugas store cross-bidang -> 403
    $this->actingAs($mentorUserA)
        ->post(route('mentor.tugas.store'), [
            'mahasiswa_id' => $mhsB->id,
            'tanggal' => today()->toDateString(),
            'info_tugas' => 'Tugas ilegal lintas bidang',
        ])
        ->assertForbidden();

    // 3. Penilaian store cross-bidang -> 403
    $this->actingAs($mentorUserA)
        ->post(route('mentor.penilaian.store'), [
            'mahasiswa_id' => $mhsB->id,
            'nilai_akhir' => 90,
        ])
        ->assertForbidden();
});

test('historical records are preserved after account deactivation and null relations render safely', function () {
    $admin = s3Admin();
    $bidang = Bidang::create(['nama_bidang' => 'Bidang History', 'kuota' => 5]);
    [$mentorUser, $mentor] = s3Mentor($bidang, 's3_hist_mentor');
    [$mhsUser, $mhs] = s3Mahasiswa(null, 'active', 'disetujui');

    // Render dashboard & detail with null bidang, null mentor, null dates
    $this->actingAs($mhsUser)->get(route('mahasiswa.dashboard'))
        ->assertOk()
        ->assertSee('Belum Ditentukan');

    $this->actingAs($admin)->get(route('admin.mahasiswa.show', $mhs))
        ->assertOk();

    // Place and seed historical kehadiran + logbook + penilaian
    $mhs->update(['bidang_id' => $bidang->id, 'mentor_id' => $mentor->id]);

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'waktu_masuk' => '07:45:00',
        'status' => 'hadir',
        'status_mentor' => 'disetujui',
    ]);

    $logbook = Tanggalan::create([
        'mahasiswa_id' => $mhs->id,
        'mentor_id' => $mentor->id,
        'kehadiran_id' => $kehadiran->id,
        'tanggal' => today()->toDateString(),
        'aktivitas_utama' => 'Aktivitas Historis',
        'status_logbook' => 'disetujui',
    ]);

    $penilaian = Penilaian::create([
        'mahasiswa_id' => $mhs->id,
        'mentor_id' => $mentor->id,
        'nilai_akhir' => 88,
        'grade' => 'A',
    ]);

    // Deactivate account
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.deactivate', $mhs), ['deactivation_reason' => 'Selesai magang'])
        ->assertRedirect(route('admin.mahasiswa.show', $mhs));

    // All historical records remain intact
    expect(Kehadiran::find($kehadiran->id))->not->toBeNull()
        ->and(Tanggalan::find($logbook->id))->not->toBeNull()
        ->and(Penilaian::find($penilaian->id))->not->toBeNull()
        ->and($mhs->fresh())->not->toBeNull()
        ->and($mhsUser->fresh())->not->toBeNull();

    // Mentor can still view historical logbook of inactive mahasiswa in same bidang
    $this->actingAs($mentorUser)
        ->get(route('mentor.logbook.show', $logbook))
        ->assertOk()
        ->assertSee('Aktivitas Historis');
});
