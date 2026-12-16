<?php

namespace App\Http\Controllers\Api;

use App\Enums\JenisPenilaian;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Services\SinkronCbtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** API untuk Panel Lentera (CBT Moodle): rujukan mapel/kelas dan kiriman nilai. */
class CbtController extends Controller
{
    public function ping(): JsonResponse
    {
        return response()->json(['ok' => true, 'sekolah' => config('sekolah.nama', config('app.name'))]);
    }

    public function referensi(SinkronCbtService $service): JsonResponse
    {
        return response()->json(['ok' => true] + $service->referensi());
    }

    public function nilai(Request $request, SinkronCbtService $service): JsonResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::enum(JenisPenilaian::class)],
            'tanggal' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.ref' => ['required', 'string', 'max:60'],
            'items.*.judul' => ['required', 'string', 'max:255'],
            'items.*.mapel_id' => ['required', 'integer'],
            'items.*.mapel_baru' => ['nullable', 'string', 'max:255'],
            'items.*.nilai' => ['present', 'array'],
            'items.*.nilai.*.username' => ['nullable', 'string', 'max:100'],
            'items.*.nilai.*.nisn' => ['nullable', 'string', 'max:30'],
            'items.*.nilai.*.nama' => ['nullable', 'string', 'max:255'],
            'items.*.nilai.*.nilai' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        return response()->json($service->impor($data));
    }

    public function siswa(Request $request, SinkronCbtService $service): JsonResponse
    {
        $data = $request->validate([
            'tahun_ajaran.nama' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'tahun_ajaran.semester' => ['required', Rule::enum(Semester::class)],
            'siswa' => ['required', 'array', 'min:1', 'max:1000'],
            'siswa.*.nisn' => ['required', 'string', 'max:20'],
            'siswa.*.nama' => ['nullable', 'string', 'max:255'],
            'siswa.*.kelas' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json($service->imporSiswa($data));
    }
}
