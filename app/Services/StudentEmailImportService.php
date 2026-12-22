<?php

namespace App\Services;

use App\Models\StudentEmailRecord;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\SimpleExcel\SimpleExcelReader;

class StudentEmailImportService
{
    /**
     * @return array{imported: int, skipped: int, errors: array<int, string>}
     */
    public function importFromPath(
        string $fullPath,
        string $sourceBatch,
        ?string $extension = null,
        ?string $sheetName = null,
    ): array {
        $ext = strtolower($extension ?: pathinfo($fullPath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            throw new RuntimeException("Unsupported spreadsheet format: {$ext}");
        }

        $readerType = $ext === 'txt' ? 'csv' : $ext;

        $reader = SimpleExcelReader::create($fullPath, $readerType);

        if (in_array($readerType, ['xlsx', 'xls'], true) && $sheetName) {
            $reader = $reader->fromSheetName($sheetName);
        }

        $rows = $reader->getRows();

        $imported = 0;
        $skipped = 0;
        $processed = 0;
        $errors = [];

        DB::transaction(function () use (
            $rows,
            $sourceBatch,
            &$imported,
            &$skipped,
            &$processed,
            &$errors,
        ): void {
            foreach ($rows as $index => $rawRow) {
                if (! is_array($rawRow) || $this->isEmptyRow($rawRow)) {
                    continue;
                }

                $processed++;
                $lineNumber = $index + 2; // Account for header row

                $data = [];
                foreach ($rawRow as $key => $value) {
                    $cleanKey = preg_replace('/^\xEF\xBB\xBF/', '', (string) $key) ?? (string) $key;
                    $cleanKey = strtolower(preg_replace('/\s+/', ' ', trim($cleanKey)) ?? trim($cleanKey));
                    $data[$cleanKey] = $this->stringifyCell($value);
                }

                $admissionNumber = $this->normalizeAdmission($data['employee id'] ?? '');
                $firstName = $data['first name [required]'] ?? '';
                $lastName = $this->normalizeName($data['last name [required]'] ?? '');
                $email = strtolower($data['email address [required]'] ?? '');
                $orgUnit = $data['org unit path [required]'] ?? '';
                $password = $data['password [required]'] ?? '';
                $recoveryEmail = strtolower($data['recovery email'] ?? '') ?: null;
                $recoveryPhone = $data['recovery phone [must be in the e.164 format]'] ?? null ?: null;
                $employeeType = $data['employee type'] ?? null ?: null;

                if ($admissionNumber === '' || $lastName === '' || $email === '' || $orgUnit === '') {
                    $skipped++;
                    $errors[] = "Row {$lineNumber}: missing required Employee ID, Last Name, Email Address, or Org Unit Path.";
                    continue;
                }

                StudentEmailRecord::updateOrCreate(
                    ['admission_number' => $admissionNumber],
                    [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'last_name_hash' => hash('sha256', $lastName),
                        'email_address' => $email,
                        'org_unit_path' => $orgUnit,
                        'initial_password_encrypted' => $password !== '' ? Crypt::encryptString($password) : null,
                        'recovery_email' => $recoveryEmail,
                        'recovery_phone' => $recoveryPhone,
                        'employee_type' => $employeeType,
                        'source_batch' => $sourceBatch,
                        'imported_at' => now(),
                    ]
                );

                $imported++;
            }
        });

        if ($processed === 0) {
            throw new RuntimeException('The uploaded file has no data rows.');
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 25),
        ];
    }

    private function stringifyCell(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_scalar($value) || $value === null) {
            return trim((string) $value);
        }

        return '';
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($this->stringifyCell($cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeAdmission(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($value)) ?? '');
    }

    private function normalizeName(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', ' ', trim($value)) ?? '');
    }
}