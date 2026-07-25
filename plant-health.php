<?php
/**
 * GreenLeaf - Plant Health Module
 */
require_once 'config/db.php';
include_once 'includes/header.php';
?>

<div class="container section">
    <!-- Header Banner -->
    <div class="module-header-banner">
        <div>
            <span class="badge badge-danger"><i class="fa-solid fa-heart-pulse"></i> MODULE 3</span>
            <h1 class="page-title">Plant Health &amp; Recovery Tracker</h1>
            <p class="page-subtitle">Record symptoms, diagnose diseases, obtain targeted treatment recommendations, and track recovery timelines.</p>
        </div>
        <button class="btn btn-primary" onclick="openAddHealthModal()">
            <i class="fa-solid fa-plus"></i> Record Health Log
        </button>
    </div>

    <!-- Filter & Search Controls -->
    <div class="filter-bar">
        <div class="search-input-wrapper">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" id="healthSearchInput" class="form-control" placeholder="Search plant name, symptoms, or disease name..." oninput="filterHealthRecords()">
        </div>

        <div class="filter-group">
            <select id="healthStatusFilter" class="form-control" onchange="filterHealthRecords()">
                <option value="">All Health Statuses</option>
                <option value="Needs Attention">Needs Attention</option>
                <option value="Sick">Sick</option>
                <option value="Recovering">Recovering</option>
                <option value="Cured">Cured / Healthy</option>
            </select>
        </div>
    </div>

    <!-- Health Cards Grid -->
    <div id="healthRecordsGrid" class="cards-grid">
        <div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><p>Loading health logs...</p></div>
    </div>
</div>

<!-- ==========================================================================
     MODAL: ADD / EDIT HEALTH RECORD
     ========================================================================== -->
<div id="healthModal" class="modal">
    <div class="modal-content" style="max-width: 650px;">
        <div class="modal-header">
            <h3 id="healthModalTitle"><i class="fa-solid fa-heart-pulse"></i> Record Plant Health Issue</h3>
            <button class="modal-close" onclick="closeHealthModal()">&times;</button>
        </div>
        <form id="healthForm" onsubmit="handleHealthSubmit(event)">
            <input type="hidden" id="health_id" name="id">

            <div class="form-row">
                <div class="form-group">
                    <label for="health_plant_name">Plant Name *</label>
                    <input type="text" id="health_plant_name" name="plant_name" class="form-control" placeholder="e.g. Living Room Monstera" required>
                </div>

                <div class="form-group">
                    <label for="health_status">Current Status *</label>
                    <select id="health_status" name="health_status" class="form-control" required>
                        <option value="Needs Attention">Needs Attention</option>
                        <option value="Sick">Sick</option>
                        <option value="Recovering">Recovering</option>
                        <option value="Cured">Cured / Healthy</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="health_disease_name">Disease / Issue Name</label>
                    <input type="text" id="health_disease_name" name="disease_name" class="form-control" placeholder="e.g. Root Rot, Leaf Spot, Mealybugs">
                </div>

                <div class="form-group">
                    <label for="health_logged_date">Logged Date</label>
                    <input type="date" id="health_logged_date" name="logged_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="health_symptoms">Observed Symptoms *</label>
                <textarea id="health_symptoms" name="symptoms" class="form-control" rows="3" placeholder="Describe symptoms: e.g. Yellow leaves with brown crispy spots, wilting stems, white powdery residue..." required></textarea>
            </div>

            <div class="form-group">
                <label for="health_treatment">Treatment Recommendations</label>
                <textarea id="health_treatment" name="treatment_recommendations" class="form-control" rows="3" placeholder="e.g. Spray copper fungicide weekly, trim damaged foliage, unpot and prune mushy roots..."></textarea>
            </div>

            <div class="form-group">
                <label for="health_care_instructions">Care &amp; Prevention Instructions</label>
                <textarea id="health_care_instructions" name="care_instructions" class="form-control" rows="2" placeholder="e.g. Allow soil to dry completely, ensure good airflow around pot..."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeHealthModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Health Log</button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================================================
     MODAL: ADD RECOVERY LOG ENTRY
     ========================================================================== -->
