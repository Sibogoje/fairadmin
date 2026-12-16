<?php
// Transaction Fees report as a PDF file, built on the server with FPDF
// (mobile/fpdf) and sent as a download.
require_once __DIR__ . '/transfees_data.php';
transfees_require_access();
require_once __DIR__ . '/../mobile/fpdf/fpdf.php';

$rows = transfees_rows($conn, $_POST);
$d1 = (string)($_POST['date1'] ?? '');
$d2 = (string)($_POST['date2'] ?? '');

/** FPDF's built-in fonts use Windows-1252, not UTF-8. */
function transfees_pdf_text($value): string
{
    $text = (string)$value;
    $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
    return $converted === false ? $text : $converted;
}

class TransFeesPdf extends FPDF
{
    public $period = '';
    public $columns = [];   // [title, width, align]

    public function Header()
    {
        if ($this->PageNo() === 1) {
            $this->Image(__DIR__ . '/header.PNG', 10, 8, $this->GetPageWidth() - 20);
            $this->SetY(8 + ($this->GetPageWidth() - 20) * 170 / 1220 + 4);
            $this->SetFont('Helvetica', 'B', 15);
            $this->Cell(0, 8, 'TRANSACTION FEES', 0, 0, 'L');
            $this->SetFont('Helvetica', '', 9);
            $this->Cell(0, 8, 'Period: ' . $this->period, 0, 1, 'R');
            $this->Ln(2);
        }
        $this->tableHeader();
    }

    public function Footer()
    {
        $this->SetY(-12);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(100);
        $this->Cell(0, 6, 'Generated ' . session_guard_now()->format('d M Y H:i'), 0, 0, 'L');
        $this->Cell(0, 6, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
        $this->SetTextColor(0);
    }

    public function tableHeader()
    {
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetFillColor(240, 173, 78);
        foreach ($this->columns as [$title, $w]) {
            $this->Cell($w, 7, $title, 1, 0, 'L', true);
        }
        $this->Ln();
        $this->SetFont('Helvetica', '', 8.5);
    }

    /** Number of lines a MultiCell of width $w needs for $txt. */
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
                $lineWidth = $lastSpaceWidth >= 0 ? $lineWidth - $lastSpaceWidth : $cw[$c] ?? 500;
                $lastSpaceWidth = -1;
            }
        }
        return $lines;
    }

    /** One table row; cells wrap and the row grows to the tallest cell. */
    public function row(array $cells)
    {
        $lineH = 4.5;
        $lines = 1;
        foreach ($this->columns as $i => [, $w]) {
            $lines = max($lines, $this->lineCount($w, $cells[$i]));
        }
        $h = $lines * $lineH + 1.5;
        if ($this->GetY() + $h > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation);
        }
        $x = $this->GetX();
        $y = $this->GetY();
        foreach ($this->columns as $i => [, $w, $align]) {
            $this->Rect($x, $y, $w, $h);
            $this->SetXY($x, $y + 0.75);
            $this->MultiCell($w, $lineH, $cells[$i], 0, $align);
            $x += $w;
        }
        $this->SetXY($this->lMargin, $y + $h);
    }
}

$pdf = new TransFeesPdf('L', 'mm', 'A4');
$pdf->period = $d1 . ' - ' . $d2;
$pdf->columns = [
    ['Member No', 24, 'L'],
    ['Name', 40, 'L'],
    ['Surname', 32, 'L'],
    ['Fees Date', 22, 'L'],
    ['Fee For', 52, 'L'],
    ['Details / Comments', 83, 'L'],
    ['Amount', 24, 'R'],
];
$pdf->SetTitle('Transaction Fees ' . $pdf->period);
$pdf->SetAuthor('Fairlife');
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(true, 15);
$pdf->AddPage();

$total = 0.0;
foreach ($rows as $r) {
    $total += (float)$r['Amount'];
    $pdf->row(array_map('transfees_pdf_text', [
        $r['MemberNo'],
        $r['Name'],
        $r['Surname'],
        $r['TransactionDate'],
        transfees_linked_label($r),
        $r['Comments'],
        number_format((float)$r['Amount'], 2),
    ]));
}

if (!$rows) {
    $pdf->SetFont('Helvetica', 'I', 10);
    $pdf->Cell(0, 10, 'No transaction fees found for the selected members and period.', 0, 1, 'L');
} else {
    $pdf->Ln(3);
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->Cell(0, 7, transfees_pdf_text(count($rows) . ' fees     Total Transaction Fees: E ' . number_format($total, 2)), 0, 1, 'R');
}

$pdf->Output('D', 'Transaction Fees Report ' . ($d1 ?: date('Y-m-d')) . ' to ' . ($d2 ?: date('Y-m-d')) . '.pdf');
