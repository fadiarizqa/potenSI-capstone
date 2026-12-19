<x-layouts.app title="Profil Karier Mahasiswa">
    @php
        $daftarLama = old('kegiatan');
        $blok = is_array($daftarLama) ? $daftarLama : [];
        $partial = compact('kategori', 'rubrikPerKategori', 'hardSkill', 'softSkill', 'maksPendukung') + ['tombolSelesai' => true];
    @endphp

    <div class="space-y-6">
        <x-stepper :steps="['Profil dan Peminatan', 'Kegiatan Non-Akademik']" :current="2" />

        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Input data non-akademik</h2>
            <p class="mt-1 text-sm text-muted">Tambahkan kegiatan seperti magang, lomba, sertifikasi, atau pelatihan. Data akan diverifikasi Prodi sebelum dihitung ke profil talenta.
                Bagian ini <strong class="font-medium text-ink">tidak wajib</strong>: kalau belum punya kegiatan (misalnya mahasiswa baru), langsung klik Submit.</p>
        </div>

        @include('mahasiswa.profil-karier._menunggu')

        @if ($errors->any() && ! $errors->has('pengajuan'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p>Ada data yang perlu diperbaiki. <strong>File bukti perlu dipilih ulang</strong> karena browser tidak menyimpan file setelah halaman dimuat ulang.</p>
                <ul class="mt-2 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->getMessages() as $kunci => $pesan)
                        @php($nomor = array_search(explode('.', $kunci)[1] ?? null, array_keys(old('kegiatan', []))))
                        <li>{{ $nomor !== false ? 'Kegiatan '.($nomor + 1).': ' : '' }}{{ $pesan[0] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Revisi M5: ringkasan skor per kategori dibuat ringkas (chip), skor juga tampil di judul tiap kelompok kegiatan. --}}
        <section aria-labelledby="judul-skor" class="card space-y-3">
            <h3 id="judul-skor" class="text-base font-medium text-ink">Skor yang didapatkan per kategori</h3>
            <ul class="grid gap-2 sm:grid-cols-3 lg:grid-cols-5" data-tabel-skor>
                @foreach ($kategori as $kat)
                    <li class="flex items-center justify-between gap-2 rounded-xl bg-surface px-3 py-2.5 text-sm">
                        <span class="text-muted">{{ $kat->nama_kategori }}</span>
                        <span class="font-semibold text-ink" data-skor-kategori="{{ $kat->kode_kategori }}" data-maks="{{ $kat->batas_per_kompetensi }}">
                            {{ $skor[$kat->kode_kategori]['skor'] }}/{{ $skor[$kat->kode_kategori]['maks'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="text-xs text-muted">Skor tiap kategori dibatasi nilai maksimal di kanan garis miring.</p>
        </section>

        <form method="POST" action="{{ route('mahasiswa.profil-karier.submit') }}" enctype="multipart/form-data" class="card space-y-4" novalidate data-form-kegiatan data-rubrik='@json($rubrikPerKategori)'>
            @csrf
            <fieldset class="space-y-4" @disabled($menunggu || ! $mahasiswa->akademikTerverifikasi())>

            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3 class="text-base font-medium text-ink">Kegiatan yang ditambahkan <span class="text-sm font-normal text-muted">(opsional)</span></h3>
                <p class="text-xs text-muted"><x-wajib /> wajib diisi untuk setiap kegiatan yang ditambahkan</p>
            </div>

            <div data-daftar-kegiatan class="space-y-4">
                @foreach ($blok as $key => $data)
                    @include('mahasiswa.profil-karier._kegiatan', ['key' => $key, 'data' => $data] + $partial)
                @endforeach
            </div>

            <p data-kegiatan-kosong class="hidden rounded-xl border border-dashed border-garis p-4 text-center text-sm text-muted">
                Belum ada kegiatan. Kamu tetap bisa submit tanpa kegiatan, atau tambahkan lewat tombol di bawah.
                Profil talenta tetap dihitung dari nilai mata kuliah.
            </p>

            <button type="button" data-tambah-kegiatan
                class="flex h-12 w-full items-center justify-center rounded-xl border-[1.5px] border-dashed border-brand bg-[#f2f4ff] text-sm font-medium text-brand transition hover:bg-brand/10">
                +&nbsp;&nbsp;Tambah kegiatan
            </button>

            <div class="flex justify-end pt-2">
                <div class="grid w-full max-w-[330px] grid-cols-2 gap-4">
                    <a href="{{ route('mahasiswa.profil-karier.profil') }}" class="btn-secondary">Kembali</a>
                    <button type="submit" class="btn-primary p-4">Submit</button>
                </div>
            </div>

            </fieldset>

            <template data-template-kegiatan>
                @include('mahasiswa.profil-karier._kegiatan', ['key' => '__KEY__', 'data' => []] + $partial)
            </template>
        </form>
    </div>
</x-layouts.app>
