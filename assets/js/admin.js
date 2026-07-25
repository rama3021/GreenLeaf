/**
 * GreenLeaf - Master Admin Panel Controller
 * Handles all 10 tabs, statistics, full CRUD actions, modals, and settings.
 */

document.addEventListener('DOMContentLoaded', () => {
    initAdminTabs();
    loadDashboardStats();
    loadUsers();
    loadLibraryPlants();
    loadAdminReminders();
    loadAdminMyPlants();
    loadAdminHealthRecords();
    loadAdminCalendarEvents();
    loadAdminGrowthRecords();
    loadSettings();
});

// Admin Tab Switching System
function initAdminTabs() {
    const tabBtns = document.querySelectorAll('.admin-tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-tab');
            switchAdminTab(target);
        });
    });
}

function switchAdminTab(tabId) {
    document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.admin-tab-content').forEach(c => c.classList.remove('active'));

    const activeBtn = document.querySelector(`.admin-tab-btn[data-tab="${tabId}"]`);
    const activeContent = document.getElementById(tabId);

    if (activeBtn) activeBtn.classList.add('active');
    if (activeContent) activeContent.classList.add('active');

    // Trigger specific tab refreshes if needed
    if (tabId === 'dashboard-tab') loadDashboardStats();
    else if (tabId === 'users-tab') loadUsers();
    else if (tabId === 'library-tab') loadLibraryPlants();
    else if (tabId === 'reminders-tab') loadAdminReminders();
    else if (tabId === 'myplants-tab') loadAdminMyPlants();
    else if (tabId === 'health-tab') loadAdminHealthRecords();
    else if (tabId === 'calendar-tab') loadAdminCalendarEvents();
    else if (tabId === 'growth-tab') loadAdminGrowthRecords();
    else if (tabId === 'reports-tab') loadDashboardStats();
}

// Authentication
function handleAdminLogin(e) {
    e.preventDefault();
    const form = document.getElementById('adminLoginForm');
    const formData = new FormData(form);
    formData.append('action', 'admin_login');

    fetch('api/api_main.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                window.location.reload();
            } else {
                alert(res.message);
            }
        });
}

function logoutAdmin() {
    if (!confirm('Are you sure you want to log out of the Admin Panel?')) return;
    fetch('api/api_main.php?action=admin_logout', { method: 'POST' })
        .then(res => res.json())
        .then(() => {
            window.location.replace('admin.php');
        });
}

// Dashboard & Analytics
function loadDashboardStats() {
    fetch('api/api_main.php?action=get_admin_dashboard_stats')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const s = res.stats;
                if (document.getElementById('dash_users_count')) document.getElementById('dash_users_count').innerText = s.total_users;
                if (document.getElementById('dash_plants_count')) document.getElementById('dash_plants_count').innerText = s.total_library_plants + s.total_user_plants;
                if (document.getElementById('dash_reminders_count')) document.getElementById('dash_reminders_count').innerText = s.active_reminders;
                if (document.getElementById('dash_events_count')) document.getElementById('dash_events_count').innerText = s.upcoming_events;
                if (document.getElementById('dash_health_count')) document.getElementById('dash_health_count').innerText = s.health_reports;
                if (document.getElementById('dash_growth_count')) document.getElementById('dash_growth_count').innerText = s.growth_records;
                if (document.getElementById('dash_completion_rate')) document.getElementById('dash_completion_rate').innerText = s.watering_completion_rate + '%';
                if (document.getElementById('rep_water_rate')) document.getElementById('rep_water_rate').innerText = s.watering_completion_rate + '%';

                renderCategoriesBreakdown(res.categories_breakdown);
                renderHealthBreakdown(res.health_breakdown);
            }
        });
}

function renderCategoriesBreakdown(items) {
    const container = document.getElementById('repCategoryBreakdown');
    if (!container || !items) return;
    container.innerHTML = items.map(c => `
        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; padding: 8px 12px; background: rgba(0,0,0,0.02); border-radius: 6px;">
            <span><strong>${escapeHtml(c.name)}</strong></span>
            <span class="badge badge-primary">${c.plant_count} Plants</span>
        </div>
    `).join('');
}

