<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Models\Jadwal;
use App\Models\Config;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PresensiController extends Controller
{
    /**
     * Store attendance from QR Code
     */
    public function storeFromQr(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'status' => 'required|in:masuk,keluar',
        ]);

        $token = $request->token;
        $status = $request->status;
        $user = auth()->user();

        // 1. Validate Token from Cache
        if (!Cache::has('qr_token_' . $token)) {
            return response()->json([
                'success' => false,
                'message' => 'Token QR Code tidak valid atau sudah kadaluarsa.'
            ], 422);
        }

        // 2. Identify User & Work Schedule
        $jadwal = $user->employe->jadwal ?? Jadwal::first();
        if (!$jadwal) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal kerja Anda belum diatur.'
            ], 422);
        }

        $now = Carbon::now('Asia/Jakarta');
        $tanggal = $now->toDateString();

        // 3. Logic for Night Shift Check-out
        if ($status === 'keluar') {
            $isNightShift = $jadwal->jam_keluar < $jadwal->jam_masuk;
            if ($isNightShift && $now->hour < 12) {
                $tanggal = $now->copy()->subDay()->toDateString();
            }

            // Must have check-in for the same date
            $hasCheckIn = Presensi::where('user_id', $user->id)
                ->where('tanggal', $tanggal)
                ->where('status', 'masuk')
                ->exists();

            if (!$hasCheckIn) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda belum melakukan absen masuk.'
                ], 422);
            }
        }

        // 4. Check for Duplicate
        $exists = Presensi::where('user_id', $user->id)
            ->where('tanggal', $tanggal)
            ->where('status', $status)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah melakukan absen ' . $status . ' hari ini.'
            ], 422);
        }

        // 5. Create Attendance Record
        $presensi = Presensi::create([
            'user_id' => $user->id,
            'jadwal_id' => $jadwal->id,
            'status' => $status,
            'jam' => $now->toTimeString(),
            'tanggal' => $tanggal,
        ]);

        // 6. Optional: Burn token after use to prevent replay
        // Cache::forget('qr_token_' . $token);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil absen ' . $status . '.',
            'data' => [
                'jam' => $presensi->jam,
                'tanggal' => $presensi->tanggal,
                'status' => $presensi->status
            ]
        ]);
    }
    /**
     * Get attendance config (geofence location, radius, selfie anti-replay challenge)
     */
    public function getConfig()
    {
        $officeLat = Config::where('key', 'office_latitude')->value('value') ?? '-6.861770300184244';
        $officeLng = Config::where('key', 'office_longitude')->value('value') ?? '109.0144957680002';
        $officeRadius = Config::where('key', 'office_radius_meters')->value('value') ?? '100'; // default 100 meters

        // Generate dynamic nonce for anti-replay verification
        $nonce = bin2hex(random_bytes(16));
        $serverTimestamp = Carbon::now('Asia/Jakarta')->timestamp;
        
        // Cache nonce for 5 minutes
        Cache::put('selfie_nonce_' . auth()->id() . '_' . $nonce, $serverTimestamp, 300);

        return response()->json([
            'success' => true,
            'data' => [
                'office_latitude' => (float)$officeLat,
                'office_longitude' => (float)$officeLng,
                'office_radius_meters' => (float)$officeRadius,
                'server_time' => Carbon::now('Asia/Jakarta')->toIso8601String(),
                'server_timestamp' => $serverTimestamp,
                'nonce' => $nonce,
            ]
        ]);
    }

    /**
     * Store attendance from Selfie / Biometric Face Recognition
     */
    public function storeFromSelfie(Request $request)
    {
        $request->validate([
            'status' => 'required|in:masuk,keluar',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'accuracy' => 'nullable|numeric',
            'is_mock' => 'nullable|boolean',
            'nonce' => 'required|string',
            'client_timestamp' => 'required|numeric',
        ]);

        $user = auth()->user();
        $status = $request->status;
        $latitude = (float)$request->latitude;
        $longitude = (float)$request->longitude;
        $accuracy = (float)($request->accuracy ?? 0);
        $isMock = (bool)$request->is_mock;
        $nonce = $request->nonce;
        $clientTimestamp = (int)$request->client_timestamp;

        // 1. Mock Location Check
        if ($isMock) {
            return response()->json([
                'success' => false,
                'message' => 'Terdeteksi penggunaan Lokasi Palsu (Fake GPS). Absensi dibatalkan.'
            ], 422);
        }

        // 2. Accuracy Check (e.g. reject if accuracy > 100 meters)
        if ($accuracy > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Akurasi GPS terlalu rendah (' . round($accuracy) . 'm). Silakan pindah ke area terbuka.'
            ], 422);
        }

        // 3. Anti-Replay & Server Timestamp Validation
        $nonceKey = 'selfie_nonce_' . $user->id . '_' . $nonce;
        if (!Cache::has($nonceKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi absensi tidak valid atau kadaluarsa (Anti-Replay Protection). Silakan coba lagi.'
            ], 422);
        }

        $serverSavedTime = Cache::get($nonceKey);
        $currentServerTime = Carbon::now('Asia/Jakarta')->timestamp;

        // Ensure the request is within 5 minutes of nonce issuance
        if (abs($currentServerTime - $serverSavedTime) > 300) {
            Cache::forget($nonceKey);
            return response()->json([
                'success' => false,
                'message' => 'Waktu request selfie telah kadaluarsa. Silakan muat ulang halaman.'
            ], 422);
        }

        // Invalidate nonce immediately (One-Time Token)
        Cache::forget($nonceKey);

        // 4. Geofence Verification (Haversine formula)
        $officeLat = (float)(Config::where('key', 'office_latitude')->value('value') ?? '-6.861770300184244');
        $officeLng = (float)(Config::where('key', 'office_longitude')->value('value') ?? '109.0144957680002');
        $officeRadius = (float)(Config::where('key', 'office_radius_meters')->value('value') ?? '100');

        $distance = $this->calculateDistance($latitude, $longitude, $officeLat, $officeLng);
        
        // Allow geofence check (can be configured or bypassed if coordinates are 0 / not configured)
        if ($officeLat != 0 && $officeLng != 0 && $distance > $officeRadius) {
            return response()->json([
                'success' => false,
                'message' => 'Anda berada di luar radius kantor (' . round($distance) . 'm dari radius max ' . round($officeRadius) . 'm).'
            ], 422);
        }

        // 5. Work Schedule Validation
        $jadwal = $user->employe->jadwal ?? Jadwal::first();
        if (!$jadwal) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal kerja Anda belum diatur.'
            ], 422);
        }

        $now = Carbon::now('Asia/Jakarta');
        $tanggal = $now->toDateString();

        // 6. Logic for Night Shift Check-out
        if ($status === 'keluar') {
            $isNightShift = $jadwal->jam_keluar < $jadwal->jam_masuk;
            if ($isNightShift && $now->hour < 12) {
                $tanggal = $now->copy()->subDay()->toDateString();
            }

            $hasCheckIn = Presensi::where('user_id', $user->id)
                ->where('tanggal', $tanggal)
                ->where('status', 'masuk')
                ->exists();

            if (!$hasCheckIn) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda belum melakukan absen masuk.'
                ], 422);
            }
        }

        // 7. Duplicate Attendance Check
        $exists = Presensi::where('user_id', $user->id)
            ->where('tanggal', $tanggal)
            ->where('status', $status)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah melakukan absen ' . $status . ' hari ini.'
            ], 422);
        }

        // 8. Handle Photo Upload & Server-Side Compression
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $fileName = 'selfie_' . $user->id . '_' . $status . '_' . time() . '.jpg';
            $destinationDir = storage_path('app/public/presensi');

            if (!file_exists($destinationDir)) {
                mkdir($destinationDir, 0755, true);
            }

            $destinationPath = $destinationDir . '/' . $fileName;

            // Compress image using GD (max 600x600, quality 75)
            $this->compressAndSaveImage($file->getPathname(), $destinationPath, 600, 600, 75);
            $photoPath = 'presensi/' . $fileName;
        }

        // 9. Create Attendance Record
        $presensi = Presensi::create([
            'user_id' => $user->id,
            'jadwal_id' => $jadwal->id,
            'status' => $status,
            'photo' => $photoPath,
            'jam' => $now->toTimeString(),
            'tanggal' => $tanggal,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil absen selfie ' . $status . '.',
            'data' => [
                'jam' => $presensi->jam,
                'tanggal' => $presensi->tanggal,
                'status' => $presensi->status,
                'photo_url' => $presensi->photo_url,
                'distance' => round($distance, 1),
            ]
        ]);
    }

    /**
     * Helper server-side image compression using PHP GD
     */
    private function compressAndSaveImage(string $sourcePath, string $destinationPath, int $maxWidth, int $maxHeight, int $quality): void
    {
        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) {
            copy($sourcePath, $destinationPath);
            return;
        }

        $mime = $imageInfo['mime'];
        switch ($mime) {
            case 'image/jpeg':
            case 'image/jpg':
                $srcImage = @imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $srcImage = @imagecreatefrompng($sourcePath);
                break;
            case 'image/webp':
                $srcImage = @imagecreatefromwebp($sourcePath);
                break;
            default:
                copy($sourcePath, $destinationPath);
                return;
        }

        if (!$srcImage) {
            copy($sourcePath, $destinationPath);
            return;
        }

        $srcWidth  = imagesx($srcImage);
        $srcHeight = imagesy($srcImage);

        $ratio = min($maxWidth / $srcWidth, $maxHeight / $srcHeight, 1.0);
        $dstWidth  = (int) round($srcWidth * $ratio);
        $dstHeight = (int) round($srcHeight * $ratio);

        $dstImage = imagecreatetruecolor($dstWidth, $dstHeight);

        $white = imagecolorallocate($dstImage, 255, 255, 255);
        imagefilledrectangle($dstImage, 0, 0, $dstWidth, $dstHeight, $white);

        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);

        imagejpeg($dstImage, $destinationPath, $quality);

        imagedestroy($srcImage);
        imagedestroy($dstImage);
    }

    /**
     * Calculate Distance between two GPS points using Haversine formula (in meters)
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // in meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Get attendance history for current user
     */
    public function history()
    {
        $history = Presensi::with('jadwal')
            ->where('user_id', auth()->id())
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc')
            ->limit(30)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }
}
