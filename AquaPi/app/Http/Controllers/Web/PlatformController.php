<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\User;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

    public function settings()
    {
        $storageReady = Schema::hasTable('platform_settings');
        $settings = [
            'offline_sensor_minutes' => PlatformSetting::valueFor('offline_sensor_minutes', 15),
            'dashboard_cache_seconds' => PlatformSetting::valueFor('dashboard_cache_seconds', 60),
        ];
        return view('platform.settings', compact('settings', 'storageReady'));
    }

    public function saveSettings(Request $request)
    {
        if (! Schema::hasTable('platform_settings')) {
            return back()->withErrors(['configuration' => 'La base doit être mise à jour. Exécutez « php artisan migrate » depuis le dossier AquaPi.']);
        }

        $data = $request->validate([
            'offline_sensor_minutes' => ['required', 'integer', 'between:1,10080'],
            'dashboard_cache_seconds' => ['required', 'integer', 'between:0,3600'],
        ]);
        foreach ($data as $key => $value) {
            PlatformSetting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        return back()->with('status', 'Configuration plateforme enregistrée.');
    }

    public function system()
    {
        $hasJobs = Schema::hasTable('jobs');
        $hasFailedJobs = Schema::hasTable('failed_jobs');
        $queueCount = $hasJobs ? DB::table('jobs')->count() : null;
        $failedCount = $hasFailedJobs ? DB::table('failed_jobs')->count() : null;
        $recentJobs = $hasJobs ? DB::table('jobs')->select('id', 'queue', 'attempts', 'created_at')->orderByDesc('id')->limit(10)->get() : collect();
        $recentFailures = $hasFailedJobs ? DB::table('failed_jobs')->select('id', 'queue', 'failed_at')->orderByDesc('id')->limit(10)->get() : collect();
        return view('platform.system', compact('hasJobs', 'hasFailedJobs', 'queueCount', 'failedCount', 'recentJobs', 'recentFailures'));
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

    public function editExploitation(Exploitation $exploitation)
    {
        return view('platform.exploitation-edit', compact('exploitation'));
    }

    public function storeExploitation(Request $request)
    {
        $data = $this->validatedExploitation($request);
        $data['devise'] = 'MGA';
        $data['statut'] = 'active';
        Exploitation::create($data);
        return redirect()->route('platform.exploitations')->with('status', 'Exploitation créée et activée.');
    }

    public function updateExploitation(Request $request, Exploitation $exploitation)
    {
        $exploitation->update($this->validatedExploitation($request));
        return redirect()->route('platform.exploitations')->with('status', 'Fiche de l’exploitation mise à jour.');
    }

    private function validatedExploitation(Request $request)
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'type_exploitation' => ['required', 'string', 'max:80'],
            'superficie_ha' => ['required_without:capacite_m3', 'nullable', 'numeric', 'gt:0', 'max:1000000'],
            'capacite_m3' => ['required_without:superficie_ha', 'nullable', 'numeric', 'gt:0', 'max:100000000'],
            'responsable' => ['nullable', 'string', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);
    }

    public function updateStatus(Request $request, Exploitation $exploitation)
    {
        $data = $request->validate(['statut' => ['required', 'in:active,inactive']]);
        $exploitation->statut = $data['statut'];
        $exploitation->save();
        return back()->with('status', $data['statut'] === 'active' ? 'Exploitation réactivée.' : 'Exploitation désactivée.');
    }
}
