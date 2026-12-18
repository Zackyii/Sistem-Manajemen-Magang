<?php

use App\Models\Admin;
use App\Models\Bidang;
use App\Models\Kehadiran;
use App\Models\Mahasiswa;
use App\Models\Mentor;
use App\Models\Tanggalan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function s4Admin(string $username = 's4_admin'): User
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
        'nama' => 'Admin Stage 4',
        'nip' => '19810101'.rand(100, 999),
    ]);

    return $user;
}

function s4Mentor(Bidang $bidang, string $username): array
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
        'bidang_id' => $bidang->id,
        'nama' => 'Mentor '.$username,
        'nip' => '19860101'.rand(100, 999),
    ]);

    return [$user, $mentor];
}

function s4Mahasiswa(?Bidang $bidang, ?Mentor $mentor = null, string $userStatus = 'active', string $verifStatus = 'disetujui', ?User $addedBy = null): array
{
    $uname = 's4_mhs_'.uniqid();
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
        'added_by_user_id' => $addedBy?->id,
        'bidang_id' => $bidang?->id,
        'mentor_id' => $mentor?->id,
        'nama' => 'Mhs '.$uname,
        'asal_universitas' => 'ITS',
        'program_studi' => 'Informatika',
        'status_verifikasi' => $verifStatus,
    ]);

    return [$user, $mhs];
}

test('same-bidang non-personal mentor can access mahasiswa while cross-bidang mentor is denied', function () {
    Storage::fake('local');
    $bidang1 = Bidang::create(['nama_bidang' => 'Bidang Satu', 'kuota' => 10]);
    $bidang2 = Bidang::create(['nama_bidang' => 'Bidang Dua', 'kuota' => 10]);

    [$mentorUserA, $mentorA] = s4Mentor($bidang1, 's4_mentor_a');
    [$mentorUserB, $mentorB] = s4Mentor($bidang1, 's4_mentor_b');
    [$mentorUserC, $mentorC] = s4Mentor($bidang2, 's4_mentor_c');

    $docPath = Storage::disk('local')->putFile('pendaftaran', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));
    [, $mhs] = s4Mahasiswa($bidang1, $mentorA);
    $mhs->update(['dokumen_pendaftaran' => $docPath]);

    $logbook = Tanggalan::create([
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'aktivitas_utama' => 'Pengembangan API',
        'status_logbook' => 'submitted',
    ]);

    // Mentor B (same bidang, non-personal) can view mahasiswa detail, document, logbook, assign task, and grade
    $this->actingAs($mentorUserB)->get(route('mentor.mahasiswa.show', $mhs))->assertOk();
    $this->actingAs($mentorUserB)->get(route('files.pendaftaran', $mhs))->assertOk();
    $this->actingAs($mentorUserB)->get(route('mentor.logbook.show', $logbook))->assertOk();
    $this->actingAs($mentorUserB)->post(route('mentor.tugas.store'), [
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'info_tugas' => 'Tugas dari Mentor B',
    ])->assertRedirect(route('mentor.tugas.index'));
    $this->actingAs($mentorUserB)->post(route('mentor.penilaian.store'), [
        'mahasiswa_id' => $mhs->id,
        'nilai_akhir' => 90,
    ])->assertRedirect(route('mentor.penilaian.index'));

    // Mentor C (cross-bidang) is denied everywhere
    $this->actingAs($mentorUserC)->get(route('mentor.mahasiswa.show', $mhs))->assertForbidden();
    $this->actingAs($mentorUserC)->get(route('files.pendaftaran', $mhs))->assertForbidden();
    $this->actingAs($mentorUserC)->get(route('mentor.logbook.show', $logbook))->assertForbidden();
    $this->actingAs($mentorUserC)->post(route('mentor.tugas.store'), [
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'info_tugas' => 'Tugas ilegal',
    ])->assertForbidden();
    $this->actingAs($mentorUserC)->post(route('mentor.penilaian.store'), [
        'mahasiswa_id' => $mhs->id,
        'nilai_akhir' => 50,
    ])->assertForbidden();
});

