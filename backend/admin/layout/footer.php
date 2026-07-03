<?php
/**
 * File: footer.php
 * Location: backend/admin/layout/footer.php
 * Purpose: Close administration panel HTML layout and manage global interactive behaviors (dropdowns, collapsible sidebar).
 */

// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access is forbidden.");
}
?>
            </main> <!-- Close Main Page Content Wrapper -->
        </div> <!-- Close Main Content Area (flex-1) -->
    </div> <!-- Close Global Flex Layout (flex h-full) -->

    <!-- Global Admin UI Scripts -->
    <script>
        // 1. Collapsible Sidebar Logic
        const sidebarToggle = document.getElementById('sidebarToggle');
        const adminSidebar = document.getElementById('adminSidebar');
        const sidebarTexts = document.querySelectorAll('.sidebar-text');

        // Check if sidebar has collapsed state cached
        if (localStorage.getItem('sidebar-collapsed') === 'true') {
            adminSidebar.classList.replace('w-64', 'w-16');
            sidebarTexts.forEach(el => el.classList.add('hidden'));
        }

        sidebarToggle.addEventListener('click', () => {
            if (adminSidebar.classList.contains('w-64')) {
                adminSidebar.classList.replace('w-64', 'w-16');
                sidebarTexts.forEach(el => el.classList.add('hidden'));
                localStorage.setItem('sidebar-collapsed', 'true');
            } else {
                adminSidebar.classList.replace('w-16', 'w-64');
                sidebarTexts.forEach(el => el.classList.remove('hidden'));
                localStorage.setItem('sidebar-collapsed', 'false');
            }
            // Trigger layout recalculation if needed for charts
            if (typeof myVisitorChart !== 'undefined') {
                setTimeout(() => myVisitorChart.resize(), 300);
            }
        });

        // 2. Admin Dark/Light Theme Switching
        const adminThemeToggle = document.getElementById('adminThemeToggle');
        const sunIcon = document.getElementById('sunIcon');
        const moonIcon = document.getElementById('moonIcon');

        function updateThemeControls() {
            if (document.documentElement.classList.contains('dark')) {
                sunIcon.classList.remove('hidden');
                moonIcon.classList.add('hidden');
            } else {
                moonIcon.classList.remove('hidden');
                sunIcon.classList.add('hidden');
            }
        }
        updateThemeControls();

        adminThemeToggle.addEventListener('click', () => {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
            updateThemeControls();
        });

        // 3. User Dropdown Menu Toggling
        const userProfileBtn = document.getElementById('userProfileBtn');
        const userProfileMenu = document.getElementById('userProfileMenu');
        if (userProfileBtn && userProfileMenu) {
            userProfileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userProfileMenu.classList.toggle('hidden');
                if (notificationsMenu) notificationsMenu.classList.add('hidden');
            });
        }

        // 4. Notifications Dropdown Menu Toggling
        const notificationsDropdownBtn = document.getElementById('notificationsDropdownBtn');
        const notificationsMenu = document.getElementById('notificationsMenu');
        if (notificationsDropdownBtn && notificationsMenu) {
            notificationsDropdownBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                notificationsMenu.classList.toggle('hidden');
                if (userProfileMenu) userProfileMenu.classList.add('hidden');
            });
        }

        // 5. Close Dropdowns on Click Outside
        window.addEventListener('click', () => {
            if (userProfileMenu) userProfileMenu.classList.add('hidden');
            if (notificationsMenu) notificationsMenu.classList.add('hidden');
        });
    </script>
</body>
</html>
