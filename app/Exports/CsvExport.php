<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a query to a CSV download in chunks, so memory stays flat however large the table grows.
 */
abstract class CsvExport
{
    abstract public function query(): Builder;

    /** @return list<string> */
    abstract public function headings(): array;

    /** @return list<mixed> */
    abstract public function map(mixed $row): array;

    public function download(string $filename): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel doesn't garble non-ASCII text
            fputcsv($out, $this->headings(), escape: '');

            try {
                foreach ($this->query()->lazyById(1000) as $row) {
                    fputcsv($out, array_map(self::cell(...), $this->map($row)), escape: '');
                }
            } catch (\Throwable $e) {
                // Headers are already sent, so a 500 is impossible; flag the file itself as incomplete.
                report($e);
                fputcsv($out, ['EXPORT FAILED: this file is incomplete. Details are in the server log.'], escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Stops user-entered text like "=HYPERLINK(...)" running as a formula when the CSV is opened (OWASP CSV injection).
     */
    public static function cell(mixed $value): mixed
    {
        if ($value instanceof \Stringable) {
            $value = (string) $value;
        }

        if (is_string($value) && strlen($value) > 1 && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
