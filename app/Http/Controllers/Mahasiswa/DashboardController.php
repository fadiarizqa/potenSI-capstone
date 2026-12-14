<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Support\DashboardMahasiswa;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('mahasiswa.dashboard', DashboardMahasiswa::untuk($this->mahasiswa($request), DashboardMahasiswa::radarDariRequest($request), DashboardMahasiswa::radarPengajuanDariRequest($request)));
    }
}
