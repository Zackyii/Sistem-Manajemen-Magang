<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Kehadiran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PresensiController extends Controller
{
    /**
     * Show the presensi page.
     */
    public function index(): View
    {
        $mahasiswa = auth()->user()->mahasiswa;

        $kehadiranHariIni = Kehadiran::where('mahasiswa_id', $mahasiswa->id)
            ->whereDate('tanggal', today())
            ->first();

        $riwayatKehadiran = Kehadiran::where('mahasiswa_id', $mahasiswa->id)
            ->latest('tanggal')
            ->take(10)
            ->get();

        $bulanIni = now();
        $ringkasanBulan = [
            'hadir' => Kehadiran::where('mahasiswa_id', $mahasiswa->id)
                ->whereMonth('tanggal', $bulanIni->month)->whereYear('tanggal', $bulanIni->year)
                ->whereIn('status', ['hadir', 'terlambat'])->count(),
            'izin_sakit' => Kehadiran::where('mahasiswa_id', $mahasiswa->id)
                ->whereMonth('tanggal', $bulanIni->month)->whereYear('tanggal', $bulanIni->year)
                ->whereIn('status', ['izin', 'sakit'])->count(),
        ];

        $totalHariKerja = Kehadiran::where('mahasiswa_id', $mahasiswa->id)->count();
        $persentaseKehadiran = $totalHariKerja > 0
            ? round(($ringkasanBulan['hadir'] / max($totalHariKerja, 1)) * 100)
            : 0;

        return view('mahasiswa.presensi.index', compact(
            'mahasiswa',
            'kehadiranHariIni',
            'riwayatKehadiran',
            'ringkasanBulan',
            'persentaseKehadiran'
        ));
    }

    /**
     * Store attendance check-in.
     * Handles three types: hadir (selfie+GPS), izin (file bukti), sakit (file bukti).
     */
    public function checkIn(Request $request): RedirectResponse
    {
        $mahasiswa = auth()->user()->mahasiswa;

        if (Kehadiran::where('mahasiswa_id', $mahasiswa->id)->whereDate('tanggal', today())->exists()) {
            return back()->withErrors(['presensi' => 'Anda sudah melakukan presensi hari ini.']);
        }

        $jenisPresensi = $request->input('jenis_presensi', 'hadir');

        // Validate based on type
        if ($jenisPresensi === 'hadir') {
            $request->validate([
                'foto_selfie' => ['required', 'string'],
                'koordinat_lat' => ['required', 'numeric', 'between:-90,90'],
                'koordinat_lng' => ['required', 'numeric', 'between:-180,180'],
                'nama_lokasi' => ['nullable', 'string', 'max:255'],
            ]);
        } else {
            $request->validate([
                'file_bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'keterangan' => ['nullable', 'string', 'max:500'],
                'koordinat_lat' => ['nullable', 'numeric', 'between:-90,90'],
                'koordinat_lng' => ['nullable', 'numeric', 'between:-180,180'],
                'nama_lokasi' => ['nullable', 'string', 'max:255'],
            ]);
        }

        $data = [
            'mahasiswa_id' => $mahasiswa->id,
            'tanggal' => today()->toDateString(),
            'waktu_masuk' => now()->toTimeString(),
            'koordinat_lat' => $request->koordinat_lat,
            'koordinat_lng' => $request->koordinat_lng,
            'nama_lokasi' => $request->nama_lokasi,
            'status_mentor' => 'pending',
            'keterangan' => $request->keterangan,
        ];

        if ($jenisPresensi === 'hadir') {
            // Decode and store base64 selfie — stored in private disk
            $base64Image = $request->foto_selfie;
            if (str_contains($base64Image, ',')) {
                $base64Image = explode(',', $base64Image)[1];
            }
            $decoded = base64_decode($base64Image, true);
            if ($decoded === false || strlen($decoded) < 100) {
                return back()->withErrors(['foto_selfie' => 'Data foto tidak valid.']);
            }

            $imageName = 'selfies/'.$mahasiswa->id.'_'.date('Ymd_His').'.jpg';
            Storage::disk('local')->put($imageName, $decoded);
            $data['foto_selfie'] = $imageName;

            // Determine status by time
            $waktuMasuk = now()->toTimeString();
            $batasTerlambat = '08:00:00';
            $data['status'] = $waktuMasuk > $batasTerlambat ? 'terlambat' : 'hadir';
            $data['status_checkout'] = 'not_checked_out';
        } elseif ($jenisPresensi === 'izin') {
            $data['status'] = 'izin';
            $data['status_checkout'] = 'not_required';
            $data['file_bukti'] = $this->storeUploadedFile($request->file('file_bukti'), 'bukti-izin', $mahasiswa->id);
        } else {
            // sakit
            $data['status'] = 'sakit';
            $data['status_checkout'] = 'not_required';
            $data['file_bukti'] = $this->storeUploadedFile($request->file('file_bukti'), 'bukti-sakit', $mahasiswa->id);
        }

        Kehadiran::create($data);

        $statusLabel = match ($data['status']) {
            'hadir' => 'Hadir',
            'terlambat' => 'Terlambat',
            'izin' => 'Izin',
            'sakit' => 'Izin Sakit',
            default => ucfirst($data['status']),
        };

        return redirect()->route('mahasiswa.presensi.index')
            ->with('success', "Presensi berhasil dicatat. Status: {$statusLabel}.");
    }

    /**
     * Store check-out time and camera selfie.
     * Enforces time windows:
     * - < 15.00 WIB: rejected
     * - 15.00 - 17.00 WIB: normal checkout (auto 'normal')
     * - 17.00 - 21.00 WIB: late checkout application (requires reason + photo, status 'terlambat_pending')
     * - > 21.00 WIB: rejected (late window closed)
     */
    public function checkOut(Request $request): RedirectResponse
    {
        $mahasiswa = auth()->user()->mahasiswa;

        $kehadiran = Kehadiran::where('mahasiswa_id', $mahasiswa->id)
            ->whereDate('tanggal', today())
            ->first();

        if (! $kehadiran) {
            return redirect()->route('mahasiswa.presensi.index')
                ->withErrors(['presensi' => 'Anda belum melakukan presensi masuk hari ini.']);
        }

        // Statuses not requiring checkout
        if (in_array($kehadiran->status, ['izin', 'sakit', 'alpha'], true) || $kehadiran->status_checkout === 'not_required') {
            return redirect()->route('mahasiswa.presensi.index')
                ->withErrors(['presensi' => 'Status presensi Anda tidak memerlukan check-out.']);
        }

        // Already checked out
        if (in_array($kehadiran->status_checkout, ['normal', 'legacy_completed', 'terlambat_disetujui'], true)) {
            return redirect()->route('mahasiswa.presensi.index')
                ->withErrors(['presensi' => 'Anda sudah berhasil melakukan check-out hari ini.']);
        }

        // Already pending mentor review
        if ($kehadiran->status_checkout === 'terlambat_pending') {
            return redirect()->route('mahasiswa.presensi.index')
                ->withErrors(['presensi' => 'Pengajuan check-out terlambat Anda sedang menunggu persetujuan mentor.']);
        }

        // Rejected late checkout is final — cannot reapply
        if ($kehadiran->status_checkout === 'terlambat_ditolak') {
            return redirect()->route('mahasiswa.presensi.index')
                ->withErrors(['presensi' => 'Pengajuan check-out terlambat Anda telah ditolak oleh mentor. Penolakan ini bersifat final dan tidak dapat diajukan ulang.']);
        }

        $now = now();
        $currentTime = $now->format('H:i:s');

        // Window 1: Before 15.00 WIB
        if ($currentTime < '15:00:00') {
            return redirect()->route('mahasiswa.presensi.index')
                ->withErrors(['presensi' => 'Check-out presensi hanya dapat dilakukan mulai pukul 15.00 WIB.']);
        }

        // Window 4: After 21.00 WIB
        if ($currentTime > '21:00:00') {
            return redirect()->route('mahasiswa.presensi.index')
                ->withErrors(['presensi' => 'Batas waktu pengajuan check-out terlambat (pukul 21.00 WIB) telah berakhir.']);
        }

        // Determine checkout mode: normal vs late application
        $isNormal = ($currentTime <= '17:00:00');

        $rules = [
            'foto_checkout' => ['required', 'string'],
            'koordinat_lat_checkout' => ['nullable', 'numeric', 'between:-90,90'],
            'koordinat_lng_checkout' => ['nullable', 'numeric', 'between:-180,180'],
            'nama_lokasi_checkout' => ['nullable', 'string', 'max:255'],
        ];

        if (! $isNormal) {
            $rules['alasan_checkout_terlambat'] = ['required', 'string', 'min:5', 'max:1000'];
        }

        $request->validate($rules, [
            'foto_checkout.required' => 'Foto bukti check-out wajib diambil menggunakan kamera.',
            'alasan_checkout_terlambat.required' => 'Alasan keterlambatan check-out wajib diisi.',
            'alasan_checkout_terlambat.min' => 'Alasan keterlambatan check-out minimal 5 karakter.',
        ]);

        $photoPath = $this->storeCheckoutSelfie($request->input('foto_checkout'), $mahasiswa->id);

        $updateData = [
            'waktu_keluar' => $currentTime,
            'foto_checkout' => $photoPath,
            'koordinat_lat_checkout' => $request->koordinat_lat_checkout,
            'koordinat_lng_checkout' => $request->koordinat_lng_checkout,
            'nama_lokasi_checkout' => $request->nama_lokasi_checkout,
        ];

        if ($isNormal) {
            $updateData['status_checkout'] = 'normal';
            $updateData['alasan_checkout_terlambat'] = null;
            $kehadiran->update($updateData);

            return redirect()->route('mahasiswa.presensi.index')
                ->with('success', 'Presensi pulang (check-out) berhasil dicatat.');
        }

        // Late checkout submission (> 17.00 - 21.00 WIB)
        $updateData['status_checkout'] = 'terlambat_pending';
        $updateData['alasan_checkout_terlambat'] = $request->input('alasan_checkout_terlambat');
        $kehadiran->update($updateData);

        return redirect()->route('mahasiswa.presensi.index')
            ->with('success', 'Pengajuan check-out terlambat berhasil dikirim dan menunggu persetujuan mentor.');
    }

    /**
     * Store and validate checkout selfie photo to private storage.
     * Validates Base64, real MIME (image/jpeg, image/png), dimensions and size.
     *
     * @throws ValidationException
     */
    private function storeCheckoutSelfie(string $base64Photo, int $mahasiswaId): string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,/', $base64Photo)) {
            throw ValidationException::withMessages([
                'foto_checkout' => 'Format foto tidak valid. Pengambilan foto wajib menggunakan kamera langsung.',
            ]);
        }

        $rawBase64 = substr($base64Photo, strpos($base64Photo, ',') + 1);
        $binary = base64_decode($rawBase64, true);

        if ($binary === false || strlen($binary) < 100) {
            throw ValidationException::withMessages([
                'foto_checkout' => 'Data biner foto rusak atau tidak terbaca.',
            ]);
        }

        // Max size 5MB
        if (strlen($binary) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'foto_checkout' => 'Ukuran foto melebihi batas maksimum 5MB.',
            ]);
        }

        $imageInfo = @getimagesizefromstring($binary);
        if ($imageInfo === false || empty($imageInfo['mime'])) {
            throw ValidationException::withMessages([
                'foto_checkout' => 'File yang dikirim bukan format gambar yang valid.',
            ]);
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];

        if (! array_key_exists($imageInfo['mime'], $allowedMimes)) {
            throw ValidationException::withMessages([
                'foto_checkout' => 'Tipe gambar tidak didukung. Hanya JPEG dan PNG yang diperbolehkan.',
            ]);
        }

        if ($imageInfo[0] < 100 || $imageInfo[1] < 100) {
            throw ValidationException::withMessages([
                'foto_checkout' => 'Dimensi gambar terlalu kecil.',
            ]);
        }

        $ext = $allowedMimes[$imageInfo['mime']];
        $filename = 'selfies/checkout_'.$mahasiswaId.'_'.date('Ymd_His').'_'.bin2hex(random_bytes(4)).'.'.$ext;

        Storage::disk('local')->put($filename, $binary);

        return $filename;
    }

    /**
     * Store an uploaded file to the private local disk.
     *
     * @return string The relative path stored in the database.
     */
    private function storeUploadedFile(UploadedFile $file, string $subfolder, int $mahasiswaId): string
    {
        $ext = $file->getClientOriginalExtension();
        $filename = $subfolder.'/'.$mahasiswaId.'_'.date('Ymd_His').'.'.$ext;
        $file->storeAs(dirname($filename), basename($filename), ['disk' => 'local']);

        return $filename;
    }
}