<div id="recoveryModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fa-solid fa-notes-medical"></i> Add Recovery Progress Log</h3>
            <button class="modal-close" onclick="closeRecoveryModal()">&times;</button>
        </div>
        <form id="recoveryForm" onsubmit="handleRecoverySubmit(event)">
            <input type="hidden" id="recovery_health_record_id" name="health_record_id">

            <div class="form-group">
                <label for="recovery_status">Updated Plant Status</label>
                <select id="recovery_status" name="status" class="form-control">
                    <option value="Recovering">Recovering (Progressing well)</option>
                    <option value="Needs Attention">Needs Attention</option>
                    <option value="Sick">Sick</option>
                    <option value="Cured">Cured (Fully recovered)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="recovery_notes">Progress &amp; Treatment Update Notes *</label>
                <textarea id="recovery_notes" name="update_notes" class="form-control" rows="4" placeholder="e.g. Applied second round of neem oil. No new spots appeared over the last 5 days!" required></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeRecoveryModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Record Recovery Log</button>
            </div>
        </form>
    </div>
</div>

<script>
let allHealthRecords = [];

document.addEventListener('DOMContentLoaded', () => {
    loadHealthRecords();
});

function loadHealthRecords() {
    fetch('api/api_main.php?action=get_health_records')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                allHealthRecords = res.data;
                renderHealthRecords(allHealthRecords);
            }
        });
}

function filterHealthRecords() {
    const q = document.getElementById('healthSearchInput').value.toLowerCase();
    const status = document.getElementById('healthStatusFilter').value;

    const filtered = allHealthRecords.filter(item => {
        const matchQ = item.plant_name.toLowerCase().includes(q) || 
                       (item.symptoms && item.symptoms.toLowerCase().includes(q)) || 
                       (item.disease_name && item.disease_name.toLowerCase().includes(q));
        const matchStatus = status === '' || item.health_status === status;
        return matchQ && matchStatus;
    });

    renderHealthRecords(filtered);
}

function renderHealthRecords(items) {
    const container = document.getElementById('healthRecordsGrid');
    if (!items || items.length === 0) {
        container.innerHTML = `
            <div class="empty-state-card" style="grid-column: 1 / -1;">
                <i class="fa-solid fa-heart-pulse fa-3x" style="color: var(--text-muted); margin-bottom: 15px;"></i>
                <h3>No Plant Health Logs Found</h3>
                <p>Click 'Record Health Log' above to track plant symptoms and treatment guide sheets.</p>
            </div>`;
        return;
    }

    container.innerHTML = items.map(item => {
        let badgeClass = 'badge-warning';
        if (item.health_status === 'Sick') badgeClass = 'badge-danger';
        else if (item.health_status === 'Recovering') badgeClass = 'badge-info';
        else if (item.health_status === 'Cured') badgeClass = 'badge-success';

        const logs = item.recovery_logs || [];

        return `
            <div class="glass-card plant-card" style="display: flex; flex-direction: column;">
                <div class="card-content" style="flex: 1; padding: 22px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                        <div>
                            <span class="badge ${badgeClass}">${escapeHtml(item.health_status)}</span>
                            <h3 class="card-title" style="margin-top: 8px;">${escapeHtml(item.plant_name)}</h3>
                        </div>
                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><i class="fa-regular fa-calendar"></i> ${formatDate(item.logged_date)}</span>
                    </div>

                    ${item.disease_name ? `<p style="font-size: 0.9rem; font-weight: 700; color: #d32f2f; margin-bottom: 10px;"><i class="fa-solid fa-bug"></i> Disease: ${escapeHtml(item.disease_name)}</p>` : ''}

                    <div style="background: rgba(0,0,0,0.02); padding: 12px; border-radius: var(--border-radius-sm); margin-bottom: 15px; border-left: 3px solid #ffb74d;">
                        <h4 style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 4px;">Symptoms</h4>
                        <p style="font-size: 0.9rem; color: var(--text-primary);">${escapeHtml(item.symptoms)}</p>
                    </div>

                    ${item.treatment_recommendations ? `
                    <div style="background: rgba(46, 125, 50, 0.05); padding: 12px; border-radius: var(--border-radius-sm); margin-bottom: 15px; border-left: 3px solid var(--accent-green);">
                        <h4 style="font-size: 0.85rem; color: var(--primary-green); text-transform: uppercase; margin-bottom: 4px;"><i class="fa-solid fa-kit-medical"></i> Treatment Recommendation</h4>
                        <p style="font-size: 0.88rem; white-space: pre-line; color: var(--text-primary);">${escapeHtml(item.treatment_recommendations)}</p>
                    </div>` : ''}

                    <!-- Recovery Timeline Logs -->
                    <div style="margin-top: 15px; margin-bottom: 15px;">
                        <h4 style="font-size: 0.85rem; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 8px;">
                            <i class="fa-solid fa-clock-rotate-left"></i> Recovery Progress History (${logs.length})
                        </h4>
                        <div style="display: flex; flex-direction: column; gap: 8px; max-height: 140px; overflow-y: auto; padding-right: 5px;">
                            ${logs.length > 0 ? logs.map(l => `
                                <div style="font-size: 0.82rem; background: #ffffff; border: 1px solid var(--glass-border); padding: 8px 10px; border-radius: 6px;">
                                    <div style="display: flex; justify-content: space-between; font-weight: 600; color: var(--primary-green); margin-bottom: 2px;">
                                        <span>Status: ${l.status}</span>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">${formatDate(l.log_date)}</span>
                                    </div>
                                    <p style="color: var(--text-secondary);">${escapeHtml(l.update_notes)}</p>
                                </div>
                            `).join('') : '<p style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">No recovery updates recorded yet.</p>'}
                        </div>
                    </div>

                    <div class="card-actions" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: auto;">
                        <button class="btn btn-sm btn-primary" onclick="openRecoveryModal(${item.id})" style="flex: 1;">
                            <i class="fa-solid fa-plus"></i> Add Progress
                        </button>
                        <button class="btn btn-sm btn-outline" onclick="editHealth(${item.id})">
                            <i class="fa-solid fa-pen"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger-outline" onclick="deleteHealth(${item.id})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>`;
    }).join('');
}