function renderHealthBreakdown(items) {
    const container = document.getElementById('repHealthBreakdown');
    if (!container || !items) return;
    container.innerHTML = items.map(h => `
        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; padding: 8px 12px; background: rgba(0,0,0,0.02); border-radius: 6px;">
            <span><strong>${escapeHtml(h.health_status || 'Healthy')}</strong></span>
            <span class="badge badge-info">${h.count} Plants</span>
        </div>
    `).join('');
}

// User Management
function loadUsers() {
    fetch('api/api_main.php?action=get_users')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('adminUsersTableBody');
                if (!tbody) return;
                tbody.innerHTML = res.data.map(u => `
                    <tr>
                        <td>#${u.id}</td>
                        <td><strong>${escapeHtml(u.username)}</strong></td>
                        <td>${escapeHtml(u.name)}</td>
                        <td>${escapeHtml(u.email)}</td>
                        <td><span class="badge ${u.role === 'admin' ? 'badge-danger' : 'badge-primary'}">${u.role}</span></td>
                        <td>${formatDate(u.created_at)}</td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <button class="btn btn-sm btn-outline" onclick="editAdminUser(${u.id}, '${escapeHtml(u.username)}', '${escapeHtml(u.name)}', '${escapeHtml(u.email)}', '${u.role}')"><i class="fa-solid fa-pen"></i> Edit</button>
                                <button class="btn btn-sm btn-danger-outline" onclick="deleteAdminUser(${u.id})"><i class="fa-solid fa-trash"></i> Delete</button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }
        });
}

function openAddUserModal() {
    document.getElementById('adminUserForm').reset();
    document.getElementById('au_user_id').value = '';
    document.getElementById('adminUserModalTitle').innerHTML = '<i class="fa-solid fa-user-plus"></i> Add New User';
    document.getElementById('adminUserModal').classList.add('active');
}

function editAdminUser(id, username, name, email, role) {
    document.getElementById('au_user_id').value = id;
    document.getElementById('au_username').value = username;
    document.getElementById('au_name').value = name;
    document.getElementById('au_email').value = email;
    document.getElementById('au_role').value = role;
    document.getElementById('au_password').value = '';
    document.getElementById('adminUserModalTitle').innerHTML = '<i class="fa-solid fa-user-pen"></i> Edit User Details';
    document.getElementById('adminUserModal').classList.add('active');
}

function handleAdminUserSubmit(e) {
    e.preventDefault();
    const formData = new FormData(document.getElementById('adminUserForm'));
    const id = document.getElementById('au_user_id').value;
    const action = id ? 'edit_user' : 'add_user';

    fetch(`api/api_main.php?action=${action}`, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                closeAdminModal('adminUserModal');
                loadUsers();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

function deleteAdminUser(id) {
    if (!confirm('Are you sure you want to delete this user account?')) return;
    const formData = new FormData();
    formData.append('user_id', id);

    fetch('api/api_main.php?action=delete_user', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadUsers();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

// Plant Library Management
function loadLibraryPlants() {
    fetch('api/api_plants.php?action=get_plants')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('adminLibraryTableBody');
                if (!tbody) return;
                tbody.innerHTML = res.data.map(p => `
                    <tr>
                        <td><img src="${p.image_path || 'https://images.unsplash.com/photo-1593691509543-c55fb32e7355?auto=format&fit=crop&w=600&q=80'}" style="width: 45px; height: 45px; object-fit: cover; border-radius: 8px;"></td>
                        <td><strong>${escapeHtml(p.name)}</strong></td>
                        <td><span class="badge badge-primary">${escapeHtml(p.category_name || 'General')}</span></td>
                        <td><em>${escapeHtml(p.scientific_name || 'N/A')}</em></td>
                        <td><span class="badge badge-info">${p.care_level}</span></td>
                        <td>${escapeHtml(p.plant_type || 'Perennial')}</td>
                        <td>
                            <button class="btn btn-sm btn-danger-outline" onclick="deleteLibraryPlant(${p.id})"><i class="fa-solid fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                `).join('');
            }
        });
}

