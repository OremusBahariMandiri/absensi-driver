<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        // Driver tidak punya halaman "home" sendiri — selalu arahkan ke
        // Dashboard Driver supaya tidak ambigu (sebelumnya driver kadang bisa
        // "nyasar" ke sini lewat redirect generic seperti RedirectIfAuthenticated,
        // ForcePasswordController, atau CheckUserAccess).
        if (auth()->user()->isDriver()) {
            return redirect()->route('dashboarddriver');
        }

        return view('home');
    }
}