test('old bidang mentor loses access including addedBy bypass after mahasiswa moves bidang', function () {
    Storage::fake('local');
    $admin = s4Admin();
    $bidangOld = Bidang::create(['nama_bidang' => 'Bidang Lama', 'kuota' => 5]);
    $bidangNew = Bidang::create(['nama_bidang' => 'Bidang Baru', 'kuota' => 5]);

    [$mentorOldUser, $mentorOld] = s4Mentor($bidangOld, 's4_old_m');
    [$mentorNewUser] = s4Mentor($bidangNew, 's4_new_m');

    $docPath = Storage::disk('local')->putFile('pendaftaran', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));
    // Added directly by mentorOld
    [, $mhs] = s4Mahasiswa($bidangOld, $mentorOld, 'active', 'disetujui', $mentorOldUser);
    $mhs->update(['dokumen_pendaftaran' => $docPath]);

    // Move mahasiswa to Bidang Baru
    $this->actingAs($admin)->put(route('admin.mahasiswa.placement', $mhs), [
        'bidang_id' => $bidangNew->id,
        'mentor_id' => null,
    ])->assertRedirect(route('admin.mahasiswa.show', $mhs));

    // Old mentor (even though added_by_user_id matches) is now forbidden
    $this->actingAs($mentorOldUser)->get(route('mentor.mahasiswa.show', $mhs))->assertForbidden();
    $this->actingAs($mentorOldUser)->get(route('files.pendaftaran', $mhs))->assertForbidden();

    // New bidang mentor has access
    $this->actingAs($mentorNewUser)->get(route('mentor.mahasiswa.show', $mhs))->assertOk();
    $this->actingAs($mentorNewUser)->get(route('files.pendaftaran', $mhs))->assertOk();
});

test('inactive mahasiswa cannot receive new tasks and cannot access private files', function () {
    Storage::fake('local');
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Nonaktif', 'kuota' => 5]);
    [$mentorUser, $mentor] = s4Mentor($bidang, 's4_m_inactive');
    [$mhsUser, $mhs] = s4Mahasiswa($bidang, $mentor, 'inactive', 'disetujui');

    $docPath = Storage::disk('local')->putFile('pendaftaran', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));
    $selfiePath = Storage::disk('local')->putFile('selfies', UploadedFile::fake()->image('selfie.jpg'));
    $lampiranPath = Storage::disk('local')->putFile('lampiran-logbook', UploadedFile::fake()->create('lap.pdf', 50, 'application/pdf'));

    $mhs->update(['dokumen_pendaftaran' => $docPath]);
    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'waktu_masuk' => '07:45:00',
        'foto_selfie' => $selfiePath,
        'status' => 'hadir',
        'status_checkout' => 'normal',
    ]);
    $logbook = Tanggalan::create([
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'aktivitas_utama' => 'Laporan Akhir',
        'file_lampiran' => $lampiranPath,
        'status_logbook' => 'submitted',
    ]);

    // Mentor cannot assign new task to inactive mahasiswa
    $this->actingAs($mentorUser)->post(route('mentor.tugas.store'), [
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'info_tugas' => 'Tugas ke akun nonaktif',
    ])->assertForbidden();

    // Inactive mahasiswa cannot access private files even if still holding a session
    $this->actingAs($mhsUser)->get(route('files.pendaftaran', $mhs))->assertForbidden();
    $this->actingAs($mhsUser)->get(route('files.presensi', ['kehadiran' => $kehadiran, 'type' => 'selfie']))->assertForbidden();
    $this->actingAs($mhsUser)->get(route('files.logbook', $logbook))->assertForbidden();

    // Active mentor in same bidang still can view historical files
    $this->actingAs($mentorUser)->get(route('files.pendaftaran', $mhs))->assertOk();
    $this->actingAs($mentorUser)->get(route('files.presensi', ['kehadiran' => $kehadiran, 'type' => 'selfie']))->assertOk();
    $this->actingAs($mentorUser)->get(route('files.logbook', $logbook))->assertOk();
});

