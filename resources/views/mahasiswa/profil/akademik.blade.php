<x-layouts.app title="Profil Saya">
    <div class="space-y-6">
        <div>
            <a href="{{ route('mahasiswa.profil') }}" class="text-sm text-brand hover:underline">← Kembali ke Profil</a>
            <h2 class="mt-2 text-[28px] font-medium tracking-[-0.04em] text-ink">Perbarui data akademik</h2>
            <p class="mt-1 text-sm text-muted">Pilih indeks sesuai KHS terbaru. Setelah dikirim, Prodi akan memverifikasi ulang data akademikmu.</p>
        </div>

        @include('mahasiswa._status-akademik', ['tautan' => false])

        <form method="POST" action="{{ route('mahasiswa.profil.akademik.simpan') }}" enctype="multipart/form-data" novalidate class="space-y-6">
            @csrf

            <div class="card">
                @include('mahasiswa._form-akademik', [
                    'nilaiAwal' => $nilai, 'khsLama' => $mahasiswa->khsRegistrasi,
                    'ipkAwal' => $mahasiswa->ipk, 'sksAwal' => $mahasiswa->jumlah_sks,
                ])
            </div>

            <div class="flex justify-end">
                <div class="grid w-full max-w-[360px] grid-cols-2 gap-4">
                    <a href="{{ route('mahasiswa.profil') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary p-4">Kirim ke Prodi</button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
