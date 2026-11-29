<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()?->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini belum punya data mahasiswa.');

        return $mahasiswa;
    }
}
