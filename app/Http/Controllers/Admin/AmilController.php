<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AmilTipeEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;

class AmilController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403);
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);
        $users = User::query()
            ->where('role', '!=', RoleEnum::SUPERADMIN->value)
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->string('search') . '%')
                        ->orWhere('email', 'like', '%' . $request->string('search') . '%');
                });
            })
            ->when($request->filled('amil_tipe'), function ($query) use ($request) {
                $tipe = AmilTipeEnum::tryFrom($request->string('amil_tipe'));

                if ($tipe) {
                    $query->where('amil_tipe', $tipe->value);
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

        return view('admin.amils.index', compact('users', 'sort', 'direction'));
    }

    public function create(Request $request)
    {
        $this->ensureAdmin($request);

        $roles = RoleEnum::options();
        $permissions = PermissionEnum::options();

        return view('admin.amils.form', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'amil_tipe' => 'required|in:baznas,upz',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', array_map(fn ($case) => $case->value, PermissionEnum::cases())),
        ]);

        $permissions = $validated['permissions'] ?? [];
        if (! $request->user()->isSuperAdmin()) {
            $permissions = array_values(array_diff($permissions, PermissionEnum::superadminManagedValues()));
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => RoleEnum::STAFF,
            'amil_tipe' => AmilTipeEnum::tryFrom($validated['amil_tipe']),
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

        $roles = RoleEnum::options();
        $permissions = PermissionEnum::options();

        return view('admin.amils.form', compact('user', 'roles', 'permissions'));
    }

    public function update(Request $request, ?User $user)
    {
        $this->ensureAdmin($request);

        if (! $user) {
            return redirect()->route('amils.index');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'amil_tipe' => 'required|in:baznas,upz',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', array_map(fn ($case) => $case->value, PermissionEnum::cases())),
        ]);

        $permissions = $validated['permissions'] ?? [];
        $protected = PermissionEnum::superadminManagedValues();

        if (! $request->user()->isSuperAdmin()) {
            $existingProtected = array_values(array_intersect($user->permissions ?? [], $protected));
            $permissions = array_values(array_unique(array_merge(
                array_diff($permissions, $protected),
                $existingProtected
            )));
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'amil_tipe' => AmilTipeEnum::tryFrom($validated['amil_tipe']),
            'is_active' => $validated['is_active'] ?? false,
            'permissions' => $permissions,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $user->update($data);

        $this->auditService->log('amil_updated', $user, $user->getChanges());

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

        if ($user->is($request->user())) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $permanent = $request->user()->isSuperAdmin();

        $permanent ? $user->forceDelete() : $user->delete();

        $this->auditService->log($permanent ? 'amil_force_deleted' : 'amil_deleted', $user);

        return redirect()->route('amils.index')
            ->with('success', $permanent
                ? 'Amil berhasil dihapus permanen.'
                : 'Amil berhasil dihapus.');
    }
}