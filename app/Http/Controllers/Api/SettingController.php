<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\JoinUsController as WebJoinUsController;
use App\Models\Event;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/settings
     * Mengambil data statistik capaian beranda serta informasi kontak & sosial media footer.
     */
    public function index(): JsonResponse
    {
        return $this->successResponse(
            WebSettingController::getSettings(), 'Pengaturan komunitas berhasil diambil.'
        );
    }

    public function update(Request $request): JsonResponse
    {
        if (! $request->user()?->canManage('identitas_konten')) {
            return $this->errorResponse('Akses ditolak. Anda tidak memiliki izin untuk mengelola Pengaturan & Identitas Konten.', 403);
        }

        $validated = $request->validate([
            'impact_kids'       => ['required', 'string', 'max:50'],
            'book_collection'   => ['required', 'string', 'max:50'],
            'active_volunteers' => ['required', 'string', 'max:50'],
            'village_libraries' => ['required', 'string', 'max:50'],
            'address'           => ['required', 'string', 'max:255'],
            'whatsapp'          => ['nullable', 'string', 'max:50'],
            'email'             => ['nullable', 'email', 'max:100'],
            'instagram'         => ['nullable', 'string', 'max:255'],
            'youtube'           => ['nullable', 'string', 'max:255'],
            'facebook'          => ['nullable', 'string', 'max:255'],
            'tiktok'            => ['nullable', 'string', 'max:255'],
        ]);

        preg_match('/\d+/', $validated['impact_kids'], $m1);
        preg_match('/\d+/', $validated['book_collection'], $m2);
        preg_match('/\d+/', $validated['active_volunteers'], $m3);
        preg_match('/\d+/', $validated['village_libraries'], $m4);

        $settings = [
            'stats' => [
                'impact_kids'       => $validated['impact_kids'],
                'impact_number'     => ! empty($m1[0]) ? (int) $m1[0] : 400,
                'book_collection'   => $validated['book_collection'],
                'book_number'       => ! empty($m2[0]) ? (int) $m2[0] : 500,
                'active_volunteers' => $validated['active_volunteers'],
                'volunteers_number' => ! empty($m3[0]) ? (int) $m3[0] : 20,
                'village_libraries' => $validated['village_libraries'],
                'libraries_number'  => ! empty($m4[0]) ? (int) $m4[0] : 2,
            ],
            'contact' => [
                'address'        => $validated['address'],
                'whatsapp'       => $validated['whatsapp'] ?? '',
                'email'          => $validated['email'] ?? '',
                'instagram'      => $validated['instagram'] ?? '',
                'instagram_show' => $request->boolean('instagram_show', true),
                'youtube'        => $validated['youtube'] ?? '',
                'youtube_show'   => $request->boolean('youtube_show', true),
                'facebook'       => $validated['facebook'] ?? '',
                'facebook_show'  => $request->boolean('facebook_show', true),
                'tiktok'         => $validated['tiktok'] ?? '',
                'tiktok_show'    => $request->boolean('tiktok_show', true),
            ],
        ];

        $path = WebSettingController::getStoragePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($settings, JSON_PRETTY_PRINT));

        return $this->successResponse($settings, 'Pengaturan statistik beranda dan kontak berhasil diperbarui!');
    }
}
