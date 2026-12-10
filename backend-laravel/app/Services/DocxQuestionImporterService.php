<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class DocxQuestionImporterService
{
    public function __construct(
        protected ImageUploadService $imageUploadService,
    ) {}

    /**
     * Parse file .docx menjadi daftar soal siap simpan (mendukung teks, numbering Word, gambar, opsi A-E, dan kunci/rubrik).
     *
     * @return array<int, array<string, mixed>>
     */
    public function parse(string $docxPath, string $questionType = 'pg', float $defaultPoints = 10.0): array
    {
        if (! is_file($docxPath)) {
            throw new RuntimeException('File .docx tidak ditemukan.');
        }

        $zip = new ZipArchive();
        if ($zip->open($docxPath) !== true) {
            throw new RuntimeException('Gagal membuka file .docx. Pastikan format file valid (.docx).');
        }

        try {
            $documentXml = $zip->getFromName('word/document.xml');
            if ($documentXml === false) {
                throw new RuntimeException('Struktur word/document.xml tidak ditemukan di dalam file .docx.');
            }

            $relsMap = $this->parseRelationships($zip->getFromName('word/_rels/document.xml.rels') ?: '');
            $numberingMap = $this->parseNumbering($zip->getFromName('word/numbering.xml') ?: '');
            $paragraphs = $this->extractParagraphs($zip, $documentXml, $relsMap, $numberingMap);
        } finally {
            $zip->close();
        }

        return $this->buildQuestions($paragraphs, $questionType, $defaultPoints);
    }

    /**
     * Buat file .docx contoh template sesuai tipe soal blueprint.
     */
    public function generateSampleDocx(string $questionType = 'pg'): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'cbt_tpl_') . '.docx';

        $lines = match ($questionType) {
            'pg_kompleks' => [
                'Contoh Template Import Soal Pilihan Ganda Kompleks',
                'Gunakan format nomor (1., 2., dst), opsi A-D, dan Kunci: lebih dari satu huruf.',
                '',
                '1. Manakah di bawah ini yang termasuk bilangan prima?',
                'A. 2',
                'B. 4',
                'C. 5',
                'D. 9',
                'Kunci: A, C',
                '',
                '2. Pilih dua negara yang berada di Asia Tenggara!',
                'A. Indonesia',
                'B. Jepang',
                'C. Thailand',
                'D. Korea Selatan',
                'Kunci: A, C',
            ],
            'essay' => [
                'Contoh Template Import Soal Uraian / Essay',
                'Gunakan format nomor (1., 2., dst) dan tulis Rubrik: sebagai pedoman penskoran.',
                '',
                '1. Jelaskan proses terjadinya fotosintesis pada tumbuhan hijau!',
                'Rubrik: Menyebutkan bahan (air + CO2), cahaya matahari, klorofil, dan hasil (glukosa + oksigen).',
                '',
                '2. Sebutkan 3 contoh sikap toleransi di lingkungan sekolah!',
                'Rubrik: Minimal 3 contoh relevan (menghormati teman berbeda agama, tidak mengejek, bekerja sama).',
            ],
            default => [
                'Contoh Template Import Soal Pilihan Ganda',
                'Gunakan format nomor (1., 2., dst), opsi A-D, dan Kunci: satu huruf.',
                '',
                '1. Ibu kota negara Indonesia adalah...',
                'A. Bandung',
                'B. Surabaya',
                'C. Jakarta',
                'D. Medan',
                'Kunci: C',
                '',
                '2. Hasil dari 12 x 5 adalah...',
                'A. 50',
                'B. 60',
                'C. 70',
                'D. 80',
                'Kunci: B',
            ],
        };

        $bodyXml = '';
        foreach ($lines as $line) {
            $escaped = htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $bodyXml .= "<w:p><w:r><w:t xml:space=\"preserve\">{$escaped}</w:t></w:r></w:p>";
        }

        $docXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $bodyXml . '</w:body></w:document>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat template .docx.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('word/document.xml', $docXml);
        $zip->close();

        return $tmpPath;
    }

    /**
     * @return array<string, string>
     */
    protected function parseRelationships(string $relsXml): array
    {
        if (trim($relsXml) === '') {
            return [];
        }

        $dom = new DOMDocument();
        @$dom->loadXML($relsXml);
        $map = [];

        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            if ($id !== '' && $target !== '') {
                $normalized = ltrim($target, '/');
                if (! str_starts_with($normalized, 'word/')) {
                    $normalized = 'word/' . $normalized;
                }
                $map[$id] = $normalized;
            }
        }

        return $map;
    }

    /**
     * @return array<string, array<int, array{fmt: string, text: string}>>
     */
    protected function parseNumbering(string $numberingXml): array
    {
        if (trim($numberingXml) === '') {
            return [];
        }

        $dom = new DOMDocument();
        @$dom->loadXML($numberingXml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $abstractMap = [];
        foreach ($xpath->query('//w:abstractNum') as $an) {
            if (! $an instanceof DOMElement) {
                continue;
            }
            $aid = $an->getAttribute('w:abstractNumId');
            foreach ($xpath->query('./w:lvl', $an) as $lvl) {
                if (! $lvl instanceof DOMElement) {
                    continue;
                }
                $ilvl = (int) $lvl->getAttribute('w:ilvl');
                $fmt = $xpath->query('./w:numFmt', $lvl)->item(0)?->attributes?->getNamedItem('val')?->nodeValue ?? '';
                $lvlText = $xpath->query('./w:lvlText', $lvl)->item(0)?->attributes?->getNamedItem('val')?->nodeValue ?? '';
                $abstractMap[$aid][$ilvl] = [
                    'fmt' => $fmt,
                    'text' => $lvlText,
                ];
            }
        }

        $numMap = [];
        foreach ($xpath->query('//w:num') as $num) {
            if (! $num instanceof DOMElement) {
                continue;
            }
            $nid = $num->getAttribute('w:numId');
            $aid = $xpath->query('./w:abstractNumId', $num)->item(0)?->attributes?->getNamedItem('val')?->nodeValue ?? '';
            if ($nid !== '' && isset($abstractMap[$aid])) {
                $numMap[$nid] = $abstractMap[$aid];
            }
        }

        return $numMap;
    }

    /**
     * @param  array<string, string>  $relsMap
     * @param  array<string, array<int, array{fmt: string, text: string}>>  $numberingMap
     * @return array<int, array{text: string, ilvl: ?int, has_num: bool, num_id: ?string, num_fmt: string, num_lvl_text: string, images: array<int, string>}>
     */
    protected function extractParagraphs(ZipArchive $zip, string $documentXml, array $relsMap, array $numberingMap): array
    {
        $dom = new DOMDocument();
        @$dom->loadXML($documentXml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xpath->registerNamespace('v', 'urn:schemas-microsoft-com:vml');

        $paragraphs = [];
        $pNodes = $xpath->query('//w:body//w:p');
        if ($pNodes === false) {
            return [];
        }

        foreach ($pNodes as $pNode) {
            if (! $pNode instanceof DOMElement) {
                continue;
            }

            $text = '';
            foreach ($xpath->query('.//w:t | .//w:br | .//w:tab', $pNode) as $node) {
                if ($node->localName === 'br') {
                    $text .= "\n";
                } elseif ($node->localName === 'tab') {
                    $text .= ' ';
                } else {
                    $text .= $node->textContent;
                }
            }

            $ilvlNode = $xpath->query('./w:pPr/w:numPr/w:ilvl', $pNode)->item(0);
            $numIdNode = $xpath->query('./w:pPr/w:numPr/w:numId', $pNode)->item(0);
            $numId = $numIdNode instanceof DOMElement ? $numIdNode->getAttribute('w:val') : null;
            $hasNum = $numId !== null && $numId !== '' && $numId !== '0';
            $ilvl = $ilvlNode instanceof DOMElement ? (int) $ilvlNode->getAttribute('w:val') : ($hasNum ? 0 : null);
            $numMeta = ($hasNum && $ilvl !== null && isset($numberingMap[$numId][$ilvl]))
                ? $numberingMap[$numId][$ilvl]
                : ['fmt' => '', 'text' => ''];

            $images = [];
            foreach ($xpath->query('.//a:blip', $pNode) as $blip) {
                if ($blip instanceof DOMElement) {
                    $rId = $blip->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed')
                        ?: $blip->getAttribute('r:embed');
                    if ($rId !== '' && isset($relsMap[$rId])) {
                        $stored = $this->storeZipImage($zip, $relsMap[$rId]);
                        if ($stored) {
                            $images[] = $stored;
                        }
                    }
                }
            }

            foreach ($xpath->query('.//v:imagedata', $pNode) as $imgData) {
                if ($imgData instanceof DOMElement) {
                    $rId = $imgData->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id')
                        ?: $imgData->getAttribute('r:id');
                    if ($rId !== '' && isset($relsMap[$rId])) {
                        $stored = $this->storeZipImage($zip, $relsMap[$rId]);
                        if ($stored) {
                            $images[] = $stored;
                        }
                    }
                }
            }

            $cleanText = trim(preg_replace("/[ \t]+/", ' ', $text) ?? '');
            if ($cleanText === '' && empty($images)) {
                continue;
            }

            $paragraphs[] = [
                'text' => $cleanText,
                'ilvl' => $ilvl,
                'has_num' => $hasNum,
                'num_id' => $numId,
                'num_fmt' => $numMeta['fmt'],
                'num_lvl_text' => $numMeta['text'],
                'images' => $images,
            ];
        }

        return $paragraphs;
    }

    protected function storeZipImage(ZipArchive $zip, string $zipInternalPath): ?string
    {
        $binary = $zip->getFromName($zipInternalPath);
        if ($binary === false || $binary === '') {
            return null;
        }

        try {
            return $this->imageUploadService->storeQuestionImageFromBinary($binary);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, array{text: string, ilvl: ?int, has_num: bool, images: array<int, string>}>  $paragraphs
     * @return array<int, array<string, mixed>>
     */
    protected function buildQuestions(array $paragraphs, string $questionType, float $defaultPoints): array
    {
        $questions = [];
        $current = null;
        $autoOptionIndex = 0;
        $subListCounters = [];
        $questionNumId = null;
        $optionLetters = ['A', 'B', 'C', 'D', 'E', 'F'];

        $flushCurrent = function () use (&$current, &$questions, $questionType): void {
            if (! $current) {
                return;
            }

            $plain = trim(strip_tags((string) $current['question_text']));
            if ($plain === '' && empty($current['question_images'])) {
                $current = null;

                return;
            }

            $html = '';
            foreach ($current['lines'] as $line) {
                $html .= '<p>' . nl2br(e($line)) . '</p>';
            }
            foreach ($current['question_images'] as $imgPath) {
                $html .= '<p><img src="/storage/' . e($imgPath) . '" alt="Gambar Soal" class="mt-2 max-h-72 rounded-xl border" data-relative-path="' . e($imgPath) . '" /></p>';
            }

            $current['question_html'] = $html !== '' ? $html : '<p>-</p>';

            if (in_array($questionType, ['pg', 'pg_kompleks'], true)) {
                if (empty($current['options'])) {
                    $current['options'] = [
                        ['id' => 'A', 'text' => '', 'image_url' => null],
                        ['id' => 'B', 'text' => '', 'image_url' => null],
                        ['id' => 'C', 'text' => '', 'image_url' => null],
                        ['id' => 'D', 'text' => '', 'image_url' => null],
                    ];
                }

                if ($questionType === 'pg' && $current['correct_single'] === '') {
                    $current['correct_single'] = $current['options'][0]['id'] ?? 'A';
                }
                if ($questionType === 'pg_kompleks' && empty($current['correct_multiple'])) {
                    $current['correct_multiple'] = [$current['options'][0]['id'] ?? 'A'];
                }
            }

            $questions[] = $current;
            $current = null;
        };

        $startNew = function (string $firstLine, array $images) use (&$current, &$autoOptionIndex, &$subListCounters, $defaultPoints): void {
            $autoOptionIndex = 0;
            $subListCounters = [];
            $current = [
                'question_text' => $firstLine,
                'lines' => $firstLine !== '' ? [$firstLine] : [],
                'question_images' => $images,
                'points' => $defaultPoints,
                'options' => [],
                'correct_single' => '',
                'correct_multiple' => [],
                'essay_exact_answer' => '',
                'essay_rubric' => '',
            ];
        };

        foreach ($paragraphs as $p) {
            $text = $p['text'];
            $images = $p['images'];
            $numFmt = $p['num_fmt'] ?? '';
            $numLvlText = $p['num_lvl_text'] ?? '';
            $numId = $p['num_id'] ?? null;

            // 1. Cek baris Kunci / Jawaban
            if ($current && preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban(?:\s+benar)?)\s*[:=]\s*(.+)$/i', $text, $m)) {
                if ($questionType === 'essay') {
                    $current['essay_exact_answer'] = trim($m[1]);
                    continue;
                }
                $rawKey = strtoupper(trim($m[1]));
                preg_match_all('/[A-F]/', $rawKey, $letters);
                $found = array_values(array_unique($letters[0] ?? []));
                if (! empty($found)) {
                    $current['correct_single'] = $found[0];
                    $current['correct_multiple'] = $found;
                }
                continue;
            }

            // 2. Cek baris Rubrik (untuk essay)
            if ($current && preg_match('/^(?:rubrik|pedoman(?:\s+penskoran)?)\s*[:=]\s*(.+)$/i', $text, $m)) {
                $current['essay_rubric'] = trim($m[1]);
                continue;
            }

            // 3. Cek baris Bobot / Poin
            if ($current && preg_match('/^(?:poin|bobot|skor)\s*[:=]\s*(\d+(?:[.,]\d+)?)$/i', $text, $m)) {
                $current['points'] = max(0.1, (float) str_replace(',', '.', $m[1]));
                continue;
            }

            // 4. Cek Word numbering opsi huruf (a., b., c., d.) SEBELUM cek angka teks, agar opsi seperti "1) dan 2)" tidak dikira soal baru
            $isLetterOption = $p['has_num'] && (
                in_array($numFmt, ['lowerLetter', 'upperLetter'], true)
                || ($p['ilvl'] ?? 0) >= 1
            );

            if ($isLetterOption && $current && in_array($questionType, ['pg', 'pg_kompleks'], true)) {
                $letter = $optionLetters[$autoOptionIndex] ?? chr(65 + $autoOptionIndex);
                $autoOptionIndex++;
                $optText = $text;
                $isMarked = false;
                if ($optText !== '' && (str_starts_with($optText, '*') || str_ends_with($optText, '*'))) {
                    $isMarked = true;
                    $optText = trim($optText, "* \t");
                }
                $current['options'][] = [
                    'id' => $letter,
                    'text' => $optText,
                    'image_url' => $images[0] ?? null,
                ];
                if ($isMarked) {
                    $current['correct_single'] = $letter;
                    if (! in_array($letter, $current['correct_multiple'], true)) {
                        $current['correct_multiple'][] = $letter;
                    }
                }
                continue;
            }

            // 5. Cek awal soal baru eksplisit: "1. ...", "1) ...", "Soal 1: ..."
            if (! $p['has_num'] && preg_match('/^(?:soal\s*)?\d+\s*[\.\)\:]\s*(.+)$/is', $text, $m)) {
                $flushCurrent();
                $startNew(trim($m[1]), $images);
                continue;
            }

            // 6. Cek Word numbering lainnya (sub-list vs soal baru)
            if ($p['has_num']) {
                // Sub-poin di dalam soal (misal decimal "%1)" seperti "1) Syair lagu sederhana")
                $isSubListInQuestion = $current !== null
                    && $questionNumId !== null
                    && $numId !== $questionNumId
                    && (str_contains($numLvlText, ')') || $numFmt === 'bullet');

                if ($isSubListInQuestion) {
                    $subKey = (string) $numId;
                    $subListCounters[$subKey] = ($subListCounters[$subKey] ?? 0) + 1;
                    $prefix = $numFmt === 'bullet' ? '- ' : ($subListCounters[$subKey] . ') ');
                    if ($text !== '') {
                        $line = $prefix . $text;
                        $current['lines'][] = $line;
                        $current['question_text'] .= ($current['question_text'] !== '' ? "\n" : '') . $line;
                    }
                    foreach ($images as $img) {
                        $current['question_images'][] = $img;
                    }
                    continue;
                }

                // Pertanyaan baru (Word decimal numbering level 0, misal "1.", "2.")
                if (($p['ilvl'] ?? 0) === 0 && ! preg_match('/^[A-Fa-f]\s*[\.\)]/', $text)) {
                    if ($questionNumId === null && ($numFmt === 'decimal' || $numFmt === '')) {
                        $questionNumId = $numId;
                    }
                    $flushCurrent();
                    $startNew($text, $images);
                    continue;
                }
            }

            // 6. Cek opsi eksplisit: "A. ...", "A) ...", "*A. ...", "a. ..."
            if ($current && in_array($questionType, ['pg', 'pg_kompleks'], true) && preg_match('/^(\*?)\s*([A-Fa-f])\s*[\.\)]\s*(.*)$/s', $text, $m)) {
                $isMarked = $m[1] === '*';
                $letter = strtoupper($m[2]);
                $optText = trim($m[3]);
                if (str_ends_with($optText, '*')) {
                    $isMarked = true;
                    $optText = trim(substr($optText, 0, -1));
                }

                $current['options'][] = [
                    'id' => $letter,
                    'text' => $optText,
                    'image_url' => $images[0] ?? null,
                ];
                if ($isMarked) {
                    $current['correct_single'] = $letter;
                    if (! in_array($letter, $current['correct_multiple'], true)) {
                        $current['correct_multiple'][] = $letter;
                    }
                }
                continue;
            }

            // 7. Lanjutan teks/gambar untuk pertanyaan saat ini (atau opsi terakhir jika opsi sudah mulai)
            if ($current) {
                if (empty($current['options'])) {
                    if ($text !== '') {
                        $current['lines'][] = $text;
                        $current['question_text'] .= ($current['question_text'] !== '' ? "\n" : '') . $text;
                    }
                    foreach ($images as $img) {
                        $current['question_images'][] = $img;
                    }
                } else {
                    $lastIdx = count($current['options']) - 1;
                    if ($text !== '') {
                        $current['options'][$lastIdx]['text'] = trim($current['options'][$lastIdx]['text'] . ' ' . $text);
                    }
                    if (! empty($images) && empty($current['options'][$lastIdx]['image_url'])) {
                        $current['options'][$lastIdx]['image_url'] = $images[0];
                    }
                }
            }
        }

        $flushCurrent();

        return $questions;
    }
}
