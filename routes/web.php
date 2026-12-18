<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\Mahasiswa;
use App\Http\Controllers\Mentor;
use Illuminate\Support\Facades\Route;

// ─── Guest Routes ──────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post')->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ─── Protected File Serving Routes ────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    // Presensi files: selfie check-in, bukti izin/sakit, foto check-out
    Route::get('/files/presensi/{kehadiran}/{type}', [FileController::class, 'presensi'])
        ->name('files.presensi')
        ->where('type', 'selfie|bukti|checkout');

    // Logbook attachments
    Route::get('/files/logbook/{tanggalan}', [FileController::class, 'logbook'])
        ->name('files.logbook');

    // Pendaftaran (Kominfo approval letter)
    Route::get('/files/pendaftaran/{mahasiswa}', [FileController::class, 'pendaftaran'])
        ->name('files.pendaftaran');
});

// ─── Admin Routes ──────────────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Bidang management
    Route::get('/bidang', [Admin\BidangController::class, 'index'])->name('bidang.index');
    Route::post('/bidang', [Admin\BidangController::class, 'store'])->name('bidang.store');
    Route::put('/bidang/{bidang}', [Admin\BidangController::class, 'update'])->name('bidang.update');
    Route::delete('/bidang/{bidang}', [Admin\BidangController::class, 'destroy'])->name('bidang.destroy');

    // Kuota requests management
    Route::get('/kuota-requests', [Admin\KuotaRequestController::class, 'index'])->name('kuota-requests.index');
    Route::post('/kuota-requests/{kuotaRequest}/approve', [Admin\KuotaRequestController::class, 'approve'])->name('kuota-requests.approve');
    Route::post('/kuota-requests/{kuotaRequest}/reject', [Admin\KuotaRequestController::class, 'reject'])->name('kuota-requests.reject');

    // Mahasiswa management
    Route::get('/mahasiswa', [Admin\MahasiswaController::class, 'index'])->name('mahasiswa.index');
    Route::get('/mahasiswa/create', [Admin\MahasiswaController::class, 'create'])->name('mahasiswa.create');
    Route::post('/mahasiswa', [Admin\MahasiswaController::class, 'store'])->name('mahasiswa.store');
    Route::get('/mahasiswa/{mahasiswa}', [Admin\MahasiswaController::class, 'show'])->name('mahasiswa.show');
    Route::post('/mahasiswa/{mahasiswa}/approve', [Admin\MahasiswaController::class, 'approve'])->name('mahasiswa.approve');
    Route::post('/mahasiswa/{mahasiswa}/reject', [Admin\MahasiswaController::class, 'reject'])->name('mahasiswa.reject');
    Route::put('/mahasiswa/{mahasiswa}/placement', [Admin\MahasiswaController::class, 'updatePlacement'])->name('mahasiswa.placement');
    Route::post('/mahasiswa/{mahasiswa}/deactivate', [Admin\MahasiswaController::class, 'deactivate'])->name('mahasiswa.deactivate');
    Route::post('/mahasiswa/{mahasiswa}/reactivate', [Admin\MahasiswaController::class, 'reactivate'])->name('mahasiswa.reactivate');

    // Mentor management
    Route::get('/mentor', [Admin\MentorController::class, 'index'])->name('mentor.index');
    Route::post('/mentor', [Admin\MentorController::class, 'store'])->name('mentor.store');
    Route::post('/mentor/{mentor}/assign-bidang', [Admin\MentorController::class, 'assignBidang'])->name('mentor.assign-bidang');
    Route::delete('/mentor/{mentor}', [Admin\MentorController::class, 'destroy'])->name('mentor.destroy');

    // Pengumuman
    Route::get('/pengumuman', [Admin\PengumumanController::class, 'index'])->name('pengumuman.index');
    Route::post('/pengumuman', [Admin\PengumumanController::class, 'store'])->name('pengumuman.store');
    Route::delete('/pengumuman/{pengumuman}', [Admin\PengumumanController::class, 'destroy'])->name('pengumuman.destroy');

    // FITUR CHAT / PESAN DINONAKTIFKAN SEMENTARA (COMMENT-OUT ONLY — jangan hapus)
    // Route::get('/pesan', [Admin\PesanController::class, 'index'])->name('pesan.index');
    // Route::patch('/pesan/{pesan}/mark-read', [Admin\PesanController::class, 'markRead'])->name('pesan.mark-read');
});

