<style>
    .smk-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .smk-table th, .smk-table td { border: 1px solid rgb(128 128 128 / .25); padding: .4rem .6rem; }
    .smk-table th { background: rgb(128 128 128 / .08); font-weight: 600; text-align: center; }
    .smk-table td.num { text-align: center; }
    .smk-table td.bawah-kkm { color: rgb(220 38 38); font-weight: 600; }
    .smk-table td.remedial { text-decoration: underline dotted; font-style: italic; }
    .smk-wrap { overflow-x: auto; }
    /* Kolom Nama tetap terlihat saat tabel digeser ke kanan */
    .smk-kunci .kunci { position: sticky; left: 0; z-index: 2; min-width: 10rem; max-width: 14rem; text-align: left;
        background: #fff; box-shadow: 2px 0 0 rgb(128 128 128 / .3); }
    .dark .smk-kunci .kunci { background: rgb(24 24 27); }
    .smk-kunci th.kunci { z-index: 3; background-image: linear-gradient(rgb(128 128 128 / .08), rgb(128 128 128 / .08)); }
    /* Baris yang sedang diisi/disorot diberi warna agar mata tidak salah baris */
    .smk-kunci tbody tr:hover td, .smk-kunci tbody tr:focus-within td { background-color: rgb(99 102 241 / .07); }
    .smk-kunci tbody tr:hover td.kunci, .smk-kunci tbody tr:focus-within td.kunci { background-color: #eef0fe; font-weight: 600; }
    .dark .smk-kunci tbody tr:hover td.kunci, .dark .smk-kunci tbody tr:focus-within td.kunci { background-color: rgb(39 39 58); }
    @media (max-width: 640px) { .smk-kunci .kunci { min-width: 7.5rem; max-width: 9rem; } }
    .smk-muted { opacity: .7; font-size: .875rem; }
</style>
