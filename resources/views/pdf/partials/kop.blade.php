@php($logo = public_path(config('sekolah.logo')))
<table class="kop2">
    <tr>
        <td style="width: 80px; text-align: center;">
            @if (is_file($logo))
                <img src="data:image/{{ pathinfo($logo, PATHINFO_EXTENSION) }};base64,{{ base64_encode(file_get_contents($logo)) }}" style="width: 72px;" alt="Logo">
            @endif
        </td>
        <td style="text-align: center;">
            @if (\App\Support\Sekolah::get('yayasan'))<div class="k-yys">{{ \App\Support\Sekolah::get('yayasan') }}</div>@endif
            <div class="k-nama">{{ \App\Support\Sekolah::get('nama') }}</div>
            @if (\App\Support\Sekolah::get('akreditasi'))<div class="k-akr">{{ \App\Support\Sekolah::get('akreditasi') }}</div>@endif
            @if (\App\Support\Sekolah::get('program'))<div class="k-kecil">{{ \App\Support\Sekolah::get('program') }}</div>@endif
            <div class="k-kecil">Alamat : {{ \App\Support\Sekolah::get('alamat') }}</div>
        </td>
        <td style="width: 80px;"></td>
    </tr>
</table>
<div class="kop-garis"></div>
