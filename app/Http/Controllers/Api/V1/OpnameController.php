<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OpnameResource;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OpnameController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', StockOpname::class);
        return OpnameResource::collection(StockOpname::with('warehouse')->visibleTo($request->user())->latest('id')->paginate(20));
    }
}
