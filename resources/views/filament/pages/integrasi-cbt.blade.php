<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Hubungkan dengan Panel Lentera (CBT Moodle)</x-slot>
        <x-slot name="description">
            Nilai kuis di Moodle (ulangan harian, UTS, UAS, dll.) bisa dikirim ke SIS dengan tombol Sinkron di Panel Lentera.
        </x-slot>

        <dl style="display:grid;grid-template-columns:max-content 1fr;gap:.5rem 1.25rem">
            <dt><strong>Alamat SIS</strong></dt>
            <dd><code>{{ rtrim(config('app.url'), '/') }}</code></dd>
            <dt><strong>Status token</strong></dt>
            <dd>{{ $this->adaToken() ? 'Aktif' : 'Belum ada token' }}</dd>
            <dt><strong>Kunci nilai CBT</strong></dt>
            <dd>{{ \App\Services\SinkronCbtService::kunciOtomatis() ? 'Penilaian baru dari CBT langsung dikunci' : 'Penilaian baru dari CBT bisa langsung diedit guru' }}
                &middot; buka atau kunci per penilaian di menu <strong>Input Nilai</strong></dd>
        </dl>

        @if ($this->tokenBaru)
            <div style="margin-top:1rem;padding:1rem;border-radius:.75rem;background:rgba(34,197,94,.12)">
                <p><strong>Token baru</strong> &mdash; salin dan tempel di Panel Lentera &rarr; Sinkron SIS. Token hanya tampil sekali.</p>
                <code style="display:block;margin-top:.5rem;font-size:1rem;word-break:break-all;user-select:all">{{ $this->tokenBaru }}</code>
            </div>
        @endif

        <ol style="margin-top:1rem;list-style:decimal;padding-left:1.25rem;line-height:1.8">
            <li>Isi dulu data master: tahun ajaran aktif, kelas, mapel, siswa (NISN/NIS sama dengan username Moodle), dan pembagian mengajar.</li>
            <li>Klik <strong>Buat token</strong>, lalu salin token ke Panel Lentera &rarr; menu <strong>Sinkron SIS</strong>.</li>
            <li>Nilai yang dikunci tidak bisa diubah atau dihapus guru. Bila kunci dibuka, nilai yang diubah guru tidak tertimpa saat sinkron ulang; nilai asli CBT tetap tersimpan dan bisa dikembalikan.</li>
            <li>Di Panel Lentera pilih jenis (UH/UTS/UAS), kategori ujian, pasangkan course dengan mapel SIS, lalu klik <strong>Kirim ke SIS</strong>.</li>
        </ol>
    </x-filament::section>

    @if ($s = $this->sinkronTerakhir())
        <x-filament::section>
            <x-slot name="heading">Sinkron terakhir</x-slot>
            <p>{{ $s['waktu'] }} &middot; {{ $s['jenis'] }} &middot; {{ $s['kuis'] }} kuis &middot; {{ $s['penilaian'] }} penilaian &middot; {{ $s['nilai'] }} nilai
                @if (! empty($s['dipertahankan'])) &middot; {{ $s['dipertahankan'] }} nilai hasil edit guru dipertahankan @endif
                @if ($s['tidak_cocok']) &middot; <span style="color:#dc2626">{{ $s['tidak_cocok'] }} siswa tidak ditemukan</span> @endif
            </p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
