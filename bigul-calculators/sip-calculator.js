// SIP Calculator JavaScript

function calculateSIP() {
    // Get input values
    const monthlyInvestment = parseFloat(document.getElementById('monthlyInvestment').value) || 0;
    const expectedReturn = parseFloat(document.getElementById('expectedReturn').value) || 0;
    const timePeriod = parseFloat(document.getElementById('timePeriod').value) || 0;
    const stepUpPercentage = parseFloat(document.getElementById('stepUpPercentage').value) || 0;

    // Calculate monthly return rate
    const monthlyReturnRate = expectedReturn / 100 / 12;
    const totalMonths = timePeriod * 12;

    let totalInvestment = 0;
    let maturityAmount = 0;
    let currentMonthlyInvestment = monthlyInvestment;

    // Calculate SIP with step-up
    for (let year = 1; year <= timePeriod; year++) {
        for (let month = 1; month <= 12; month++) {
            const monthsRemaining = totalMonths - ((year - 1) * 12 + month - 1);
            
            // Calculate future value of this month's investment
            const futureValue = currentMonthlyInvestment * Math.pow(1 + monthlyReturnRate, monthsRemaining);
            
            maturityAmount += futureValue;
            totalInvestment += currentMonthlyInvestment;
        }
        
        // Apply step-up at the end of each year (except the last year)
        if (year < timePeriod && stepUpPercentage > 0) {
            currentMonthlyInvestment = currentMonthlyInvestment * (1 + stepUpPercentage / 100);
        }
    }

    const wealthGained = maturityAmount - totalInvestment;
    const effectiveReturn = ((maturityAmount / totalInvestment) ** (1 / timePeriod) - 1) * 100;

    // Update UI
    updateSIPResults({
        totalInvestment: totalInvestment,
        wealthGained: wealthGained,
        maturityAmount: maturityAmount,
        finalMonthlyInvestment: currentMonthlyInvestment,
        totalMonths: totalMonths,
        effectiveReturn: effectiveReturn
    });
}

function updateSIPResults(results) {
    document.getElementById('totalInvestment').textContent = formatIndianCurrency(results.totalInvestment);
    document.getElementById('wealthGained').textContent = formatIndianCurrency(results.wealthGained);
    document.getElementById('maturityAmount').textContent = formatIndianCurrency(results.maturityAmount);
    document.getElementById('finalMonthlyInvestment').textContent = formatIndianCurrency(results.finalMonthlyInvestment);
    document.getElementById('totalMonths').textContent = results.totalMonths;
    document.getElementById('effectiveReturn').textContent = `${results.effectiveReturn.toFixed(2)}%`;
    
    // Update chart summary
    const investmentRatio = (results.totalInvestment / results.maturityAmount * 100).toFixed(1);
    const returnsRatio = (100 - investmentRatio).toFixed(1);
    document.getElementById('chartSummary').textContent = `Investment: ${investmentRatio}% | Returns: ${returnsRatio}%`;
}

function formatIndianCurrency(amount) {
    if (amount >= 10000000) { // 1 crore
        return `₹ ${(amount / 10000000).toFixed(2)} Cr`;
    } else if (amount >= 100000) { // 1 lakh
        return `₹ ${(amount / 100000).toFixed(2)} L`;
    } else {
        return `₹ ${amount.toLocaleString('en-IN', { maximumFractionDigits: 0 })}`;
    }
}

// Sync sliders with input fields
function syncSliders() {
    const monthlyInvestment = document.getElementById('monthlyInvestment');
    const investmentSlider = document.getElementById('investmentSlider');
    
    const expectedReturn = document.getElementById('expectedReturn');
    const returnSlider = document.getElementById('returnSlider');
    
    const timePeriod = document.getElementById('timePeriod');
    const periodSlider = document.getElementById('periodSlider');
    
    const stepUpPercentage = document.getElementById('stepUpPercentage');
    const stepUpSlider = document.getElementById('stepUpSlider');

    // Monthly Investment sync
    monthlyInvestment.addEventListener('input', function() {
        investmentSlider.value = this.value;
        calculateSIP();
    });
    
    investmentSlider.addEventListener('input', function() {
        monthlyInvestment.value = this.value;
        calculateSIP();
    });

    // Expected Return sync
    expectedReturn.addEventListener('input', function() {
        returnSlider.value = this.value;
        calculateSIP();
    });
    
    returnSlider.addEventListener('input', function() {
        expectedReturn.value = this.value;
        calculateSIP();
    });

    // Time Period sync
    timePeriod.addEventListener('input', function() {
        periodSlider.value = this.value;
        calculateSIP();
    });
    
    periodSlider.addEventListener('input', function() {
        timePeriod.value = this.value;
        calculateSIP();
    });

    // Step-up sync
    stepUpPercentage.addEventListener('input', function() {
        stepUpSlider.value = this.value;
        calculateSIP();
    });
    
    stepUpSlider.addEventListener('input', function() {
        stepUpPercentage.value = this.value;
        calculateSIP();
    });
}

// Initialize calculator
document.addEventListener('DOMContentLoaded', function() {
    syncSliders();
    calculateSIP(); // Initial calculation
});

