<?php
/**
 * GreenLeaf - Complete Master Admin Panel
 * Full CRUD for all website modules, Dashboard, User Management, Reports & Analytics, Settings.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');

require_once 'config/db.php';
include_once 'includes/header.php';

$isLoggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
?>

<div class="admin-container">

<?php if (!$isLoggedIn): ?>

    <!-- ==========================================================================
         ADMIN LOGIN CARD (When not authenticated)
         ========================================================================== -->
    <div class="admin-login-wrapper">
        <div class="admin-login-card">

            <div class="admin-login-header">
                <div class="admin-login-icon">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <h2>Admin Login</h2>
                <p>Access GreenLeaf Central Admin Panel</p>
            </div>

            <!-- Credentials Hint -->
            <div class="admin-credentials-hint">
                <div class="hint-title">
                    <i class="fa-solid fa-key"></i> Default Admin Credentials:
                </div>
                <div class="hint-values">
                    <span><strong>Username:</strong> <code>admin</code></span>
                    <span><strong>Password:</strong> <code>admin123</code></span>
                </div>
            </div>

            <form id="adminLoginForm" class="admin-login-form" onsubmit="handleAdminLogin(event)">
                <div class="form-group">
                    <label for="login_username"><i class="fa-solid fa-user"></i> Admin Username</label>
                    <input type="text" id="login_username" name="username" class="form-control" placeholder="Enter username (admin)" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="login_password"><i class="fa-solid fa-key"></i> Admin Password</label>
                    <input type="password" id="login_password" name="password" class="form-control" placeholder="Enter password (admin123)" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-login">
                    <i class="fa-solid fa-right-to-bracket"></i> Sign In to Admin Panel
                </button>
            </form>

        </div>
    </div>

<?php else: ?>

    <!-- ==========================================================================
         AUTHENTICATED MASTER ADMIN PANEL
         ========================================================================== -->

    <!-- Admin Header Banner -->
    <div class="admin-header">
        <div>
            <h1><i class="fa-solid fa-sliders"></i> GreenLeaf Central Admin</h1>
            <p>Welcome back, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong>! Complete management control across all website modules.</p>
        </div>
        <div class="admin-header-actions">
            <button class="btn-logout" onclick="logoutAdmin()">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </button>
        </div>
    </div>

    <!-- Admin Navigation Tabs -->
    <div class="admin-nav-tabs" id="adminNavTabs">
        <button class="admin-tab-btn active" data-tab="dashboard-tab"><i class="fa-solid fa-chart-pie"></i> Dashboard</button>
        <button class="admin-tab-btn" data-tab="users-tab"><i class="fa-solid fa-users"></i> User Management</button>
        <button class="admin-tab-btn" data-tab="library-tab"><i class="fa-solid fa-book-open"></i> Plant Library</button>
        <button class="admin-tab-btn" data-tab="reminders-tab"><i class="fa-solid fa-droplet"></i> Water Reminders</button>
        <button class="admin-tab-btn" data-tab="myplants-tab"><i class="fa-solid fa-seedling"></i> My Plants</button>
        <button class="admin-tab-btn" data-tab="health-tab"><i class="fa-solid fa-heart-pulse"></i> Plant Health</button>
        <button class="admin-tab-btn" data-tab="calendar-tab"><i class="fa-solid fa-calendar-days"></i> Plant Calendar</button>
        <button class="admin-tab-btn" data-tab="growth-tab"><i class="fa-solid fa-chart-line"></i> Growth Tracker</button>
        <button class="admin-tab-btn" data-tab="reports-tab"><i class="fa-solid fa-chart-column"></i> Reports &amp; Analytics</button>
        <button class="admin-tab-btn" data-tab="settings-tab"><i class="fa-solid fa-gear"></i> Settings</button>
    </div>

    <!-- TAB 1: DASHBOARD -->
    <div id="dashboard-tab" class="admin-tab-content active">
        <div class="admin-stats-grid">
            <div class="stat-card">
                <div class="stat-icon icon-users"><i class="fa-solid fa-users"></i></div>
                <div class="stat-details">
                    <p>Total Registered Users</p>
                    <h2 id="dash_users_count">0</h2>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-plants"><i class="fa-solid fa-leaf"></i></div>
                <div class="stat-details">
                    <p>Total Plants (Library &amp; User)</p>
                    <h2 id="dash_plants_count">0</h2>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-reminders"><i class="fa-solid fa-droplet"></i></div>
                <div class="stat-details">
                    <p>Active Water Reminders</p>
                    <h2 id="dash_reminders_count">0</h2>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-events"><i class="fa-solid fa-calendar-check"></i></div>
                <div class="stat-details">
                    <p>Upcoming Calendar Events</p>
                    <h2 id="dash_events_count">0</h2>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-health"><i class="fa-solid fa-heart-pulse"></i></div>
                <div class="stat-details">
                    <p>Plant Health Reports</p>
                    <h2 id="dash_health_count">0</h2>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-growth"><i class="fa-solid fa-chart-line"></i></div>
                <div class="stat-details">
                    <p>Growth Tracker Records</p>
                    <h2 id="dash_growth_count">0</h2>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-top: 30px;" class="dash-split">
            <div class="glass-card" style="padding: 25px;">
                <h3><i class="fa-solid fa-bolt" style="color: var(--primary-green);"></i> Quick Operations Hub</h3>
                <p style="color: var(--text-secondary); margin-bottom: 20px;">Manage GreenLeaf website modules directly from this dashboard.</p>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px;">
                    <button class="btn btn-outline" onclick="switchAdminTab('users-tab')"><i class="fa-solid fa-user-plus"></i> Manage Users</button>
                    <button class="btn btn-outline" onclick="switchAdminTab('library-tab')"><i class="fa-solid fa-book-open"></i> Manage Library</button>
                    <button class="btn btn-outline" onclick="switchAdminTab('reminders-tab')"><i class="fa-solid fa-droplet"></i> Manage Reminders</button>
                    <button class="btn btn-outline" onclick="switchAdminTab('myplants-tab')"><i class="fa-solid fa-seedling"></i> Manage User Plants</button>
                    <button class="btn btn-outline" onclick="switchAdminTab('health-tab')"><i class="fa-solid fa-heart-pulse"></i> Health Reports</button>
                    <button class="btn btn-outline" onclick="switchAdminTab('reports-tab')"><i class="fa-solid fa-chart-column"></i> Analytics Summary</button>
                </div>
            </div>

            <div class="glass-card" style="padding: 25px;">
                <h3><i class="fa-solid fa-circle-info" style="color: var(--accent-green);"></i> System Health</h3>
                <div style="margin-top: 15px; display: flex; flex-direction: column; gap: 12px; font-size: 0.9rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>Database Service:</span> <strong style="color: #2e7d32;"><i class="fa-solid fa-circle-check"></i> Active</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Watering Completion:</span> <strong id="dash_completion_rate">85%</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Upload Dir Permission:</span> <strong>Writable</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>PHP PDO Driver:</span> <strong>MySQL (utf8mb4)</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: USER MANAGEMENT -->
    <div id="users-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-users"></i> Registered Users Management</h2>
            <button class="btn btn-primary" onclick="openAddUserModal()"><i class="fa-solid fa-plus"></i> Add New User</button>
        </div>
        <div class="glass-card" style="padding: 20px;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Created At</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminUsersTableBody">
                        <tr><td colspan="7" class="text-center">Loading users...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: PLANT LIBRARY MANAGEMENT -->
    <div id="library-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-book-open"></i> Plant Library Catalog Management</h2>
            <button class="btn btn-primary" onclick="openAddLibraryPlantModal()"><i class="fa-solid fa-plus"></i> Add Library Plant</button>
        </div>
        <div class="glass-card" style="padding: 20px;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th><th>Name</th><th>Category</th><th>Scientific Name</th><th>Care Level</th><th>Type</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminLibraryTableBody">
                        <tr><td colspan="7" class="text-center">Loading library plants...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 4: WATER REMINDERS MANAGEMENT -->
    <div id="reminders-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-droplet"></i> Water Reminders Management</h2>
            <button class="btn btn-primary" onclick="openAddAdminReminderModal()"><i class="fa-solid fa-plus"></i> Add Reminder</button>
        </div>
        <div class="glass-card" style="padding: 20px;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Plant Name</th><th>Frequency</th><th>Last Watered</th><th>Next Water Date</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminRemindersTableBody">
                        <tr><td colspan="7" class="text-center">Loading reminders...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 5: MY PLANTS MANAGEMENT -->
    <div id="myplants-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-seedling"></i> User Plants Inventory Management</h2>
            <button class="btn btn-primary" onclick="openAddAdminUserPlantModal()"><i class="fa-solid fa-plus"></i> Add User Plant</button>
        </div>
        <div class="glass-card" style="padding: 20px;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th><th>Plant Name</th><th>Category</th><th>Location</th><th>Schedule</th><th>Health Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminMyPlantsTableBody">
                        <tr><td colspan="7" class="text-center">Loading user plants...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 6: PLANT HEALTH MANAGEMENT -->
    <div id="health-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-heart-pulse"></i> Plant Health Records Management</h2>
            <button class="btn btn-primary" onclick="openAddAdminHealthModal()"><i class="fa-solid fa-plus"></i> Add Health Record</button>
        </div>
        <div class="glass-card" style="padding: 20px;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th><th>Plant Name</th><th>Disease / Issue</th><th>Status</th><th>Symptoms</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminHealthTableBody">
                        <tr><td colspan="6" class="text-center">Loading health records...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 7: PLANT CALENDAR MANAGEMENT -->
    <div id="calendar-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-calendar-days"></i> Gardening Calendar Events Management</h2>
            <button class="btn btn-primary" onclick="openAddAdminCalendarModal()"><i class="fa-solid fa-plus"></i> Add Event</button>
        </div>
        <div class="glass-card" style="padding: 20px;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Time</th><th>Title</th><th>Type</th><th>Status</th><th>Notes</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminCalendarTableBody">
                        <tr><td colspan="6" class="text-center">Loading calendar events...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 8: GROWTH TRACKER MANAGEMENT -->
    <div id="growth-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-chart-line"></i> Growth Tracker Records Management</h2>
            <button class="btn btn-primary" onclick="openAddAdminGrowthModal()"><i class="fa-solid fa-plus"></i> Add Growth Record</button>
        </div>
        <div class="glass-card" style="padding: 20px;">
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th><th>Plant Name</th><th>Height (cm)</th><th>Leaves</th><th>Flowering Status</th><th>Photo</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="adminGrowthTableBody">
                        <tr><td colspan="7" class="text-center">Loading growth records...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 9: REPORTS & ANALYTICS -->
    <div id="reports-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-chart-column"></i> Reports &amp; Analytics Summary</h2>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px;">
            <div class="glass-card" style="padding: 25px;">
                <h3><i class="fa-solid fa-droplet" style="color: #4fc3f7;"></i> Watering Completion Report</h3>
                <div style="text-align: center; margin: 25px 0;">
                    <div style="font-size: 3rem; font-weight: 800; color: var(--primary-green);" id="rep_water_rate">85%</div>
                    <p style="color: var(--text-secondary);">Watering Schedule Adherence Rate</p>
                </div>
            </div>

            <div class="glass-card" style="padding: 25px;">
                <h3><i class="fa-solid fa-layer-group" style="color: var(--accent-green);"></i> Popular Categories</h3>
                <div id="repCategoryBreakdown" style="margin-top: 15px; display: flex; flex-direction: column; gap: 10px;">
                    <!-- Rendered by JS -->
                </div>
            </div>

            <div class="glass-card" style="padding: 25px;">
                <h3><i class="fa-solid fa-heart-pulse" style="color: #ef5350;"></i> Plant Health Distribution</h3>
                <div id="repHealthBreakdown" style="margin-top: 15px; display: flex; flex-direction: column; gap: 10px;">
                    <!-- Rendered by JS -->
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 10: SETTINGS -->
    <div id="settings-tab" class="admin-tab-content">
        <div class="tab-header">
            <h2><i class="fa-solid fa-gear"></i> System Settings &amp; Admin Profile</h2>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;" class="dash-split">
            <!-- Web Settings -->
            <div class="glass-card" style="padding: 25px;">
                <h3><i class="fa-solid fa-sliders"></i> Website Configuration</h3>
                <form id="adminSettingsForm" onsubmit="handleSaveSettings(event)" style="margin-top: 15px;">
                    <div class="form-group">
                        <label for="set_site_title">Website Title</label>
                        <input type="text" id="set_site_title" name="site_title" class="form-control" value="GreenLeaf - Smart Plant Care &amp; Management">
                    </div>
                    <div class="form-group">
                        <label for="set_admin_email">Alert Notification Email</label>
                        <input type="email" id="set_admin_email" name="admin_email" class="form-control" value="admin@greenleaf.com">
                    </div>
                    <div class="form-group">
                        <label for="set_default_care">Default Plant Care Level</label>
                        <select id="set_default_care" name="default_care_level" class="form-control">
                            <option value="Easy">Easy</option>
                            <option value="Medium">Medium</option>
                            <option value="Hard">Hard</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 10px;"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button>
                </form>
            </div>

            <!-- Admin Password & Profile -->
            <div class="glass-card" style="padding: 25px;">
                <h3><i class="fa-solid fa-user-gear"></i> Admin Profile &amp; Security</h3>
                <form id="adminProfileForm" onsubmit="handleUpdateProfile(event)" style="margin-top: 15px;">
                    <div class="form-group">
                        <label for="prof_name">Admin Name</label>
                        <input type="text" id="prof_name" name="name" class="form-control" value="<?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'GreenLeaf Admin'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prof_email">Admin Email</label>
                        <input type="email" id="prof_email" name="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['admin_email'] ?? 'admin@greenleaf.com'); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-user-check"></i> Update Profile</button>
                </form>

                <hr style="margin: 20px 0; border: 0; border-top: 1px solid var(--glass-border);">

                <h3><i class="fa-solid fa-key"></i> Change Admin Password</h3>
                <form id="adminPasswordForm" onsubmit="handleChangePassword(event)" style="margin-top: 15px;">
                    <div class="form-group">
                        <label for="pass_new">New Password</label>
                        <input type="password" id="pass_new" name="new_password" class="form-control" placeholder="Enter new password" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-lock"></i> Change Password</button>
                </form>
            </div>
        </div>
    </div>

<?php endif; ?>

</div>

<!-- Admin Modals -->
<div id="adminUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="adminUserModalTitle"><i class="fa-solid fa-user-plus"></i> User Account</h3>
            <button class="modal-close" onclick="closeAdminModal('adminUserModal')">&times;</button>
        </div>
        <form id="adminUserForm" onsubmit="handleAdminUserSubmit(event)">
            <input type="hidden" id="au_user_id" name="user_id">
            <div class="form-group">
                <label>Username *</label>
                <input type="text" id="au_username" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Name *</label>
                <input type="text" id="au_name" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" id="au_email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select id="au_role" name="role" class="form-control">
                    <option value="user">User</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <div class="form-group">
                <label>Password (Leave blank to keep existing)</label>
                <input type="password" id="au_password" name="password" class="form-control">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAdminModal('adminUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<!-- Admin JS Controller -->
<script src="assets/js/admin.js?v=<?php echo time(); ?>"></script>

<?php include_once 'includes/footer.php'; ?>
