<x-filament-panels::page>
    <form wire:submit="simpan" style="display:flex;flex-direction:column;gap:1rem">
        <x-filament::section>
            <x-slot name="description">Dipakai di kop dan tanda tangan rapor. Logo memakai logo sekolah di panel.</x-slot>
            {{ $this->form }}
        </x-filament::section>
        <div><x-filament::button type="submit" icon="heroicon-o-check">Simpan</x-filament::button></div>
    </form>
</x-filament-panels::page>
