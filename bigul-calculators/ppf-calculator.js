// PPF Calculator JavaScript

function calculatePPF() {
    // Get input values
    const yearlyInvestment = parseFloat(document.getElementById('yearlyInvestment').value) || 0;
    const currentAge = parseFloat(document.getElementById('currentAge').value) || 0;
    const tenure = parseFloat(document.getElementById('ppfTenure').value) || 15;
    const interestRate = parseFloat(document.getElementById('interestRate').value) || 7.1;
    const investmentPattern = document.querySelector('input[name="investmentPattern"]:checked').value;

    // Validate yearly investment limit
    const maxInvestment = Math.min(yearlyInvestment, 150000);
    if (yearlyInvestment > 150000) {
        document.getElementById('yearlyInvestment').value = 150000;
        document.getElementById('investmentSlider').value = 150000;
    }

    let maturityAmount = 0;
    const totalInvestment = maxInvestment * tenure;

    if (investmentPattern === 'lumpsum') {
        // Lump sum investment at the beginning of each year
        // A = P * [((1 + r)^n - 1) / r] * (1 + r)
        const r = interestRate / 100;
        maturityAmount = maxInvestment * (((Math.pow(1 + r, tenure) - 1) / r) * (1 + r));
    } else {
        // Monthly SIP calculation
        const monthlyInvestment = maxInvestment / 12;
        const monthlyRate = interestRate / 100 / 12;
        const totalMonths = tenure * 12;
        
        // Future Value of Annuity formula for monthly SIP
        maturityAmount = monthlyInvestment * (((Math.pow(1 + monthlyRate, totalMonths) - 1) / monthlyRate) * (1 + monthlyRate));
    }

    const interestEarned = maturityAmount - totalInvestment;
    
    // Tax calculations (30% tax bracket)
    const taxSaved = totalInvestment * 0.30; // Tax saved on investment under 80C
    const effectiveInvestment = totalInvestment - taxSaved;
    
    // Retirement planning
    const maturityAge = currentAge + tenure;
    const monthlyPension = (maturityAmount * 0.04) / 12; // 4% annual withdrawal
    const wealthMultiplier = maturityAmount / effectiveInvestment;

    // Update UI
    updatePPFResults({
        totalInvestment: totalInvestment,
        interestEarned: interestEarned,
        maturityAmount: maturityAmount,
        taxSaved: taxSaved,
        effectiveInvestment: effectiveInvestment,
        maturityAge: maturityAge,
        monthlyPension: monthlyPension,
        wealthMultiplier: wealthMultiplier
    });
}

function updatePPFResults(results) {
    document.getElementById('totalInvestment').textContent = formatIndianCurrency(results.totalInvestment);
    document.getElementById('interestEarned').textContent = formatIndianCurrency(results.interestEarned);
    document.getElementById('maturityAmount').textContent = formatIndianCurrency(results.maturityAmount);
    document.getElementById('taxSaved').textContent = formatIndianCurrency(results.taxSaved);
    document.getElementById('effectiveInvestment').textContent = formatIndianCurrency(results.effectiveInvestment);
    document.getElementById('taxFreeMaturity').textContent = formatIndianCurrency(results.maturityAmount);
    document.getElementById('maturityAge').textContent = `${results.maturityAge} Years`;
    document.getElementById('monthlyPension').textContent = formatIndianCurrency(results.monthlyPension);
    document.getElementById('wealthMultiplier').textContent = `${results.wealthMultiplier.toFixed(2)}x`;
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
    const investment = document.getElementById('yearlyInvestment');
    const investmentSlider = document.getElementById('investmentSlider');
    
    const age = document.getElementById('currentAge');
    const ageSlider = document.getElementById('ageSlider');
    
    const rate = document.getElementById('interestRate');
    const rateSlider = document.getElementById('rateSlider');
    
    const tenure = document.getElementById('ppfTenure');
    const pattern = document.querySelectorAll('input[name="investmentPattern"]');

    // Investment sync
    investment.addEventListener('input', function() {
        const value = Math.min(this.value, 150000);
        this.value = value;
        investmentSlider.value = value;
        calculatePPF();
    });
    
    investmentSlider.addEventListener('input', function() {
        investment.value = this.value;
        calculatePPF();
    });

    // Age sync
    age.addEventListener('input', function() {
        ageSlider.value = this.value;
        calculatePPF();
    });
    
    ageSlider.addEventListener('input', function() {
        age.value = this.value;
        calculatePPF();
    });

    // Rate sync
    rate.addEventListener('input', function() {
        rateSlider.value = this.value;
        calculatePPF();
    });
    
    rateSlider.addEventListener('input', function() {
        rate.value = this.value;
        calculatePPF();
    });

    // Tenure and pattern changes
    tenure.addEventListener('change', calculatePPF);
    
    pattern.forEach(radio => {
        radio.addEventListener('change', calculatePPF);
    });
}

// Initialize calculator
document.addEventListener('DOMContentLoaded', function() {
    syncSliders();
    calculatePPF(); // Initial calculation
});

