<?php
/**
 * GreenLeaf - Plant Calendar Module
 */
require_once 'config/db.php';
include_once 'includes/header.php';

$currentMonth = date('n');
$currentYear = date('Y');
?>

<div class="container section">
    <!-- Header Banner -->
    <div class="module-header-banner">
        <div>
            <span class="badge badge-warning"><i class="fa-solid fa-calendar-days"></i> MODULE 4</span>
            <h1 class="page-title">Monthly Gardening Calendar</h1>
            <p class="page-subtitle">Schedule watering, fertilizing, pruning, repotting, and harvesting events in an interactive monthly grid view.</p>
        </div>
        <button class="btn btn-primary" onclick="openAddEventModal()">
            <i class="fa-solid fa-plus"></i> Schedule Gardening Event
        </button>
    </div>

    <!-- Calendar Navigation & Filter Controls -->
    <div class="filter-bar" style="align-items: center;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <button class="btn btn-secondary btn-sm" onclick="changeMonth(-1)"><i class="fa-solid fa-chevron-left"></i> Prev</button>
            <h2 id="calendarMonthTitle" style="font-size: 1.3rem; margin: 0; min-width: 180px; text-align: center; font-family: 'Outfit', sans-serif;">
                <?php echo date('F Y'); ?>
            </h2>
            <button class="btn btn-secondary btn-sm" onclick="changeMonth(1)">Next <i class="fa-solid fa-chevron-right"></i></button>
        </div>

        <div class="filter-group">
            <select id="eventTypeFilter" class="form-control" onchange="loadCalendarEvents()">
                <option value="">All Event Types</option>
                <option value="Watering">Watering</option>
                <option value="Fertilizing">Fertilizing</option>
                <option value="Pruning">Pruning</option>
                <option value="Repotting">Repotting</option>
                <option value="Harvesting">Harvesting</option>
                <option value="General Care">General Care</option>
            </select>

            <select id="eventStatusFilter" class="form-control" onchange="loadCalendarEvents()">
                <option value="">All Statuses</option>
                <option value="Scheduled">Scheduled</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
            </select>
        </div>
    </div>

    <!-- Calendar Grid -->
    <div class="glass-card" style="padding: 25px; margin-bottom: 40px; overflow-x: auto;">
        <!-- Calendar Days Header -->
        <div class="calendar-grid-header">
            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
        </div>
        <!-- Days Body -->
        <div id="calendarDaysBody" class="calendar-grid-body">
            <div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><p>Rendering calendar...</p></div>
        </div>
    </div>

    <!-- Event List View Table -->
    <div class="glass-card" style="padding: 25px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <h3><i class="fa-solid fa-list-check" style="color: var(--primary-green);"></i> Schedule List View</h3>
            <span style="font-size: 0.85rem; color: var(--text-secondary);">Click status badge to toggle task completion</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Event Title</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="eventListTableBody">
                    <tr><td colspan="6" class="text-center">Loading scheduled events...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL: ADD / EDIT CALENDAR EVENT
     ========================================================================== -->
<div id="eventModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="eventModalTitle"><i class="fa-solid fa-calendar-plus"></i> Schedule Gardening Event</h3>
            <button class="modal-close" onclick="closeEventModal()">&times;</button>
        </div>
        <form id="eventForm" onsubmit="handleEventSubmit(event)">
            <input type="hidden" id="event_id" name="id">

            <div class="form-group">
                <label for="event_title">Event Title *</label>
                <input type="text" id="event_title" name="title" class="form-control" placeholder="e.g. Water Monstera &amp; Prune Yellow Stems" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="event_type">Event Type *</label>
                    <select id="event_type" name="event_type" class="form-control" required>
                        <option value="Watering">Watering</option>
                        <option value="Fertilizing">Fertilizing</option>
                        <option value="Pruning">Pruning</option>
                        <option value="Repotting">Repotting</option>
                        <option value="Harvesting">Harvesting</option>
                        <option value="General Care">General Care</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="event_status">Status</label>
                    <select id="event_status" name="status" class="form-control">
                        <option value="Scheduled">Scheduled</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="event_date">Event Date *</label>
                    <input type="date" id="event_date" name="event_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="event_time">Event Time</label>
                    <input type="time" id="event_time" name="event_time" class="form-control" value="09:00">
                </div>
            </div>

            <div class="form-group">
                <label for="event_notes">Notes &amp; Supplies Required</label>
                <textarea id="event_notes" name="notes" class="form-control" rows="3" placeholder="e.g. Use organic fish emulsion fertilizer mixture."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEventModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Event</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentMonth = <?php echo $currentMonth; ?>;
