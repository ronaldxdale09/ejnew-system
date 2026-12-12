function rubberComputation(gross, tare, price1, price2, less) {
    const nf = new Intl.NumberFormat('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const net = Math.round((gross - tare) * 100);
    const spot = !$('#contract').val() || $('#contract').val() === 'SPOT';
    const balance = Math.round(Number($('#balance').val().replace(/,/g, '')) * 100);
    const first = spot ? net : Math.min(net, balance);
    const second = net - first;
    const firstTotal = Math.round(first * Math.round(price1 * 100) / 100);
    const secondTotal = Math.round(second * Math.round(price2 * 100) / 100);
    const total = firstTotal + secondTotal;
    $('#net').val(nf.format(net / 100));
    $('#first-weight').val(nf.format(first / 100));
    $('#second-weight').val(nf.format(second / 100));
    $('#second_price').prop('readOnly', second <= 0);
    $('#first_total').val(nf.format(firstTotal / 100));
    $('#second_total').val(nf.format(secondTotal / 100));
    $('#total-amount').val(nf.format(total / 100));
    $('#amount-paid').val(nf.format((total - Math.round(less * 100)) / 100));
}
