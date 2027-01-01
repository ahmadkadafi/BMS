<?php

namespace App\Http\Controllers;

use App\Models\Gardu;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $gardu = Gardu::query()->withLatestSoh()->get();

        return view('dashboard', compact('gardu'));
    }
}
