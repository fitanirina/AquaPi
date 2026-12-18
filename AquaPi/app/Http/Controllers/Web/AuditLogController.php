<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $platformAdmin = $user->role === 'admin' && $user->exploitation_id === null;
        abort_unless($platformAdmin || in_array($user->role, ['admin', 'responsable'], true), 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ]);
        $query = AuditLog::with(['user', 'exploitation'])->orderByDesc('created_at');
        if (! $platformAdmin) $query->where('exploitation_id', $user->exploitation_id);
        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($builder) use ($term) {
                $builder->where('event', 'like', '%'.$term.'%')
                    ->orWhere('route_name', 'like', '%'.$term.'%')
                    ->orWhere('subject_type', 'like', '%'.$term.'%')
                    ->orWhereHas('user', function ($userQuery) use ($term) {
                        $userQuery->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%');
                    });
            });
        }
        if (! empty($filters['du'])) $query->whereDate('created_at', '>=', $filters['du']);
        if (! empty($filters['au'])) $query->whereDate('created_at', '<=', $filters['au']);

        $items = $query->paginate(30)->appends($request->query());
        return view('operations.audit-log', compact('items', 'platformAdmin'));
    }
}