// ─── Mentor Routes ─────────────────────────────────────────────────────────────
Route::prefix('mentor')->name('mentor.')->middleware(['auth', 'role:mentor'])->group(function () {
    Route::get('/dashboard', [Mentor\DashboardController::class, 'index'])->name('dashboard');

    // Presensi monitoring & late checkout approval
    Route::get('/presensi', [Mentor\PresensiController::class, 'index'])->name('presensi.index');
    Route::get('/presensi/export', [Mentor\PresensiController::class, 'export'])->name('presensi.export');
    Route::get('/presensi/persetujuan', [Mentor\PresensiController::class, 'approvalQueue'])->name('presensi.persetujuan');
    Route::post('/presensi/{kehadiran}/setujui', [Mentor\PresensiController::class, 'approveCheckout'])->name('presensi.setujui');
    Route::post('/presensi/{kehadiran}/tolak', [Mentor\PresensiController::class, 'rejectCheckout'])->name('presensi.tolak');

    // Logbook review
    Route::get('/logbook', [Mentor\LogbookController::class, 'index'])->name('logbook.index');
    Route::get('/logbook/{tanggalan}', [Mentor\LogbookController::class, 'show'])->name('logbook.show');
    Route::post('/logbook/{tanggalan}/approve', [Mentor\LogbookController::class, 'approve'])->name('logbook.approve');
    Route::post('/logbook/{tanggalan}/reject', [Mentor\LogbookController::class, 'reject'])->name('logbook.reject');
    Route::post('/logbook/bulk-approve', [Mentor\LogbookController::class, 'bulkApprove'])->name('logbook.bulk-approve');

    // Task assignment
    Route::get('/tugas', [Mentor\TugasController::class, 'index'])->name('tugas.index');
    Route::post('/tugas', [Mentor\TugasController::class, 'store'])->name('tugas.store');

    // Grading
    Route::get('/penilaian', [Mentor\PenilaianController::class, 'index'])->name('penilaian.index');
    Route::post('/penilaian', [Mentor\PenilaianController::class, 'store'])->name('penilaian.store');

    // FITUR CHAT / PESAN DINONAKTIFKAN SEMENTARA (COMMENT-OUT ONLY — jangan hapus)
    // Route::get('/pesan', [Mentor\PesanController::class, 'index'])->name('pesan.index');
    // Route::post('/pesan', [Mentor\PesanController::class, 'store'])->name('pesan.store');
    // Route::patch('/pesan/{pesan}/mark-read', [Mentor\PesanController::class, 'markRead'])->name('pesan.mark-read');

    // Permintaan penambahan kuota
    Route::get('/kuota-requests', [Mentor\KuotaRequestController::class, 'index'])->name('kuota-requests.index');
    Route::post('/kuota-requests', [Mentor\KuotaRequestController::class, 'store'])->name('kuota-requests.store');

    // Mahasiswa management (added by mentor)
    Route::get('/mahasiswa', [Mentor\MahasiswaController::class, 'index'])->name('mahasiswa.index');
    Route::get('/mahasiswa/tambah', [Mentor\MahasiswaController::class, 'create'])->name('mahasiswa.create');
    Route::post('/mahasiswa', [Mentor\MahasiswaController::class, 'store'])->name('mahasiswa.store');
    Route::get('/mahasiswa/{mahasiswa}', [Mentor\MahasiswaController::class, 'show'])->name('mahasiswa.show');
});

// ─── Mahasiswa Routes ──────────────────────────────────────────────────────────
Route::prefix('mahasiswa')->name('mahasiswa.')->middleware(['auth', 'role:mahasiswa'])->group(function () {
    // Onboarding (no agreed middleware here — it IS the agreement page)
    Route::get('/panduan', [Mahasiswa\PanduanController::class, 'index'])->name('panduan.index');
    Route::post('/panduan/agree', [Mahasiswa\PanduanController::class, 'agree'])->name('panduan.agree');

    // All other routes require agreement
    Route::middleware('agreed')->group(function () {
        Route::get('/dashboard', [Mahasiswa\DashboardController::class, 'index'])->name('dashboard');

        // Presensi
        Route::get('/presensi', [Mahasiswa\PresensiController::class, 'index'])->name('presensi.index');
        Route::post('/presensi/check-in', [Mahasiswa\PresensiController::class, 'checkIn'])->name('presensi.check-in');
        Route::post('/presensi/check-out', [Mahasiswa\PresensiController::class, 'checkOut'])->name('presensi.check-out');

        // Logbook
        Route::get('/logbook', [Mahasiswa\LogbookController::class, 'index'])->name('logbook.index');
        Route::get('/logbook/create', [Mahasiswa\LogbookController::class, 'create'])->name('logbook.create');
        Route::post('/logbook', [Mahasiswa\LogbookController::class, 'store'])->name('logbook.store');
        Route::get('/logbook/export-pdf', [Mahasiswa\LogbookController::class, 'exportPdf'])->name('logbook.export-pdf');

        // Calendar / Tanggalan
        Route::get('/tanggalan', [Mahasiswa\TanggalanController::class, 'index'])->name('tanggalan.index');
        Route::get('/tanggalan/detail', [Mahasiswa\TanggalanController::class, 'show'])->name('tanggalan.show');

        // FITUR CHAT / PESAN DINONAKTIFKAN SEMENTARA (COMMENT-OUT ONLY — jangan hapus)
        // Route::get('/pesan', [Mahasiswa\PesanController::class, 'index'])->name('pesan.index');
        // Route::post('/pesan', [Mahasiswa\PesanController::class, 'store'])->name('pesan.store');

        // Survey
        Route::get('/survey', [Mahasiswa\SurveyController::class, 'index'])->name('survey.index');
        Route::post('/survey', [Mahasiswa\SurveyController::class, 'store'])->name('survey.store');
    });
});
