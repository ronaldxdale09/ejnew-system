<?php
require_once __DIR__.'/seller.php';
$row = selected_seller($con);
echo $row['cash_advance'] ?? 0;
