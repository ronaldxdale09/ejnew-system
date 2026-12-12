// Function to format currency
function currencyFormat(num) {
    return num.toFixed(2).replace(/(\d)(?=(\d{3})+(?!\d))/g, ",");
}

// Function to get the decimal part of a number
function getDecimalPart(num) {
    if (Number.isInteger(num)) {
        return 0;
    }

    const decimalStr = num.toString().split('.')[1];
    return Number(decimalStr);
}

function bales_compute(price_1, price_2, less) {
    const nf = new Intl.NumberFormat('en-US', {maximumFractionDigits: 2});
    const net = Number($('#total_net_weight').val().replace(/,/g, ''));
    const cents = Math.round((Number(price_1) * net + Number.EPSILON) * 100);
    $('#first_total, #total_amount').val(nf.format(cents / 100));
    $('#amount_paid').val(nf.format((cents - Math.round(Number(less) * 100)) / 100));
}
