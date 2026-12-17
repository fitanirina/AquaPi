<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboardService)
    {
        $user = auth()->user();
        if (! $user->exploitation_id && $user->role === 'admin') {
            return redirect()->route('platform.exploitations');
        }
        if (! $user->exploitation_id) {
            abort(403, 'Ce compte doit être rattaché à une exploitation.');
        }

        $exploitation = Exploitation::findOrFail($user->exploitation_id);

        return view('dashboard', [
            'exploitation' => $exploitation,
            'stats' => $dashboardService->forExploitation($exploitation),
        ]);
    }
}