function openAddLibraryPlantModal() {
    window.location.href = 'plant-library.php';
}

function deleteLibraryPlant(id) {
    if (!confirm('Are you sure you want to delete this plant from the Library?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_plants.php?action=delete_plant', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadLibraryPlants();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

// Reminders Management
function loadAdminReminders() {
    fetch('api/api_main.php?action=get_reminders')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('adminRemindersTableBody');
                if (!tbody) return;
                tbody.innerHTML = res.data.map(r => `
                    <tr>
                        <td>#${r.id}</td>
                        <td><strong>${escapeHtml(r.plant_name)}</strong></td>
                        <td>${r.frequency_type} ${r.frequency_type === 'Custom' ? '(' + r.custom_interval_days + ' days)' : ''}</td>
                        <td>${r.last_watered_date ? formatDate(r.last_watered_date) : 'Never'}</td>
                        <td><strong>${formatDate(r.next_watering_date)}</strong></td>
                        <td><span class="badge ${r.status === 'Active' ? 'badge-success' : 'badge-warning'}">${r.status}</span></td>
                        <td>
                            <button class="btn btn-sm btn-danger-outline" onclick="deleteAdminReminder(${r.id})"><i class="fa-solid fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                `).join('');
            }
        });
}

function openAddAdminReminderModal() {
    window.location.href = 'water-reminder.php';
}

function deleteAdminReminder(id) {
    if (!confirm('Are you sure you want to delete this reminder?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_reminder', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadAdminReminders();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

// My Plants Management
function loadAdminMyPlants() {
    fetch('api/api_main.php?action=get_my_plants')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('adminMyPlantsTableBody');
                if (!tbody) return;
                tbody.innerHTML = res.data.map(p => `
                    <tr>
                        <td><img src="${p.image_path || 'https://images.unsplash.com/photo-1593691509543-c55fb32e7355?auto=format&fit=crop&w=600&q=80'}" style="width: 45px; height: 45px; object-fit: cover; border-radius: 8px;"></td>
                        <td><strong>${escapeHtml(p.name)}</strong></td>
                        <td>${escapeHtml(p.category_name || 'General')}</td>
                        <td>${escapeHtml(p.location || 'Indoor')}</td>
                        <td>${escapeHtml(p.watering_schedule || 'Weekly')}</td>
                        <td><span class="badge badge-info">${p.health_status}</span></td>
                        <td>
                            <button class="btn btn-sm btn-danger-outline" onclick="deleteAdminMyPlant(${p.id})"><i class="fa-solid fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                `).join('');
            }
        });
}

function openAddAdminUserPlantModal() {
    window.location.href = 'my-plants.php';
}

function deleteAdminMyPlant(id) {
    if (!confirm('Are you sure you want to delete this plant record?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_my_plant', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadAdminMyPlants();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

// Plant Health Management
function loadAdminHealthRecords() {
    fetch('api/api_main.php?action=get_health_records')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('adminHealthTableBody');
                if (!tbody) return;
                tbody.innerHTML = res.data.map(h => `
                    <tr>
                        <td>${formatDate(h.logged_date)}</td>
                        <td><strong>${escapeHtml(h.plant_name)}</strong></td>
                        <td>${escapeHtml(h.disease_name || 'General Symptoms')}</td>
                        <td><span class="badge badge-warning">${h.health_status}</span></td>
                        <td>${escapeHtml(h.symptoms)}</td>
                        <td>
                            <button class="btn btn-sm btn-danger-outline" onclick="deleteAdminHealthRecord(${h.id})"><i class="fa-solid fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                `).join('');
            }
        });
}

function openAddAdminHealthModal() {
    window.location.href = 'plant-health.php';
}

