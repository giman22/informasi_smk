<?php

namespace App\Filament\Resources\Penilaians\Tables;

use App\Enums\JenisPenilaian;
use App\Filament\Support\OpsiPengajaran;
use App\Models\Penilaian;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PenilaiansTable
{
    public static function configure(Table $table): Table
    {
        $admin = fn () => (bool) auth()->user()?->isAdmin();

        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                TextColumn::make('tanggal')->date('d M Y')->sortable()->placeholder('-'),
                TextColumn::make('pengajaran.kelas.nama')->label('Kelas'),
                TextColumn::make('pengajaran.mapel.nama')->label('Mapel'),
                TextColumn::make('jenis')->badge(),
                TextColumn::make('judul')->searchable(),
                TextColumn::make('sumber')->label('Sumber')->badge()
                    ->state(fn (Penilaian $record) => $record->dariCbt() ? 'CBT' : 'Manual')
                    ->color(fn (string $state) => $state === 'CBT' ? 'info' : 'gray'),
                IconColumn::make('terkunci')->label('Kunci')->boolean()
                    ->trueIcon(Heroicon::OutlinedLockClosed)->falseIcon(Heroicon::OutlinedLockOpen)
                    ->trueColor('warning')->falseColor('gray'),
                TextColumn::make('nilais_avg_nilai')->label('Rata-rata')->numeric(2)->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('pengajaran_id')->label('Mapel & kelas')->options(fn () => OpsiPengajaran::untukUserLogin()),
                SelectFilter::make('jenis')->options(JenisPenilaian::class),
                TernaryFilter::make('cbt')->label('Sumber')
                    ->trueLabel('Dari CBT')->falseLabel('Input manual')
                    ->queries(
                        true: fn (Builder $q) => $q->where('ref', 'like', 'cbt:%'),
                        false: fn (Builder $q) => $q->where(fn ($w) => $w->whereNull('ref')->orWhere('ref', 'not like', 'cbt:%')),
                    ),
                TernaryFilter::make('terkunci')->label('Status kunci')->trueLabel('Terkunci')->falseLabel('Terbuka'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(fn (Penilaian $record) => $record->terkunci ? 'Lihat' : 'Ubah')
                    ->icon(fn (Penilaian $record) => $record->terkunci ? Heroicon::OutlinedEye : Heroicon::OutlinedPencilSquare),
                Action::make('kunci')->label('Kunci')->icon(Heroicon::OutlinedLockClosed)->color('warning')
                    ->visible(fn (Penilaian $record) => $admin() && ! $record->terkunci)
                    ->requiresConfirmation()
                    ->modalDescription('Guru tidak bisa mengubah atau menghapus nilai penilaian ini sampai kuncinya dibuka.')
                    ->action(fn (Penilaian $record) => self::setKunci(collect([$record]), true)),
                Action::make('bukaKunci')->label('Buka kunci')->icon(Heroicon::OutlinedLockOpen)->color('gray')
                    ->visible(fn (Penilaian $record) => $admin() && $record->terkunci)
                    ->requiresConfirmation()
                    ->modalDescription('Guru pengampu bisa mengedit nilai. Nilai yang diubah tidak tertimpa saat sinkron ulang dari CBT.')
                    ->action(fn (Penilaian $record) => self::setKunci(collect([$record]), false)),
                DeleteAction::make()->hidden(fn (Penilaian $record) => $record->terkunci),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('kunciTerpilih')->label('Kunci terpilih')->icon(Heroicon::OutlinedLockClosed)
                        ->requiresConfirmation()->visible($admin)->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => self::setKunci($records, true)),
                    BulkAction::make('bukaTerpilih')->label('Buka kunci terpilih')->icon(Heroicon::OutlinedLockOpen)
                        ->requiresConfirmation()->visible($admin)->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => self::setKunci($records, false)),
                ]),
            ]);
    }

    /** @param  Collection<int, Penilaian>  $records */
    public static function setKunci(Collection $records, bool $kunci): void
    {
        if (! auth()->user()?->isAdmin()) {
            return;
        }
        Penilaian::whereKey($records->map(fn ($r) => $r->getKey())->all())->update(['terkunci' => $kunci]);
        Notification::make()->title(($kunci ? 'Dikunci: ' : 'Kunci dibuka: ').$records->count().' penilaian')->success()->send();
    }
}
