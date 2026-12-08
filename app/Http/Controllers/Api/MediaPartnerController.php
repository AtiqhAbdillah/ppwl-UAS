<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MediaPartnerController as WebMediaPartnerController;
use App\Http\Resources\PublicationResource;
use App\Models\MediaPartner;
use App\Models\Publication;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MediaPartnerController extends Controller
{
    use ApiResponse;

    protected function authorizePartners(Request $request): ?JsonResponse
    {
        if (! $request->user()?->canManage('media_partners')) {
            return $this->errorResponse('Akses ditolak. Anda tidak memiliki izin untuk mengelola Media Partner.', 403);
        }

        return null;
    }

    /**
     * GET /api/media-partners
     * Mengambil daftar logo mitra, profil mitra, dan artikel kemitraan.
     */
    public function index(Request $request): JsonResponse
    {
        $partners = MediaPartner::latest()->get()->map(fn (MediaPartner $partner) => [
            'id'         => $partner->id,
            'name'       => $partner->name,
            'image_path' => $partner->image_path,
            'logo_url'   => $partner->image_path
                ? asset('assets/images/partners/' . $partner->image_path)
                : null,
            'created_at' => $partner->created_at?->toISOString(),
        ]);

        $partnershipArticles = Publication::where('status', 'published')
            ->whereIn('category', ['Partnership', 'partnership', 'Kemitraan', 'kemitraan'])
            ->latest('published_at')
            ->take((int) $request->query('article_limit', 6))
            ->get();

        return $this->successResponse([
            'partners'             => $partners,
            'profiles'             => WebMediaPartnerController::getProfiles(),
            'partnership_articles' => PublicationResource::collection($partnershipArticles)->resolve(),
        ], 'Data kemitraan dan media partner berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->authorizePartners($request)) {
            return $deny;
        }

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'logo_image' => ['required', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:3072'],
        ]);

        $file = $request->file('logo_image');
        $fileName = 'partner_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
        $destination = public_path('assets/images/partners');

        File::ensureDirectoryExists($destination);
        $file->move($destination, $fileName);

        $partner = MediaPartner::create([
            'name'       => $validated['name'],
            'image_path' => $fileName,
            'created_by' => $request->user()->id,
        ]);

        return $this->successResponse($this->formatPartner($partner), 'Logo media partner berhasil ditambahkan!', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizePartners($request)) {
            return $deny;
        }

        $partner = MediaPartner::find($id);
        if (! $partner) {
            return $this->errorResponse('Media partner tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'logo_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:3072'],
        ]);

        $partner->name = $validated['name'];

        if ($request->hasFile('logo_image')) {
            $destination = public_path('assets/images/partners');
            File::ensureDirectoryExists($destination);

            if ($partner->image_path && File::exists($destination . '/' . $partner->image_path)) {
                @unlink($destination . '/' . $partner->image_path);
            }

            $file = $request->file('logo_image');
            $fileName = 'partner_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
            $file->move($destination, $fileName);

            $partner->image_path = $fileName;
        }

        $partner->save();

        return $this->successResponse($this->formatPartner($partner), 'Media partner berhasil diperbarui!');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizePartners($request)) {
            return $deny;
        }

        $partner = MediaPartner::find($id);
        if (! $partner) {
            return $this->errorResponse('Media partner tidak ditemukan.', 404);
        }

        $filePath = public_path('assets/images/partners/' . $partner->image_path);
        if ($partner->image_path && File::exists($filePath)) {
            @unlink($filePath);
        }

        $partner->delete();

        return $this->successResponse(null, 'Logo media partner berhasil dihapus!');
    }

    protected function formatPartner(MediaPartner $partner): array
    {
        return [
            'id'         => $partner->id,
            'name'       => $partner->name,
            'image_path' => $partner->image_path,
            'logo_url'   => $partner->image_path ? asset('assets/images/partners/' . $partner->image_path) : null,
            'created_at' => $partner->created_at?->toISOString(),
        ];
    }
}