// Brokerage Calculator JavaScript

function calculateBrokerage() {
    // Get input values
    const tradingType = document.querySelector('input[name="tradingType"]:checked').value;
    const segment = document.getElementById('segment').value;
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const buyPrice = parseFloat(document.getElementById('buyPrice').value) || 0;
    const sellPrice = parseFloat(document.getElementById('sellPrice').value) || 0;

    // Calculate trade value
    const buyValue = quantity * buyPrice;
    const sellValue = quantity * sellPrice;
    const totalTurnover = buyValue + sellValue;

    // Brokerage calculation (Rs 18 or 2.5% whichever is lower)
    const brokerageRate = 0.025; // 2.5%
    const flatBrokerage = 18;
    const calculatedBrokerage = Math.min(totalTurnover * brokerageRate, flatBrokerage);
    const totalBrokerage = calculatedBrokerage * 2; // Buy + Sell

    // STT/CTT calculation
    let sttRate = 0;
    if (segment === 'equity') {
        sttRate = tradingType === 'intraday' ? 0.00025 : 0.001; // 0.025% for intraday, 0.1% for delivery
    } else if (segment === 'commodities') {
        sttRate = 0.00001; // 0.001% CTT
    }
    const sttAmount = sellValue * sttRate;

    // Transaction charges
    let transactionRate = 0;
    if (segment === 'equity') {
        transactionRate = 0.0000345; // 0.00345%
    } else if (segment === 'commodities') {
        transactionRate = 0.000026; // 0.0026%
    } else if (segment === 'currency') {
        transactionRate = 0.0000009; // 0.00009%
    }
    const transactionCharges = totalTurnover * transactionRate;

    // Clearing charges (very minimal)
    const clearingCharges = totalTurnover * 0.000001; // 0.0001%

    // SEBI turnover fees
    const sebiTurnover = totalTurnover * 0.000001; // 0.0001%

    // State stamp duty (0.003% on buy side)
    const stampDuty = buyValue * 0.00003; // 0.003%

    // GST on brokerage and transaction charges (18%)
    const gstableAmount = totalBrokerage + transactionCharges + clearingCharges + sebiTurnover;
    const gstAmount = gstableAmount * 0.18;

    // Total charges
    const totalCharges = totalBrokerage + sttAmount + transactionCharges + clearingCharges + sebiTurnover + stampDuty + gstAmount;
    const otherCharges = totalCharges - totalBrokerage;

    // Net P&L
    const grossPnL = sellValue - buyValue;
    const netPnL = grossPnL - totalCharges;

    // Breakeven calculation
    const chargesPerShare = totalCharges / quantity;
    const breakeven = buyPrice + chargesPerShare;

    // Update UI
    updateResults({
        brokerage: totalBrokerage,
        otherCharges: otherCharges,
        breakeven: breakeven,
        netPnL: netPnL,
        detailedBrokerage: totalBrokerage,
        stt: sttAmount,
        transactionCharges: transactionCharges,
        clearingCharges: clearingCharges,
        gst: gstAmount,
        stampDuty: stampDuty,
        sebiTurnover: sebiTurnover
    });
}

function updateResults(results) {
    // Update summary section
    document.getElementById('brokerage').textContent = `₹ ${results.brokerage.toFixed(2)}`;
    document.getElementById('otherCharges').textContent = `₹ ${results.otherCharges.toFixed(2)}`;
    document.getElementById('breakeven').textContent = `₹ ${results.breakeven.toFixed(2)}`;
    document.getElementById('netPnL').textContent = `₹ ${results.netPnL.toFixed(2)}`;
    
    // Color code P&L
    const pnlElement = document.getElementById('netPnL');
    if (results.netPnL > 0) {
        pnlElement.style.color = '#10b981'; // Green for profit
    } else if (results.netPnL < 0) {
        pnlElement.style.color = '#ef4444'; // Red for loss
    } else {
        pnlElement.style.color = '#667eea'; // Blue for breakeven
    }

    // Update detailed breakdown
    document.getElementById('detailedBrokerage').textContent = `₹ ${results.detailedBrokerage.toFixed(2)}`;
    document.getElementById('stt').textContent = `₹ ${results.stt.toFixed(2)}`;
    document.getElementById('transactionCharges').textContent = `₹ ${results.transactionCharges.toFixed(2)}`;
    document.getElementById('clearingCharges').textContent = `₹ ${results.clearingCharges.toFixed(2)}`;
    document.getElementById('gst').textContent = `₹ ${results.gst.toFixed(2)}`;
    document.getElementById('stampDuty').textContent = `₹ ${results.stampDuty.toFixed(2)}`;
    document.getElementById('sebiTurnover').textContent = `₹ ${results.sebiTurnover.toFixed(2)}`;
}

// Add event listeners for real-time calculation
document.addEventListener('DOMContentLoaded', function() {
    const inputs = ['quantity', 'buyPrice', 'sellPrice'];
    const radios = document.querySelectorAll('input[name="tradingType"]');
    const segment = document.getElementById('segment');

    inputs.forEach(id => {
        document.getElementById(id).addEventListener('input', calculateBrokerage);
    });

    radios.forEach(radio => {
        radio.addEventListener('change', calculateBrokerage);
    });

    segment.addEventListener('change', calculateBrokerage);

    // Initial calculation
    calculateBrokerage();
});

// Utility function to format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        minimumFractionDigits: 2
    }).format(amount);
}