test('historical attendance of inactive mahasiswa remains in mentor CSV export and pending checkout can still be decided', function () {
    $bidang = Bidang::create(['nama_bidang' => 'Bidang CSV & Queue', 'kuota' => 5]);
    [$mentorUser, $mentor] = s4Mentor($bidang, 's4_m_csv');
    [, $mhs] = s4Mahasiswa($bidang, $mentor, 'inactive', 'disetujui');

    $kehadiran = Kehadiran::create([
        'mahasiswa_id' => $mhs->id,
        'tanggal' => today()->toDateString(),
        'waktu_masuk' => '07:45:00',
        'waktu_keluar' => '18:00:00',
        'status' => 'hadir',
        'status_checkout' => 'terlambat_pending',
        'alasan_checkout_terlambat' => 'Lembur menyelesaikan laporan',
    ]);

    // Export CSV must include the inactive mahasiswa record
    $csvResponse = $this->actingAs($mentorUser)
        ->get(route('mentor.presensi.export', ['period' => 'all']));
    $csvResponse->assertOk();
    expect($csvResponse->getContent())->toContain($mhs->nama);

    // Pending late checkout must appear in approval queue and be decidable by mentor
    $this->actingAs($mentorUser)
        ->get(route('mentor.presensi.persetujuan'))
        ->assertOk()
        ->assertSee($mhs->nama);

    $this->actingAs($mentorUser)
        ->post(route('mentor.presensi.setujui', $kehadiran), [
            'catatan_mentor_checkout' => 'Disetujui meski akun sudah selesai.',
        ])
        ->assertRedirect();

    expect($kehadiran->fresh()->status_checkout)->toBe('terlambat_disetujui');
});

test('last remaining quota slot only accepts one placement and rejects second', function () {
    $admin = s4Admin();
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Slot Satu', 'kuota' => 1]);
    [, $mhs1] = s4Mahasiswa(null, null, 'active', 'disetujui');
    [, $mhs2] = s4Mahasiswa(null, null, 'active', 'disetujui');

    $this->actingAs($admin)->put(route('admin.mahasiswa.placement', $mhs1), [
        'bidang_id' => $bidang->id,
    ])->assertRedirect(route('admin.mahasiswa.show', $mhs1));

    $this->actingAs($admin)->put(route('admin.mahasiswa.placement', $mhs2), [
        'bidang_id' => $bidang->id,
    ])->assertSessionHasErrors('bidang_id');

    expect($bidang->fresh()->terisi)->toBe(1)
        ->and($mhs1->fresh()->bidang_id)->toBe($bidang->id)
        ->and($mhs2->fresh()->bidang_id)->toBeNull();
});

test('bidang with existing relations cannot be deleted', function () {
    $admin = s4Admin();
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Terikat', 'kuota' => 5]);
    s4Mahasiswa($bidang);

    $this->actingAs($admin)
        ->delete(route('admin.bidang.destroy', $bidang))
        ->assertRedirect(route('admin.bidang.index'))
        ->assertSessionHasErrors('bidang');

    expect(Bidang::find($bidang->id))->not->toBeNull();
});

test('admin dashboard uses stage 1 attendance metrics and account_status filter works', function () {
    $admin = s4Admin();
    $bidang = Bidang::create(['nama_bidang' => 'Bidang Dash', 'kuota' => 5]);
    [, $mhsActive] = s4Mahasiswa($bidang, null, 'active', 'disetujui');
    [, $mhsInactive] = s4Mahasiswa($bidang, null, 'inactive', 'disetujui');

    Kehadiran::create([
        'mahasiswa_id' => $mhsActive->id,
        'tanggal' => today()->toDateString(),
        'waktu_masuk' => '07:40:00',
        'status' => 'hadir',
        'status_checkout' => 'terlambat_pending',
        'status_mentor' => 'pending',
    ]);

    $dash = $this->actingAs($admin)->get(route('admin.dashboard'));
    $dash->assertOk();
    $stats = $dash->viewData('stats');
    expect($stats['kehadiran_hari_ini'])->toBe(1)
        ->and($stats['kehadiran_pending'])->toBe(1)
        ->and($stats['mahasiswa_aktif'])->toBe(1);

    // Filter account_status = inactive
    $this->actingAs($admin)
        ->get(route('admin.mahasiswa.index', ['account_status' => 'inactive']))
        ->assertOk()
        ->assertSee($mhsInactive->nama)
        ->assertDontSee($mhsActive->nama);
});
