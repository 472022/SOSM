<aside class="w-64 bg-white shadow-md">
    <div class="h-full px-3 py-4 overflow-y-auto">
        <ul class="space-y-2 font-medium">
            <li>
                <a href="dashboard.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-dashboard-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Dashboard</span>
                </a>
            </li>
            <li>
                <a href="users.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-user-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Users</span>
                </a>
            </li>
            <li>
                <a href="subscriptions.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'subscriptions.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-vip-crown-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Subscriptions</span>
                </a>
            </li>
            <li>
                <a href="subscription_plans.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'subscription_plans.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-price-tag-3-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Subscription Plans</span>
                </a>
            </li>
            <li>
                <a href="stock_calls.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'stock_calls.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-stock-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Stock Calls</span>
                </a>
            </li>
            <li>
                <a href="educational_videos.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'educational_videos.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-video-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Educational Videos</span>
                </a>
            </li>
            <li>
                <a href="bonds.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'bonds.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-bank-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Bonds</span>
                </a>
            </li>
            <li>
                <a href="consultations.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'consultations.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-customer-service-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Consultations</span>
                </a>
            </li>
            <li>
                <a href="reports.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-bar-chart-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Reports</span>
                </a>
            </li>
            <li>
                <a href="settings.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-gray-100 group <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'bg-gray-100' : ''; ?>">
                    <i class="ri-settings-line w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
                    <span class="ml-3">Settings</span>
                </a>
            </li>
            <li class="mt-8">
                <a href="logout.php" class="flex items-center p-3 text-red-600 rounded-lg hover:bg-red-50 group">
                    <i class="ri-logout-box-line w-5 h-5 text-red-600 transition duration-75 group-hover:text-red-700"></i>
                    <span class="ml-3">Logout</span>
                </a>
            </li>
        </ul>
    </div>
</aside>