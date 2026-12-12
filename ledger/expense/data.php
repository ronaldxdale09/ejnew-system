<?php
require_once __DIR__ . '/query.php';

function ledger_expense_kpis(mysqli $con, string $location, ?DateTimeImmutable $date = null, bool $withGross = false): array
{
    $date ??= new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
    $day = $date->format('Y-m-d');
    $grossSql = $withGross ? 'SUM(IF(date=?,amount,0)) gross_day,
        SUM(IF(date>=? AND date<?,amount,0)) gross_month, SUM(amount) gross_year,' : '';
    $dates = [$day, $date->format('Y-m-01'), $date->modify('first day of next month')->format('Y-m-01')];
    $row = expense_query($con, 'SELECT '.$grossSql.'
        COALESCE(SUM(IF(date=?, total_amount, 0)),0) AS today,
        COALESCE(SUM(IF(date>=? AND date<?, total_amount, 0)),0) AS month_net,
        COALESCE(SUM(total_amount),0) AS year_net,
        COUNT(IF(date=?,1,NULL)) AS count_today
        FROM ledger_expenses WHERE location=? AND date>=? AND date<?',
        array_merge($withGross ? $dates : [], $dates, [$day, $location, $date->format('Y-01-01'),
            ((int)$date->format('Y') + 1).'-01-01']))->fetch_assoc();
    $summary = [
        'today'=>(float)$row['today'], 'month'=>(float)$row['month_net'], 'year'=>(float)$row['year_net'],
        'count_today'=>(int)$row['count_today'], 'month_label'=>$date->format('F'), 'year_label'=>$date->format('Y'),
    ];
    if ($withGross) {
        $summary['gross'] = ['today'=>$row['gross_day'], 'month'=>$row['gross_month'], 'year'=>$row['gross_year']];
    }
    return $summary;
}

function ledger_expense_categories(mysqli $con, string $location): array
{
    $location = mysqli_real_escape_string($con, $location);
    $items = [];
    $res = mysqli_query($con, "SELECT id, category FROM category_expenses WHERE source='{$location}' ORDER BY category ASC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $items[] = $row;
        }
    }
    return $items;
}

function ledger_expense_types(): array
{
    return [
        'Administrative Expenses' => 'Administrative',
        'Rubber Plant & Production' => 'Production',
        'RTL' => 'RTL',
        'Personal Expenses' => 'Personal',
        'Rubber Expenses' => 'Rubber',
        'Coffee Expenses' => 'Coffee',
        'Copra Expenses' => 'Copra',
        'NTC Expenses' => 'NTC',
        'Other Expenses' => 'Others',
    ];
}
