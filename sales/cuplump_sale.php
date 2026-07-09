<?php
include 'include/header.php';
include 'include/navbar.php';



if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $id = preg_replace('~\D~', '', $id);

    $sql = "SELECT * FROM sales_cuplump_record WHERE cuplump_sales_id  = $id";
    $result = $con->query($sql);

    if ($result->num_rows > 0) {
        // Output data of each row
        $record = $result->fetch_assoc();

        $status = $record['status'] ?? 'In Progress';
        $isLocked = ($status === 'Complete');
        $sale_contract = isset($record['sale_contract']) ? $record['sale_contract'] : '';
        $purchase_contract = isset($record['purchase_contract']) ? $record['purchase_contract'] : '';
        $sale_type = isset($record['sale_type']) ? $record['sale_type'] : '';
        $transaction_date = isset($record['transaction_date']) ? $record['transaction_date'] : '';
        $recorded_by = isset($record['recorded_by']) ? $record['recorded_by'] : '';
        $remarks = isset($record['remarks']) ? $record['remarks'] : '';


        $sale_buyer = isset($record['buyer_name']) ? htmlspecialchars($record['buyer_name'], ENT_QUOTES, 'UTF-8') : '';
        $shipping_date = isset($record['shipping_date']) ? htmlspecialchars($record['shipping_date'], ENT_QUOTES, 'UTF-8') : '';
        $sale_source = isset($record['source']) ? htmlspecialchars($record['source'], ENT_QUOTES, 'UTF-8') : '';
        $sale_destination = isset($record['destination']) ? htmlspecialchars($record['destination'], ENT_QUOTES, 'UTF-8') : '';
        $contract_container_num = isset($record['contract_container_num']) ? htmlspecialchars($record['contract_container_num'], ENT_QUOTES, 'UTF-8') : '';
        $contract_quantity = isset($record['contract_quantity']) ? htmlspecialchars($record['contract_quantity'], ENT_QUOTES, 'UTF-8') : '';
        $sale_currency = isset($record['currency']) ? htmlspecialchars($record['currency'], ENT_QUOTES, 'UTF-8') : '';
        $contract_price = isset($record['contract_price']) ? htmlspecialchars($record['contract_price'], ENT_QUOTES, 'UTF-8') : '';
        $other_terms = isset($record['other_terms']) ? htmlspecialchars($record['other_terms'], ENT_QUOTES, 'UTF-8') : '';


        $total_sales = isset($record['total_sales']) ? htmlspecialchars($record['total_sales'], ENT_QUOTES, 'UTF-8') : '0';
        $tax_rate = isset($record['tax_rate']) ? htmlspecialchars($record['tax_rate'], ENT_QUOTES, 'UTF-8') : '1';
        $tax_amount = isset($record['tax_amount']) ? htmlspecialchars($record['tax_amount'], ENT_QUOTES, 'UTF-8') : '';

        echo "
            <script>
                $(document).ready(function() {
                    $('#sales_id').val('" . $id . "');
                    $('#sale_type').val('" . $sale_type . "');
                    $('#sale_contract').val('" . $sale_contract . "');
                    $('#purchase_contract').val('" . $purchase_contract . "');
                    $('#trans_date').val('" . $transaction_date . "');
                    $('#sale_buyer').val('" . $sale_buyer . "');
                    $('#shipping_date').val('" . $shipping_date . "');
                    $('#sale_source').val('" . $sale_source . "');
                    $('#sale_destination').val('" . $sale_destination . "');
                    $('#contract_contaier').val('" . $contract_container_num . "');
                    $('#contract_quantity').val('" . $contract_quantity . "');
     
                    $('#contract_price').val('" . $contract_price . "');
                    $('#other_terms').val('" . $other_terms . "');
                    $('#total_sale').val('" . number_format($total_sales, 2) . "');

                    $('#tax_rate').val('" . number_format($tax_rate, 2) . "');
                    $('#tax_amount').val('" . number_format($tax_amount, 2) . "');



                    $('#sale_currency').val('" . $sale_currency . "');


                    var selectedCurrency = $('#sale_currency').val();

                    // Update the span tag's content
                    $('#currency_selected_sales').text(selectedCurrency);
                    $('#currency_selected_paid').text(selectedCurrency);
                    $('#currency_selected_balance').text(selectedCurrency);
                    $('#currency_selected_price').text(selectedCurrency);
                    

                    

                });
                </script>
            ";
    }
}
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    /* For the font awesome icons */
    .fas {
        margin-right: 10px;
    }

    .payment-table thead {
        font-weight: normal;
    }
       /* CSS for loading overlay */
       .overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.7);
        /* Semi-transparent black background */
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }

    .loading-spinner {
        font-size: 24px;
        /* Adjust the size of the spinner */
        color: #ffffff;
        /* Text color (white) */
        padding: 20px;
        /* Add some padding around the spinner */
        background-color: #333;
        /* Background color for the spinner */
        border-radius: 8px;
        /* Rounded corners */
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
        /* Box shadow for a subtle effect */
    }
