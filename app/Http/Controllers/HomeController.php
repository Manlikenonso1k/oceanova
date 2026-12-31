<?php

namespace App\Http\Controllers;

use App\Models\MembershipPlan;
use App\Models\RoomType;
use App\Models\Space;
use App\Support\LagosClock;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'types' => RoomType::query()->onSale()->get(),
            'spaces' => Space::query()->onSale()->get(),
            'plans' => MembershipPlan::query()->onSale()->get(),
            'today' => LagosClock::today(),
        ]);
    }
}
