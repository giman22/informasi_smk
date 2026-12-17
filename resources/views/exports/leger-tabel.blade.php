<table class="smk-table smk-kunci">
    <thead>
        <tr>
            <th>No</th>
            <th>NIS</th>
            <th class="kunci">Nama</th>
            @foreach ($leger['pengajarans'] as $pengajaran)
                <th title="{{ $pengajaran->mapel->nama }}">{{ $pengajaran->mapel->kode }}</th>
            @endforeach
            <th>Jumlah</th>
            <th>Rata-rata</th>
            <th>Rank</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($leger['baris'] as $i => $baris)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ $baris['siswa']->nis }}</td>
                <td class="kunci">{{ $baris['siswa']->nama }}</td>
                @foreach ($leger['pengajarans'] as $pengajaran)
                    @php $n = $baris['nilai'][$pengajaran->id]; @endphp
                    @php $r = isset($baris['remedial'][$pengajaran->id]); @endphp
                    <td class="num @if ($n !== null && $n < $pengajaran->kkmBerlaku()) bawah-kkm @endif @if ($r) remedial @endif" @if ($r) title="Nilai awal di bawah KKM (remedial)" @endif>{{ $n ?? '-' }}</td>
                @endforeach
                <td class="num">{{ $baris['jumlah'] }}</td>
                <td class="num">{{ $baris['rata_rata'] ?? '-' }}</td>
                <td class="num">{{ $baris['ranking'] ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
