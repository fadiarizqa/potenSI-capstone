<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Foto profil disimpan di disk privat: hanya pemiliknya dan admin prodi yang boleh melihat. */
class FotoProfilController extends Controller
{
    public function __invoke(Request $request, Mahasiswa $mahasiswa): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isAdminProdi() || $user->id_user === $mahasiswa->id_user, 403);
        abort_unless($mahasiswa->foto_profil && Storage::disk('local')->exists($mahasiswa->foto_profil), 404);

        return Storage::disk('local')->response($mahasiswa->foto_profil, null, ['Cache-Control' => 'private, max-age=604800']);
    }
}
