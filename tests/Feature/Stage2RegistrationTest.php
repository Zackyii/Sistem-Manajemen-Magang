<?php

use App\Models\Admin;
use App\Models\Bidang;
use App\Models\Mahasiswa;
use App\Models\Mentor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createAdminUser(string $username = 'admin_s2'): User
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
        'nama' => 'Admin Stage 2',
        'nip' => '19900101001',
    ]);

    return $user;
}

function createMentorUser(?Bidang $bidang, string $username = 'mentor_s2'): array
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
        'nip' => '19880101'.rand(100, 999),
    ]);

    return [$user, $mentor];
}

test('guest can access register page and link is shown on login', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee(route('register'));

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Registrasi Akun SIMANG')
        ->assertSee('dokumen_pendaftaran');
});

test('public registration creates pending account, stores private document, ignores injected fields, and does not auto-login', function () {
    Storage::fake('local');
    $bidang = Bidang::create(['nama_bidang' => 'APTIKA S2', 'kuota' => 5]);
    $uname = 's2_reg_'.uniqid();

    $response = $this->post(route('register.post'), [
        'username' => $uname,
        'email' => "{$uname}@kampus.ac.id",
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'nama' => 'Budi Santoso',
        'nim' => '21081010001',
        'asal_universitas' => 'Universitas Airlangga',
        'program_studi' => 'Sistem Informasi',
        'no_telepon' => '08123456789',
        'dokumen_pendaftaran' => UploadedFile::fake()->create('surat_kominfo.pdf', 200, 'application/pdf'),
        // Attempted mass-assignment/privilege escalation
        'role' => 'admin',
        'status' => 'active',
        'bidang_id' => $bidang->id,
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('success');
    $this->assertGuest();

    $user = User::where('username', $uname)->firstOrFail();
    expect($user->role)->toBe('mahasiswa')
        ->and($user->status)->toBe('pending')
        ->and($user->email)->toBe("{$uname}@kampus.ac.id");

    $mahasiswa = $user->mahasiswa;
    expect($mahasiswa)->not->toBeNull()
        ->and($mahasiswa->status_verifikasi)->toBe('pending')
        ->and($mahasiswa->bidang_id)->toBeNull()
        ->and($mahasiswa->dokumen_pendaftaran)->toStartWith('pendaftaran/');

    Storage::disk('local')->assertExists($mahasiswa->dokumen_pendaftaran);
});

test('registration validates unique username, email, and nim while allowing multiple null nims', function () {
    Storage::fake('local');

    $existingUser = User::create([
        'username' => 'sudah_ada',
        'email' => 'ada@kampus.ac.id',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'active',
    ]);

    Mahasiswa::create([
        'user_id' => $existingUser->id,
        'nama' => 'Existing',
        'nim' => 'NIM999',
        'asal_universitas' => 'ITS',
        'program_studi' => 'TI',
        'status_verifikasi' => 'disetujui',
    ]);

    // Duplicate username, email, and nim
    $this->post(route('register.post'), [
        'username' => 'sudah_ada',
        'email' => 'ada@kampus.ac.id',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'nama' => 'Duplikat',
        'nim' => 'NIM999',
        'asal_universitas' => 'ITS',
        'program_studi' => 'TI',
        'dokumen_pendaftaran' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors(['username', 'email', 'nim']);

    // Multiple null NIMs should be allowed
    foreach (['null_nim_1', 'null_nim_2'] as $uname) {
        $this->post(route('register.post'), [
            'username' => $uname,
            'email' => "{$uname}@kampus.ac.id",
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'nama' => 'Tanpa NIM '.$uname,
            'nim' => null,
            'asal_universitas' => 'ITS',
            'program_studi' => 'TI',
            'dokumen_pendaftaran' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('login'));
    }

    expect(Mahasiswa::whereNull('nim')->count())->toBe(2);
});

test('pending and rejected accounts cannot login and receive distinct messages', function () {
    User::create([
        'username' => 'akun_pending',
        'email' => 'pending@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'pending',
    ]);

    User::create([
        'username' => 'akun_ditolak',
        'email' => 'ditolak@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'rejected',
    ]);

    $this->post(route('login.post'), [
        'username' => 'akun_pending',
        'password' => 'password123',
    ])->assertSessionHasErrors([
        'username' => 'Akun Anda sedang menunggu verifikasi oleh Superadmin.',
    ]);
    $this->assertGuest();

    $this->post(route('login.post'), [
        'username' => 'akun_ditolak',
        'password' => 'password123',
    ])->assertSessionHasErrors([
        'username' => 'Akun Anda telah ditolak. Hubungi administrator untuk informasi lebih lanjut.',
    ]);
    $this->assertGuest();
});

test('superadmin can approve pending mahasiswa with optional bidang and respects quota', function () {
    $admin = createAdminUser();
    $bidangPenuh = Bidang::create(['nama_bidang' => 'IKP', 'kuota' => 1]);

    // Fill quota
    $fillerUser = User::create([
        'username' => 'filler',
        'email' => 'filler@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'active',
    ]);
    Mahasiswa::create([
        'user_id' => $fillerUser->id,
        'bidang_id' => $bidangPenuh->id,
        'nama' => 'Filler',
        'asal_universitas' => 'UNAIR',
        'program_studi' => 'SI',
        'status_verifikasi' => 'disetujui',
    ]);

    // Pending student
    $pendingUser = User::create([
        'username' => 's2_mhs_pending',
        'email' => 's2_pending_mhs@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'pending',
    ]);
    $pendingMhs = Mahasiswa::create([
        'user_id' => $pendingUser->id,
        'nama' => 'Pending Mhs',
        'asal_universitas' => 'ITS',
        'program_studi' => 'TI',
        'status_verifikasi' => 'pending',
    ]);

    // Approve into full bidang must fail
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.approve', $pendingMhs), ['bidang_id' => $bidangPenuh->id])
        ->assertSessionHasErrors('bidang_id');

    expect($pendingMhs->fresh()->status_verifikasi)->toBe('pending');

    // Approve without bidang_id must succeed
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.approve', $pendingMhs), ['bidang_id' => null])
        ->assertRedirect(route('admin.mahasiswa.index'));

    expect($pendingMhs->fresh()->status_verifikasi)->toBe('disetujui')
        ->and($pendingMhs->fresh()->bidang_id)->toBeNull()
        ->and($pendingUser->fresh()->status)->toBe('active');

    // Cannot approve twice
    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.approve', $pendingMhs), [])
        ->assertSessionHasErrors('status');
});

test('superadmin reject requires catatan_verifikasi and sets status to rejected', function () {
    $admin = createAdminUser();
    $user = User::create([
        'username' => 'mhs_tolak',
        'email' => 'tolak@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'pending',
    ]);
    $mhs = Mahasiswa::create([
        'user_id' => $user->id,
        'nama' => 'Calon Ditolak',
        'asal_universitas' => 'UB',
        'program_studi' => 'IF',
        'status_verifikasi' => 'pending',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.reject', $mhs), ['catatan_verifikasi' => ''])
        ->assertSessionHasErrors('catatan_verifikasi');

    $this->actingAs($admin)
        ->post(route('admin.mahasiswa.reject', $mhs), ['catatan_verifikasi' => 'Surat tidak terbaca'])
        ->assertRedirect(route('admin.mahasiswa.index'));

    expect($mhs->fresh()->status_verifikasi)->toBe('ditolak')
        ->and($mhs->fresh()->catatan_verifikasi)->toBe('Surat tidak terbaca')
        ->and($user->fresh()->status)->toBe('rejected');
});

test('superadmin can add mahasiswa directly without bidang and document is stored privately', function () {
    Storage::fake('local');
    $admin = createAdminUser();

    $response = $this->actingAs($admin)->post(route('admin.mahasiswa.store'), [
        'username' => 'adm_mhs',
        'email' => 'adm_mhs@kampus.ac.id',
        'password' => 'password123',
        'nama' => 'Mahasiswa Admin',
        'nim' => '12345001',
        'asal_universitas' => 'UNESA',
        'program_studi' => 'TI',
        'dokumen_pendaftaran' => UploadedFile::fake()->image('surat.jpg'),
    ]);

    $response->assertRedirect(route('admin.mahasiswa.index'));

    $mhs = Mahasiswa::where('nim', '12345001')->firstOrFail();
    expect($mhs->status_verifikasi)->toBe('disetujui')
        ->and($mhs->bidang_id)->toBeNull()
        ->and($mhs->added_by_user_id)->toBe($admin->id)
        ->and($mhs->user->status)->toBe('active');

    Storage::disk('local')->assertExists($mhs->dokumen_pendaftaran);
});

test('mentor can add mahasiswa locked to mentor bidang and cannot add without bidang', function () {
    Storage::fake('local');
    $bidangA = Bidang::create(['nama_bidang' => 'APTIKA', 'kuota' => 5]);
    $bidangB = Bidang::create(['nama_bidang' => 'Statistik', 'kuota' => 5]);

    [$mentorUser, $mentor] = createMentorUser($bidangA, 'mentor_a');
    [$mentorNoBidang] = createMentorUser(null, 'mentor_nobidang');

    // Mentor without bidang is blocked
    $this->actingAs($mentorNoBidang)
        ->get(route('mentor.mahasiswa.create'))
        ->assertRedirect(route('mentor.mahasiswa.index'));

    $this->actingAs($mentorNoBidang)
        ->post(route('mentor.mahasiswa.store'), [
            'username' => 'fail_mhs',
            'email' => 'fail@kampus.ac.id',
            'password' => 'password123',
            'nama' => 'Gagal',
            'asal_universitas' => 'ITS',
            'program_studi' => 'TI',
            'dokumen_pendaftaran' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('mentor.mahasiswa.index'));

    expect(User::where('username', 'fail_mhs')->exists())->toBeFalse();

    // Mentor with bidang adds student (even if request tries to inject bidangB)
    $this->actingAs($mentorUser)
        ->post(route('mentor.mahasiswa.store'), [
            'username' => 'mnt_mhs',
            'email' => 'mnt_mhs@kampus.ac.id',
            'password' => 'password123',
            'nama' => 'Anak Bimbingan',
            'nim' => '99887766',
            'asal_universitas' => 'ITS',
            'program_studi' => 'Informatika',
            'bidang_id' => $bidangB->id,
            'dokumen_pendaftaran' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('mentor.mahasiswa.index'));

    $mhs = Mahasiswa::where('nim', '99887766')->firstOrFail();
    expect($mhs->bidang_id)->toBe($bidangA->id)
        ->and($mhs->status_verifikasi)->toBe('disetujui')
        ->and($mhs->added_by_user_id)->toBe($mentorUser->id)
        ->and($mhs->user->status)->toBe('active');
});

test('document access is strictly authorized for admin, mentor, and mahasiswa', function () {
    Storage::fake('local');
    $bidangA = Bidang::create(['nama_bidang' => 'APTIKA', 'kuota' => 5]);
    $bidangB = Bidang::create(['nama_bidang' => 'Statistik', 'kuota' => 5]);

    $admin = createAdminUser();
    [$mentorA] = createMentorUser($bidangA, 'mentor_doc_a');
    [$mentorB] = createMentorUser($bidangB, 'mentor_doc_b');

    $path = Storage::disk('local')->putFile('pendaftaran', UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'));

    $u1 = User::create([
        'username' => 'mhs_doc_1',
        'email' => 'doc1@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);
    $mhs1 = Mahasiswa::create([
        'user_id' => $u1->id,
        'bidang_id' => $bidangA->id,
        'nama' => 'Mhs Satu',
        'asal_universitas' => 'ITS',
        'program_studi' => 'TI',
        'status_verifikasi' => 'disetujui',
        'dokumen_pendaftaran' => $path,
    ]);

    $u2 = User::create([
        'username' => 'mhs_doc_2',
        'email' => 'doc2@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);
    Mahasiswa::create([
        'user_id' => $u2->id,
        'bidang_id' => $bidangB->id,
        'nama' => 'Mhs Dua',
        'asal_universitas' => 'UNAIR',
        'program_studi' => 'SI',
        'status_verifikasi' => 'disetujui',
    ]);

    // Admin allowed
    $this->actingAs($admin)->get(route('files.pendaftaran', $mhs1))->assertOk();
    // Same bidang mentor allowed
    $this->actingAs($mentorA)->get(route('files.pendaftaran', $mhs1))->assertOk();
    // Different bidang mentor forbidden
    $this->actingAs($mentorB)->get(route('files.pendaftaran', $mhs1))->assertForbidden();
    // Owner mahasiswa allowed
    $this->actingAs($u1)->get(route('files.pendaftaran', $mhs1))->assertOk();
    // Other mahasiswa forbidden
    $this->actingAs($u2)->get(route('files.pendaftaran', $mhs1))->assertForbidden();
});

test('active mahasiswa without bidang_id can access dashboard and stage 1 presensi without error', function () {
    $user = User::create([
        'username' => 'mhs_nobidang',
        'email' => 'nobidang@test.com',
        'password' => 'password123',
        'role' => 'mahasiswa',
        'status' => 'active',
        'has_agreed_to_rules' => true,
    ]);

    Mahasiswa::create([
        'user_id' => $user->id,
        'bidang_id' => null,
        'nama' => 'Tanpa Bidang',
        'asal_universitas' => 'ITS',
        'program_studi' => 'TI',
        'status_verifikasi' => 'disetujui',
    ]);

    $this->actingAs($user)
        ->get(route('mahasiswa.dashboard'))
        ->assertOk()
        ->assertSee('Belum Ditentukan');

    $this->actingAs($user)
        ->get(route('mahasiswa.presensi.index'))
        ->assertOk();
});

test('uploaded document is deleted if database transaction fails during registration', function () {
    Storage::fake('local');

    Mahasiswa::creating(function () {
        throw new RuntimeException('Simulated DB error');
    });

    try {
        $this->withoutExceptionHandling()->post(route('register.post'), [
            'username' => 's2_atomic_fail',
            'email' => 's2_atomic@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'nama' => 'Atomic Test',
            'asal_universitas' => 'ITS',
            'program_studi' => 'TI',
            'dokumen_pendaftaran' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ]);
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toBe('Simulated DB error');
    } finally {
        Mahasiswa::flushEventListeners();
    }

    expect(Storage::disk('local')->files('pendaftaran'))->toBeEmpty()
        ->and(User::where('username', 's2_atomic_fail')->exists())->toBeFalse();
});
