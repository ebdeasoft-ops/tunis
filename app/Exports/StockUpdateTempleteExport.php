<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StockUpdateTempleteExport implements FromArray, WithHeadings, ShouldAutoSize, WithEvents, WithStyles
{
    /**
     * تحديد عناوين الأعمدة المطلوبة (عمودين فقط)
     */
    public function headings(): array
    {
        return [
            'رقم المنتج (Product Code)',
            'الكمية (Quantity)',
        ];
    }

    /**
     * صفوف أمثلة توضيحية واضحة
     */
    public function array(): array
    {
        return [
            ['PROD-1001', 10],
            ['PROD-1002', 5],
        ];
    }

    /**
     * تنسيق صف العناوين وإعطاؤه لوناً واضحاً مع المحاذاة
     */
    public function styles(Worksheet $sheet)
    {
        // ضبط ارتفاع الصف الأول
        $sheet->getRowDimension(1)->setRowHeight(28);

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '419BB2'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            2 => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            3 => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * تفعيل الاتجاه من اليمين لليسار (RTL)
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->setRightToLeft(true);
            },
        ];
    }
}
