<?php
/**
 * GreenLeaf - Water Reminder Module
 */
require_once 'config/db.php';
include_once 'includes/header.php';
?>

<div class="container section">
    <!-- Header Banner -->
    <div class="module-header-banner">
        <div>
            <span class="badge badge-water"><i class="fa-solid fa-droplet"></i> MODULE 1</span>
            <h1 class="page-title">Watering Reminders &amp; Schedule</h1>
            <p class="page-subtitle">Set smart watering schedules (Daily, Weekly, Custom), mark plants watered to recalculate upcoming dates, and view watering history.</p>
        </div>
        <button class="btn btn-primary" onclick="openAddReminderModal()">
            <i class="fa-solid fa-plus"></i> Add New Reminder
        </button>
    </div>

    <!-- Filter & Action Controls -->
    <div class="filter-bar">
        <div class="search-input-wrapper">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" id="reminderSearchInput" class="form-control" placeholder="Search plant name or notes..." oninput="filterReminders()">
        </div>

        <div class="filter-group">
            <select id="reminderStatusFilter" class="form-control" onchange="filterReminders()">
                <option value="">All Statuses</option>
                <option value="Active">Active</option>
                <option value="Paused">Paused</option>
            </select>
        </div>
    </div>

    <!-- Reminders Grid -->
    <div id="remindersGrid" class="cards-grid">
        <div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><p>Loading reminders...</p></div>
    </div>

    <!-- Watering History Modal / Drawer Section -->
    <div class="history-section" style="margin-top: 50px;">
        <div class="section-header" style="text-align: left; margin-bottom: 20px;">
            <h2><i class="fa-solid fa-clock-rotate-left" style="color: var(--primary-green);"></i> Watering History Log</h2>
            <p>Recent watering activities recorded for your plants.</p>
        </div>
        <div class="glass-card" style="padding: 25px;">
            <div id="wateringHistoryTableWrapper" class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Plant Name</th>
                            <th>Watered At</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody id="wateringHistoryBody">
                        <tr><td colspan="3" class="text-center">Loading history logs...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL: ADD / EDIT WATER REMINDER
     ========================================================================== -->
<div id="reminderModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="reminderModalTitle"><i class="fa-solid fa-droplet"></i> Add Water Reminder</h3>
            <button class="modal-close" onclick="closeReminderModal()">&times;</button>
        </div>
        <form id="reminderForm" onsubmit="handleReminderSubmit(event)">
            <input type="hidden" id="reminder_id" name="id">
            
            <div class="form-group">
                <label for="reminder_plant_name">Plant Name *</label>
                <input type="text" id="reminder_plant_name" name="plant_name" class="form-control" placeholder="e.g. Living Room Monstera" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="reminder_frequency_type">Watering Frequency *</label>
                    <select id="reminder_frequency_type" name="frequency_type" class="form-control" onchange="toggleCustomDaysInput(this.value)" required>
                        <option value="Daily">Daily (Every 1 Day)</option>
                        <option value="Weekly" selected>Weekly (Every 7 Days)</option>
                        <option value="Custom">Custom Interval</option>
                    </select>
                </div>

                <div class="form-group" id="customDaysGroup" style="display: none;">
                    <label for="reminder_custom_days">Interval (Days)</label>
                    <input type="number" id="reminder_custom_days" name="custom_interval_days" class="form-control" value="7" min="1" max="90">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="reminder_last_watered">Last Watered Date</label>
                    <input type="date" id="reminder_last_watered" name="last_watered_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label for="reminder_status">Status</label>
                    <select id="reminder_status" name="status" class="form-control">
                        <option value="Active">Active</option>
                        <option value="Paused">Paused</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="reminder_notes">Care Notes</label>
                <textarea id="reminder_notes" name="notes" class="form-control" rows="3" placeholder="e.g. Water thoroughly until liquid drains from bottom holes."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeReminderModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Reminder</button>
            </div>
        </form>
    </div>
</div>

<script>
let allReminders = [];

document.addEventListener('DOMContentLoaded', () => {
    loadReminders();
    loadWateringHistory();
});

function loadReminders() {
    fetch('api/api_main.php?action=get_reminders')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                allReminders = res.data;
                renderReminders(allReminders);
            }
        });
}

function filterReminders() {
    const q = document.getElementById('reminderSearchInput').value.toLowerCase();
    const status = document.getElementById('reminderStatusFilter').value;

    const filtered = allReminders.filter(item => {
        const matchQ = item.plant_name.toLowerCase().includes(q) || (item.notes && item.notes.toLowerCase().includes(q));
        const matchStatus = status === '' || item.status === status;
        return matchQ && matchStatus;
    });

    renderReminders(filtered);
}

