<header class="bg-white shadow">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="flex-shrink-0 flex items-center">
                    <a href="dashboard.php" class="flex items-center">
                        <img src="../sosmlogo.png" alt="SOSM Logo" class="h-8 w-auto mr-2">
                        <span class="text-xl font-bold text-primary">Admin</span>
                    </a>
                </div>
            </div>
            <div class="flex items-center">
                <div class="ml-3 relative">
                    <div class="flex items-center">
                        <span class="text-gray-700 mr-2"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                        <div class="relative">
                            <button type="button" onclick="toggleDropdown()" class="flex text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                                <span class="sr-only">Open user menu</span>
                                <div class="h-8 w-8 rounded-full bg-primary text-white flex items-center justify-center">
                                    <i class="ri-user-line"></i>
                                </div>
                            </button>
                        </div>
                    </div>
                    <!-- Dropdown menu -->
                    <div id="userDropdown" class="hidden origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-10">
                        <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Your Profile</a>
                        <a href="settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Settings</a>
                        <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Sign out</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
    function toggleDropdown() {
        const dropdown = document.getElementById('userDropdown');
        dropdown.classList.toggle('hidden');
    }
    
    // Close the dropdown when clicking outside
    window.addEventListener('click', function(event) {
        const dropdown = document.getElementById('userDropdown');
        if (!event.target.closest('button') && !dropdown.classList.contains('hidden')) {
            dropdown.classList.add('hidden');
        }
    });
</script>