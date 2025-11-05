// Compound Interest Calculator JavaScript

function calculateCompoundInterest() {
    // Get input values
    const principal = parseFloat(document.getElementById('principalAmount').value) || 0;
    const rate = parseFloat(document.getElementById('interestRate').value) || 0;
    const time = parseFloat(document.getElementById('timePeriod').value) || 0;
    const frequency = parseFloat(document.getElementById('compoundFrequency').value) || 12;
    const monthlyContribution = parseFloat(document.getElementById('additionalContribution').value) || 0;

    // Calculate compound interest with regular contributions
    let currentAmount = principal;
    let totalContributions = monthlyContribution * 12 * time;
    let totalInvestment = principal + totalContributions;
    let yearlyData = [];

    // Calculate year by year for detailed breakdown
    for (let year = 1; year <= time; year++) {
        // Add monthly contributions throughout the year
        for (let month = 1; month <= 12; month++) {
            currentAmount += monthlyContribution;
            // Apply monthly compounding
            currentAmount = currentAmount * Math.pow(1 + (rate / 100) / frequency, frequency / 12);
        }
        
        yearlyData.push({
            year: year,
            amount: currentAmount,
            investment: principal + (monthlyContribution * 12 * year),
            interest: currentAmount - (principal + (monthlyContribution * 12 * year))
        });
    }

    const finalAmount = currentAmount;
    const interestEarned = finalAmount - totalInvestment;
    
    // Calculate effective annual rate
    const effectiveRate = Math.pow(1 + (rate / 100) / frequency, frequency) - 1;
    
    // Calculate total return percentage
    const totalReturn = ((finalAmount - totalInvestment) / totalInvestment) * 100;
    
    // Calculate money multiplier
    const multiplier = finalAmount / totalInvestment;

    // Update UI
    updateCompoundResults({
        principal: principal,
        totalContributions: totalContributions,
        totalInvestment: totalInvestment,
        interestEarned: interestEarned,
        finalAmount: finalAmount,
        effectiveRate: effectiveRate * 100,
        totalReturn: totalReturn,
        multiplier: multiplier,
        yearlyData: yearlyData
    });
}

function updateCompoundResults(results) {
    document.getElementById('displayPrincipal').textContent = formatIndianCurrency(results.principal);
    document.getElementById('totalContributions').textContent = formatIndianCurrency(results.totalContributions);
    document.getElementById('totalInvestment').textContent = formatIndianCurrency(results.totalInvestment);
    document.getElementById('interestEarned').textContent = formatIndianCurrency(results.interestEarned);
    document.getElementById('finalAmount').textContent = formatIndianCurrency(results.finalAmount);
    document.getElementById('effectiveRate').textContent = `${results.effectiveRate.toFixed(2)}%`;
    document.getElementById('totalReturn').textContent = `${results.totalReturn.toFixed(2)}%`;
    document.getElementById('multiplier').textContent = `${results.multiplier.toFixed(2)}x`;
    
    // Update yearly breakdown
    updateYearlyBreakdown(results.yearlyData);
}

function updateYearlyBreakdown(yearlyData) {
    const container = document.getElementById('yearlyBreakdown');
    container.innerHTML = '';
    
    yearlyData.forEach(data => {
        const yearDiv = document.createElement('div');
        yearDiv.className = 'result-item';
        yearDiv.innerHTML = `
            <span class="result-label">Year ${data.year}</span>
            <span class="result-value">${formatIndianCurrency(data.amount)}</span>
        `;
        container.appendChild(yearDiv);
    });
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
    const principal = document.getElementById('principalAmount');
    const principalSlider = document.getElementById('principalSlider');
    
    const rate = document.getElementById('interestRate');
    const rateSlider = document.getElementById('rateSlider');
    
    const time = document.getElementById('timePeriod');
    const timeSlider = document.getElementById('timeSlider');
    
    const contribution = document.getElementById('additionalContribution');
    const contributionSlider = document.getElementById('contributionSlider');
    
    const frequency = document.getElementById('compoundFrequency');

    // Principal sync
    principal.addEventListener('input', function() {
        principalSlider.value = this.value;
        calculateCompoundInterest();
    });
    
    principalSlider.addEventListener('input', function() {
        principal.value = this.value;
        calculateCompoundInterest();
    });

    // Rate sync
    rate.addEventListener('input', function() {
        rateSlider.value = this.value;
        calculateCompoundInterest();
    });
    
    rateSlider.addEventListener('input', function() {
        rate.value = this.value;
        calculateCompoundInterest();
    });

    // Time sync
    time.addEventListener('input', function() {
        timeSlider.value = this.value;
        calculateCompoundInterest();
    });
    
    timeSlider.addEventListener('input', function() {
        time.value = this.value;
        calculateCompoundInterest();
    });

    // Contribution sync
    contribution.addEventListener('input', function() {
        contributionSlider.value = this.value;
        calculateCompoundInterest();
    });
    
    contributionSlider.addEventListener('input', function() {
        contribution.value = this.value;
        calculateCompoundInterest();
    });

    // Frequency change
    frequency.addEventListener('change', calculateCompoundInterest);
}

// Initialize calculator
document.addEventListener('DOMContentLoaded', function() {
    syncSliders();
    calculateCompoundInterest(); // Initial calculation
});

