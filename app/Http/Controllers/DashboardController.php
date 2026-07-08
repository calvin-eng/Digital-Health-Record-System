<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return match($user->role) {
            'admin'     => redirect()->route('admin.dashboard'),
            'rch'       => redirect()->route('rch.dashboard'),
            'secretary' => redirect()->route('secretary.dashboard'),
            'parent'    => redirect()->route('parent.dashboard'),
            default     => abort(403),
        };
    }

    public function admin()
    {
        return view('dashboards.admin');
    }

    public function rch()
    {
        return view('dashboards.rch');
    }

    public function secretary()
    {
        return view('dashboards.secretary');
    }

    public function parent()
    {
        return view('dashboards.parent');
    }
}