function openAddHealthModal() {
    document.getElementById('healthForm').reset();
    document.getElementById('health_id').value = '';
    document.getElementById('healthModalTitle').innerHTML = '<i class="fa-solid fa-heart-pulse"></i> Record Plant Health Issue';
    document.getElementById('healthModal').classList.add('active');
}

function editHealth(id) {
    const item = allHealthRecords.find(h => h.id == id);
    if (!item) return;

    document.getElementById('health_id').value = item.id;
    document.getElementById('health_plant_name').value = item.plant_name;
    document.getElementById('health_status').value = item.health_status;
    document.getElementById('health_disease_name').value = item.disease_name || '';
    document.getElementById('health_logged_date').value = item.logged_date || '';
    document.getElementById('health_symptoms').value = item.symptoms || '';
    document.getElementById('health_treatment').value = item.treatment_recommendations || '';
    document.getElementById('health_care_instructions').value = item.care_instructions || '';

    document.getElementById('healthModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Edit Health Record';
    document.getElementById('healthModal').classList.add('active');
}

function closeHealthModal() {
    document.getElementById('healthModal').classList.remove('active');
}

function handleHealthSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('healthForm');
    const formData = new FormData(form);
    const id = document.getElementById('health_id').value;
    const action = id ? 'edit_health_record' : 'add_health_record';

    fetch(`api/api_main.php?action=${action}`, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                closeHealthModal();
                loadHealthRecords();
            } else {
                alert(res.message);
            }
        });
}

function openRecoveryModal(healthRecordId) {
    document.getElementById('recoveryForm').reset();
    document.getElementById('recovery_health_record_id').value = healthRecordId;
    document.getElementById('recoveryModal').classList.add('active');
}

function closeRecoveryModal() {
    document.getElementById('recoveryModal').classList.remove('active');
}

function handleRecoverySubmit(e) {
    e.preventDefault();
    const form = document.getElementById('recoveryForm');
    const formData = new FormData(form);

    fetch('api/api_main.php?action=add_recovery_log', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                closeRecoveryModal();
                loadHealthRecords();
            } else {
                alert(res.message);
            }
        });
}

function deleteHealth(id) {
    if (!confirm('Are you sure you want to delete this health log?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_health_record', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadHealthRecords();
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
