<table class="smk-table smk-kunci">
    <thead>
        <tr>
            <th>No</th>
            <th>NIS</th>
            <th class="kunci">Nama</th>
            <th>Hadir</th>
            <th>Sakit</th>
            <th>Izin</th>
            <th>Alpa</th>
            <th>Total</th>
            <th>% Hadir</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rekap as $i => $baris)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ $baris['siswa']->nis }}</td>
                <td class="kunci">{{ $baris['siswa']->nama }}</td>
                <td class="num">{{ $baris['H'] }}</td>
                <td class="num">{{ $baris['S'] }}</td>
                <td class="num">{{ $baris['I'] }}</td>
                <td class="num @if ($baris['A'] > 0) bawah-kkm @endif">{{ $baris['A'] }}</td>
                <td class="num">{{ $baris['total'] }}</td>
                <td class="num">{{ $baris['persen_hadir'] !== null ? $baris['persen_hadir'].'%' : '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
