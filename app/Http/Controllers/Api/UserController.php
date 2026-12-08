<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\InviteAdminMail;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    use ApiResponse;

    protected function authorizeSuperAdmin(Request $request): ?JsonResponse
    {
        if (! $request->user()?->isSuperAdmin()) {
            return $this->errorResponse('Akses ditolak. Fitur ini hanya dapat diakses oleh Super Admin.', 403);
        }

        return null;
    }

    protected function formatPrivileges(array $selectedModules): array
    {
        $formatted = [];
        foreach (User::MODULES as $module) {
            $formatted[$module] = in_array($module, $selectedModules, true);
        }

        return $formatted;
    }

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $users = User::withTrashed()
            ->orderByRaw('id = ? DESC', [$request->user()->id])
            ->orderBy('name', 'asc')
            ->get();

        return $this->successResponse([
            'summary' => [
                'total'    => $users->count(),
                'active'   => $users->where('status', 'aktif')->whereNull('deleted_at')->count(),
                'inactive' => $users->filter(fn ($u) => $u->status === 'tidak aktif' || $u->trashed())->count(),
            ],
            'users'   => $users->map(fn (User $u) => $this->formatUser($u)),
        ], 'Daftar akun admin berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'username'     => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._]+$/', 'not_in:create,edit,invite', 'unique:users,username'],
            'email'        => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'     => ['required', 'string', 'min:6'],
            'privileges'   => ['required', 'array', 'min:1'],
            'privileges.*' => ['required', 'string', 'distinct', 'in:' . implode(',', User::MODULES)],
        ]);

        $user = User::create([
            'name'       => $validated['name'],
            'username'   => $validated['username'],
            'email'      => $validated['email'],
            'password'   => Hash::make($validated['password']),
            'role'       => 'admin',
            'status'     => 'aktif',
            'privileges' => $this->formatPrivileges($validated['privileges']),
        ]);

        $emailSent = true;
        try {
            Mail::to($user->email)->send(new InviteAdminMail($user->name, $user->username, $validated['password']));
        } catch (\Throwable $e) {
            $emailSent = false;
            Log::error('Gagal mengirim email undangan admin via API: ' . $e->getMessage());
        }

        $message = $emailSent
            ? 'Akun admin "' . $user->name . '" berhasil dibuat dan email undangan telah dikirim.'
            : 'Akun admin "' . $user->name . '" berhasil dibuat, namun email undangan gagal dikirim.';

        return $this->successResponse([
            'user'       => $this->formatUser($user),
            'email_sent' => $emailSent,
        ], $message, 201);
    }

    public function show(Request $request, string $username): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $user = User::withTrashed()->where('username', $username)->first();
        if (! $user) {
            return $this->errorResponse('Akun admin tidak ditemukan.', 404);
        }

        return $this->successResponse($this->formatUser($user), 'Detail akun admin berhasil diambil.');
    }

    public function update(Request $request, string $username): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $user = User::withTrashed()->where('username', $username)->first();
        if (! $user) {
            return $this->errorResponse('Akun admin tidak ditemukan.', 404);
        }

        $isSuperAdmin = $user->isSuperAdmin();

        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'username'     => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._]+$/', 'not_in:create,edit,invite', 'unique:users,username,' . $user->id],
            'email'        => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password'     => ['nullable', 'string', 'min:6'],
            'privileges'   => $isSuperAdmin ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'privileges.*' => ['required', 'string', 'distinct', 'in:' . implode(',', User::MODULES)],
        ]);

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->email = $validated['email'];
        $user->privileges = $isSuperAdmin
            ? User::fullPrivileges()
            : $this->formatPrivileges($validated['privileges']);

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return $this->successResponse($this->formatUser($user), 'Data akun admin berhasil diperbarui.');
    }

    public function deactivate(Request $request, string $username): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $user = User::where('username', $username)->first();
        if (! $user) {
            return $this->errorResponse('Akun admin aktif tidak ditemukan.', 404);
        }

        if ($user->isSuperAdmin() || $request->user()->id === $user->id) {
            return $this->errorResponse('Akun Super Admin tidak dapat dinonaktifkan sebelum jabatan dipindahtangankan.', 422);
        }

        $user->tokens()->delete(); // Cabut seluruh token API aktif milik user yang dinonaktifkan
        $user->update(['status' => 'tidak aktif']);
        $user->delete();

        return $this->successResponse($this->formatUser($user), 'Akun admin "' . $user->name . '" telah dinonaktifkan.');
    }

    public function restore(Request $request, string $username): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $user = User::onlyTrashed()->where('username', $username)->first();
        if (! $user) {
            return $this->errorResponse('Akun admin nonaktif tidak ditemukan.', 404);
        }

        $user->restore();
        $user->update(['status' => 'aktif']);

        return $this->successResponse($this->formatUser($user), 'Akun admin "' . $user->name . '" berhasil diaktifkan kembali.');
    }

    public function forceDestroy(Request $request, string $username): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $user = User::onlyTrashed()->where('username', $username)->first();
        if (! $user) {
            return $this->errorResponse('Hanya akun yang sudah dinonaktifkan yang dapat dihapus permanen.', 404);
        }

        if ($user->isSuperAdmin() || $request->user()->id === $user->id) {
            return $this->errorResponse('Akun Super Admin tidak dapat dihapus.', 422);
        }

        $name = $user->name;
        $user->forceDelete();

        return $this->successResponse(null, 'Akun admin "' . $name . '" telah dihapus secara permanen.');
    }

    public function transferSuperAdmin(Request $request, string $username): JsonResponse
    {
        if ($deny = $this->authorizeSuperAdmin($request)) {
            return $deny;
        }

        $request->validate([
            'password'     => ['required', 'string', 'current_password'],
            'confirmation' => ['required', 'string', 'in:TRANSFER'],
        ]);

        $currentSuper = $request->user();
        $targetAdmin = User::where('username', $username)->first();

        if (! $targetAdmin) {
            return $this->errorResponse('Target admin aktif tidak ditemukan.', 404);
        }
        if ($targetAdmin->id === $currentSuper->id) {
            return $this->errorResponse('Anda sudah menjabat sebagai Super Admin.', 422);
        }
        if ($targetAdmin->status !== 'aktif') {
            return $this->errorResponse('Jabatan Super Admin hanya dapat dipindahkan ke admin berstatus aktif.', 422);
        }

        DB::transaction(function () use ($currentSuper, $targetAdmin) {
            $targetAdmin->update([
                'role'       => 'super-admin',
                'status'     => 'aktif',
                'privileges' => User::fullPrivileges(),
            ]);

            $currentSuper->update([
                'role'       => 'admin',
                'privileges' => User::fullPrivileges(),
            ]);
        });

        return $this->successResponse([
            'new_super_admin' => $this->formatUser($targetAdmin->fresh()),
            'former_super'    => $this->formatUser($currentSuper->fresh()),
        ], 'Jabatan Super Admin berhasil dipindahkan ke "' . $targetAdmin->name . '".');
    }

    protected function formatUser(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'username'   => $user->username,
            'email'      => $user->email,
            'role'       => $user->role,
            'status'     => $user->status,
            'is_trashed' => $user->trashed(),
            'privileges' => $user->isSuperAdmin() ? User::fullPrivileges() : ($user->privileges ?? []),
            'created_at' => $user->created_at?->toISOString(),
            'deleted_at' => $user->deleted_at?->toISOString(),
        ];
    }
}
