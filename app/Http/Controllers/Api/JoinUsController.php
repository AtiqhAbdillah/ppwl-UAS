<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\JoinUsController as WebJoinUsController;
use App\Models\Event;
use App\Models\JoinUsApplication;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JoinUsController extends Controller
{
    use ApiResponse;

    protected function authorizeJoinUs(Request $request): ?JsonResponse
    {
        if (! $request->user()?->canManage('join_us')) {
            return $this->errorResponse('Akses ditolak. Anda tidak memiliki izin untuk mengelola Join Us.', 403);
        }

        return null;
    }

    /**
     * GET /api/join-us
     * Mengambil pengaturan pendaftaran volunteer, kolaborasi, dan daftar event relawan.
     */
    public function index(): JsonResponse
    {
        $webController = new WebJoinUsController();
        $settings = $webController->getSettings();

        $events = Event::latest()->get()->map(fn (Event $event) => $this->formatEvent($event));

        return $this->successResponse([
            'volunteer'     => $settings['volunteer'],
            'collaboration' => $settings['collaboration'],
            'events'        => $events,
        ], 'Data Join Us & Events berhasil diambil.');
    }

    /**
     * GET /api/events
     * Daftar seluruh event relawan.
     */
    public function events(): JsonResponse
    {
        $events = Event::latest()->get()->map(fn (Event $event) => $this->formatEvent($event));

        return $this->successResponse($events, 'Daftar event sukarelawan berhasil diambil.');
    }

    /**
     * GET /api/events/{slug}
     * Detail satu event sukarelawan berdasarkan slug atau ID.
     */
    public function showEvent(string $slug): JsonResponse
    {
        $event = Event::where('slug', $slug)
            ->when(is_numeric($slug), fn ($q) => $q->orWhere('id', (int) $slug))
            ->first();

        if (! $event) {
            return $this->errorResponse('Event tidak ditemukan.', 404);
        }

        return $this->successResponse(
            $this->formatEvent($event),
            'Detail event berhasil diambil.'
        );
    }

    public function storeApplication(Request $request): JsonResponse
    {
        $type = $request->input('type');
        $webController = new WebJoinUsController();
        $settings = $webController->getSettings();

        if ($type === 'volunteer' && in_array(strtolower((string) ($settings['volunteer']['status'] ?? 'buka')), ['tutup', 'berakhir', 'closed'])) {
            return $this->errorResponse('Pendaftaran volunteer sedang ditutup.', 422);
        }

        if ($type === 'collaboration' && in_array(strtolower((string) ($settings['collaboration']['status'] ?? 'buka')), ['tutup', 'berakhir', 'closed'])) {
            return $this->errorResponse('Pengajuan kerja sama sedang ditutup.', 422);
        }

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(['volunteer', 'event', 'collaboration'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'organization' => [
                Rule::prohibitedIf($type !== 'collaboration'),
                Rule::requiredIf($type === 'collaboration'),
                'nullable',
                'string',
                'max:255',
            ],
            'event_id' => [
                Rule::prohibitedIf($type !== 'event'),
                Rule::requiredIf($type === 'event'),
                'nullable',
                'integer',
                Rule::exists('events', 'id')->where(fn ($query) => $query->where('registration_status', 'Buka')),
            ],
            'availability' => [Rule::prohibitedIf($type !== 'volunteer'), 'nullable', 'string', 'max:255'],
            'motivation' => ['required', 'string', 'max:2000'],
            'website' => ['prohibited'],
        ]);

        $application = JoinUsApplication::create([
            'type' => $validated['type'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp' => $validated['whatsapp'],
            'organization' => $validated['organization'] ?? null,
            'event_id' => $validated['event_id'] ?? null,
            'availability' => $validated['availability'] ?? null,
            'motivation' => $validated['motivation'],
        ]);

        return $this->successResponse(
            $application,
            'Terima kasih, formulir Anda sudah terkirim. Tim kami akan menghubungi Anda.',
            201
        );
    }

    public function updateSettings(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeJoinUs($request)) {
            return $deny;
        }

        $section = $request->input('section');
        $webController = new WebJoinUsController();
        $settings = $webController->getSettings();
        unset($settings['events']);

        if ($section === 'volunteer') {
            $validated = $request->validate([
                'title'       => ['required', 'string', 'max:255'],
                'form_link'   => ['required', 'url', 'max:500'],
                'status'      => ['required', 'string', 'in:Buka,Tutup'],
                'description' => ['nullable', 'string', 'max:1000'],
            ]);

            $settings['volunteer'] = array_merge($settings['volunteer'], $validated);
        } elseif ($section === 'collaboration') {
            $validated = $request->validate([
                'title'            => ['required', 'string', 'max:255'],
                'form_link'        => ['required', 'url', 'max:500'],
                'contact_email'    => ['nullable', 'email', 'max:255'],
                'contact_whatsapp' => ['nullable', 'string', 'max:50'],
                'status'           => ['required', 'string', 'in:Buka,Tutup'],
                'description'      => ['nullable', 'string', 'max:1000'],
            ]);

            $settings['collaboration'] = array_merge($settings['collaboration'], $validated);
        } else {
            return $this->errorResponse('Parameter section wajib diisi dengan "volunteer" atau "collaboration".', 422);
        }

        $path = storage_path('app/join_us_settings.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $this->successResponse($settings[$section], 'Pengaturan Join Us (' . $section . ') berhasil diperbarui!');
    }

    public function storeEvent(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeJoinUs($request)) {
            return $deny;
        }

        $validated = $request->validate([
            'title'        => ['required', 'string', 'max:255'],
            'area'         => ['required', 'string', 'max:255'],
            'schedule'     => ['nullable', 'date'],
            'deadline'     => ['nullable', 'date'],
            'quota'        => ['nullable', 'integer', 'min:1'],
            'status'       => ['required', 'string', 'in:Buka,Tutup'],
            'form_link'    => ['nullable', 'url', 'max:500'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'poster_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'juknis_file'  => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $posterPath = null;
        if ($request->hasFile('poster_image')) {
            $dir = public_path('assets/images/events');
            File::ensureDirectoryExists($dir);
            $file = $request->file('poster_image');
            $posterPath = 'event_poster_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $posterPath);
        }

        $documentPath = null;
        if ($request->hasFile('juknis_file')) {
            $dir = public_path('assets/documents/juknis');
            File::ensureDirectoryExists($dir);
            $file = $request->file('juknis_file');
            $documentPath = 'juknis_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $documentPath);
        }

        $event = Event::create([
            'name'                  => $validated['title'],
            'slug'                  => $this->generateUniqueSlug($validated['title']),
            'location'              => $validated['area'],
            'registration_status'   => $validated['status'],
            'schedule'              => $validated['schedule'] ?? null,
            'registration_deadline' => $validated['deadline'] ?? null,
            'volunteer_quota'       => $validated['quota'] ?? null,
            'form_url'              => $validated['form_link'] ?? null,
            'poster_path'           => $posterPath,
            'document_path'         => $documentPath,
            'description'           => $validated['description'] ?? null,
            'created_by'            => $request->user()->id,
        ]);

        return $this->successResponse($this->formatEvent($event), 'Event sukarelawan berhasil ditambahkan!', 201);
    }

    public function updateEvent(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizeJoinUs($request)) {
            return $deny;
        }

        $event = Event::find($id);
        if (! $event) {
            return $this->errorResponse('Event tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'area'          => ['required', 'string', 'max:255'],
            'schedule'      => ['nullable', 'date'],
            'deadline'      => ['nullable', 'date'],
            'quota'         => ['nullable', 'integer', 'min:1'],
            'status'        => ['required', 'string', 'in:Buka,Tutup'],
            'form_link'     => ['nullable', 'url', 'max:500'],
            'description'   => ['nullable', 'string', 'max:2000'],
            'poster_image'  => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'juknis_file'   => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_poster' => ['nullable', 'boolean'],
        ]);

        $posterDir = public_path('assets/images/events');
        $posterPath = $event->poster_path;

        if ($request->boolean('remove_poster') && ! $request->hasFile('poster_image')) {
            if ($posterPath && File::exists($posterDir . '/' . $posterPath)) {
                File::delete($posterDir . '/' . $posterPath);
            }
            $posterPath = null;
        }

        if ($request->hasFile('poster_image')) {
            File::ensureDirectoryExists($posterDir);
            if ($posterPath && File::exists($posterDir . '/' . $posterPath)) {
                File::delete($posterDir . '/' . $posterPath);
            }
            $file = $request->file('poster_image');
            $posterPath = 'event_poster_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
            $file->move($posterDir, $posterPath);
        }

        $docDir = public_path('assets/documents/juknis');
        $documentPath = $event->document_path;

        if ($request->hasFile('juknis_file')) {
            File::ensureDirectoryExists($docDir);
            if ($documentPath && File::exists($docDir . '/' . $documentPath)) {
                File::delete($docDir . '/' . $documentPath);
            }
            $file = $request->file('juknis_file');
            $documentPath = 'juknis_' . time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
            $file->move($docDir, $documentPath);
        }

        $slug = $event->name !== $validated['title']
            ? $this->generateUniqueSlug($validated['title'], $event->id)
            : $event->slug;

        $event->update([
            'name'                  => $validated['title'],
            'slug'                  => $slug,
            'location'              => $validated['area'],
            'registration_status'   => $validated['status'],
            'schedule'              => $validated['schedule'] ?? null,
            'registration_deadline' => $validated['deadline'] ?? null,
            'volunteer_quota'       => $validated['quota'] ?? null,
            'form_url'              => $validated['form_link'] ?? null,
            'poster_path'           => $posterPath,
            'document_path'         => $documentPath,
            'description'           => $validated['description'] ?? null,
        ]);

        return $this->successResponse($this->formatEvent($event), 'Event berhasil diperbarui!');
    }

    public function destroyEvent(Request $request, int $id): JsonResponse
    {
        if ($deny = $this->authorizeJoinUs($request)) {
            return $deny;
        }

        $event = Event::find($id);
        if (! $event) {
            return $this->errorResponse('Event tidak ditemukan.', 404);
        }

        if ($event->poster_path && File::exists(public_path('assets/images/events/' . $event->poster_path))) {
            File::delete(public_path('assets/images/events/' . $event->poster_path));
        }
        if ($event->document_path && File::exists(public_path('assets/documents/juknis/' . $event->document_path))) {
            File::delete(public_path('assets/documents/juknis/' . $event->document_path));
        }

        $event->delete();

        return $this->successResponse(null, 'Event sukarelawan berhasil dihapus!');
    }

    protected function formatEvent(Event $event): array
    {
        return [
            'id'                    => $event->id,
            'title'                 => $event->name,
            'slug'                  => $event->slug,
            'category'              => 'Volunteer Event',
            'area'                  => $event->location,
            'schedule'              => $event->schedule?->toDateString(),
            'schedule_formatted'    => $event->schedule ? $event->schedule->translatedFormat('d F Y') : 'Akan diumumkan',
            'deadline'              => $event->registration_deadline?->toDateString(),
            'deadline_formatted'    => $event->registration_deadline ? $event->registration_deadline->translatedFormat('d F Y') : 'Belum ditentukan',
            'quota'                 => $event->volunteer_quota,
            'status'                => $event->registration_status,
            'form_link'             => $event->form_url,
            'description'           => $event->description,
            'poster_path'           => $event->poster_path,
            'poster_url'            => $event->poster_path ? asset('assets/images/events/' . $event->poster_path) : null,
            'juknis_path'           => $event->document_path,
            'juknis_url'            => $event->document_path ? asset('assets/documents/juknis/' . $event->document_path) : null,
            'created_at'            => $event->created_at?->toISOString(),
        ];
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug ?: 'event';
        $counter = 2;

        while (Event::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = ($baseSlug ?: 'event') . '-' . $counter++;
        }

        return $slug;
    }
}