function renderReminders(items) {
    const container = document.getElementById('remindersGrid');
    if (!items || items.length === 0) {
        container.innerHTML = `
            <div class="empty-state-card" style="grid-column: 1 / -1;">
                <i class="fa-solid fa-droplet-slash fa-3x" style="color: var(--text-muted); margin-bottom: 15px;"></i>
                <h3>No Watering Reminders Found</h3>
                <p>Click 'Add New Reminder' above to start tracking watering dates for your plants.</p>
            </div>`;
        return;
    }

    container.innerHTML = items.map(item => {
        const today = new Date().toISOString().split('T')[0];
        const isOverdue = item.next_watering_date <= today && item.status === 'Active';
        const image = item.image_path || 'https://images.unsplash.com/photo-1593691509543-c55fb32e7355?auto=format&fit=crop&w=600&q=80';

        return `
            <div class="glass-card plant-card ${isOverdue ? 'overdue-card' : ''}">
                <div class="card-image-wrapper">
                    <img src="${image}" alt="${escapeHtml(item.plant_name)}" class="card-image">
                    <span class="badge ${item.status === 'Active' ? 'badge-success' : 'badge-warning'}" style="position: absolute; top: 12px; right: 12px;">
                        ${item.status}
                    </span>
                    ${isOverdue ? '<span class="badge badge-danger" style="position: absolute; top: 12px; left: 12px;"><i class="fa-solid fa-triangle-exclamation"></i> Water Due Today</span>' : ''}
                </div>

                <div class="card-content">
                    <h3 class="card-title">${escapeHtml(item.plant_name)}</h3>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 12px;">
                        <i class="fa-solid fa-rotate-right" style="color: var(--accent-green);"></i> Frequency: <strong>${item.frequency_type}${item.frequency_type === 'Custom' ? ' (' + item.custom_interval_days + ' days)' : ''}</strong>
                    </p>

                    <div style="background: rgba(46, 125, 50, 0.05); padding: 12px; border-radius: var(--border-radius-sm); margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 5px;">
                            <span>Last Watered:</span>
                            <strong>${item.last_watered_date ? formatDate(item.last_watered_date) : 'Never'}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: var(--primary-green); font-weight: 700;">
                            <span>Next Water Date:</span>
                            <span>${formatDate(item.next_watering_date)}</span>
                        </div>
                    </div>

                    ${item.notes ? `<p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 15px; font-style: italic;">"${escapeHtml(item.notes)}"</p>` : ''}

                    <div class="card-actions" style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <button class="btn btn-sm btn-primary" onclick="markWatered(${item.id})" style="flex: 1;">
                            <i class="fa-solid fa-droplet"></i> Mark Watered
                        </button>
                        <button class="btn btn-sm btn-outline" onclick="editReminder(${item.id})">
                            <i class="fa-solid fa-pen"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger-outline" onclick="deleteReminder(${item.id})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>`;
    }).join('');
}

function loadWateringHistory() {
    fetch('api/api_main.php?action=get_watering_history')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const tbody = document.getElementById('wateringHistoryBody');
                if (!res.data || res.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="3" class="text-center">No watering history recorded yet.</td></tr>';
                    return;
                }
                tbody.innerHTML = res.data.map(log => `
                    <tr>
                        <td><strong>${escapeHtml(log.plant_name || 'Plant')}</strong></td>
                        <td><i class="fa-regular fa-clock" style="color: var(--primary-green); margin-right: 5px;"></i> ${formatDateTime(log.watered_at)}</td>
                        <td>${escapeHtml(log.notes || 'Routine watering completed.')}</td>
                    </tr>
                `).join('');
            }
        });
}

function markWatered(id) {
    const formData = new FormData();
    formData.append('id', id);
    formData.append('notes', 'Watered via Quick Action');

    fetch('api/api_main.php?action=mark_watered', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                loadReminders();
                loadWateringHistory();
            } else {
                alert(res.message);
            }
        });
}

function openAddReminderModal() {
    document.getElementById('reminderForm').reset();
    document.getElementById('reminder_id').value = '';
    document.getElementById('reminderModalTitle').innerHTML = '<i class="fa-solid fa-droplet"></i> Add Water Reminder';
    document.getElementById('customDaysGroup').style.display = 'none';
    document.getElementById('reminderModal').classList.add('active');
}

function editReminder(id) {
    const item = allReminders.find(r => r.id == id);
    if (!item) return;

    document.getElementById('reminder_id').value = item.id;
    document.getElementById('reminder_plant_name').value = item.plant_name;
    document.getElementById('reminder_frequency_type').value = item.frequency_type;
    document.getElementById('reminder_custom_days').value = item.custom_interval_days || 7;
    document.getElementById('reminder_last_watered').value = item.last_watered_date || '';
    document.getElementById('reminder_status').value = item.status;
    document.getElementById('reminder_notes').value = item.notes || '';

    toggleCustomDaysInput(item.frequency_type);
    document.getElementById('reminderModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Edit Water Reminder';
    document.getElementById('reminderModal').classList.add('active');
}

function closeReminderModal() {
    document.getElementById('reminderModal').classList.remove('active');
}

function toggleCustomDaysInput(val) {
    document.getElementById('customDaysGroup').style.display = val === 'Custom' ? 'block' : 'none';
}

function handleReminderSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('reminderForm');
    const formData = new FormData(form);
    const id = document.getElementById('reminder_id').value;
    const action = id ? 'edit_reminder' : 'add_reminder';

    fetch(`api/api_main.php?action=${action}`, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                closeReminderModal();
                loadReminders();
            } else {
                alert(res.message);
            }
        });
}

function deleteReminder(id) {
    if (!confirm('Are you sure you want to delete this watering reminder?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_reminder', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadReminders();
            } else {
                alert(res.message);
            }
        });
}

function escapeHtml(str) {
    return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function formatDateTime(dtStr) {
    if (!dtStr) return '';
    const d = new Date(dtStr);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
</script>

<?php include_once 'includes/footer.php'; ?>
