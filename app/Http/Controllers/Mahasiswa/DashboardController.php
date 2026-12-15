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
        $mahasiswa = $this->mahasiswa($request);

        return view('mahasiswa.dashboard', [
            'mahasiswa' => $mahasiswa,
            ...DashboardMahasiswa::untuk($mahasiswa, DashboardMahasiswa::radarDariRequest($request), DashboardMahasiswa::radarPengajuanDariRequest($request)),
        ]);
    }
}
