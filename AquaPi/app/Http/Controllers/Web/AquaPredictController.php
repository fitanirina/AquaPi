<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AquaPredictService;
use Illuminate\Http\Request;

class AquaPredictController extends Controller
{
    public function __invoke(Request $request, AquaPredictService $service)
    {
        $forecasts = $service->forExploitation($request->user()->exploitation_id);
        return view('operations.aqua-predict', compact('forecasts'));
    }
}