let currentYear = <?php echo $currentYear; ?>;
let calendarEvents = [];

const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];

document.addEventListener('DOMContentLoaded', () => {
    loadCalendarEvents();
});

function changeMonth(delta) {
    currentMonth += delta;
    if (currentMonth > 12) {
        currentMonth = 1;
        currentYear++;
    } else if (currentMonth < 1) {
        currentMonth = 12;
        currentYear--;
    }
    document.getElementById('calendarMonthTitle').innerText = `${monthNames[currentMonth - 1]} ${currentYear}`;
    loadCalendarEvents();
}

function loadCalendarEvents() {
    const eventType = document.getElementById('eventTypeFilter').value;
    const status = document.getElementById('eventStatusFilter').value;

    fetch(`api/api_main.php?action=get_calendar_events&month=${currentMonth}&year=${currentYear}&event_type=${encodeURIComponent(eventType)}&status=${encodeURIComponent(status)}`)
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                calendarEvents = res.data;
                renderMonthlyCalendar(currentYear, currentMonth, calendarEvents);
                renderEventTable(calendarEvents);
            }
        });
}

function renderMonthlyCalendar(year, month, events) {
    const body = document.getElementById('calendarDaysBody');
    body.innerHTML = '';

    const firstDayIndex = new Date(year, month - 1, 1).getDay();
    const totalDays = new Date(year, month, 0).getDate();
    const prevMonthDays = new Date(year, month - 1, 0).getDate();

    const todayStr = new Date().toISOString().split('T')[0];

    // Render preceding month days
    for (let i = firstDayIndex - 1; i >= 0; i--) {
        const dayNum = prevMonthDays - i;
        body.appendChild(createDayCell(dayNum, true));
    }

    // Render current month days
    for (let d = 1; d <= totalDays; d++) {
        const dateStr = `${year}-${String(month).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const dayEvents = events.filter(e => e.event_date === dateStr);
        const isToday = dateStr === todayStr;

        const cell = createDayCell(d, false, isToday, dayEvents, dateStr);
        body.appendChild(cell);
    }

    // Render remaining days for complete 7-column grid
    const totalCells = firstDayIndex + totalDays;
    const remainingCells = (7 - (totalCells % 7)) % 7;
    for (let j = 1; j <= remainingCells; j++) {
        body.appendChild(createDayCell(j, true));
    }
}

function createDayCell(dayNum, isOtherMonth, isToday = false, dayEvents = [], dateStr = '') {
    const div = document.createElement('div');
    div.className = `calendar-day-cell ${isOtherMonth ? 'other-month' : ''} ${isToday ? 'today-cell' : ''}`;
    
    let html = `<div class="day-number">${dayNum}</div>`;

    if (dayEvents.length > 0) {
        html += `<div class="day-events-wrapper">`;
        dayEvents.forEach(evt => {
            let badgeStyle = 'background: #e3f2fd; color: #1976d2;';
            if (evt.event_type === 'Watering') badgeStyle = 'background: rgba(79, 195, 247, 0.2); color: #0288d1;';
            else if (evt.event_type === 'Fertilizing') badgeStyle = 'background: rgba(129, 199, 132, 0.2); color: #2e7d32;';
            else if (evt.event_type === 'Pruning') badgeStyle = 'background: rgba(255, 183, 77, 0.2); color: #ef6c00;';
            else if (evt.event_type === 'Repotting') badgeStyle = 'background: rgba(186, 104, 200, 0.2); color: #7b1fa2;';
            else if (evt.event_type === 'Harvesting') badgeStyle = 'background: rgba(239, 83, 80, 0.2); color: #c62828;';

            if (evt.status === 'Completed') badgeStyle += ' text-decoration: line-through; opacity: 0.75;';

            html += `
                <div class="calendar-event-badge" style="${badgeStyle}" onclick="editEvent(${evt.id})" title="${escapeHtml(evt.title)} - ${evt.status}">
                    <i class="fa-solid fa-circle" style="font-size: 6px; margin-right: 4px;"></i>
                    ${escapeHtml(evt.title)}
                </div>`;
        });
        html += `</div>`;
    }

    div.innerHTML = html;
    if (!isOtherMonth && dateStr) {
        div.onclick = (e) => {
            if (e.target.classList.contains('calendar-event-badge')) return;
            openAddEventModal(dateStr);
        };
    }
    return div;
}

function renderEventTable(items) {
    const tbody = document.getElementById('eventListTableBody');
    if (!items || items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">No scheduled events for this month.</td></tr>';
        return;
    }

    tbody.innerHTML = items.map(item => {
        let statusBadge = 'badge-primary';
        if (item.status === 'Completed') statusBadge = 'badge-success';
        else if (item.status === 'Cancelled') statusBadge = 'badge-danger';

        return `
            <tr>
                <td><strong>${formatDate(item.event_date)}</strong><br><span style="font-size: 0.8rem; color: var(--text-secondary);">${item.event_time ? item.event_time.substring(0,5) : ''}</span></td>
                <td><strong>${escapeHtml(item.title)}</strong></td>
                <td><span class="badge badge-info">${escapeHtml(item.event_type)}</span></td>
                <td>
                    <span class="badge ${statusBadge}" style="cursor: pointer;" onclick="toggleEventStatus(${item.id}, '${item.status}')" title="Click to toggle status">
                        ${item.status}
                    </span>
                </td>
                <td>${escapeHtml(item.notes || 'N/A')}</td>
                <td>
                    <div style="display: flex; gap: 6px;">
                        <button class="btn btn-sm btn-outline" onclick="editEvent(${item.id})"><i class="fa-solid fa-pen"></i> Edit</button>
                        <button class="btn btn-sm btn-danger-outline" onclick="deleteEvent(${item.id})"><i class="fa-solid fa-trash"></i></button>
                    </div>
                </td>
            </tr>`;
    }).join('');
}

function openAddEventModal(presetDate = '') {
    document.getElementById('eventForm').reset();
    document.getElementById('event_id').value = '';
    if (presetDate) document.getElementById('event_date').value = presetDate;
    document.getElementById('eventModalTitle').innerHTML = '<i class="fa-solid fa-calendar-plus"></i> Schedule Gardening Event';
    document.getElementById('eventModal').classList.add('active');
}

function editEvent(id) {
    const item = calendarEvents.find(e => e.id == id);
    if (!item) return;

    document.getElementById('event_id').value = item.id;
    document.getElementById('event_title').value = item.title;
    document.getElementById('event_type').value = item.event_type;
    document.getElementById('event_status').value = item.status;
    document.getElementById('event_date').value = item.event_date;
    document.getElementById('event_time').value = item.event_time ? item.event_time.substring(0, 5) : '09:00';
    document.getElementById('event_notes').value = item.notes || '';

    document.getElementById('eventModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Edit Gardening Event';
    document.getElementById('eventModal').classList.add('active');
}

function closeEventModal() {
    document.getElementById('eventModal').classList.remove('active');
}

function handleEventSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('eventForm');
    const formData = new FormData(form);
    const id = document.getElementById('event_id').value;
    const action = id ? 'edit_calendar_event' : 'add_calendar_event';

    fetch(`api/api_main.php?action=${action}`, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                closeEventModal();
                loadCalendarEvents();
            } else {
                alert(res.message);
            }
        });
}

function toggleEventStatus(id, currentStatus) {
    const newStatus = currentStatus === 'Scheduled' ? 'Completed' : (currentStatus === 'Completed' ? 'Cancelled' : 'Scheduled');
    const formData = new FormData();
    formData.append('id', id);
    formData.append('status', newStatus);

    fetch('api/api_main.php?action=update_event_status', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadCalendarEvents();
            } else {
                alert(res.message);
            }
        });
}

function deleteEvent(id) {
    if (!confirm('Are you sure you want to delete this event?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_calendar_event', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadCalendarEvents();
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
</script>

<?php include_once 'includes/footer.php'; ?>
