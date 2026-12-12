<?php
function rubber_dashboard_data(mysqli $db, string $loc, DateTimeImmutable $period): array
{
    $from = $period->format('Y-01-01');
    $until = ((int)$period->format('Y') + 1).'-01-01';
    $stats = [];
    foreach (['wet'=>['rubber_transaction','net_weight'], 'bales'=>['bales_transaction','total_net_weight']] as $kind=>[$table,$weight]) {
        $stmt = $db->prepare("SELECT MONTH(date) AS m, SUM($weight) AS month_total, SUM(amount_paid) AS amount_purchased
            FROM $table WHERE loc=? AND date>=? AND date<? GROUP BY MONTH(date) ORDER BY m");
        $stmt->bind_param('sss', $loc, $from, $until);
        $stmt->execute();
        $stats[$kind] = ['month_total'=>0, 'amount_purchased'=>0];
        $stats[$kind.'_chart'] = [];
        foreach ($stmt->get_result() as $row) {
            $m = (int)$row['m'];
            if ($m < 1 || $m > 12) continue;
            $stats[$kind.'_chart'][$period->setDate((int)$period->format('Y'), $m, 1)->format('F')] = (float)$row['month_total'];
            if ($m === (int)$period->format('n')) $stats[$kind] = $row;
        }
    }
    $queries = [
        'contracts'=>"SELECT COUNT(IF(type='WET',1,NULL)) wet, COUNT(IF(type='BALES',1,NULL)) bales
                      FROM rubber_contract WHERE loc=? AND status IN ('PENDING','UPDATED')",
        'ca'=>"SELECT SUM(cash_advance) wet, SUM(bales_cash_advance) bales FROM rubber_seller WHERE loc=?"
    ];
    foreach ($queries as $key=>$sql) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param('s', $loc);
        $stmt->execute();
        $stats[$key] = $stmt->get_result()->fetch_assoc();
    }
    return $stats;
}
