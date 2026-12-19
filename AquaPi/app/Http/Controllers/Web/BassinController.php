<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\BassinRequest;
use App\Models\Bassin;
use Illuminate\Support\Facades\Cache;

class BassinController extends Controller
{
    public function create()
    {
        $this->authorize('create', Bassin::class);

        return view('operations.bassin-form', ['bassin' => new Bassin()]);
    }

    public function store(BassinRequest $request)
    {
        $farmId = $request->user()->exploitation_id;
        $position = $this->nextMapPosition($farmId);
        Bassin::create(array_merge($request->validated(), [
            'exploitation_id' => $farmId,
            'map_x' => $position['x'],
            'map_y' => $position['y'],
            'map_width' => 150,
            'map_height' => 100,
            'map_rotation' => 0,
            'map_shape' => 'rectangle',
        ]));
        Cache::forget('aquapi:dashboard:'.$request->user()->exploitation_id);

        return redirect()->route('operations.bassins')->with('status', 'Le bassin a été créé.');
    }

    public function edit(Bassin $bassin)
    {
        $this->authorize('update', $bassin);

        return view('operations.bassin-form', compact('bassin'));
    }

    public function update(BassinRequest $request, Bassin $bassin)
    {
        $bassin->update($request->validated());
        Cache::forget('aquapi:dashboard:'.$request->user()->exploitation_id);

        return redirect()->route('operations.bassins')->with('status', 'Le bassin a été mis à jour.');
    }

    public function destroy(Bassin $bassin)
    {
        $this->authorize('delete', $bassin);
        $exploitationId = $bassin->exploitation_id;
        $bassin->delete();
        Cache::forget('aquapi:dashboard:'.$exploitationId);

        return redirect()->route('operations.bassins')->with('status', 'Le bassin a été supprimé.');
    }

    private function nextMapPosition($exploitationId)
    {
        $occupied = Bassin::where('exploitation_id', $exploitationId)->whereNotNull('map_x')->whereNotNull('map_y')
            ->get(['map_x', 'map_y', 'map_width', 'map_height']);
        for ($slot = 0; $slot < 10000; $slot++) {
            $x = 55 + ($slot % 4) * 280;
            $y = 55 + (int) floor($slot / 4) * 250;
            $overlap = $occupied->contains(function ($pond) use ($x, $y) {
                return $x < $pond->map_x + $pond->map_width + 16
                    && $x + 150 + 16 > $pond->map_x
                    && $y < $pond->map_y + $pond->map_height + 16
                    && $y + 100 + 16 > $pond->map_y;
            });
            if (! $overlap) return ['x' => $x, 'y' => $y];
        }
        return ['x' => 55, 'y' => 55];
    }
}
