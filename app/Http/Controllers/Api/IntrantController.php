<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IntrantResource;
use Illuminate\Http\Request;

class IntrantController extends Controller
{
    public function index(Request $request)
    {
        $intrants = $request->user()
            ->exploitation
            ->intrants()
            ->orderBy('nom')
            ->get();

        return IntrantResource::collection($intrants);
    }
}
