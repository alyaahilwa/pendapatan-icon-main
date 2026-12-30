<?php

namespace App\Services;

use InvalidArgumentException;
use XMLReader;
use ZipArchive;

class XlsxStreamReader
{
    private ZipArchive $zip;

    /**
     * @var list<string>|null
     */
    private ?array $sharedStrings = null;

    public function __construct(string $path)
    {
        $this->zip = new ZipArchive;
        if ($this->zip->open($path) !== true) {
            throw new InvalidArgumentException('File bukan workbook XLSX yang valid atau arsipnya rusak.');
        }
    }

    public function close(): void
    {
        $this->zip->close();
        $this->sharedStrings = null;
    }

    /**
     * Stream rows from a worksheet XML member inside the XLSX archive.
     *
     * @param  callable(int, array<int, mixed>): (bool|void)  $onRow  Receives (1-based rowNumber, 0-based colIndex => value). Return false to stop early.
     */
    public function eachRow(string $member, callable $onRow, ?int $maxRow = null): void
    {
        $sharedStrings = $this->sharedStrings();
        $tempFile = $this->extractMemberToTempFile($member);

        try {
            $reader = new XMLReader;
            if (! $reader->open($tempFile, null, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new InvalidArgumentException("Data XML untuk sheet \"{$member}\" tidak dapat dibaca.");
            }

            try {
                $currentRowNumber = 0;

                while ($reader->read()) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                        continue;
                    }

                    $rowAttr = $reader->getAttribute('r');
                    $currentRowNumber = ($rowAttr !== null && $rowAttr !== '')
                        ? (int) $rowAttr
                        : $currentRowNumber + 1;

                    if ($maxRow !== null && $currentRowNumber > $maxRow) {
                        break;
                    }

                    $cells = [];
                    if (! $reader->isEmptyElement) {
                        $colIndex = 0;

                        while ($reader->read()) {
                            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                                break;
                            }

                            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'c') {
                                continue;
                            }

                            $ref = $reader->getAttribute('r');
                            if ($ref !== null && $ref !== '') {
                                $colIndex = $this->columnIndexFromReference($ref);
                            }

                            $type = $reader->getAttribute('t') ?? '';
                            $value = null;

                            if (! $reader->isEmptyElement) {
                                $value = $this->readCellValue($reader, $type, $sharedStrings);
                            }

                            if ($value !== null) {
                                $cells[$colIndex] = $value;
                            }

                            $colIndex++;
                        }
                    }

                    $continue = $onRow($currentRowNumber, $cells);
                    if ($continue === false) {
                        break;
                    }
                }
            } finally {
                $reader->close();
            }
        } finally {
            @unlink($tempFile);
        }
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(): array
    {
        if ($this->sharedStrings !== null) {
            return $this->sharedStrings;
        }

        $index = $this->zip->locateName('xl/sharedStrings.xml', ZipArchive::FL_NOCASE);
        if ($index === false) {
            return $this->sharedStrings = [];
        }

        $memberName = $this->zip->getNameIndex($index);
        if (! is_string($memberName)) {
            return $this->sharedStrings = [];
        }

        $tempFile = $this->extractMemberToTempFile($memberName);
        $strings = [];

        try {
            $reader = new XMLReader;
            if (! $reader->open($tempFile, null, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new InvalidArgumentException('Shared strings pada workbook XLSX tidak dapat dibaca.');
            }

            try {
                while ($reader->read()) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'si') {
                        continue;
                    }

                    if ($reader->isEmptyElement) {
                        $strings[] = '';

                        continue;
                    }

                    $text = '';
                    while ($reader->read()) {
                        if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                            break;
                        }

                        if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't' && ! $reader->isEmptyElement) {
                            $text .= $reader->readString();
                        }
                    }

                    $strings[] = $text;
                }
            } finally {
                $reader->close();
            }
        } finally {
            @unlink($tempFile);
        }

        return $this->sharedStrings = $strings;
    }

    /**
     * @param  list<string>  $sharedStrings
     */
    private function readCellValue(XMLReader $reader, string $type, array $sharedStrings): mixed
    {
        $rawValue = null;
        $inlineText = '';
        $hasInline = false;

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'c') {
                break;
            }

            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            if ($reader->localName === 'v' && ! $reader->isEmptyElement) {
                $rawValue = $reader->readString();
            } elseif ($reader->localName === 'is' && ! $reader->isEmptyElement) {
                $hasInline = true;
                while ($reader->read()) {
                    if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'is') {
                        break;
                    }

                    if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't' && ! $reader->isEmptyElement) {
                        $inlineText .= $reader->readString();
                    }
                }
            }
        }

        if ($type === 'inlineStr') {
            return $hasInline ? $inlineText : null;
        }

        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        return match ($type) {
            's' => $sharedStrings[(int) $rawValue] ?? null,
            'b' => $rawValue === '1',
            'str', 'e' => $rawValue,
            default => $rawValue,
        };
    }

    private function extractMemberToTempFile(string $member): string
    {
        $index = $this->zip->locateName($member, ZipArchive::FL_NOCASE);
        if ($index === false) {
            throw new InvalidArgumentException("Data XML untuk sheet \"{$member}\" tidak ditemukan.");
        }

        $stream = $this->zip->getStream($this->zip->getNameIndex($index));
        if (! is_resource($stream)) {
            throw new InvalidArgumentException("Data XML untuk sheet \"{$member}\" tidak dapat dibuka.");
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx-xml-');
        if ($tempFile === false) {
            fclose($stream);

            throw new InvalidArgumentException('Gagal membuat file sementara untuk pembacaan workbook.');
        }

        $out = fopen($tempFile, 'wb');
        if ($out === false) {
            fclose($stream);
            @unlink($tempFile);

            throw new InvalidArgumentException('Gagal menulis file sementara untuk pembacaan workbook.');
        }

        try {
            stream_copy_to_stream($stream, $out);
        } finally {
            fclose($stream);
            fclose($out);
        }

        return $tempFile;
    }

    private function columnIndexFromReference(string $reference): int
    {
        $index = 0;
        $length = strlen($reference);

        for ($i = 0; $i < $length; $i++) {
            $ord = ord($reference[$i]);
            if ($ord >= 65 && $ord <= 90) {
                $index = ($index * 26) + ($ord - 64);
            } elseif ($ord >= 97 && $ord <= 122) {
                $index = ($index * 26) + ($ord - 96);
            } else {
                break;
            }
        }

        return max(0, $index - 1);
    }
}
