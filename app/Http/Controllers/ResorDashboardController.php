<?php

namespace App\Http\Controllers;

use App\Models\Gardu;
use App\Models\Resor;

class ResorDashboardController extends Controller
{
    public function index(Resor $resor)
    {
        $gardu = Gardu::query()->withLatestSoh()->where('gardu.resor_id', $resor->id)->get();

        return view('page.dashboard_resor', compact('resor', 'gardu'));
    }
}
