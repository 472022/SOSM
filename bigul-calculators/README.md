# Bigul Style Financial Calculators

A comprehensive collection of financial calculators designed with Bigul's signature purple gradient style and user-friendly interface.

## 📋 Available Calculators

### 1. Brokerage Calculator (`brokerage-calculator.html`)
- Calculate brokerage charges for equity, commodities, and currency trading
- Features: Real-time calculation, detailed breakdown of all charges, breakeven analysis
- Includes: STT/CTT, transaction charges, GST, stamp duty, SEBI fees

### 2. SIP Calculator (`sip-calculator.html`)
- Calculate Systematic Investment Plan returns with compounding
- Features: Monthly investment planning, step-up options, wealth projection
- Includes: Total investment, wealth gained, maturity amount analysis

### 3. Compound Interest Calculator (`compound-interest-calculator.html`)
- Calculate compound interest with different frequencies
- Features: Multiple compounding options, additional contributions, year-wise breakdown
- Includes: Principal, interest earned, effective rates, money multiplier

### 4. Fixed Deposit Calculator (`fd-calculator.html`)
- Calculate FD returns and maturity amounts
- Features: Flexible tenure (days/months/years), tax calculations, effective rates
- Includes: Pre-tax and post-tax returns, monthly interest breakdown

### 5. PPF Calculator (`ppf-calculator.html`)
- Calculate Public Provident Fund returns and tax benefits
- Features: 15-30 year tenure options, tax savings, retirement planning
- Includes: Triple tax benefits, wealth multiplier, pension calculations

## 🎨 Design Features

- **Consistent Styling**: All calculators use the same purple gradient theme matching Bigul's brand
- **Responsive Design**: Works perfectly on desktop, tablet, and mobile devices
- **Interactive Elements**: Real-time sliders, instant calculations, smooth animations
- **User-Friendly**: Clean interface with clear labels and helpful information

## 🚀 How to Use

1. **Open the main page**: Start with `index.html` to see all available calculators
2. **Choose a calculator**: Click on any calculator card to open the specific tool
3. **Input your values**: Use the input fields and sliders to enter your parameters
4. **Get instant results**: Calculations update in real-time as you adjust values
5. **Analyze the breakdown**: Review detailed breakdowns and additional insights

## 📁 File Structure

```
bigul-calculators/
├── index.html                          # Main landing page
├── common-styles.css                   # Shared CSS styles
├── brokerage-calculator.html           # Brokerage calculator
├── brokerage-calculator.js             # Brokerage calculator logic
├── sip-calculator.html                 # SIP calculator
├── sip-calculator.js                   # SIP calculator logic
├── compound-interest-calculator.html   # Compound interest calculator
├── compound-interest-calculator.js     # Compound interest logic
├── fd-calculator.html                  # Fixed deposit calculator
├── fd-calculator.js                    # FD calculator logic
├── ppf-calculator.html                 # PPF calculator
├── ppf-calculator.js                   # PPF calculator logic
└── README.md                           # This file
```

## 🔧 Technical Details

### Technologies Used
- **HTML5**: Semantic markup for accessibility
- **CSS3**: Modern styling with gradients, flexbox, and grid
- **Vanilla JavaScript**: No external dependencies for fast loading
- **Responsive Design**: Mobile-first approach with media queries

### Key Features
- Real-time calculations using JavaScript
- Slider synchronization with input fields
- Indian currency formatting (Lakhs/Crores)
- Comprehensive error handling
- Accessible form controls

### Browser Compatibility
- Chrome 60+
- Firefox 55+
- Safari 12+
- Edge 79+

## 💡 Calculation Formulas

### Brokerage Calculator
- Brokerage: Min(Trade Value × 2.5%, ₹18) per order
- STT: 0.025% (intraday) / 0.1% (delivery) on sell value
- Transaction charges: 0.00345% on turnover
- GST: 18% on (brokerage + transaction charges)

### SIP Calculator
- Future Value = PMT × [((1 + r)^n - 1) / r] × (1 + r)
- Where PMT = monthly payment, r = monthly rate, n = number of months

### Compound Interest
- A = P(1 + r/n)^(nt)
- Where P = principal, r = annual rate, n = compounding frequency, t = time

### Fixed Deposit
- Maturity = Principal × (1 + rate/frequency)^(frequency × time)
- Tax deduction on interest above ₹10,000

### PPF Calculator
- Annual compounding at current PPF rate (7.1% as of 2024)
- Tax benefits under Section 80C (up to ₹1.5 lakh)
- Lock-in period: 15 years minimum

## 🎯 Usage Tips

1. **Start with realistic values**: Use current market rates and your actual investment capacity
2. **Compare scenarios**: Try different combinations to find optimal investment strategies
3. **Consider inflation**: Factor in inflation when planning long-term investments
4. **Regular reviews**: Revisit calculations periodically as your financial situation changes
5. **Professional advice**: Use these as planning tools, but consult financial advisors for major decisions

## 📱 Mobile Optimization

All calculators are fully responsive and optimized for mobile devices:
- Touch-friendly sliders and buttons
- Optimized layout for small screens
- Fast loading times
- Accessible on all devices

## 🔮 Future Enhancements

Planned additions include:
- GST Calculator
- Mutual Fund Calculator
- ELSS Calculator
- EMI Calculator
- Retirement Planning Calculator
- Goal-based SIP Calculator

## 📞 Support

For any issues or suggestions regarding these calculators, please refer to the original Bigul website or contact their support team.

---

**Note**: These calculators are designed for educational and planning purposes. Actual returns may vary based on market conditions and other factors. Always consult with financial advisors for investment decisions.

