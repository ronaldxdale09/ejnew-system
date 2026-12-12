<?php 
   include('include/header.php');
   include "include/navbar.php";

require_once __DIR__ . '/include/dashboard-data.php';
$period = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$stats = rubber_dashboard_data($con, $loc, $period);
$sumPurchaced_wet = $sumAmountPurchased = $stats['wet'];
$sumPurchaced_bales = $sumAmountPurchased_bales = $stats['bales'];
$contract_wet = $stats['contracts']['wet'];
$contract_bales = $stats['contracts']['bales'];
$ca_wet = ['total_ca'=>$stats['ca']['wet']];
$ca_bales = ['total_ca'=>$stats['ca']['bales']];

rubber_shell_open('Dashboard', 'Rubber purchasing overview');
$periodLabel = $period->format('F Y');
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.1/chart.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<input type="hidden" id="selected-cart" value="">
<?php
rubber_kpi_row([
    ['label' => 'Cuplump Purchased', 'value' => number_format($sumPurchaced_wet['month_total'] ?? 0) . ' kg', 'sub' => $periodLabel, 'variant' => 'green'],
    ['label' => 'Cuplump Amount', 'value' => '₱ ' . number_format($sumAmountPurchased['amount_purchased'] ?? 0), 'sub' => $periodLabel, 'variant' => 'blue'],
    ['label' => 'Bales Purchased', 'value' => number_format($sumPurchaced_bales['month_total'] ?? 0) . ' kg', 'sub' => $periodLabel, 'variant' => 'green'],
    ['label' => 'Bales Amount', 'value' => '₱ ' . number_format($sumAmountPurchased_bales['amount_purchased'] ?? 0), 'sub' => $periodLabel, 'variant' => 'blue'],
]);
rubber_kpi_row([
    ['label' => 'Cuplump Cash Advance', 'value' => '₱ ' . number_format($ca_wet['total_ca'] ?? 0, 2), 'variant' => 'gold'],
    ['label' => 'Cuplump Pending Contracts', 'value' => (string) $contract_wet, 'variant' => 'gold'],
    ['label' => 'Bales Cash Advance', 'value' => '₱ ' . number_format($ca_bales['total_ca'] ?? 0, 2), 'variant' => 'gold'],
    ['label' => 'Bales Pending Contracts', 'value' => (string) $contract_bales, 'variant' => 'gold'],
]);
?>
<div class="row g-2">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-10">
                                            <h5>RUBBER WET TRANSACTION </h5>
                                        </div>

                                    </div>
                                    <hr>
                                    <div class="table-responsive">
                                        <table class="table" id='dashboard-wet-table'>
                                            <thead class="table-dark" style='font-size:12px'>
                                                <tr>
                                                    <th scope="col">Invoice</th>
                                                    <th scope="col">Date</th>
                                                    <th scope="col">Contract</th>
                                                    <th scope="col">Seller</th>
                                                    <th scope="col">Price 1</th>
                                                    <th scope="col">Price 2</th>
                                                    <th scope="col">Net Weight </th>
                                                    <th scope="col">Amount Paid</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card" style="width:100%;max-width:100%; height:100%;">
                                <div class="card-body" style="width:100%;max-width:100%; height:100%;">
                                    <canvas id="wet_line" style="width:100%;max-width:100%; height:100%;"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <br>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-10">
                                            <h5>BALES TRANSACTION </h5>
                                        </div>

                                    </div>
                                    <hr>
                                    <div class="table-responsive">
                                        <table class="table" id='dashboard-bales-table'>
                                            <thead class="table-dark" style='font-size:12px'>
                                                <tr>
                                                    <th scope="col">LOT #</th>
                                                    <th scope="col">Date</th>
                                                    <th scope="col">Contract</th>
                                                    <th scope="col">Seller</th>
                                                    <th scope="col">Bales</th>
                                                    <th scope="col">Price 1</th>
                                                    <th scope="col">Price 2</th>
                                                    <th scope="col">Net Weight </th>
                                                    <th scope="col">Amount Paid</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card" style="width:100%;max-width:100%; height:100%;">
                                <div class="card-body" style="width:100%;max-width:100%; height:100%;">
                                    <canvas id="bales_bar" style="width:100%;max-width:100%; height:100%;"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <br>
<script>
wet_line = document.getElementById("wet_line");
bales_bar = document.getElementById("bales_bar");

<?php
$month = array_keys($stats['wet_chart']);
$amount = array_values($stats['wet_chart']);
$month_bales = array_keys($stats['bales_chart']);
$bales = array_values($stats['bales_chart']);
        ?>

new Chart(wet_line, {
    options: {
        plugins: {
            title: {
                display: true,
                text: 'Monthly WET Rubber Purchased',
            },
        },
    },
    type: 'line', //Declare the chart type 
    data: {
        labels: <?php echo json_encode($month) ?>, //X-axis data 
        datasets: [{
            label: 'Purchased',
            data: <?php echo json_encode($amount) ?>, //Y-axis data 
            backgroundColor: '#f26c4f',
            borderColor: '#f26c4f',
            tension: 0.3,
            fill: false, //Fills the curve under the line with the babckground color. It's true by default
        }]
    },
});


new Chart(bales_bar, {
    options: {
        plugins: {
            title: {
                display: true,
                text: 'Monthly Bales Purchased (kg)',
            },
        },
    },
    type: 'bar', //Declare the chart type 
    data: {
        labels: <?php echo json_encode($month_bales) ?>, //X-axis data 
        datasets: [{
            label: 'Bales',
            data: <?php echo json_encode($bales) ?>, //Y-axis data 
            backgroundColor: '#781710',
            borderColor: '#781710',
            tension: 0.3,
            fill: false, //Fills the curve under the line with the babckground color. It's true by default
        }]
    },
});
</script>
<script src="js/rubber-datatables-common.js"></script>
<script src="js/rubber-dashboard.js"></script>
<?php rubber_shell_close(); ?>