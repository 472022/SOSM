<?php
session_start();

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $userName = $_SESSION['username'] ?? 'User';
    $isLoggedIn = true;
} else {
    $isLoggedIn = false;
    $userName = 'Guest';
}

// Database connection
require_once 'db_config.php';

// Fetch bonds from database
$stmt = $conn->prepare("SELECT * FROM bonds ORDER BY yield DESC");
$stmt->execute();
$bonds = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Bonds - Investment Opportunities</title>
  
  <script src="https://cdn.tailwindcss.com/3.4.16"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { primary: "#3B82F6", secondary: "#10B981" },
          borderRadius: {
            none: "0px",
            sm: "4px",
            DEFAULT: "8px",
            md: "12px",
            lg: "16px",
            xl: "20px",
            "2xl": "24px",
            "3xl": "32px",
          },
        },
      },
    };
  </script>
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <style>
    .bond-card:hover {
      box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.1), 0 4px 6px -2px rgba(59, 130, 246, 0.05);
    }
    .custom-scrollbar::-webkit-scrollbar {
      width: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: #f1f5f9;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 2px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
  </style>
</head>
<body class="bg-gray-50 font-sans">
  <!-- Main Navigation Header -->
  <!-- Main Navigation Header -->
<header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
  <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16">
      <!-- Logo and Navigation Links -->
      <div class="flex">
        <div class="flex-shrink-0 flex items-center">
          <a href="index.php" class="flex items-center">
            <img src="sosmlogo.png" alt="Logo" class="h-8 w-auto mr-2">
            
          </a>
        </div>
        <nav class="ml-6 flex space-x-8">
          <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Market
          </a>
          <a href="calls.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'calls.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Calls
          </a>
          <a href="screeners.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'screeners.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Screeners
          </a>
          <a href="explore.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'explore.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Explore
          </a>
          <a href="portfolio.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'portfolio.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Portfolio
          </a>
          <a href="calculators.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'calculators.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Calculators
          </a>
          <a href="cry.html" class="<?php echo basename($_SERVER['PHP_SELF']) == 'cry.html' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Crypto
          </a>
          <a href="bonds.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'bonds.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Bonds
          </a>
          <a href="consultation.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'consultation.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Consultation
          </a>
        </nav>
      </div>
      
      <!-- User Profile Section -->
      <div class="flex items-center">
        <?php if ($isLoggedIn): ?>
          <div class="ml-3 relative group">
            <div>
              <button type="button" class="max-w-xs bg-white flex items-center text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary" id="user-menu-button">
                <span class="sr-only">Open user menu</span>
                <div class="h-8 w-8 rounded-full bg-primary text-white flex items-center justify-center">
                  <?php echo substr($userName, 0, 1); ?>
                </div>
                <span class="ml-2 text-gray-700"><?php echo htmlspecialchars($userName); ?></span>
                <i class="ri-arrow-down-s-line ml-1 text-gray-400"></i>
              </button>
            </div>
            <div class="hidden group-hover:block absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none" role="menu">
              <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Your Profile</a>
              <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Settings</a>
              <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Sign out</a>
            </div>
          </div>
        <?php else: ?>
          <a href="login.php" class="text-gray-500 hover:text-gray-700 px-3 py-2 rounded-md text-sm font-medium">Login</a>
          <a href="register.php" class="ml-2 bg-primary text-white px-3 py-2 rounded-md text-sm font-medium hover:bg-blue-700">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>

  <!-- Main Content -->
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">Bond Inventory</h1>
      <p class="mt-2 text-gray-600">Explore our selection of high-quality bonds with competitive yields</p>
    </div>

    <!-- Filters Section -->
    <div class="bg-white p-4 rounded-lg shadow-sm mb-6">
      <div class="flex flex-wrap items-center gap-4">
        <div>
          <label for="bond-type" class="block text-sm font-medium text-gray-700 mb-1">Bond Type</label>
          <select id="bond-type" class="rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 text-sm">
            <option value="">All Types</option>
            <option value="Government">Government</option>
            <option value="Corporate">Corporate</option>
            <option value="Municipal">Municipal</option>
          </select>
        </div>
        <div>
          <label for="min-yield" class="block text-sm font-medium text-gray-700 mb-1">Min Yield</label>
          <select id="min-yield" class="rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 text-sm">
            <option value="0">Any</option>
            <option value="3">3%+</option>
            <option value="4">4%+</option>
            <option value="5">5%+</option>
            <option value="6">6%+</option>
            <option value="7">7%+</option>
          </select>
        </div>
        <div>
          <label for="rating" class="block text-sm font-medium text-gray-700 mb-1">Rating</label>
          <select id="rating" class="rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 text-sm">
            <option value="">All Ratings</option>
            <option value="AAA">AAA</option>
            <option value="AA">AA</option>
            <option value="A">A</option>
            <option value="BBB">BBB</option>
            <option value="BB">BB</option>
          </select>
        </div>
        <div>
          <label for="maturity" class="block text-sm font-medium text-gray-700 mb-1">Maturity</label>
          <select id="maturity" class="rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 text-sm">
            <option value="">Any</option>
            <option value="short">Short Term (< 3 years)</option>
            <option value="medium">Medium Term (3-7 years)</option>
            <option value="long">Long Term (> 7 years)</option>
          </select>
        </div>
        <div class="ml-auto">
          <button id="reset-filters" class="mt-6 px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
            Reset Filters
          </button>
        </div>
      </div>
    </div>

    <!-- Bonds Table -->
    <div class="bg-white overflow-hidden shadow-sm rounded-lg">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bond Name</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issuer</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rating</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Face Value</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Coupon Rate</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Yield</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Maturity Date</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Available</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200" id="bonds-table-body">
            <?php foreach ($bonds as $bond): ?>
              <tr class="hover:bg-gray-50 bond-row" 
                  data-type="<?php echo htmlspecialchars($bond['bond_type']); ?>" 
                  data-yield="<?php echo htmlspecialchars($bond['yield']); ?>" 
                  data-rating="<?php echo htmlspecialchars($bond['rating']); ?>" 
                  data-maturity="<?php echo date('Y-m-d', strtotime($bond['maturity_date'])); ?>">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($bond['bond_name']); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900"><?php echo htmlspecialchars($bond['issuer']); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $bond['bond_type'] === 'Government' ? 'bg-blue-100 text-blue-800' : ($bond['bond_type'] === 'Corporate' ? 'bg-purple-100 text-purple-800' : 'bg-green-100 text-green-800'); ?>">
                    <?php echo htmlspecialchars($bond['bond_type']); ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo strpos($bond['rating'], 'A') === 0 ? 'bg-green-100 text-green-800' : (strpos($bond['rating'], 'B') === 0 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                    <?php echo htmlspecialchars($bond['rating']); ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">$<?php echo number_format($bond['face_value'], 2); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900"><?php echo htmlspecialchars($bond['coupon_rate']); ?>%</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-green-600"><?php echo htmlspecialchars($bond['yield']); ?>%</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900"><?php echo date('M d, Y', strtotime($bond['maturity_date'])); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900"><?php echo htmlspecialchars($bond['available_units']); ?> units</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <button class="buy-bond-btn bg-primary text-white px-3 py-1 rounded hover:bg-blue-700 transition-colors" 
                          data-bond-id="<?php echo $bond['id']; ?>" 
                          data-bond-name="<?php echo htmlspecialchars($bond['bond_name']); ?>" 
                          data-min-investment="<?php echo $bond['min_investment']; ?>">
                    Buy
                  </button>
                  <button class="details-btn text-primary hover:text-blue-700 ml-2" 
                          data-bond-id="<?php echo $bond['id']; ?>" 
                          data-bond-name="<?php echo htmlspecialchars($bond['bond_name']); ?>" 
                          data-description="<?php echo htmlspecialchars($bond['description']); ?>">
                    Details
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($bonds)): ?>
              <tr>
                <td colspan="10" class="px-6 py-4 text-center text-sm text-gray-500">No bonds available at this time.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Buy Bond Modal -->
  <div id="buy-bond-modal" class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6">
      <div class="flex justify-between items-center mb-4">
        <h3 class="text-lg font-medium text-gray-900" id="modal-bond-name">Buy Bond</h3>
        <button id="close-buy-modal" class="text-gray-400 hover:text-gray-500">
          <i class="ri-close-line text-xl"></i>
        </button>
      </div>
      <div class="mb-4">
        <p class="text-sm text-gray-600 mb-4">Please specify the number of units you wish to purchase.</p>
        <input type="hidden" id="bond-id-input">
        <div class="mb-4">
          <label for="units" class="block text-sm font-medium text-gray-700 mb-1">Number of Units</label>
          <input type="number" id="units" min="1" value="1" class="w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50">
        </div>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Investment</label>
          <p id="min-investment-display" class="text-sm text-gray-900">$1,000.00</p>
        </div>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">Total Investment</label>
          <p id="total-investment" class="text-lg font-semibold text-gray-900">$1,000.00</p>
        </div>
      </div>
      <div class="flex justify-end space-x-3">
        <button id="cancel-buy" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
          Cancel
        </button>
        <button id="confirm-buy" class="px-4 py-2 bg-primary border border-transparent rounded-md text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
          Confirm Purchase
        </button>
      </div>
    </div>
  </div>

  <!-- Bond Details Modal -->
  <div id="bond-details-modal" class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-lg w-full p-6">
      <div class="flex justify-between items-center mb-4">
        <h3 class="text-lg font-medium text-gray-900" id="details-modal-bond-name">Bond Details</h3>
        <button id="close-details-modal" class="text-gray-400 hover:text-gray-500">
          <i class="ri-close-line text-xl"></i>
        </button>
      </div>
      <div class="mb-4">
        <p id="bond-description" class="text-sm text-gray-600 mb-4">Bond description will appear here.</p>
      </div>
      <div class="flex justify-end">
        <button id="close-details" class="px-4 py-2 bg-gray-200 border border-transparent rounded-md text-sm font-medium text-gray-700 hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
          Close
        </button>
      </div>
    </div>
  </div>

  <!-- Success Modal -->
  <div id="success-modal" class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6">
      <div class="flex justify-center mb-4">
        <div class="h-12 w-12 rounded-full bg-green-100 flex items-center justify-center">
          <i class="ri-check-line text-2xl text-green-600"></i>
        </div>
      </div>
      <div class="text-center mb-6">
        <h3 class="text-lg font-medium text-gray-900 mb-2">Purchase Successful!</h3>
        <p class="text-sm text-gray-600">Your bond purchase has been processed successfully. You can view your investments in your profile.</p>
      </div>
      <div class="flex justify-center">
        <button id="close-success" class="px-4 py-2 bg-primary border border-transparent rounded-md text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
          Continue
        </button>
      </div>
    </div>
  </div>

  <script>
    // Filter functionality
    document.addEventListener('DOMContentLoaded', function() {
      const bondTypeFilter = document.getElementById('bond-type');
      const minYieldFilter = document.getElementById('min-yield');
      const ratingFilter = document.getElementById('rating');
      const maturityFilter = document.getElementById('maturity');
      const resetButton = document.getElementById('reset-filters');
      const bondRows = document.querySelectorAll('.bond-row');

      // Apply filters function
      function applyFilters() {
        const bondType = bondTypeFilter.value;
        const minYield = parseFloat(minYieldFilter.value);
        const rating = ratingFilter.value;
        const maturity = maturityFilter.value;
        
        const today = new Date();
        const threeYearsLater = new Date(today);
        threeYearsLater.setFullYear(today.getFullYear() + 3);
        const sevenYearsLater = new Date(today);
        sevenYearsLater.setFullYear(today.getFullYear() + 7);

        bondRows.forEach(row => {
          const rowType = row.dataset.type;
          const rowYield = parseFloat(row.dataset.yield);
          const rowRating = row.dataset.rating;
          const rowMaturity = new Date(row.dataset.maturity);
          
          let typeMatch = !bondType || rowType === bondType;
          let yieldMatch = rowYield >= minYield;
          let ratingMatch = !rating || rowRating.includes(rating);
          
          let maturityMatch = true;
          if (maturity === 'short') {
            maturityMatch = rowMaturity <= threeYearsLater;
          } else if (maturity === 'medium') {
            maturityMatch = rowMaturity > threeYearsLater && rowMaturity <= sevenYearsLater;
          } else if (maturity === 'long') {
            maturityMatch = rowMaturity > sevenYearsLater;
          }
          
          if (typeMatch && yieldMatch && ratingMatch && maturityMatch) {
            row.classList.remove('hidden');
          } else {
            row.classList.add('hidden');
          }
        });
      }

      // Add event listeners to filters
      bondTypeFilter.addEventListener('change', applyFilters);
      minYieldFilter.addEventListener('change', applyFilters);
      ratingFilter.addEventListener('change', applyFilters);
      maturityFilter.addEventListener('change', applyFilters);
      
      // Reset filters
      resetButton.addEventListener('click', function() {
        bondTypeFilter.value = '';
        minYieldFilter.value = '0';
        ratingFilter.value = '';
        maturityFilter.value = '';
        applyFilters();
      });

      // Buy Bond Modal
      const buyBondModal = document.getElementById('buy-bond-modal');
      const buyButtons = document.querySelectorAll('.buy-bond-btn');
      const closeBuyModal = document.getElementById('close-buy-modal');
      const cancelBuy = document.getElementById('cancel-buy');
      const confirmBuy = document.getElementById('confirm-buy');
      const bondIdInput = document.getElementById('bond-id-input');
      const modalBondName = document.getElementById('modal-bond-name');
      const unitsInput = document.getElementById('units');
      const minInvestmentDisplay = document.getElementById('min-investment-display');
      const totalInvestment = document.getElementById('total-investment');
      
      // Success Modal
      const successModal = document.getElementById('success-modal');
      const closeSuccess = document.getElementById('close-success');
      
      // Bond Details Modal
      const bondDetailsModal = document.getElementById('bond-details-modal');
      const detailsButtons = document.querySelectorAll('.details-btn');
      const closeDetailsModal = document.getElementById('close-details-modal');
      const closeDetails = document.getElementById('close-details');
      const detailsModalBondName = document.getElementById('details-modal-bond-name');
      const bondDescription = document.getElementById('bond-description');

      // Open Buy Modal
      buyButtons.forEach(button => {
        button.addEventListener('click', function() {
          const bondId = this.dataset.bondId;
          const bondName = this.dataset.bondName;
          const minInvestment = parseFloat(this.dataset.minInvestment);
          
          bondIdInput.value = bondId;
          modalBondName.textContent = `Buy ${bondName}`;
          minInvestmentDisplay.textContent = `$${minInvestment.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
          unitsInput.value = 1;
          totalInvestment.textContent = `$${minInvestment.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
          
          buyBondModal.classList.remove('hidden');
        });
      });

      // Update total investment when units change
      unitsInput.addEventListener('input', function() {
        const units = parseInt(this.value) || 0;
        const minInvestment = parseFloat(minInvestmentDisplay.textContent.replace('$', '').replace(',', ''));
        const total = units * minInvestment;
        totalInvestment.textContent = `$${total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
      });

      // Close Buy Modal
      closeBuyModal.addEventListener('click', function() {
        buyBondModal.classList.add('hidden');
      });

      cancelBuy.addEventListener('click', function() {
        buyBondModal.classList.add('hidden');
      });

      // Confirm Purchase
      confirmBuy.addEventListener('click', function() {
        buyBondModal.classList.add('hidden');
        successModal.classList.remove('hidden');
      });

      // Close Success Modal
      closeSuccess.addEventListener('click', function() {
        successModal.classList.add('hidden');
      });

      // Open Details Modal
      detailsButtons.forEach(button => {
        button.addEventListener('click', function() {
          const bondName = this.dataset.bondName;
          const description = this.dataset.description;
          
          detailsModalBondName.textContent = bondName;
          bondDescription.textContent = description;
          
          bondDetailsModal.classList.remove('hidden');
        });
      });

      // Close Details Modal
      closeDetailsModal.addEventListener('click', function() {
        bondDetailsModal.classList.add('hidden');
      });

      closeDetails.addEventListener('click', function() {
        bondDetailsModal.classList.add('hidden');
      });
    });
  </script>
</body>
</html>