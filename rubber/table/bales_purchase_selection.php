<?php
include '../function/db.php';

$purchase_id = (int) ($_POST['purchase_id'] ?? 0);
if ($purchase_id <= 0) {
    echo '<p class="text-muted small mb-0">No inventory selected yet.</p>';
    exit;
}

$location = str_replace(' ', '', (string)($_SESSION['loc'] ?? ''));
if (empty($_SESSION['user']) || ($_SESSION['type'] ?? '') !== 'rubber' || $location === '') {
    http_response_code(403);
    exit;
}
session_write_close();
$locEsc = $con->real_escape_string($location);
$purchase = $con->query("SELECT id FROM bales_transaction WHERE id=$purchase_id AND loc='$locEsc'");
if (!$purchase->num_rows) {
    http_response_code(404);
    exit;
}
$preview = (int)($_POST['recording_id'] ?? 0);
if ($preview > 0) {
    $sql = "SELECT b.bales_prod_id AS bales_id,b.bales_type AS type,b.kilo_per_bale AS kilo_bale,
            b.number_bales,b.rubber_weight AS weight,b.bales_excess AS excess
            FROM planta_bales_production b JOIN planta_recording r ON r.recording_id=b.recording_id
            WHERE r.recording_id=$preview AND r.source='$locEsc' AND r.status='Purchase'
            ORDER BY b.bales_prod_id";
} else {
    $sql = "SELECT * FROM bales_purchase_inventory WHERE purchase_id=$purchase_id ORDER BY bales_id";
}
$result = $con->query($sql);
if (!$result || ($preview > 0 && !$result->num_rows)) {
    http_response_code(409);
    exit('No available inventory for this lot.');
}

$total_bales_count = 0;
$total_excess = 0;
$output = '
<div class="row no-gutters">
    <div class="col-4"></div>
    <div class="col">
        <label style="font-size:15px" class="col-md-12">Total Bales</label>
        <div class="input-group">
            <input type="text" style="text-align:right" name="bales_count" id="bales_count" class="form-control" readonly>
            <div class="input-group-append">
                <span class="input-group-text">pcs</span>
            </div>
        </div>
    </div>
    <div class="col">
        <label style="font-size:15px" class="col-md-12">Excess</label>
        <div class="input-group">
            <input type="text" style="text-align:right" name="excess" id="excess" class="form-control" readonly>
            <div class="input-group-append">
                <span class="input-group-text"> kg</span>
            </div>
        </div>
    </div>
</div>
<br>
<table class="table table-bordered" id="rubber-record">
<thead class="table-dark" style="font-weight:bold;">
    <tr>
        <th scope="col">ID</th>
        <th scope="col">Quality</th>
        <th scope="col">Kilo per Bale</th>
        <th scope="col">Bale Quantity</th>
        <th scope="col">Weight.</th>
        <th scope="col">Excess</th>
    </tr>
</thead>
<tbody>';

if (mysqli_num_rows($result) > 0) {
    while ($arr = mysqli_fetch_assoc($result)) {
        foreach (['weight','kilo_bale','excess'] as $field) {
            $arr[$field] = $arr['ejn_'.$field] ?? $arr[$field];
        }
        $total_bales_count += (int) ($arr['number_bales'] ?? 0);
        $total_excess += (float) ($arr['excess'] ?? 0);
        $output .= '
        <tr>
            <td>' . htmlspecialchars((string) $arr['bales_id'], ENT_QUOTES, 'UTF-8') . '</td>
            <td>' . htmlspecialchars((string) $arr['type'], ENT_QUOTES, 'UTF-8') . '</td>
            <td>' . number_format((float) $arr['kilo_bale'], 2, '.', ',') . ' kg</td>
            <td>' . number_format((int) $arr['number_bales'], 0, '.', ',') . ' pcs</td>
            <td>' . number_format((float) $arr['weight'], 2, '.', ',') . ' kg</td>
            <td>' . number_format((float) $arr['excess'], 2, '.', ',') . ' kg</td>
        </tr>';
    }
}

$output .= '
    </tbody>
</table>
<script>
(function () {
    var balesCount = document.getElementById("bales_count");
    var excessEl = document.getElementById("excess");
    if (balesCount) balesCount.value = ' . (int) $total_bales_count . ';
    if (excessEl) excessEl.value = ' . (float) $total_excess . ';
})();
</script>';

echo $output;
