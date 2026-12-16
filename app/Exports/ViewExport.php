<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Export Excel dari sebuah tampilan Blade berisi tabel HTML. */
class ViewExport implements FromView, ShouldAutoSize, WithTitle
{
    /** @param array<string, mixed> $data */
    public function __construct(
        private string $view,
        private array $data,
        private string $title = 'Sheet1',
    ) {}

    public function view(): View
    {
        return view($this->view, $this->data);
    }

    public function title(): string
    {
        return mb_substr($this->title, 0, 31);
    }
}
