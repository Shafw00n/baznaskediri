<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Halaman Audit Log hanya dapat diakses oleh Superadmin.');
    }

    /**
     * @return Builder<AuditLog>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = AuditLog::query();

        if ($request->filled('action')) {
            $query->where('action', $request->string('action')->toString());
        }

        if ($request->filled('model_type')) {
            $query->where('model_type', $request->string('model_type')->toString());
        }

        if ($request->filled('user_id')) {
            $actor = $request->string('user_id')->toString();
            if ($actor === 'system') {
                $query->whereNull('user_id');
            } elseif (ctype_digit($actor)) {
                $query->where('user_id', (int) $actor);
            }
        }

        if ($request->filled('dari')) {
            try {
                $dari = Carbon::parse($request->string('dari')->toString())->startOfDay();
                $query->where('created_at', '>=', $dari);
            } catch (\Throwable) {
                // Abaikan format tanggal tidak valid
            }
        }

        if ($request->filled('sampai')) {
            try {
                $sampai = Carbon::parse($request->string('sampai')->toString())->endOfDay();
                $query->where('created_at', '<=', $sampai);
            } catch (\Throwable) {
                // Abaikan format tanggal tidak valid
            }
        }

        if ($request->filled('q')) {
            $keyword = trim($request->string('q')->toString());
            if ($keyword !== '') {
                $query->where(function (Builder $sub) use ($keyword): void {
                    if (ctype_digit($keyword)) {
                        $sub->where('model_id', (int) $keyword);
                    }
                    $sub->orWhere('action', 'like', '%' . $keyword . '%')
                        ->orWhere('changes', 'like', '%' . $keyword . '%')
                        ->orWhereHas('user', function (Builder $u) use ($keyword): void {
                            $u->where('name', 'like', '%' . $keyword . '%')
                                ->orWhere('email', 'like', '%' . $keyword . '%');
                        });
                });
            }
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $this->ensureSuperAdmin($request);

        $logs = $this->filteredQuery($request)
            ->with('user')
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $todayCount = AuditLog::where('created_at', '>=', now()->startOfDay())->count();

        $actors = User::withTrashed()
            ->whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->select('user_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $moduleOptions = AuditLog::moduleOptions();
        $actionOptions = AuditLog::actionOptions();

        return view('admin.audit-logs.index', compact(
            'logs',
            'todayCount',
            'actors',
            'moduleOptions',
            'actionOptions'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->ensureSuperAdmin($request);

        $rows = $this->filteredQuery($request)
            ->with('user')
            ->latest('created_at')
            ->latest('id')
            ->limit(5000)
            ->get();

        $filename = 'audit-logs-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if (! $handle) {
                return;
            }

            // BOM UTF-8 agar Excel Indonesia langsung membaca karakter dengan rapi
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Waktu', 'Pelaku', 'Role', 'Aksi', 'Modul', 'ID Data', 'Ringkasan Perubahan', 'Detail Perubahan']);

            foreach ($rows as $log) {
                $detailParts = [];
                foreach ($log->diffRows() as $diff) {
                    if ($diff['before'] !== null && $diff['after'] !== null) {
                        $detailParts[] = "{$diff['field']}: {$diff['before']} -> {$diff['after']}";
                    } elseif ($diff['after'] !== null) {
                        $detailParts[] = "{$diff['field']}: {$diff['after']}";
                    } elseif ($diff['before'] !== null) {
                        $detailParts[] = "{$diff['field']}: {$diff['before']} (dihapus)";
                    }
                }

                $meta = $log->actionMeta();

                fputcsv($handle, array_map([$this, 'csvSafe'], [
                    $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                    $log->user?->name ?? 'Sistem / Publik',
                    $log->user?->role?->label() ?? 'Sistem',
                    $meta['label'],
                    $log->modelLabel(),
                    (string) $log->model_id,
                    $log->summaryText(),
                    implode(' | ', $detailParts),
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function csvSafe(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
