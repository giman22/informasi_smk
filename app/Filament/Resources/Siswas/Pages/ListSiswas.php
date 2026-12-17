<?php

namespace App\Filament\Resources\Siswas\Pages;

use App\Exports\ViewExport;
use App\Filament\Resources\Siswas\SiswaResource;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\AkunSiswaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListSiswas extends ListRecords
{
    protected static string $resource = SiswaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('akunSiswa')
                ->label('Generate akun siswa')
                ->icon('heroicon-o-key')
                ->color('success')
                ->visible(fn () => (bool) auth()->user()?->isAdmin())
                ->modalHeading('Generate akun login siswa')
                ->modalDescription('Siswa yang belum punya akun dibuatkan akun: username = NIS, password acak. Password hanya tampil sekali di file yang terunduh, jadi simpan file tersebut.')
                ->modalSubmitActionLabel('Generate & unduh')
                ->schema([
                    Select::make('kelas_id')
                        ->label('Kelas')
                        ->options(fn () => Kelas::orderBy('nama')->pluck('nama', 'id'))
                        ->searchable()
                        ->placeholder('Semua kelas')
                        ->helperText(fn () => Siswa::whereNull('user_id')->count().' siswa belum punya akun.'),
                    self::pilihanFormat(),
                ])
                ->action(function (array $data) {
                    $siswas = Siswa::with('kelas')
                        ->whereNull('user_id')
                        ->when($data['kelas_id'] ?? null, fn ($q, $id) => $q->where('kelas_id', $id))
                        ->get()
                        ->sortBy([fn ($s) => $s->kelas?->nama, 'nama']);

                    return self::kirimHasil(app(AkunSiswaService::class)->buat($siswas), $data['format'], 'Semua siswa yang dipilih sudah punya akun');
                }),
            CreateAction::make(),
        ];
    }

    public static function pilihanFormat(): Radio
    {
        return Radio::make('format')
            ->label('Format unduhan')
            ->options(['pdf' => 'PDF kartu akun (siap cetak & gunting)', 'excel' => 'Excel daftar akun'])
            ->default('pdf')
            ->required();
    }

    /**
     * @param  array{akun: array<int, array<string, string>>, dilewati: array<int, string>}  $hasil
     */
    public static function kirimHasil(array $hasil, string $format, string $pesanKosong)
    {
        if ($hasil['dilewati']) {
            Notification::make()
                ->title(count($hasil['dilewati']).' siswa dilewati karena NIS/NISN kosong')
                ->body(implode(', ', array_slice($hasil['dilewati'], 0, 10)))
                ->warning()
                ->send();
        }
        if (! $hasil['akun']) {
            Notification::make()->title($pesanKosong)->info()->send();

            return null;
        }
        Notification::make()->title(count($hasil['akun']).' akun siswa siap diunduh')->success()->send();

        return self::unduh($hasil['akun'], $format);
    }

    /** @param array<int, array<string, string>> $akun */
    public static function unduh(array $akun, string $format, string $nama = 'akun-siswa')
    {
        if ($format === 'excel') {
            return Excel::download(new ViewExport('exports.akun-siswa', ['akun' => $akun], 'Akun Siswa'), $nama.'.xlsx');
        }
        $pdf = Pdf::loadView('pdf.akun-siswa', ['akun' => $akun])->setPaper('a4');

        return response()->streamDownload(fn () => print ($pdf->output()), $nama.'.pdf');
    }
}
