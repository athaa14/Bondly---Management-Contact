<?php
declare(strict_types=1);

$fpdfPath = __DIR__ . '/../../lib/fpdf/fpdf.php';
if (file_exists($fpdfPath)) {
    require_once $fpdfPath;
}

if (class_exists('FPDF')) {
    class ContactPdfDocument extends FPDF
    {
        private string $ownerLabel = '';
        private string $keywordLabel = '';

        public function setMetadataLabels(string $ownerLabel, string $keywordLabel = ''): void
        {
            $this->ownerLabel = $ownerLabel;
            $this->keywordLabel = $keywordLabel;
        }

        public function Header(): void
        {
            $this->SetFont('Helvetica', 'B', 14);
            $this->Cell(0, 8, $this->encodeLatin1('Daftar Kontak - Bondly'), 0, 1, 'L');

            $this->SetFont('Helvetica', '', 9);
            $subtitle = 'Pemilik: ' . $this->ownerLabel . '   |   Dicetak: ' . date('d-m-Y H:i:s');
            if ($this->keywordLabel !== '') {
                $subtitle .= '   |   Filter: "' . $this->keywordLabel . '"';
            }
            $this->Cell(0, 6, $this->encodeLatin1($subtitle), 0, 1, 'L');
            $this->Ln(2);

            // Header tabel (Total lebar A4 Landscape = 277mm)
            $this->SetFillColor(37, 99, 235);
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('Helvetica', 'B', 9);
            $this->Cell(12, 8, 'No', 1, 0, 'C', true);
            $this->Cell(48, 8, 'Nama', 1, 0, 'L', true);
            $this->Cell(38, 8, 'No. Telepon', 1, 0, 'L', true);
            $this->Cell(55, 8, 'Email', 1, 0, 'L', true);
            $this->Cell(62, 8, 'Alamat', 1, 0, 'L', true);
            $this->Cell(62, 8, 'Catatan', 1, 1, 'L', true);

            $this->SetTextColor(17, 24, 39);
        }

        public function Footer(): void
        {
            $this->SetY(-15);
            $this->SetFont('Helvetica', 'I', 8);
            $this->Cell(0, 10, $this->encodeLatin1('Halaman ' . $this->PageNo() . ' / {nb}'), 0, 0, 'R');
        }

        public function encodeLatin1(string $text): string
        {
            if (function_exists('iconv')) {
                $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
                if ($converted !== false) {
                    return $converted;
                }
            }
            return $text;
        }
    }
}

class PdfService
{
    private const MAX_IMPORT_PDF_BYTES = 20971520;
    private const MAX_IMPORT_JSON_BYTES = 104857600;
    private const MAX_IMPORT_CONTACTS = 10000;