</style>


<?php sales_shell_open('Cuplump Sale Detail', 'Edit cuplump sale contract and payments'); ?>
<div id="loadingOverlay" class="overlay sales-loading" style="display:none;">
    <div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
</div>
<?php adm_panel_open('Sale Contract'); ?>
<div class="sales-toolbar mb-3">
    <a href="cuplump_sale_record.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Return</a>
    <?php echo sales_status_badge($status ?? 'In Progress'); ?>
    <?php if (!empty($isLocked)): ?>
    <button type="button" class="btn btn-info btn-sm btnReopen"><i class="fas fa-undo"></i> Reopen for Editing</button>
    <span class="text-muted small ms-2"><i class="fas fa-lock"></i> Read-only — reopen to edit</span>
    <?php else: ?>
    <button type="button" class="btn btn-danger btn-sm btnDelete"><i class="fas fa-times"></i> Delete</button>
    <button type="button" class="btn btn-warning btn-sm btnDraft"><i class="fas fa-save"></i> Save as Draft</button>
    <button type="button" class="btn btn-primary btn-sm confirmSales" id="confirmSales"><i class="fas fa-check"></i> Confirm Sales</button>
    <?php endif; ?>
    <button type="button" class="btn btn-dark btn-sm btnPrint"><i class="fas fa-print"></i> Print</button>
