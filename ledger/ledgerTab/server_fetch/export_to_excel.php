<?php
require __DIR__ . '/../../../function/db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Start output buffering
ob_start();

require_once __DIR__ . '/../../expense/query.php';
[$results] = expense_rows($con, expense_context(), $_GET, true);

$headers = ["Date", "Particulars", "Voucher No", "Category", "Expense Type", "Amount"];
if (($_GET['format'] ?? '') === 'csv') {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="expenses_export.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers, ',', '"', '');
    foreach ($results as $row) {
        unset($row['id']);
        foreach (['particulars','voucher_no','category','type_expense'] as $key) {
            if (preg_match('/^\s*[+=@-]/', (string)$row[$key])) $row[$key] = "'".$row[$key];
        }
        fputcsv($out, array_values($row), ',', '"', '');
    }
    fclose($out);
    exit;
}
require __DIR__.'/../vendor/autoload.php';
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set headers for the Excel file

$sheet->fromArray($headers, NULL, 'A1');

// Add data rows
$rowNumber = 2;
while ($row = mysqli_fetch_assoc($results)) {
    foreach (['A'=>'date','B'=>'particulars','C'=>'voucher_no','D'=>'category','E'=>'type_expense'] as $col=>$field) {
        $sheet->setCellValueExplicit($col.$rowNumber, (string)$row[$field], PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    }
    $sheet->setCellValue('F'.$rowNumber, $row['total_amount'] === null ? null : (float)$row['total_amount']);
    $rowNumber++;
}

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="expenses_export.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);

// Clean the output buffer and turn off output buffering
ob_end_clean();

// Save the Excel file to PHP output stream
$writer->save('php://output');
exit;
?>