    public function outputContactsPdf(array $user, array $contacts, string $keyword = ''): void
    {
        if (!class_exists('FPDF')) {
            jsonError(
                'Library FPDF belum ditemukan di lib/fpdf/fpdf.php. Silakan pasang FPDF terlebih dahulu.',
                500
            );
        }

        $exportContacts = array_map(static fn (array $contact): array => [
            'name' => (string) ($contact['name'] ?? ''),
            'phone' => (string) ($contact['phone'] ?? ''),
            'email' => (string) ($contact['email'] ?? ''),
            'address' => $contact['address'] ?? null,
            'notes' => $contact['notes'] ?? null,
        ], $contacts);
        $exportPayload = json_encode([
            'format' => 'bondly-contacts',
            'version' => 1,
            'contacts' => $exportContacts,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($exportPayload === false) {
            throw new RuntimeException('Gagal menyiapkan data kontak untuk PDF.');
        }

        $compressedPayload = gzencode($exportPayload, 6);
        if ($compressedPayload === false) {
            throw new RuntimeException('Gagal mengompres data kontak untuk PDF.');
        }

        $pdf = new ContactPdfDocument('L', 'mm', 'A4');
        $pdf->setMetadataLabels($user['full_name'] . ' (' . $user['email'] . ')', $keyword);
        $pdf->SetSubject('BONDLY_CONTACTS_V1:' . base64_encode($compressedPayload));
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 8.5);

        if ($contacts === []) {
            $pdf->Cell(277, 10, $pdf->encodeLatin1('Tidak ada data kontak untuk ditampilkan.'), 1, 1, 'C');
        } else {
            $widths = [12, 48, 38, 55, 62, 62];
            $no = 1;

            foreach ($contacts as $row) {
                $cells = [
                    (string) $no++,
                    (string) ($row['name'] ?? ''),
                    (string) ($row['phone'] ?? ''),
                    (string) ($row['email'] ?? ''),
                    (string) ($row['address'] ?? '-'),
                    (string) ($row['notes'] ?? '-'),
                ];

                $maxLines = 1;
                foreach ($cells as $idx => $val) {
                    $lines = $this->countLines($pdf, $widths[$idx] - 2, $pdf->encodeLatin1($val));
                    if ($lines > $maxLines) {
                        $maxLines = $lines;
                    }
                }
                $rowHeight = max(7, $maxLines * 5);

                // Cek page break sebelum menggambar baris agar tidak terpotong
                if ($pdf->GetY() + $rowHeight > ($pdf->GetPageHeight() - 18)) {
                    $pdf->AddPage();
                }

                $xStart = $pdf->GetX();
                $yStart = $pdf->GetY();

                foreach ($cells as $idx => $val) {
                    $w = $widths[$idx];
                    $x = $pdf->GetX();
                    $pdf->Rect($x, $yStart, $w, $rowHeight);
                    $align = $idx === 0 ? 'C' : 'L';
                    $pdf->MultiCell($w, 5, $pdf->encodeLatin1($val), 0, $align);
                    $pdf->SetXY($x + $w, $yStart);
                }

                $pdf->SetXY($xStart, $yStart + $rowHeight);
            }
        }

        $filename = 'daftar-kontak-' . date('Ymd-His') . '.pdf';
        $pdf->Output('D', $filename);
        exit;
    }

    public function extractContactsFromExportPdf(string $pdfContents): array
    {
        if (
            strlen($pdfContents) > self::MAX_IMPORT_PDF_BYTES
            || !str_starts_with($pdfContents, '%PDF-')
        ) {
            throw new InvalidArgumentException('File yang dipilih bukan PDF Bondly yang valid.');
        }

        $subjectPrefix = '/Subject (BONDLY_CONTACTS_V1:';
        $subjectStart = strpos($pdfContents, $subjectPrefix);
        if ($subjectStart === false) {
            throw new InvalidArgumentException('PDF tidak berisi data kontak ekspor Bondly.');
        }

        $payloadStart = $subjectStart + strlen($subjectPrefix);
        $payloadEnd = strpos($pdfContents, ')', $payloadStart);
        if ($payloadEnd === false) {
            throw new InvalidArgumentException('Metadata data kontak di PDF tidak valid.');
        }

        $encodedPayload = substr($pdfContents, $payloadStart, $payloadEnd - $payloadStart);
        if (
            $encodedPayload === ''
            || strlen($encodedPayload) > self::MAX_IMPORT_PDF_BYTES
            || !preg_match('/\A[A-Za-z0-9+\/]+={0,2}\z/', $encodedPayload)
        ) {
            throw new InvalidArgumentException('Metadata data kontak di PDF tidak valid.');
        }

        $compressedPayload = base64_decode($encodedPayload, true);
        if ($compressedPayload === false) {
            throw new InvalidArgumentException('Metadata data kontak di PDF tidak valid.');
        }

        $json = gzdecode($compressedPayload, self::MAX_IMPORT_JSON_BYTES);
        if ($json === false) {
            throw new InvalidArgumentException('Data kontak pada PDF tidak dapat dibaca.');
        }

        try {
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('Data kontak pada PDF tidak valid.', 0, $e);
        }

        if (
            !is_array($payload)
            || ($payload['format'] ?? null) !== 'bondly-contacts'
            || ($payload['version'] ?? null) !== 1
            || !isset($payload['contacts'])
            || !is_array($payload['contacts'])
            || count($payload['contacts']) > self::MAX_IMPORT_CONTACTS
        ) {
            throw new InvalidArgumentException('Format data kontak PDF tidak didukung.');
        }

        foreach ($payload['contacts'] as $contact) {
            if (!is_array($contact)) {
                throw new InvalidArgumentException('Data kontak pada PDF tidak valid.');
            }
        }

        return array_values($payload['contacts']);
    }

    private function countLines(FPDF $pdf, float $width, string $text): int
    {
        if ($text === '') {
            return 1;
        }
        $paragraphs = explode("\n", str_replace("\r", '', $text));
        $totalLines = 0;

        foreach ($paragraphs as $paragraph) {
            $words = preg_split('/(\s+)/', $paragraph, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$paragraph];
            $lineWidth = 0.0;
            $lines = 1;

            foreach ($words as $word) {
                $w = $pdf->GetStringWidth($word);
                if ($w > $width) {
                    $chars = str_split($word);
                    foreach ($chars as $char) {
                        $cw = $pdf->GetStringWidth($char);
                        if ($lineWidth + $cw > $width) {
                            $lines++;
                            $lineWidth = $cw;
                        } else {
                            $lineWidth += $cw;
                        }
                    }
                    continue;
                }

                if ($lineWidth + $w > $width && trim($word) !== '') {
                    $lines++;
                    $lineWidth = $w;
                } else {
                    $lineWidth += $w;
                }
            }
            $totalLines += $lines;
        }

        return max(1, $totalLines);
    }
}
