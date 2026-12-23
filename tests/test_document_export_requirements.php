<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Services\DocxGenerator;
use App\Services\ExcelExport;

$zipAvailable = class_exists(ZipArchive::class);
$xlsxPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');

try {
    $xlsxCreated = ExcelExport::createXlsxFile($xlsxPath, 'Test', ['Name'], [['Test']]);
    if ($xlsxCreated !== $zipAvailable) {
        throw new RuntimeException('XLSX generation did not match ZipArchive availability.');
    }

    if (!$zipAvailable) {
        file_put_contents($xlsxPath, "PK\x03\x04invalid workbook");
        if (ExcelExport::parseSpreadsheet($xlsxPath, 'test.xlsx') !== []) {
            throw new RuntimeException('An unreadable XLSX file should not be parsed as CSV.');
        }

        try {
            (new DocxGenerator())->build();
            throw new RuntimeException('DOCX generation should explain the missing ZipArchive extension.');
        } catch (RuntimeException $exception) {
            if (!str_contains($exception->getMessage(), 'ZipArchive')) {
                throw $exception;
            }
        }
    } else {
        $docxPath = (new DocxGenerator())->build();
        if (!is_file($docxPath) || filesize($docxPath) <= 0) {
            throw new RuntimeException('DOCX generation did not create a file.');
        }
        unlink($docxPath);
    }
} finally {
    if (is_file($xlsxPath)) {
        unlink($xlsxPath);
    }
}

echo "Document export dependency checks passed.\n";
