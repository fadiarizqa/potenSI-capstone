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
            <p class="mt-1 text-sm text-muted">Bagian ini <strong class="font-medium text-ink">tidak wajib</strong>. Kalau belum punya kegiatan, langsung klik Submit.</p>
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

        <section class="card space-y-4">
            <h3 class="text-base font-medium text-ink">Skor yang bisa kamu dapatkan</h3>
            <ul class="divide-y divide-garis overflow-hidden rounded-2xl border border-garis" data-tabel-skor>
                @foreach ($kategori as $kat)
                    <li class="grid gap-3 p-4 sm:grid-cols-[170px_minmax(0,1fr)_auto] sm:items-center">
                        <p class="font-medium text-ink">{{ $kat->nama_kategori }}</p>
                        <ul class="flex flex-wrap gap-2" aria-label="Skor per kegiatan {{ $kat->nama_kategori }}">
                            @foreach ($kat->rubrik as $r)
                                <li class="inline-flex items-center gap-2 rounded-lg bg-surface py-1 pr-3 pl-1 text-sm text-ink">
                                    <span class="grid size-6 shrink-0 place-items-center rounded-md bg-brand text-xs font-semibold text-white">{{ $r->skor }}</span>{{ $r->kriteria }}
                                </li>
                            @endforeach
                        </ul>
                        <p class="text-sm text-muted sm:text-right">Terkumpul
                            <span class="ml-1 text-base font-semibold text-ink" data-skor-kategori="{{ $kat->kode_kategori }}" data-maks="{{ $kat->batas_per_kompetensi }}">{{ $skor[$kat->kode_kategori]['skor'] }}/{{ $skor[$kat->kode_kategori]['maks'] }}</span>
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>

        <form method="POST" action="{{ route('mahasiswa.profil-karier.submit') }}" enctype="multipart/form-data" class="card space-y-4" novalidate data-form-kegiatan data-rubrik='@json($rubrikPerKategori)'>
            @csrf
            <fieldset class="space-y-4" @disabled($menunggu || ! $mahasiswa->akademikTerverifikasi())>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-base font-medium text-ink">Kegiatan yang ditambahkan <span class="text-sm font-normal text-muted">(opsional)</span></h3>
                <button type="button" data-tambah-kegiatan class="btn-secondary w-auto gap-2 px-4 py-2.5">
                    <span aria-hidden="true" class="text-lg leading-none">+</span> Tambah kegiatan
                </button>
            </div>

            <div data-daftar-kegiatan class="space-y-4">
                @foreach ($blok as $key => $data)
                    @include('mahasiswa.profil-karier._kegiatan', ['key' => $key, 'data' => $data] + $partial)
                @endforeach
            </div>

            <p data-kegiatan-kosong class="hidden rounded-xl bg-surface p-4 text-center text-sm text-muted">
                Belum ada kegiatan. Kamu tetap bisa langsung submit.
            </p>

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
