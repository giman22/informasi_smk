<x-filament-panels::page>
    @include('partials.tabel-style')
    <style>
        .nr-in { width: 4.2rem; padding: .25rem .35rem; border: 1px solid rgb(128 128 128 / .35); border-radius: .375rem; background: transparent; text-align: center; }
        .nr-bobot { display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; align-items: end; }
        .nr-bobot label { display: block; font-size: .8rem; opacity: .75; margin-bottom: .2rem; }
        .nr-auto { opacity: .8; }
        .nr-err { color: rgb(220 38 38); font-size: .85rem; margin-top: .5rem; }
    </style>

    {{ $this->form }}

    @php($p = $this->pengajaran())
    @if (! $p)
        <x-filament::section><p class="smk-muted">Belum ada mapel yang Anda ajar.</p></x-filament::section>
    @else
        @php(['siswa' => $siswa, 'baris' => $baris] = $this->tabel())
        <form wire:submit="simpan" style="display:flex;flex-direction:column;gap:1.5rem">
            <x-filament::section>
                <x-slot name="heading">Pengaturan nilai — {{ $p->mapel->nama }} {{ $p->kelas->nama }}</x-slot>
                <x-slot name="description">Pengetahuan UTS/UAS = PG dari CBT (0–100) × persen PG + esai (0–100) × sisa persen. Bobot kolom dipakai menghitung nilai akhir (total 100%).</x-slot>
                <div class="nr-bobot">
                    <div><label>KKM {{ $p->mapel->nama }} {{ $p->kelas->nama }}</label><input class="nr-in" type="number" min="1" max="100" wire:model="bobot.kkm"></div>
                    <div style="width:1px;align-self:stretch;background:rgb(128 128 128 / .25)"></div>
                    <div><label>Persen PG dalam pengetahuan</label><input class="nr-in" type="number" min="0" max="100" wire:model.live.debounce.400ms="bobot.persen_pg"> %</div>
                    <div><label>Esai</label><span>{{ 100 - (int) ($bobot['persen_pg'] ?? 0) }} %</span></div>
                    <div style="width:1px;align-self:stretch;background:rgb(128 128 128 / .25)"></div>
                    @foreach (\App\Models\Pengajaran::KOLOM_RAPOR as $k => $label)
                        <div><label>Bobot {{ $label }}</label><input class="nr-in" type="number" min="0" max="100" wire:model="bobot.{{ $k }}"> %</div>
                    @endforeach
                </div>
                @error('bobot.nh')<div class="nr-err">{{ $message }}</div>@enderror
                @error('bobot.persen_pg')<div class="nr-err">{{ $message }}</div>@enderror
                @error('bobot.kkm')<div class="nr-err">{{ $message }}</div>@enderror
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Nilai siswa</x-slot>
                <x-slot name="description">Kolom PG terisi otomatis dari CBT Moodle. Nilai Harian: isi sendiri (0–100) bila ulangan harian tidak lewat CBT; kalau diisi, menggantikan rata-rata UH dari CBT. Isi esai dan keterampilan 0–100, kosongkan bila belum ada. Pengetahuan, nilai akhir, dan keterangan dihitung setelah disimpan. Remedial: kolom terbuka bila nilai akhir di bawah KKM; nilai remedial yang tercetak di rapor paling tinggi sebesar KKM, dan keterangan "di bawah KKM" tetap ditampilkan. Bila nilai akhir sudah tuntas tetapi ada kolom di bawah KKM, keterangan hanya berisi rekomendasi perbaikan.</x-slot>
                @if ($siswa->isEmpty())
                    <p class="smk-muted">Belum ada siswa di kelas ini.</p>
                @else
                    <div class="smk-wrap">
                        <table class="smk-table">
                            <thead>
                                <tr>
                                    <th rowspan="2">No</th><th rowspan="2">Nama</th><th colspan="2">Nilai Harian</th>
                                    <th colspan="4">UTS</th><th colspan="4">UAS</th>
                                    <th rowspan="2">Nilai Akhir</th><th rowspan="2">Remedial</th><th rowspan="2">Nilai Rapor</th><th rowspan="2">Keterangan</th>
                                </tr>
                                <tr>
                                    <th>UH (CBT)</th><th>Manual</th>
                                    <th>PG (CBT)</th><th>Esai</th><th>Pengetahuan</th><th>Keterampilan</th>
                                    <th>PG (CBT)</th><th>Esai</th><th>Pengetahuan</th><th>Keterampilan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($siswa as $i => $s)
                                    @php($b = $baris[$s->id])
                                    @php($f = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ','))
                                    <tr wire:key="s{{ $s->id }}">
                                        <td class="num">{{ $i + 1 }}</td>
                                        <td style="min-width:10rem">{{ $s->nama }}</td>
                                        <td class="num nr-auto">{{ $f($b['nh_cbt']) }}</td>
                                        <td class="num"><input class="nr-in" inputmode="decimal" wire:model="isi.{{ $s->id }}.nh"></td>
                                        <td class="num nr-auto">{{ $f($b['pg']['uts']) }}</td>
                                        <td class="num"><input class="nr-in" inputmode="decimal" wire:model="isi.{{ $s->id }}.uts_esai"></td>
                                        <td class="num @if ($b['kolom']['uts_p'] !== null && $b['kolom']['uts_p'] < $b['kkm']) bawah-kkm @endif">{{ $f($b['kolom']['uts_p']) }}</td>
                                        <td class="num"><input class="nr-in" inputmode="decimal" wire:model="isi.{{ $s->id }}.uts_keterampilan"></td>
                                        <td class="num nr-auto">{{ $f($b['pg']['uas']) }}</td>
                                        <td class="num"><input class="nr-in" inputmode="decimal" wire:model="isi.{{ $s->id }}.uas_esai"></td>
                                        <td class="num @if ($b['kolom']['uas_p'] !== null && $b['kolom']['uas_p'] < $b['kkm']) bawah-kkm @endif">{{ $f($b['kolom']['uas_p']) }}</td>
                                        <td class="num"><input class="nr-in" inputmode="decimal" wire:model="isi.{{ $s->id }}.uas_keterampilan"></td>
                                        <td class="num @if ($b['wajib_remedial']) bawah-kkm @endif">{{ $f($b['nilai_awal']) }}</td>
                                        <td class="num">
                                            @if ($b['wajib_remedial'] || ($isi[$s->id]['remedial'] ?? '') !== '')
                                                <input class="nr-in" inputmode="decimal" wire:model="isi.{{ $s->id }}.remedial" title="Nilai remedial (0–100); di rapor paling tinggi sebesar KKM">
                                            @else
                                                <span class="nr-auto">-</span>
                                            @endif
                                        </td>
                                        <td class="num @if ($b['nilai_akhir'] !== null && $b['nilai_akhir'] < $b['kkm']) bawah-kkm @endif"><strong>{{ $f($b['nilai_akhir']) }}</strong></td>
                                        <td style="font-size:.8rem;min-width:14rem">{{ $b['keterangan'] }}@if ($b['esai_kosong'])<br><span style="color:rgb(217 119 6)">Esai {{ implode(' & ', $b['esai_kosong']) }} belum dinilai</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('isi.*.*')<div class="nr-err">{{ $message }}</div>@enderror
                @endif
            </x-filament::section>

            <div><x-filament::button type="submit" icon="heroicon-o-check">Simpan nilai</x-filament::button></div>
        </form>
    @endif
</x-filament-panels::page>