</div>
            <form id="salesForm" class="<?php echo !empty($isLocked) ? 'is-locked' : ''; ?>" action="" method="post">
                <div id='print_content'>
                    <div class="card">
                        <div style="background-color: #2452af; height: 6px;"></div><!-- Blue bar -->
                        <div class="card-body">
                            <h4 class="card-title">Sale Contract</h4>
                            <hr>

                                <div class="row mb-3">
                                    <div class="col-md-2">
                                        <label for="sales_id">Sales ID</label>
                                        <input type="text" class="form-control" name="sales_id" id="sales_id" readonly>
                                    </div>
                                    <div class="col">
                                        <label for="sale_contract">EN Sale Contract</label>
                                        <input type="text" class="form-control" name="sale_contract" id="sale_contract">
                                    </div>
                                    <div class="col">
                                        <label for="purchase_contract">Buyer Purchase Contract</label>
                                        <input type="text" class="form-control" name="purchase_contract"
                                            id="purchase_contract">
                                    </div>
                                    <div class="col-md-2">
                                        <label for="sale_type">Sale Type<span class="text-danger">*</span></label>
                                        <select class="form-select" id="sale_type" name="sale_type">
                                            <option selected disabled>Select...</option>
                                            <option value="EXPORT">Export</option>
                                            <option value="LOCAL">Local</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-3">
                                        <label for="trans_date">Transaction Date<span
                                                class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="trans_date" name="trans_date"
                                            required>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="sale_buyer">Buyer Name<span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="sale_buyer" id="sale_buyer"
                                            required>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="sale_source">Source <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="sale_source" id="sale_source"
                                            required>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="sale_destination">Destination<span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="sale_destination"
                                            id="sale_destination">
                                    </div>
                                </div>

                                <div class="row mb-3">

                                    <div class="col-md-2">
                                        <label for="sale_currency">Currency <span class="text-danger">*</span></label>
                                        <select class="form-select" id="sale_currency" name="sale_currency" required>
                                            <option selected disabled>Choose...</option>
                                            <option value="PHP">PHP ₱</option>
                                            <option value="USD">USD $</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="contract_price">Price per Kilo <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text" id="currency_selected_price"></span>
                                            <input type="number" class="form-control contract_price"
                                                name="contract_price" id="contract_price" required>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <label for="other_terms">Other Terms (Optional)</label>
                                        <input type="text" class="form-control" name="other_terms" id="other_terms">
                                    </div>
                                </div>
                        </div>
                    </div>

                    <br>

                    <div class="card">
                        <div class="card-body">

                            <div class="row">
                                <div class="col-12 d-flex justify-content-between align-items-center">
                                    <h4>Cuplump Volume and Costing</h4>
                                    <button type='button' id='btnContainer' class="btn btn-warning btnContainer">
                                        <i class="fas fa-box"></i> Select Container
                                    </button>
                                </div>
                            </div>

                            <hr>

                            <div id='container_selected'></div>


                            <div class="row">
                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">No. of Containers (Actual)</label>
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control" name='number_container'
                                            id='number_container' style="width: 100px;" readonly />
                                    </div>
                                </div>

                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">Total Cuplump Weight</label>
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control" name='total_cuplump_weight'
                                            id='total_cuplump_weight' style="width: 100px;" readonly />
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">kg</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="col">
                                    <label style="font-size:15px" class="col-md-12">Total Selling
                                        Weight</label>
                                    <div class="input-group mb-3">
                                        <input type="text" readonly
                                            class="form-control small-font-input total_selling_weight"
                                            name="total_selling_weight" id="total_selling_weight" tabindex="7"
                                            autocomplete="off" style="width: 100px;" />
                                        <span class="input-group-text">kg</span>
                                    </div>
                                </div>
                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">Overall Average Cost per
                                        Kilo</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">≈ ₱</span>
                                        </div>
                                        <input type="text" class="form-control" name='overall_ave_kiloCost'
                                            id='overall_ave_kiloCost' style="width: 100px;" readonly />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <br>

                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12 d-flex justify-content-between align-items-center">
                                    <h4>Payment Details</h4>
                                    <button type="button" id="addPayment" class="btn btn-warning addPayment">
                                        <i class="fas fa-money"></i> Add Payment
                                    </button>

                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">TOTAL SALES</label>
                                    <div class="input-group mb-3">
                                        <span class="input-group-text" id='currency_selected_sales'></span>
                                        <input type="text" class="form-control" name='total_sale' id='total_sale'
                                            readonly autocomplete='off' style="width: 100px;" />
                                    </div>
                                </div>
                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">AMOUNT PAID</label>
                                    <div class="input-group mb-3">
                                        <span class="input-group-text" id='currency_selected_paid'></span>
                                        <input type="text" class="form-control" name='amount_unpaid' id='amount_unpaid'
                                            readonly autocomplete='off' style="width: 100px;" />
                                    </div>
                                </div>
                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">UNPAID BALANCE</label>
                                    <div class="input-group mb-3">
                                        <span class="input-group-text" id='currency_selected_balance'></span>
                                        <input type="text" class="form-control" name='unpaid_balance'
                                            id='unpaid_balance' readonly autocomplete='off' style="width: 100px;" />
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <div id='payment_list_table'> </div>
                        </div>

                    </div>

                    <br>

                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-12 d-flex justify-content-between align-items-center">
                                    <h4>Sale Proceeds</h4>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="col">
                                    <label style="font-size:15px" class="col-md-12">SALE PROCEEDS</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">₱</span>
                                        </div>
                                        <input type="text" class="form-control" name="sales_proceeds"
                                            id="sales_proceeds" readonly style="width: 100px;" />
                                    </div>
                                </div>
                                <div class="col">
                                    <label style="font-size:15px" class="col-md-12">Tax Rate</label>
                                    <div class="input-group mb-3">
                                        <input type="text" class="form-control" name="tax_rate" id="tax_rate"
                                            style="width: 100px;" />
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                                <div class="col">
                                    <label style="font-size:15px" class="col-md-12">Withholding Tax Amount</label>
                                    <div class="input-group mb-3">
                                        <span class="input-group-text">₱</span>
                                        <input type="text" class="form-control" name="tax_amount" readonly
                                            id="tax_amount" style="width: 100px;" />
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">Total Cuplump Cost</label>
                                    <div class="input-group mb-3">
                                        <span class="input-group-text">₱</span>
                                        <input type="text" class="form-control" name='total_cuplump_cost'
                                            id='total_cuplump_cost' style="width: 100px;" readonly />
                                    </div>
                                </div>

                                <div class="col">
                                    <label style='font-size:15px' class="col-md-12">Total Shipping Expense</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">₱</span>
                                        </div>
                                        <input type="text" class="form-control" name='total_ship_exp'
                                            id='total_ship_exp' style="width: 100px;" readonly />
                                    </div>
                                </div>
                                <div class="col-4">
                                    <!-- SUM OF TOTAL BALE AND PRODUCTION COST AND TOTAL SHIPPING EXPENSE -->
                                    <label style="font-size:15px" class="col-md-12">OVERALL COST</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">₱</span>
                                        </div>
                                        <input type="text" class="form-control" name="over_all_cost" id="over_all_cost"
                                            readonly style="width: 100px;" />
                                    </div>
                                </div>
                            </div>
                            <hr>
                            <div class="row justify-content-center">
                                <div class="col-6">
                                    <!-- DIFFERENCE SALE PROCEEDS AND OVERALL COST -->
                                    <label style="font-size:15px" class="col-md-12">GROSS PROFIT/LOSS</label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text" style='font-size:20px'>₱</span>
                                        </div>
                                        <input type="text" class="form-control" name="gross_profit" id="gross_profit"
                                            style='font-size:20px' readonly style="width: 100px;" />
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div style="background-color: #2452af; height: 6px;"></div><!-- This is the blue bar -->
                    </div>
                    <br>
                </div>
            </form>
