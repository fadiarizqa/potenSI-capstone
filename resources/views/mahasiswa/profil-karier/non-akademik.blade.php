<x-layouts.app title="Profil Karier Mahasiswa">
    @php
        $daftarLama = old('kegiatan');
        $blok = is_array($daftarLama) ? $daftarLama : [];
        $partial = compact('kategori', 'rubrikPerKategori', 'hardSkill', 'softSkill', 'maksPendukung');
    @endphp

    <div class="space-y-6">
        <x-stepper :steps="['Profil dan Peminatan', 'Akademik', 'Non-Akademik']" :current="3" />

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

        <section class="card space-y-4">
            <h3 class="text-base font-medium text-ink">Perhitungan Bobot Skor yang Didapatkan</h3>
            <div class="overflow-hidden rounded-2xl border border-[#eee]">
                <table class="w-full text-sm" data-tabel-skor>
                    <caption class="sr-only">Jumlah skor rubrik per kategori, dibatasi batas per kompetensi</caption>
                    <thead class="bg-surface text-muted">
                        <tr class="divide-x divide-[#f5f5f5]">
                            <th scope="col" class="p-2.5 font-medium">Kategori Kegiatan</th>
                            <th scope="col" class="w-[321px] p-2.5 font-medium">Perhitungan Skor yang Didapatkan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f5f5f5] border-t border-[#f5f5f5]">
                        @foreach ($kategori as $kat)
                            <tr class="divide-x divide-[#f5f5f5]">
                                <td class="p-3 font-medium text-ink">{{ $kat->nama_kategori }}</td>
                                <td class="p-3 text-center font-medium text-ink" data-skor-kategori="{{ $kat->kode_kategori }}" data-maks="{{ $kat->batas_per_kompetensi }}">
                                    {{ $skor[$kat->kode_kategori]['skor'] }}/{{ $skor[$kat->kode_kategori]['maks'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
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

            <p data-kegiatan-kosong class="hidden rounded-xl border border-dashed border-[#e1e3e6] p-4 text-center text-sm text-muted">
                Belum ada kegiatan. Kamu tetap bisa submit tanpa kegiatan, atau tambahkan lewat tombol di bawah.
                Profil talenta tetap dihitung dari nilai mata kuliah.
            </p>

            <button type="button" data-tambah-kegiatan
                class="flex h-12 w-full items-center justify-center rounded-xl border-[1.5px] border-dashed border-brand bg-[#f2f4ff] text-sm font-medium text-brand transition hover:bg-brand/10">
                +&nbsp;&nbsp;Tambah kegiatan
            </button>

            <div class="flex justify-end pt-2">
                <div class="grid w-full max-w-[330px] grid-cols-2 gap-4">
                    <a href="{{ route('mahasiswa.profil-karier.akademik') }}" class="btn-secondary">Kembali</a>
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
