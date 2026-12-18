<?php
/**
 * Server-side PDF tables for reports, built with FPDF (mobile/fpdf).
 * A4 landscape, letterhead and title on the first page, column headings on
 * every page, wrapped cells, page numbers and the generated time (SAST).
 *
 *   $pdf = report_pdf_create('TRANSACTION FEES', 'Period: ...', [[title, width mm, 'L'|'R'], ...]);
 *   $pdf->row([...]);  // one call per row, plain UTF-8 strings
 *   $pdf->Output('D', 'file.pdf');
 *
 * Column widths should add up to 277 (A4 landscape minus 10 mm margins).
 */
require_once __DIR__ . '/../mobile/fpdf/fpdf.php';

if (!function_exists('report_pdf_text')) {
    /** FPDF's built-in fonts use Windows-1252, not UTF-8. */
    function report_pdf_text($value): string
    {
        $text = (string)$value;
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
        return $converted === false ? $text : $converted;
    }
}

if (!class_exists('ReportTablePdf')) {
    class ReportTablePdf extends FPDF
    {
        public $reportTitle = '';
        public $subtitle = '';
        public $columns = [];   // [title, width, align]
        public $fontSize = 8.5;
        public $inTable = true;  // false once the rows are done, so a page break before the closing note has no empty heading row

        public function Header()
        {
            if ($this->PageNo() === 1) {
                $imageWidth = $this->GetPageWidth() - 20;
                $this->Image(__DIR__ . '/header.PNG', 10, 8, $imageWidth);
                $this->SetY(8 + $imageWidth * 170 / 1220 + 4);
                $this->SetFont('Helvetica', 'B', 15);
                $this->Cell(0, 8, report_pdf_text($this->reportTitle), 0, 0, 'L');
                $this->SetFont('Helvetica', '', 9);
                $this->Cell(0, 8, report_pdf_text($this->subtitle), 0, 1, 'R');
                $this->Ln(2);
            }
            if ($this->inTable) {
                $this->tableHeader();
            }
        }

        public function Footer()
        {
            $generated = function_exists('session_guard_now')
                ? session_guard_now()
                : new DateTime('now', new DateTimeZone('Africa/Johannesburg'));
            $this->SetY(-12);
            $this->SetFont('Helvetica', '', 8);
            $this->SetTextColor(100);
            $this->Cell(0, 6, 'Generated ' . $generated->format('d M Y H:i'), 0, 0, 'L');
            $this->Cell(0, 6, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
            $this->SetTextColor(0);
        }

        public function tableHeader()
        {
            $this->SetFont('Helvetica', 'B', 9);
            $this->SetFillColor(240, 173, 78);
            foreach ($this->columns as [$title, $w]) {
                $this->Cell($w, 7, report_pdf_text($title), 1, 0, 'L', true);
            }
            $this->Ln();
            $this->SetFont('Helvetica', '', $this->fontSize);
        }

        /** Number of lines a MultiCell of width $w needs for $txt (already Windows-1252). */
        public function lineCount(float $w, string $txt): int
        {
            $cw = $this->CurrentFont['cw'];
            $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
            $lines = 1;
            $lineWidth = 0;
            $lastSpaceWidth = -1;
            foreach (str_split(str_replace("\r", '', $txt)) as $c) {
                if ($c === "\n") {
                    $lines++; $lineWidth = 0; $lastSpaceWidth = -1;
                    continue;
                }
                $lineWidth += $cw[$c] ?? 500;
                if ($c === ' ') {
                    $lastSpaceWidth = $lineWidth;
                }
                if ($lineWidth > $wmax) {
                    $lines++;
                    $lineWidth = $lastSpaceWidth >= 0 ? $lineWidth - $lastSpaceWidth : ($cw[$c] ?? 500);
                    $lastSpaceWidth = -1;
                }
            }
            return $lines;
        }

        /** One table row of UTF-8 strings; cells wrap and the row grows to the tallest cell. */
        public function row(array $cells)
        {
            $cells = array_map('report_pdf_text', array_values($cells));
            $lineH = 4.5;
            $lines = 1;
            foreach ($this->columns as $i => [, $w]) {
                $lines = max($lines, $this->lineCount($w, $cells[$i] ?? ''));
            }
            $h = $lines * $lineH + 1.5;
            if ($this->GetY() + $h > $this->PageBreakTrigger) {
                $this->AddPage($this->CurOrientation);
            }
            $x = $this->lMargin;
            $y = $this->GetY();
            foreach ($this->columns as $i => [, $w, $align]) {
                $this->Rect($x, $y, $w, $h);
                $this->SetXY($x, $y + 0.75);
                $this->MultiCell($w, $lineH, $cells[$i] ?? '', 0, $align);
                $x += $w;
            }
            $this->SetXY($this->lMargin, $y + $h);
        }

        /** A line of text below the table (e.g. a total or "no data"). */
        public function note(string $text, string $style = 'B', string $align = 'R')
        {
            $this->inTable = false;
            $this->Ln(3);
            $this->SetFont('Helvetica', $style, 11);
            $this->Cell(0, 7, report_pdf_text($text), 0, 1, $align);
        }
    }
}

if (!function_exists('report_pdf_create')) {
    function report_pdf_create(string $title, string $subtitle, array $columns, float $fontSize = 8.5): ReportTablePdf
    {
        $pdf = new ReportTablePdf('L', 'mm', 'A4');
        $pdf->fontSize = $fontSize;
        $pdf->reportTitle = $title;
        $pdf->subtitle = $subtitle;
        $pdf->columns = $columns;
        $pdf->SetTitle(report_pdf_text(ucwords(strtolower($title)) . ' ' . $subtitle));
        $pdf->SetAuthor('Fairlife');
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();
        return $pdf;
    }
}
