// Fixed Deposit Calculator JavaScript

function calculateFD() {
    // Get input values
    const principal = parseFloat(document.getElementById('depositAmount').value) || 0;
    const rate = parseFloat(document.getElementById('interestRate').value) || 0;
    const tenure = parseFloat(document.getElementById('tenure').value) || 0;
    const tenureType = document.getElementById('tenureType').value;
    const frequency = parseFloat(document.getElementById('compoundingFrequency').value) || 4;
    const taxRate = parseFloat(document.getElementById('taxRate').value) || 0;

    // Convert tenure to years
    let timeInYears;
    switch(tenureType) {
        case 'months':
            timeInYears = tenure / 12;
            break;
        case 'days':
            timeInYears = tenure / 365;
            break;
        default: // years
            timeInYears = tenure;
    }

    // Calculate compound interest: A = P(1 + r/n)^(nt)
    const maturityAmount = principal * Math.pow(1 + (rate / 100) / frequency, frequency * timeInYears);
    const interestEarned = maturityAmount - principal;

    // Tax calculations
    const taxableInterest = Math.max(0, interestEarned - 10000); // ₹10,000 exemption under 80TTA
    const taxDeducted = taxableInterest * (taxRate / 100);
    const postTaxInterest = interestEarned - taxDeducted;
    const postTaxMaturity = principal + postTaxInterest;

    // Additional calculations
    const effectiveRate = Math.pow(1 + (rate / 100) / frequency, frequency) - 1;
    const totalReturn = (interestEarned / principal) * 100;
    const monthlyInterest = interestEarned / (timeInYears * 12);

    // Update UI
    updateFDResults({
        principal: principal,
        interestEarned: interestEarned,
        maturityAmount: maturityAmount,
        taxableInterest: taxableInterest,
        taxDeducted: taxDeducted,
        postTaxInterest: postTaxInterest,
        postTaxMaturity: postTaxMaturity,
        effectiveRate: effectiveRate * 100,
        totalReturn: totalReturn,
        monthlyInterest: monthlyInterest
    });
}

function updateFDResults(results) {
    document.getElementById('principalAmount').textContent = formatIndianCurrency(results.principal);
    document.getElementById('interestEarned').textContent = formatIndianCurrency(results.interestEarned);
    document.getElementById('maturityAmount').textContent = formatIndianCurrency(results.maturityAmount);
    document.getElementById('taxableInterest').textContent = formatIndianCurrency(results.taxableInterest);
    document.getElementById('taxDeducted').textContent = formatIndianCurrency(results.taxDeducted);
    document.getElementById('postTaxInterest').textContent = formatIndianCurrency(results.postTaxInterest);
    document.getElementById('postTaxMaturity').textContent = formatIndianCurrency(results.postTaxMaturity);
    document.getElementById('effectiveRate').textContent = `${results.effectiveRate.toFixed(2)}%`;
    document.getElementById('totalReturn').textContent = `${results.totalReturn.toFixed(2)}%`;
    document.getElementById('monthlyInterest').textContent = formatIndianCurrency(results.monthlyInterest);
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

function updateTenureSlider() {
    const tenureType = document.getElementById('tenureType').value;
    const tenureSlider = document.getElementById('tenureSlider');
    const minTenure = document.getElementById('minTenure');
    const maxTenure = document.getElementById('maxTenure');
    const tenure = document.getElementById('tenure');

    switch(tenureType) {
        case 'months':
            tenureSlider.min = 1;
            tenureSlider.max = 120; // 10 years
            tenureSlider.value = Math.min(tenure.value, 120);
            tenure.value = tenureSlider.value;
            minTenure.textContent = '1 Month';
            maxTenure.textContent = '120 Months';
            break;
        case 'days':
            tenureSlider.min = 7;
            tenureSlider.max = 3650; // 10 years
            tenureSlider.value = Math.min(tenure.value, 3650);
            tenure.value = tenureSlider.value;
            minTenure.textContent = '7 Days';
            maxTenure.textContent = '3650 Days';
            break;
        default: // years
            tenureSlider.min = 1;
            tenureSlider.max = 10;
            tenureSlider.value = Math.min(tenure.value, 10);
            tenure.value = tenureSlider.value;
            minTenure.textContent = '1 Year';
            maxTenure.textContent = '10 Years';
    }
}

// Sync sliders with input fields
function syncSliders() {
    const amount = document.getElementById('depositAmount');
    const amountSlider = document.getElementById('amountSlider');
    
    const rate = document.getElementById('interestRate');
    const rateSlider = document.getElementById('rateSlider');
    
    const tenure = document.getElementById('tenure');
    const tenureSlider = document.getElementById('tenureSlider');
    const tenureType = document.getElementById('tenureType');
    
    const tax = document.getElementById('taxRate');
    const taxSlider = document.getElementById('taxSlider');
    
    const frequency = document.getElementById('compoundingFrequency');

    // Amount sync
    amount.addEventListener('input', function() {
        amountSlider.value = this.value;
        calculateFD();
    });
    
    amountSlider.addEventListener('input', function() {
        amount.value = this.value;
        calculateFD();
    });

    // Rate sync
    rate.addEventListener('input', function() {
        rateSlider.value = this.value;
        calculateFD();
    });
    
    rateSlider.addEventListener('input', function() {
        rate.value = this.value;
        calculateFD();
    });

    // Tenure sync
    tenure.addEventListener('input', function() {
        tenureSlider.value = this.value;
        calculateFD();
    });
    
    tenureSlider.addEventListener('input', function() {
        tenure.value = this.value;
        calculateFD();
    });

    // Tenure type change
    tenureType.addEventListener('change', function() {
        updateTenureSlider();
        calculateFD();
    });

    // Tax sync
    tax.addEventListener('input', function() {
        taxSlider.value = this.value;
        calculateFD();
    });
    
    taxSlider.addEventListener('input', function() {
        tax.value = this.value;
        calculateFD();
    });

    // Frequency change
    frequency.addEventListener('change', calculateFD);
}

// Initialize calculator
document.addEventListener('DOMContentLoaded', function() {
    updateTenureSlider();
    syncSliders();
    calculateFD(); // Initial calculation
});

