<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AttendanceExportController extends Controller
{
    public function exportXlsx(Request $request)
    {
        Gate::authorize('attendances:recap');

        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        $employees = Employee::orderBy('name')->get(['id', 'name', 'position']);
        $records = Attendance::with(['employee:id,name,position', 'recorder:id,name'])
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('date')
            ->orderBy('employee_id')
            ->get();

        // Map [employee_id][day] => Attendance
        $byEmpDay = [];
        foreach ($records as $rec) {
            $day = (int) $rec->date->format('j');
            $byEmpDay[$rec->employee_id][$day] = $rec;
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        // ============================================================
        // SHEET 1: REKAP MATRIX BULANAN
        // ============================================================
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Matrix');

        $lastColIndex = 3 + $daysInMonth + 7; // No, Nama, Posisi, 1..N, H, T, I, S, A, L, %
        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

        // Title Banner
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->setCellValue('A1', 'REKAP ABSENSI KARYAWAN — ' . strtoupper($monthStart->translatedFormat('F Y')));
        $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Subtitle / Legend
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->setCellValue('A2', 'Keterangan: H = Hadir | T = Telat | I = Izin | S = Sakit | A = Alpa | L = Libur  •  Diekspor: ' . now()->translatedFormat('d M Y H:i'));
        $sheet->getStyle("A2:{$lastColLetter}2")->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '3F3F46']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        // Header Row (Row 4: day number + weekday initial)
        $dayNamesShort = ['M', 'S', 'S', 'R', 'K', 'J', 'S'];
        $headerRow = 4;
        $sheet->setCellValue("A{$headerRow}", 'No');
        $sheet->setCellValue("B{$headerRow}", 'Nama Karyawan');
        $sheet->setCellValue("C{$headerRow}", 'Posisi');

        $sundayCols = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $colDate = $monthStart->copy()->day($d);
            $col = Coordinate::stringFromColumnIndex(3 + $d);
            $sheet->setCellValue("{$col}{$headerRow}", $dayNamesShort[$colDate->dayOfWeek] . "\n" . $d);
            $sheet->getColumnDimension($col)->setWidth(3.9);
            if ($colDate->isSunday()) {
                $sundayCols[] = $col;
            }
        }

        $firstDayCol = Coordinate::stringFromColumnIndex(4);
        $lastDayCol = Coordinate::stringFromColumnIndex(3 + $daysInMonth);

        $summaryHeaders = ['H', 'T', 'I', 'S', 'A', 'L', '%'];
        $summaryCols = [];
        foreach ($summaryHeaders as $idx => $label) {
            $col = Coordinate::stringFromColumnIndex(3 + $daysInMonth + 1 + $idx);
            $summaryCols[$label] = $col;
            $sheet->setCellValue("{$col}{$headerRow}", $label);
            $sheet->getColumnDimension($col)->setWidth($label === '%' ? 7.5 : 4.8);
        }

        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '18181B']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '3F3F46']]],
        ]);
        foreach ($sundayCols as $sCol) {
            $sheet->getStyle("{$sCol}{$headerRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FECDD3']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '881337']],
            ]);
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        $statusFills = [
            Attendance::STATUS_HADIR => ['bg' => 'D1FAE5', 'fg' => '065F46'],
            Attendance::STATUS_TELAT => ['bg' => 'FEF3C7', 'fg' => '92400E'],
            Attendance::STATUS_IZIN  => ['bg' => 'E0F2FE', 'fg' => '075985'],
            Attendance::STATUS_SAKIT => ['bg' => 'F3E8FF', 'fg' => '6B21A8'],
            Attendance::STATUS_ALPA  => ['bg' => 'FFE4E6', 'fg' => '9F1239'],
            Attendance::STATUS_LIBUR => ['bg' => 'F4F4F5', 'fg' => '52525B'],
        ];

        $firstDataRow = 5;
        $rowNum = $firstDataRow;
        $no = 1;
        foreach ($employees as $emp) {
            $sheet->setCellValue("A{$rowNum}", $no++);
            $sheet->setCellValue("B{$rowNum}", $emp->name);
            $sheet->setCellValue("C{$rowNum}", $emp->position ?: '-');

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $col = Coordinate::stringFromColumnIndex(3 + $d);
                $rec = $byEmpDay[$emp->id][$d] ?? null;
                $isSunday = $monthStart->copy()->day($d)->isSunday();

                if ($rec) {
                    $code = Attendance::statusCode($rec->status);
                    $sheet->setCellValue("{$col}{$rowNum}", $code);
                    $colors = $statusFills[$rec->status] ?? ['bg' => 'FFFFFF', 'fg' => '18181B'];
                    $sheet->getStyle("{$col}{$rowNum}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => $colors['fg']]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $colors['bg']]],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                } else {
                    $sheet->setCellValue("{$col}{$rowNum}", '');
                    if ($isSunday) {
                        $sheet->getStyle("{$col}{$rowNum}")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setRGB('FFF1F2');
                    }
                }
            }

            // Live Excel formulas so totals auto-update if edited in Excel
            $range = "{$firstDayCol}{$rowNum}:{$lastDayCol}{$rowNum}";
            $hCol = $summaryCols['H'];
            $tCol = $summaryCols['T'];
            $iCol = $summaryCols['I'];
            $sCol = $summaryCols['S'];
            $aCol = $summaryCols['A'];
            $lCol = $summaryCols['L'];
            $pCol = $summaryCols['%'];

            $sheet->setCellValue("{$hCol}{$rowNum}", "=COUNTIF({$range},\"H\")");
            $sheet->setCellValue("{$tCol}{$rowNum}", "=COUNTIF({$range},\"T\")");
            $sheet->setCellValue("{$iCol}{$rowNum}", "=COUNTIF({$range},\"I\")");
            $sheet->setCellValue("{$sCol}{$rowNum}", "=COUNTIF({$range},\"S\")");
            $sheet->setCellValue("{$aCol}{$rowNum}", "=COUNTIF({$range},\"A\")");
            $sheet->setCellValue("{$lCol}{$rowNum}", "=COUNTIF({$range},\"L\")");
            $sheet->setCellValue("{$pCol}{$rowNum}", "=IFERROR(({$hCol}{$rowNum}+{$tCol}{$rowNum})/({$hCol}{$rowNum}+{$tCol}{$rowNum}+{$iCol}{$rowNum}+{$sCol}{$rowNum}+{$aCol}{$rowNum}),0)");

            $sheet->getStyle("{$hCol}{$rowNum}:{$pCol}{$rowNum}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F4F4F5']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("{$pCol}{$rowNum}")->getNumberFormat()->setFormatCode('0.0%');

            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$rowNum}:C{$rowNum}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("A{$rowNum}:{$lastColLetter}{$rowNum}")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D4D4D8');
            $sheet->getRowDimension($rowNum)->setRowHeight(20);
            $rowNum++;
        }

        // Totals Row
        if ($rowNum > $firstDataRow) {
            $lastDataRow = $rowNum - 1;
            $sheet->mergeCells("A{$rowNum}:{$lastDayCol}{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'TOTAL KESELURUHAN');
            $sheet->getStyle("A{$rowNum}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
                ->setVertical(Alignment::VERTICAL_CENTER);

            foreach (['H', 'T', 'I', 'S', 'A', 'L'] as $key) {
                $col = $summaryCols[$key];
                $sheet->setCellValue("{$col}{$rowNum}", "=SUM({$col}{$firstDataRow}:{$col}{$lastDataRow})");
            }
            $pCol = $summaryCols['%'];
            $sheet->setCellValue("{$pCol}{$rowNum}", "=IFERROR(AVERAGE({$pCol}{$firstDataRow}:{$pCol}{$lastDataRow}),0)");
            $sheet->getStyle("{$pCol}{$rowNum}")->getNumberFormat()->setFormatCode('0.0%');

            $sheet->getStyle("A{$rowNum}:{$lastColLetter}{$rowNum}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '18181B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E4E4E7']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'A1A1AA']]],
            ]);
            $sheet->getStyle("{$summaryCols['H']}{$rowNum}:{$pCol}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($rowNum)->setRowHeight(22);
        }

        $sheet->getColumnDimension('A')->setWidth(4.5);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->freezePane('D5');
        $sheet->getPageMargins()->setTop(0.35)->setBottom(0.35)->setLeft(0.25)->setRight(0.25);
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 4);
        $sheet->getPageSetup()->setFitToPage(true);

        // ============================================================
        // SHEET 2: DETAIL HARIAN (JAM:MENIT:DETIK + GPS MAPS)
        // ============================================================
        $detail = $spreadsheet->createSheet();
        $detail->setTitle('Detail Harian');

        $detail->mergeCells('A1:J1');
        $detail->setCellValue('A1', 'DETAIL ABSENSI HARIAN — ' . strtoupper($monthStart->translatedFormat('F Y')));
        $detail->getStyle('A1:J1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $detail->getRowDimension(1)->setRowHeight(28);

        $detailHeaders = ['Tanggal', 'Nama Karyawan', 'Posisi', 'Status', 'Jam Masuk', 'Lokasi Masuk (GPS)', 'Jam Pulang', 'Lokasi Pulang (GPS)', 'Sumber', 'Catatan'];
        foreach ($detailHeaders as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $detail->setCellValue("{$col}3", $h);
        }
        $detail->getStyle('A3:J3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '18181B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '3F3F46']]],
        ]);
        $detail->getRowDimension(3)->setRowHeight(22);

        $dRow = 4;
        foreach ($records as $rec) {
            $detail->setCellValue("A{$dRow}", $rec->date->format('d/m/Y'));
            $detail->setCellValue("B{$dRow}", $rec->employee?->name ?? '-');
            $detail->setCellValue("C{$dRow}", $rec->employee?->position ?: '-');
            $detail->setCellValue("D{$dRow}", Attendance::statusLabels()[$rec->status] ?? ucfirst($rec->status));
            $detail->setCellValue("E{$dRow}", $rec->check_in_at?->format('H:i:s') ?? '-');

            if ($rec->checkInMapsUrl()) {
                $detail->setCellValue("F{$dRow}", "{$rec->check_in_lat}, {$rec->check_in_lng}");
                $detail->getCell("F{$dRow}")->getHyperlink()->setUrl($rec->checkInMapsUrl());
                $detail->getStyle("F{$dRow}")->getFont()->setUnderline(true)->getColor()->setRGB('0284C7');
            } else {
                $detail->setCellValue("F{$dRow}", '-');
            }

            $detail->setCellValue("G{$dRow}", $rec->check_out_at?->format('H:i:s') ?? '-');

            if ($rec->checkOutMapsUrl()) {
                $detail->setCellValue("H{$dRow}", "{$rec->check_out_lat}, {$rec->check_out_lng}");
                $detail->getCell("H{$dRow}")->getHyperlink()->setUrl($rec->checkOutMapsUrl());
                $detail->getStyle("H{$dRow}")->getFont()->setUnderline(true)->getColor()->setRGB('0284C7');
            } else {
                $detail->setCellValue("H{$dRow}", '-');
            }

            $src = $rec->check_in_source === 'self' ? 'Mandiri' : ($rec->check_in_source === 'admin' ? 'Admin' : '-');
            $detail->setCellValue("I{$dRow}", $src);
            $detail->setCellValue("J{$dRow}", $rec->notes ?: '-');

            $detail->getStyle("A{$dRow}:J{$dRow}")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E4E4E7');
            $detail->getRowDimension($dRow)->setRowHeight(19);
            $dRow++;
        }

        foreach (['A' => 12, 'B' => 24, 'C' => 16, 'D' => 11, 'E' => 12, 'F' => 24, 'G' => 12, 'H' => 24, 'I' => 11, 'J' => 28] as $col => $w) {
            $detail->getColumnDimension($col)->setWidth($w);
        }
        $detail->freezePane('A4');

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'rekap-absensi-' . $monthStart->format('Y-m') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
