<?php

namespace App\Http\Controllers;

use App\Services\GarduMapService;

class DashboardController extends Controller
{
    public function __construct(private GarduMapService $garduMap)
    {
    }

    public function dashboard()
    {
        $gardu = $this->garduMap->get();

        return view('dashboard', compact('gardu'));
    }
}
