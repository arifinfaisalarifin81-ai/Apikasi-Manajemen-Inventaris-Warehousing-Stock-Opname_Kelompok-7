<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dash)
    {
        $wid = $request->user()->scopedWarehouseId();
        return response()->json(['summary' => $dash->summary($wid), 'chart' => $dash->series($wid)]);
    }
}
