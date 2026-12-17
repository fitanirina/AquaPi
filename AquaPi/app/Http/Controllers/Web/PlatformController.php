<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Http\Request;

class PlatformController extends Controller
{
    public function dashboard()
    {
        $farms = Exploitation::query();
        $tenantUsers = User::whereNotNull('exploitation_id');
        $stats = [
            'farms_total' => (clone $farms)->count(),
            'farms_active' => (clone $farms)->where('statut', 'active')->count(),
            'farms_inactive' => (clone $farms)->where('statut', 'inactive')->count(),
            'users_total' => (clone $tenantUsers)->count(),
            'users_active' => (clone $tenantUsers)->where('status', 'active')->count(),
            'users_new_month' => (clone $tenantUsers)->where('created_at', '>=', now()->startOfMonth())->count(),
        ];
        $recentFarms = Exploitation::withCount('users')->latest()->limit(6)->get();
        return view('platform.dashboard', compact('stats', 'recentFarms'));
    }

    public function users(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'role' => ['nullable', 'in:responsable,technicien'],
            'exploitation_id' => ['nullable', 'integer', 'exists:exploitations,id'],
        ]);
        $query = User::with('exploitation')->whereNotNull('exploitation_id');
        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($builder) use ($term) {
                $builder->where('name', 'like', '%'.$term.'%')
                    ->orWhere('first_name', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%')
                    ->orWhereHas('exploitation', function ($farmQuery) use ($term) {
                        $farmQuery->where('nom', 'like', '%'.$term.'%');
                    });
            });
        }
        if (! empty($filters['status'])) $query->where('status', $filters['status']);
        if (! empty($filters['role'])) $query->where('role', $filters['role']);
        if (! empty($filters['exploitation_id'])) $query->where('exploitation_id', $filters['exploitation_id']);

        $items = $query->orderBy('name')->paginate(20)->appends($request->query());
        $exploitations = Exploitation::orderBy('nom')->get(['id', 'nom']);
        return view('platform.users-index', compact('items', 'exploitations'));
    }

    public function exploitations()
    {
        $query = Exploitation::withCount('users');
        if ($search = request('q')) {
            $query->where(function ($builder) use ($search) {
                $builder->where('nom', 'like', '%'.$search.'%')
                    ->orWhere('responsable', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }
        if (in_array(request('statut'), ['active', 'inactive'], true)) $query->where('statut', request('statut'));
        $items = $query->orderBy('nom')->paginate(15)->appends(request()->query());
        $stats = [
            'total' => Exploitation::count(),
            'active' => Exploitation::where('statut', 'active')->count(),
            'inactive' => Exploitation::where('statut', 'inactive')->count(),
        ];
        return view('platform.exploitations', compact('items', 'stats'));
    }

    public function storeExploitation(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'responsable' => ['nullable', 'string', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);
        $data['devise'] = 'MGA';
        $data['statut'] = 'active';
        Exploitation::create($data);
        return redirect()->route('platform.exploitations')->with('status', 'Exploitation créée et activée.');
    }

    public function updateStatus(Request $request, Exploitation $exploitation)
    {
        $data = $request->validate(['statut' => ['required', 'in:active,inactive']]);
        $exploitation->statut = $data['statut'];
        $exploitation->save();
        return back()->with('status', $data['statut'] === 'active' ? 'Exploitation réactivée.' : 'Exploitation désactivée.');
    }
}
