<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $workflows = $user->workflows()->latest()->take(10)->get();
        $transactions = $user->transactions()->latest()->take(10)->get();

        return view('dashboard', compact('user', 'workflows', 'transactions'));
    }
}
