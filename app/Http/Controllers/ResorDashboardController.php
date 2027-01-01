<?php

namespace App\Http\Controllers;

use App\Models\Resor;
use App\Services\GarduMapService;

class ResorDashboardController extends Controller
{
    public function __construct(private GarduMapService $garduMap)
    {
    }

    public function index(Resor $resor)
    {
        $gardu = $this->garduMap->get($resor);

        return view('page.dashboard_resor', compact('resor', 'gardu'));
    }
}
