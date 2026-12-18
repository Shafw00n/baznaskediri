<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AmilTipeEnum;
use App\Enums\BidangEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AmilController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }

    private function ensureManageableTarget(Request $request, User $target): void
    {
        if ($target->role === RoleEnum::SUPERADMIN || ! $target->isAmilRole()) {
            abort(403, 'Akun bukan amil pengelola internal atau tidak dapat dikelola melalui menu ini.');
        }

        if ($target->role === RoleEnum::ADMIN && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Superadmin yang dapat mengelola akun Admin.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formViewData(Request $request, ?User $user = null): array
    {
        $roleOptions = $request->user()->isSuperAdmin()
            ? [
                RoleEnum::STAFF->value => 'Staf / Pelaksana Bidang',
                RoleEnum::ADMIN->value => 'Admin (Manajer Lintas Bidang)',
            ]
            : [
                RoleEnum::STAFF->value => 'Staf / Pelaksana Bidang',
            ];

        return [
            'user' => $user,
            'roles' => RoleEnum::options(),
            'roleOptions' => $roleOptions,
            'bidangOptions' => BidangEnum::options(),
            'bidangPresets' => BidangEnum::presetMap(),
            'permissions' => PermissionEnum::options(),
            'permissionGroups' => PermissionEnum::groupedModules(),
        ];
    }

    /**
     * @param  array<int, string>  $requested
     * @return array<int, string>
     */
    private function normalizePermissions(Request $request, array $requested, ?User $existingUser = null): array
    {
        $protected = PermissionEnum::superadminManagedValues();

        if (! $request->user()->isSuperAdmin()) {
            $filtered = array_values(array_diff($requested, $protected));
            $expanded = PermissionEnum::withImpliedViewPermissions($filtered);
            $existingProtected = $existingUser
                ? array_values(array_intersect($existingUser->permissions ?? [], $protected))
                : [];

            return array_values(array_unique(array_merge($expanded, $existingProtected)));
        }

        return PermissionEnum::withImpliedViewPermissions($requested);
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $users = User::query()
            ->whereIn('role', [RoleEnum::ADMIN->value, RoleEnum::STAFF->value])
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->string('search') . '%')
                        ->orWhere('email', 'like', '%' . $request->string('search') . '%');
                });
            })
            ->when($request->filled('bidang'), function ($query) use ($request) {
                $bidang = BidangEnum::tryFrom((string) $request->string('bidang'));
                if ($bidang) {
                    $query->where('bidang', $bidang->value);
                }
            })
            ->when(in_array($request->get('sort'), ['name', 'email', 'created_at'], true), function ($query) use ($request) {
                $dir = $request->get('dir') === 'asc' ? 'asc' : 'desc';
                $query->orderBy($request->get('sort'), $dir);
            }, function ($query) {
                $query->latest();
            })
            ->paginate(20)
            ->withQueryString();

        $sort = in_array($request->get('sort'), ['name', 'email', 'created_at'], true) ? $request->get('sort') : 'created_at';
        $direction = $request->get('dir') === 'asc' ? 'asc' : 'desc';
        $bidangOptions = BidangEnum::options();

        return view('admin.amils.index', compact('users', 'sort', 'direction', 'bidangOptions'));
    }

    public function create(Request $request)
    {
        $this->ensureAdmin($request);

        return view('admin.amils.form', $this->formViewData($request));
    }

    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'nullable|in:admin,staff',
            'bidang' => 'nullable|in:' . implode(',', array_column(BidangEnum::cases(), 'value')),
            'amil_tipe' => 'nullable|in:baznas,upz',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', array_map(fn ($case) => $case->value, PermissionEnum::cases())),
        ]);

        $role = ($request->user()->isSuperAdmin() && ($validated['role'] ?? null) === RoleEnum::ADMIN->value)
            ? RoleEnum::ADMIN
            : RoleEnum::STAFF;

        $permissions = $this->normalizePermissions($request, $validated['permissions'] ?? []);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role,
            'bidang' => BidangEnum::tryFrom((string) ($validated['bidang'] ?? '')),
            'amil_tipe' => AmilTipeEnum::tryFrom((string) ($validated['amil_tipe'] ?? '')) ?? AmilTipeEnum::BAZNAS,
            'is_active' => $validated['is_active'] ?? true,
            'email_verified_at' => now(),
            'permissions' => $permissions,
        ]);

        $this->auditService->log('amil_created', $user);

        return redirect()->route('amils.index')
            ->with('success', 'Amil berhasil ditambahkan.');
    }

    public function edit(Request $request, ?User $user)
    {
        $this->ensureAdmin($request);

        if (! $user) {
            return redirect()->route('amils.index');
        }

        $this->ensureManageableTarget($request, $user);

        return view('admin.amils.form', $this->formViewData($request, $user));
    }

    public function update(Request $request, ?User $user)
    {
        $this->ensureAdmin($request);

        if (! $user) {
            return redirect()->route('amils.index');
        }

        $this->ensureManageableTarget($request, $user);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'nullable|in:admin,staff',
            'bidang' => 'nullable|in:' . implode(',', array_column(BidangEnum::cases(), 'value')),
            'amil_tipe' => 'nullable|in:baznas,upz',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', array_map(fn ($case) => $case->value, PermissionEnum::cases())),
        ]);

        $role = ($request->user()->isSuperAdmin() && ! empty($validated['role']))
            ? RoleEnum::from($validated['role'])
            : $user->role;

        $permissions = $this->normalizePermissions($request, $validated['permissions'] ?? [], $user);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'bidang' => array_key_exists('bidang', $validated)
                ? BidangEnum::tryFrom((string) ($validated['bidang'] ?? ''))
                : $user->bidang,
            'amil_tipe' => AmilTipeEnum::tryFrom((string) ($validated['amil_tipe'] ?? ''))
                ?? $user->amil_tipe
                ?? AmilTipeEnum::BAZNAS,
            'is_active' => $validated['is_active'] ?? false,
            'permissions' => $permissions,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $beforeSnapshot = $user->only(array_keys($data));

        $user->update($data);

        $diff = AuditLog::buildUpdateDiff($user, $beforeSnapshot);
        if ($diff !== []) {
            $this->auditService->log('amil_updated', $user, $diff);
        }

        return redirect()->route('amils.index')
            ->with('success', 'Data amil berhasil diperbarui.');
    }

    public function destroy(Request $request, ?User $user)
    {
        $this->ensureAdmin($request);

        if (! $user) {
            return redirect()->route('amils.index')
                ->with('success', 'Amil sudah tidak ada (terhapus sebelumnya).');
        }

        $this->ensureManageableTarget($request, $user);

        if ($user->is($request->user())) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $permanent = $request->user()->isSuperAdmin();
        $hasHistory = DB::table('donasis')->where('created_by', $user->id)->orWhere('verified_by', $user->id)->exists()
            || DB::table('penyalurans')->where('verified_by', $user->id)->exists()
            || DB::table('permohonans')->where('verified_by', $user->id)->exists()
            || DB::table('donasi_batches')->where('uploaded_by', $user->id)->exists()
            || DB::table('amil_operasionals')->where('created_by', $user->id)->exists()
            || DB::table('hibah_operasionals')->where('created_by', $user->id)->exists();

        $forceDeleted = false;

        if ($permanent && ! $hasHistory) {
            try {
                $user->forceDelete();
                $forceDeleted = true;
            } catch (QueryException) {
                $user->forceFill(['is_active' => false])->save();
                $user->delete();
            }
        } else {
            $user->forceFill(['is_active' => false])->save();
            $user->delete();
        }

        $this->auditService->log($forceDeleted ? 'amil_force_deleted' : 'amil_deleted', $user);

        return redirect()->route('amils.index')
            ->with('success', $forceDeleted
                ? 'Amil berhasil dihapus permanen.'
                : 'Amil berhasil dihapus (riwayat transaksi terkait tetap dipertahankan).');
    }
}
