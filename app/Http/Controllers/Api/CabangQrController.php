<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Mengembalikan gambar QRIS cabang milik staf login sebagai base64 JSON.
 * Dipakai aplikasi Android agar pemuatan gambar melewati klien API yang sama
 * dan tidak terputus oleh server pengembangan PHP di Windows.
 */
class CabangQrController extends Controller
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $cabang = $user?->cabang;

        if ($cabang === null) {
            return response()->json([
                'message' => __('QRIS cabang belum diunggah.'),
            ], 404);
        }

        $path = $this->qrCodeService->getQrCodePath($cabang);

        if ($path === null) {
            return response()->json([
                'message' => __('QRIS cabang belum diunggah.'),
            ], 404);
        }

        $disk = Storage::disk('public');
        $bytes = $disk->get($path);

        if ($bytes === null) {
            return response()->json([
                'message' => __('QRIS cabang belum dapat dibaca.'),
            ], 404);
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        // Re-encode lewat GD agar gambar selalu berupa JPEG/PNG standar yang
        // ringan dan mudah didekode oleh Android (menghindari error decompress).
        if (function_exists('imagecreatefromstring')) {
            $source = @imagecreatefromstring($bytes);
            if ($source !== false) {
                $width = imagesx($source);
                $height = imagesy($source);
                $maxWidth = 600;
                $newWidth = min($width, $maxWidth);
                $newHeight = max(1, (int) round($height * $newWidth / $width));

                // Selalu digambar di atas latar putih: JPEG tidak punya transparansi,
                // sehingga PNG berlatar transparan akan berubah menjadi hitam.
                $canvas = imagecreatetruecolor($newWidth, $newHeight);
                $white = imagecolorallocate($canvas, 255, 255, 255);
                if ($white !== false) {
                    imagefill($canvas, 0, 0, $white);
                }
                imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

                imageinterlace($canvas, false);
                ob_start();
                imagejpeg($canvas, null, 85);
                $encoded = ob_get_clean();

                if (is_string($encoded) && $encoded !== '') {
                    $bytes = $encoded;
                    $mime = 'image/jpeg';
                }
            }
        }

        return response()->json([
            'data' => [
                'mime' => $mime,
                'base64' => base64_encode($bytes),
                'url' => $this->qrCodeService->getQrCodeUrl($cabang),
            ],
        ]);
    }
}
