<?php
// Shared predicates for both expense tables and the unpaginated export.
function expense_query(mysqli $db, string $sql, array $params): mysqli_result
{
    $stmt = $db->prepare($sql);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result();
}

// Keep CSV output bounded even when a location has years of expenses.
function expense_stream(mysqli $db, string $sql, array $params): Generator
{
    $stmt = $db->prepare($sql);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $stmt->bind_result($id, $date, $particulars, $voucher_no, $category, $type_expense, $total_amount);
    while ($stmt->fetch()) {
        yield compact('id','date','particulars','voucher_no','category','type_expense','total_amount');
    }
}

function expense_rows(mysqli $db, string $location, array $p, bool $export = false): array
{
    if ($location === '') {
        throw new InvalidArgumentException('Missing location');
    }
    $where = ' FROM ledger_expenses WHERE location=?';
    $args = [$location];
    $search = trim((string) ($p['search']['value'] ?? ''));
    if ($search !== '') {
        $terms = [];
        foreach (['particulars','voucher_no','category','type_expense','total_amount'] as $field) {
            $terms[] = "$field LIKE ?";
            $args[] = "%$search%";
        }
        $where .= ' AND (' . implode(' OR ', $terms) . ')';
    }
    foreach (['categoryFilter'=>'category','typeFilter'=>'type_expense'] as $key=>$field) {
        if (($p[$key] ?? '') !== '') {
            $where .= " AND $field=?";
            $args[] = $p[$key];
        }
    }
    foreach (['>='=>$p['minDate'] ?? $p['fromDate'] ?? '', '<='=>$p['maxDate'] ?? $p['toDate'] ?? ''] as $op=>$day) {
        if ($day === '') continue;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        if (!$date || $date->format('Y-m-d') !== $day) throw new InvalidArgumentException('Invalid date');
        $where .= " AND date $op ?";
        $args[] = $day;
    }
    $year = (int) ($p['selectedYear'] ?? 0);
    $month = (int) ($p['selectedMonth'] ?? 0);
    if ($month < 0 || $month > 12 || ($year && ($year < 1000 || $year > 9998))) {
        throw new InvalidArgumentException('Invalid reporting period');
    }
    if ($year) {
        $start = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month ?: 1));
        $where .= ' AND date>=? AND date<?';
        $args[] = $start->format('Y-m-d');
        $args[] = $start->modify($month ? '+1 month' : '+1 year')->format('Y-m-d');
    } elseif ($month) {
        $where .= ' AND MONTH(date)=?';
        $args[] = $month;
    }

    $order = $p['order'][0] ?? [];
    $column = $p['columns'][(int) ($order['column'] ?? 0)]['data'] ?? 'date';
    if (!in_array($column, ['date','particulars','voucher_no','category','type_expense','total_amount'], true)) {
        $column = 'date';
    }
    $dir = strtolower($order['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC';
    $sort = " ORDER BY $column $dir, id $dir";
    if ($export) {
        $sql = 'SELECT id,date,particulars,voucher_no,category,type_expense,total_amount'.$where.$sort;
        return [($p['format'] ?? '') === 'csv' ? expense_stream($db, $sql, $args) : expense_query($db, $sql, $args)];
    }
    $total = (int) expense_query($db, 'SELECT COUNT(*) FROM ledger_expenses WHERE location=?', [$location])->fetch_row()[0];
    $filtered = count($args) === 1 ? $total : (int) expense_query($db, 'SELECT COUNT(*)'.$where, $args)->fetch_row()[0];
    $offset = max(0, (int) ($p['start'] ?? 0));
    $length = max(1, min(500, (int) ($p['length'] ?? 25)));
    return [expense_query($db, 'SELECT *'.$where.$sort." LIMIT $offset,$length", $args), $total, $filtered];
}

function expense_context(bool $admin = false): string
{
    $site = $admin ? ($_POST['location'] ?? '') : ($_SESSION['loc'] ?? '');
    if (empty($_SESSION['user']) || !$site || ($admin && (($_SESSION['type'] ?? '') !== 'admin'
        || !in_array($site, ['Basilan','Zamboanga','Kidapawan'], true)))) {
        http_response_code(403);
        exit;
    }
    session_write_close();
    return $site;
}
