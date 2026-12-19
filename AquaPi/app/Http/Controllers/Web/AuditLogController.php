<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $platformAdmin = $this->isPlatformAdmin($request->user());
        $this->authorizeJournalAccess($request, $platformAdmin);
        $items = $this->filteredQuery($request, $platformAdmin)->paginate(30)->appends($request->query());

        return view('operations.audit-log', compact('items', 'platformAdmin'));
    }

    public function export(Request $request)
    {
        $platformAdmin = $this->isPlatformAdmin($request->user());
        $this->authorizeJournalAccess($request, $platformAdmin);
        $query = $this->filteredQuery($request, $platformAdmin);
        $filename = 'aquapi-journal-'.now()->format('Ymd-His').'.csv';
        $sanitizeCell = function ($value) {
            $value = (string) ($value === null ? '' : $value);
            $check = ltrim($value, " \t\r\n\0\x0B");
            return $check !== '' && strpos('=+-@', $check[0]) !== false ? "'".$value : $value;
        };

        return response()->streamDownload(function () use ($query, $platformAdmin, $sanitizeCell) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            $headers = $platformAdmin
                ? ['Date', 'Exploitation', 'Utilisateur', 'Action', 'Route', 'Élément', 'Méthode', 'Adresse IP']
                : ['Date', 'Utilisateur', 'Action', 'Route', 'Élément', 'Méthode', 'Adresse IP'];
            fputcsv($output, $headers, ';');

            $query->chunk(500, function ($entries) use ($output, $platformAdmin, $sanitizeCell) {
                foreach ($entries as $entry) {
                    $cells = [optional($entry->created_at)->format('Y-m-d H:i:s')];
                    if ($platformAdmin) $cells[] = optional($entry->exploitation)->nom ?: 'Plateforme';
                    $cells[] = optional($entry->user)->email ?: 'Compte supprimé';
                    $cells[] = $entry->event;
                    $cells[] = $entry->route_name;
                    $cells[] = $entry->subject_type
                        ? $entry->subject_type.($entry->subject_id ? ' #'.$entry->subject_id : '')
                        : '';
                    $cells[] = $entry->method;
                    $cells[] = $entry->ip_address;

                    fputcsv($output, array_map($sanitizeCell, $cells), ';');
                }
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function filteredQuery(Request $request, $platformAdmin)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ]);

        $query = AuditLog::with(['user', 'exploitation'])->orderByDesc('created_at');
        if (! $platformAdmin) $query->where('exploitation_id', $request->user()->exploitation_id);

        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($builder) use ($term) {
                $builder->where('event', 'like', '%'.$term.'%')
                    ->orWhere('route_name', 'like', '%'.$term.'%')
                    ->orWhere('subject_type', 'like', '%'.$term.'%')
                    ->orWhereHas('user', function ($userQuery) use ($term) {
                        $userQuery->where('name', 'like', '%'.$term.'%')
                            ->orWhere('email', 'like', '%'.$term.'%');
                    });
            });
        }
        if (! empty($filters['du'])) $query->whereDate('created_at', '>=', $filters['du']);
        if (! empty($filters['au'])) $query->whereDate('created_at', '<=', $filters['au']);

        return $query;
    }

    private function authorizeJournalAccess(Request $request, $platformAdmin)
    {
        abort_unless($platformAdmin || in_array($request->user()->role, ['admin', 'responsable'], true), 403);
    }

    private function isPlatformAdmin($user)
    {
        return $user->role === 'admin' && $user->exploitation_id === null;
    }


}