<?php adm_panel_close(); ?>
<?php include 'sales_modal/bale_sales.php'; ?>



<!-- Draft Modal -->
<div class="modal fade" id="draftModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="exampleModalLabel">
                    <i class="fas fa-save me-2"></i>Store Sales Draft
                </h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-center">
                    <i class="fas fa-question-circle fa-4x mb-3 animate__animated animate__wobble"></i>
                </p>
                <p class="text-center">
                    Are you sure you want to save the current state as a draft?
                </p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <button type="submit" class="btn btn-warning saveDraftBtn" id="saveDraftBtn">
                    <i class="fas fa-check me-2"></i>Yes, Save Draft
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Return Modal -->
<div class="modal" tabindex="-1" role="dialog" id="confirmReturnModal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmation</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to return?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="confirmReturn">Yes</button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">No</button>
            </div>
        </div>
    </div>
</div>



<script>
    // Function to change the background color of the input field
    function changeGrossProfitColor() {
        // Get the value of gross profit input, remove commas and convert to a number
        var gross_profit_value = Number($("#gross_profit").val().replace(/,/g, ""));

        // Change the background color of the input field based on the value
        if (gross_profit_value <= 0) {
            $("#gross_profit").css('backgroundColor', 'lightcoral');
        } else if (gross_profit_value >= 0) {
            $("#gross_profit").css('backgroundColor', 'lightgreen');
        }
    }
    // Call the function when the page loads
    changeGrossProfitColor();

    function fetch_container() {
        var sales_id = <?php echo $id ?>;

        $.ajax({
            url: "table/cuplump_sales_container.php",
            method: "POST",
            data: {
                sales_id: sales_id,
            },
            success: function (data) {
                $('#container_selected').html(data);
            }
        });
    }
    fetch_container();


    function fetch_payment() {
        var sales_id = <?php echo $id ?>;

        $.ajax({
            url: "table/cuplump_sales_payment.php",
            method: "POST",
            data: {
                sales_id: sales_id,
            },
            success: function (data) {
                $('#payment_list_table').html(data);
            }
        });
    }
    fetch_payment();



    $('#loadingOverlay').hide();

    <?php if (!empty($isLocked)): ?>
    $('#salesForm input').not('[type=hidden]').prop('readonly', true);
    $('#salesForm textarea').prop('readonly', true);
    $('#salesForm select').prop('disabled', true);
    $('#salesForm button').not('.btnPrint').prop('disabled', true);
    $('.btnContainer, .selectContainer, .btnAddPayment').prop('disabled', true).hide();
    <?php endif; ?>

    $('.btnReopen').on('click', function () {
        Swal.fire({
            icon: 'warning',
            title: 'Reopen this cuplump sale?',
            text: 'This will send the completed sale back to Draft so it can be corrected and confirmed again.',
            showCancelButton: true,
            confirmButtonColor: '#0dcaf0',
            confirmButtonText: 'Yes, reopen'
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            $('#loadingOverlay').show();
            $.post('function/cuplump_sale/sales.reopen.php', { sales_id: <?php echo (int) $id; ?> }, function (response) {
                $('#loadingOverlay').hide();
                if (String(response).trim() === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Reopened',
                        text: 'Cuplump sale is ready for editing.'
                    }).then(function () {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Could not reopen',
                        text: response
                    });
                }
            }).fail(function () {
                $('#loadingOverlay').hide();
                Swal.fire({
                    icon: 'error',
                    title: 'Could not reopen',
                    text: 'Server request failed.'
                });
            });
        });
    });

    $(document).on('click', '#confirmSales', function (e) {
        // Prevent the default form submission
        e.preventDefault();
        $('#loadingOverlay').show();

        // Set the form action to the desired URL
        $('#salesForm').attr('action', 'function/cuplump_sale/sales.confirm.php');
        // Submit the form asynchronously using AJAX
        $.ajax({
            type: "POST",
            url: $('#salesForm').attr('action'),
            data: $('#salesForm').serialize(),
            success: function (response) {
                if (response.trim() === 'success') {
                    $('#loadingOverlay').hide();
                    Swal.fire({
                        icon: 'info',
                        title: 'Success',
                        text: 'Your cuplump sale record has been completed!',
                        confirmButtonText: 'OK'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Redirect to the cuplump_container_record.php page
                            window.location.href = 'cuplump_sale_record.php';
                        }
                    });

                    // Set all inputs to readonly
                    $('#salesForm input').prop('readonly', true);
                    $('#salesForm textarea').prop('readonly', true);
                    $('#salesForm select').prop('disabled', true); //use 'disabled' for select elements
                    // Disable all buttons inside the form
                    // Temporarily hide the buttons
                    $("#print_content button").hide();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response,
                    });
                }
            },
            error: function (xhr, status, error) {
                // Handle the error response
                $('#loadingOverlay').hide();
                // Display SweetAlert error popup
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Form submission failed!',
                });
            }
        });
    });



    $(document).on('click', '#saveDraftBtn', function (e) {
        // Prevent the default form submission
        e.preventDefault();

        // Set the form action to the desired URL
        $('#salesForm').attr('action', 'function/cuplump_sale/sales.draft.php');

        // Submit the form asynchronously using AJAX
        $.ajax({
            type: "POST",
            url: $('#salesForm').attr('action'),
            data: $('#salesForm').serialize(),
            success: function (response) {
                if (response.trim() === 'success') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Draft Saved',
                        text: 'Your cuplump sale record draft has been saved!',
                        confirmButtonText: 'OK'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Redirect to the cuplump_container_record.php page
                            window.location.href = 'cuplump_sale_record.php';
                        }
                    });

                    // Set all inputs to readonly
                    $('#salesForm input').prop('readonly', true);
                    $('#salesForm textarea').prop('readonly', true);
                    $('#salesForm select').prop('disabled', true); //use 'disabled' for select elements
                    // Disable all buttons inside the form
                    // Temporarily hide the buttons
                    $("#print_content button").hide();
                    $('#draftModal').modal('hide');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response,
                    });
                }
            },
            error: function (xhr, status, error) {
                // Handle the error response
                // Display SweetAlert error popup
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Form submission failed!',
                });
            }
        });
    });



    $(document).on('click', ' .btnDraft, .btnVoid', function (e) {
        // Check if 'sale_buyer' input is readonly
        if ($('#sale_buyer').prop('readonly')) {
            // If readonly, show alert and return
            Swal.fire({
                icon: 'warning',
                title: 'Form Completed',
                text: 'This action is not allowed after the form is completed.',
            });
            return;
        }

        $tr = $(this).closest('tr');

        var data = $tr.children("td").map(function () {
            return $(this).text();
        }).get();

        var sales_id = <?php echo $id ?>;

        if ($(this).hasClass('btnDraft')) {
            $('#draftModal').modal('show');
        }
        // add similar if conditions for other buttons if needed
    });




    //RETURN JS
    $('.btnReturn').on('click', function () {
        $('#confirmReturnModal').modal('show');
    });
    $('#confirmReturn').on('click', function () {
        window.location.href = "cuplump_sale_record.php";
    })

    $('.btnContainer').on('click', function () {

        // TABLE TO DISPLAY THE SELECTED CONTAINER
        function fetch_container_list() {
            var sales_id = <?php echo $id ?>;

            $.ajax({
                url: "table/cuplump_sales_container_selection.php",
                method: "POST",
                data: {
                    sales_id: sales_id,
                },
                success: function (data) {
                    $('#container_selection_modal').html(data);
                }
            });
        }
        fetch_container_list();

        $('#containerListModal').modal('show');

    });

    $("#sale_currency").change(function () {
        // Get selected value
        var selectedCurrency = $(this).val();

        // Update the span tag's content


        $("#currency_selected_sales").text(selectedCurrency);
        $("#currency_selected_sales").text(selectedCurrency);
        $("#currency_selected_paid").text(selectedCurrency);
        $("#currency_selected_balance").text(selectedCurrency);
        $("#currency_selected_price").text(selectedCurrency);


        // Update currency symbol in each payment row
        $(".payment-currency-symbol").text(selectedCurrency);
    });


    $(document).on("keyup", "#contract_price, #total_cuplump_weight, #tax_rate", function () {
        calculateSalesTotals();
    });




    function calculateSalesTotals() {
        var contract_price = parseFloat($("#contract_price").val().replace(/,/g, "")) || 0;
        var total_cuplump_weight = parseFloat($("#total_cuplump_weight").val().replace(/,/g, "")) || 0;
        var total_selling_weight = parseFloat($("#total_selling_weight").val().replace(/,/g, "")) || 0;

        var sales_proceeds = parseFloat($("#sales_proceeds").val().replace(/,/g, "")) || 0;
        var tax_rate = parseFloat($("#tax_rate").val().replace(/,/g, "")) || 0;
        var over_all_cost = parseFloat($("#over_all_cost").val().replace(/,/g, "")) || 0;

        var total_sale = total_selling_weight * contract_price;
        var tax_amount = sales_proceeds * (tax_rate / 100); // computed tax amount, tax rate should be in percentage.
        var gross_profit = (sales_proceeds - tax_amount) - over_all_cost; // Compute gross profit based on the current sales proceeds and tax amount

        $("#gross_profit").val(gross_profit.toLocaleString('en-US', {
            minimumFractionDigits: 2
        }));

        $("#total_sale").val(total_sale.toLocaleString('en-US', {
            minimumFractionDigits: 2
        }));

        // Update the tax amount field
        $("#tax_amount").val(tax_amount.toLocaleString('en-US', {
            minimumFractionDigits: 2
        }));

        changeGrossProfitColor();
    }

    calculateSalesTotals() 


    $(document).on('click', '.btnPrint', function (e) {
        // Check if 'sale_buyer' input is readonly
        if (!$('#sale_buyer').prop('readonly')) {
            // If not readonly, show alert and return
            Swal.fire({
                icon: 'warning',
                title: 'Incomplete Form',
                text: 'Please complete the form before printing.',
            });
            return;
        }

        console.log('hello');

        // Temporarily hide the buttons
        $("#print_content button").hide();

        html2canvas(document.querySelector("#print_content")).then(canvas => {
            var myImage = canvas.toDataURL("image/png");
            var tWindow = window.open("");
            $(tWindow.document.body)
                .html("<img id='Image' src=" + myImage + " style='width:100%;'></img>")
                .ready(function () {
                    tWindow.focus();
                    tWindow.print();
                });

            // Show the buttons again
            $("#print_content button").show();
        });
    });
</script>
<?php sales_shell_close(); ?>