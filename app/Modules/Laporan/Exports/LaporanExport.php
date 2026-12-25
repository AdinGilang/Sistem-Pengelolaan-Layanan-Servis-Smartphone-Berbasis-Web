<?php

namespace App\Modules\Laporan\Exports;

use App\Modules\Laporan\Services\LaporanService;
use App\Modules\Servis\Models\Servis;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * Penomoran baris.
     *
     * Sebelumnya memakai "static $no" di dalam method map(). Variabel static
     * itu melekat pada method, bukan pada instance, sehingga nomor urut tidak
     * pernah kembali ke 1 bila export dipanggil dua kali dalam satu proses
     * (misalnya di queue worker atau di dalam test).
     */
    private int $nomor = 0;

    public function __construct(
        private readonly LaporanService $laporan,
        private readonly int $bulan,
        private readonly int $tahun,
    ) {
    }

    public function collection(): Collection
    {
        return $this->laporan->query($this->bulan, $this->tahun)->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No',
            'Kode Servis',
            'Tanggal',
            'Pelanggan',
            'Perangkat',
            'Kerusakan',
            'Teknisi',
            'Status',
            'Biaya (Rp)',
        ];
    }

    /**
     * @param  Servis  $row
     * @return list<mixed>
     */
    public function map($row): array
    {
        $this->nomor++;

        return [
            $this->nomor,
            $row->kode_unik,
            $row->created_at?->format('d/m/Y'),
            $row->pelanggan,
            trim(($row->merk_hp ?? '') . ' ' . ($row->tipe_hp ?? '')) ?: '-',
            $row->kerusakan,
            $row->teknisi ?: '-',
            $row->status,
            // Biaya yang belum ditentukan dibiarkan kosong, bukan 0.
            $row->biaya,
        ];
    }

    /**
     * Semua teks ditulis sebagai teks, tidak pernah ditafsirkan.
     *
     * Binder bawaan mengubah nilai berawalan "=" menjadi rumus. Nama
     * pelanggan seperti "=HYPERLINK(...)" akan berjalan di komputer Owner,
     * dan rumus yang cacat menggagalkan seluruh ekspor.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '3B5BDB'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    public function title(): string
    {
        return 'Laporan ' . $this->laporan->namaBulan($this->bulan) . ' ' . $this->tahun;
    }
}