function deleteAdminHealthRecord(id) {
    if (!confirm('Are you sure you want to delete this health record?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_health_record', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadAdminHealthRecords();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

// Plant Calendar Management
function loadAdminCalendarEvents() {
    fetch('api/api_main.php?action=get_calendar_events')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('adminCalendarTableBody');
                if (!tbody) return;
                tbody.innerHTML = res.data.map(e => `
                    <tr>
                        <td>${formatDate(e.event_date)} ${e.event_time ? e.event_time.substring(0,5) : ''}</td>
                        <td><strong>${escapeHtml(e.title)}</strong></td>
                        <td><span class="badge badge-info">${e.event_type}</span></td>
                        <td><span class="badge ${e.status === 'Completed' ? 'badge-success' : 'badge-primary'}">${e.status}</span></td>
                        <td>${escapeHtml(e.notes || 'N/A')}</td>
                        <td>
                            <button class="btn btn-sm btn-danger-outline" onclick="deleteAdminCalendarEvent(${e.id})"><i class="fa-solid fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                `).join('');
            }
        });
}

function openAddAdminCalendarModal() {
    window.location.href = 'plant-calendar.php';
}

function deleteAdminCalendarEvent(id) {
    if (!confirm('Are you sure you want to delete this calendar event?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_calendar_event', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadAdminCalendarEvents();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

// Growth Tracker Management
function loadAdminGrowthRecords() {
    fetch('api/api_main.php?action=get_growth_records')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('adminGrowthTableBody');
                if (!tbody) return;
                tbody.innerHTML = res.data.map(g => `
                    <tr>
                        <td>${formatDate(g.record_date)}</td>
                        <td><strong>${escapeHtml(g.plant_name || 'Plant')}</strong></td>
                        <td><strong>${g.height_cm} cm</strong></td>
                        <td>${g.leaf_count} Leaves</td>
                        <td>${g.flowering_status}</td>
                        <td><img src="${g.progress_image_path || 'https://images.unsplash.com/photo-1614594975525-e45190c55d0b?auto=format&fit=crop&w=600&q=80'}" style="width: 45px; height: 45px; object-fit: cover; border-radius: 8px;"></td>
                        <td>
                            <button class="btn btn-sm btn-danger-outline" onclick="deleteAdminGrowthRecord(${g.id})"><i class="fa-solid fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                `).join('');
            }
        });
}

function openAddAdminGrowthModal() {
    window.location.href = 'growth-tracker.php';
}

function deleteAdminGrowthRecord(id) {
    if (!confirm('Are you sure you want to delete this growth record?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_growth_record', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadAdminGrowthRecords();
                loadDashboardStats();
            } else {
                alert(res.message);
            }
        });
}

// Settings & Admin Profile
function loadSettings() {
    fetch('api/api_main.php?action=get_settings')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const data = res.data;
                if (data.site_title) document.getElementById('set_site_title').value = data.site_title;
                if (data.admin_email) document.getElementById('set_admin_email').value = data.admin_email;
                if (data.default_care_level) document.getElementById('set_default_care').value = data.default_care_level;
            }
        });
}

function handleSaveSettings(e) {
    e.preventDefault();
    const formData = new FormData(document.getElementById('adminSettingsForm'));
    fetch('api/api_main.php?action=update_settings', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => alert(res.message));
}

function handleUpdateProfile(e) {
    e.preventDefault();
    const formData = new FormData(document.getElementById('adminProfileForm'));
    fetch('api/api_main.php?action=update_admin_profile', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => alert(res.message));
}

function handleChangePassword(e) {
    e.preventDefault();
    const formData = new FormData(document.getElementById('adminPasswordForm'));
    fetch('api/api_main.php?action=change_admin_password', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            alert(res.message);
            if (res.status === 'success') document.getElementById('adminPasswordForm').reset();
        });
}

// Helpers & Utilities
function closeAdminModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.classList.remove('active');
}

function escapeHtml(str) {
    return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}
