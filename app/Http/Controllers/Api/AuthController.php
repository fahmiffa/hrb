<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!$token = auth('api')->attempt($credentials)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $this->respondWithToken($token);
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        $user = auth('api')->user();
        if ($user) {
            $user->load(['employe.position.salary.parameters', 'employe.jadwal']);
        }
        return response()->json($user);
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return $this->respondWithToken(auth('api')->refresh());
    }

    /**
     * Get the token array structure.
     *
     * @param  string $token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function respondWithToken($token)
    {
        $user = auth('api')->user();
        if ($user) {
            $user->load(['employe.position.salary.parameters', 'employe.jadwal']);
        }

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => $user
        ]);
    }

    /**
     * Upload & update avatar profil pengguna (dengan kompresi server-side).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120', // max 5MB sebelum kompresi
        ]);

        $user = auth('api')->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $file = $request->file('avatar');
        $fileName = 'avatar_' . $user->id . '_' . time() . '.jpg';
        $destinationDir = storage_path('app/public/avatars');

        if (!file_exists($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        $destinationPath = $destinationDir . '/' . $fileName;

        // Kompresi Server-Side menggunakan GD
        $this->compressAndSaveImage($file->getPathname(), $destinationPath, 400, 400, 75);

        // Hapus avatar lama jika ada
        if ($user->avatar && file_exists(storage_path('app/public/' . $user->avatar))) {
            @unlink(storage_path('app/public/' . $user->avatar));
        }

        $avatarPath = 'avatars/' . $fileName;
        $user->update(['avatar' => $avatarPath]);

        if ($user->employe) {
            $user->employe->update(['avatar' => $avatarPath]);
        }

        $user->load(['employe.position.salary.parameters', 'employe.jadwal']);

        return response()->json([
            'success' => true,
            'message' => 'Avatar berhasil diperbarui dan dikompresi',
            'avatar_url' => asset('storage/' . $avatarPath),
            'user' => $user,
        ]);
    }

    /**
     * Helper kompresi dan resize gambar di sisi server (PHP GD).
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

        // Hitung scaling rasio (center crop / scale fit)
        $ratio = min($maxWidth / $srcWidth, $maxHeight / $srcHeight, 1.0);
        $dstWidth  = (int) round($srcWidth * $ratio);
        $dstHeight = (int) round($srcHeight * $ratio);

        $dstImage = imagecreatetruecolor($dstWidth, $dstHeight);

        // Pertahankan warna putih untuk latar belakang jika ada transparansi
        $white = imagecolorallocate($dstImage, 255, 255, 255);
        imagefilledrectangle($dstImage, 0, 0, $dstWidth, $dstHeight, $white);

        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);

        // Simpan sebagai JPEG terkompresi dengan kualitas 75%
        imagejpeg($dstImage, $destinationPath, $quality);

        imagedestroy($srcImage);
        imagedestroy($dstImage);
    }
}

