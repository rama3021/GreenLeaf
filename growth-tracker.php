<?php
/**
 * GreenLeaf - Growth Tracker Module
 */
require_once 'config/db.php';
include_once 'includes/header.php';
?>

<div class="container section">
    <!-- Header Banner -->
    <div class="module-header-banner">
        <div>
            <span class="badge badge-info"><i class="fa-solid fa-chart-line"></i> MODULE 5</span>
            <h1 class="page-title">Plant Growth &amp; Photo Journal</h1>
            <p class="page-subtitle">Track plant height (cm), leaf counts, flowering status, upload photo progress journals, and analyze growth history over time.</p>
        </div>
        <button class="btn btn-primary" onclick="openAddGrowthModal()">
            <i class="fa-solid fa-plus"></i> Add Growth Log
        </button>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group" style="width: 100%; max-width: 400px;">
            <select id="growthPlantFilter" class="form-control" onchange="loadGrowthRecords()">
                <option value="">All Saved Plants</option>
            </select>
        </div>
    </div>

    <!-- Growth Metrics Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="glass-card" style="padding: 20px; text-align: center;">
            <i class="fa-solid fa-ruler-vertical fa-2x" style="color: var(--primary-green); margin-bottom: 10px;"></i>
            <p style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase;">Latest Height</p>
            <h2 id="statLatestHeight" style="font-size: 1.8rem; margin-top: 5px; color: var(--text-primary); font-family: 'Outfit', sans-serif;">0.0 cm</h2>
        </div>
        <div class="glass-card" style="padding: 20px; text-align: center;">
            <i class="fa-solid fa-leaf fa-2x" style="color: var(--accent-green); margin-bottom: 10px;"></i>
            <p style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase;">Total Leaves</p>
            <h2 id="statLeafCount" style="font-size: 1.8rem; margin-top: 5px; color: var(--text-primary); font-family: 'Outfit', sans-serif;">0 Leaves</h2>
        </div>
        <div class="glass-card" style="padding: 20px; text-align: center;">
            <i class="fa-solid fa-clover fa-2x" style="color: #ffb74d; margin-bottom: 10px;"></i>
            <p style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase;">Flowering Status</p>
            <h2 id="statFloweringStatus" style="font-size: 1.4rem; margin-top: 5px; color: var(--text-primary); font-family: 'Outfit', sans-serif;">Not Flowering</h2>
        </div>
        <div class="glass-card" style="padding: 20px; text-align: center;">
            <i class="fa-solid fa-images fa-2x" style="color: #4fc3f7; margin-bottom: 10px;"></i>
            <p style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase;">Progress Logs</p>
            <h2 id="statTotalLogs" style="font-size: 1.8rem; margin-top: 5px; color: var(--text-primary); font-family: 'Outfit', sans-serif;">0 Logs</h2>
        </div>
    </div>

    <!-- Timeline & Photo Journal Cards Grid -->
    <div id="growthLogsGrid" class="cards-grid">
        <div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><p>Loading growth logs...</p></div>
    </div>
</div>

<!-- ==========================================================================
     MODAL: ADD / EDIT GROWTH LOG
     ========================================================================== -->
<div id="growthModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="growthModalTitle"><i class="fa-solid fa-chart-line"></i> Record Growth Measurement</h3>
            <button class="modal-close" onclick="closeGrowthModal()">&times;</button>
        </div>
        <form id="growthForm" onsubmit="handleGrowthSubmit(event)" enctype="multipart/form-data">
            <input type="hidden" id="growth_id" name="id">

            <div class="form-row">
                <div class="form-group">
                    <label for="growth_user_plant_id">Select Plant *</label>
                    <select id="growth_user_plant_id" name="user_plant_id" class="form-control" required>
                        <option value="">Select Plant...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="growth_record_date">Record Date *</label>
                    <input type="date" id="growth_record_date" name="record_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="growth_height_cm">Height (cm) *</label>
                    <input type="number" step="0.1" id="growth_height_cm" name="height_cm" class="form-control" placeholder="e.g. 54.5" required>
                </div>

                <div class="form-group">
                    <label for="growth_leaf_count">Leaf Count</label>
                    <input type="number" id="growth_leaf_count" name="leaf_count" class="form-control" placeholder="e.g. 8">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="growth_flowering_status">Flowering Status</label>
                    <select id="growth_flowering_status" name="flowering_status" class="form-control">
                        <option value="Not Flowering">Not Flowering</option>
                        <option value="Budding">Budding</option>
                        <option value="In Bloom">In Bloom</option>
                        <option value="Faded">Faded</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="growth_image_url">Progress Image URL (Optional)</label>
                    <input type="url" id="growth_image_url" name="progress_image_url" class="form-control" placeholder="https://example.com/photo.jpg">
                </div>
            </div>

            <div class="form-group">
                <label for="growth_image_file">Or Upload Progress Photo</label>
                <input type="file" id="growth_image_file" name="progress_image_file" class="form-control" accept="image/*">
            </div>

            <div class="form-group">
                <label for="growth_notes">Growth Notes &amp; Observations</label>
                <textarea id="growth_notes" name="notes" class="form-control" rows="3" placeholder="e.g. Stem thickened significantly; 2 new leaves opened up."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeGrowthModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Growth Log</button>
            </div>
        </form>
    </div>
</div>

<script>
let allGrowthRecords = [];

document.addEventListener('DOMContentLoaded', () => {
    loadUserPlantOptions();
    loadGrowthRecords();
});

function loadUserPlantOptions() {
    fetch('api/api_main.php?action=get_my_plants')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const selectFilter = document.getElementById('growthPlantFilter');
                const selectForm = document.getElementById('growth_user_plant_id');

                selectFilter.innerHTML = '<option value="">All Saved Plants</option>' + 
                    res.data.map(p => `<option value="${p.id}">${escapeHtml(p.name)}</option>`).join('');
                selectForm.innerHTML = '<option value="">Select Plant...</option>' + 
                    res.data.map(p => `<option value="${p.id}">${escapeHtml(p.name)}</option>`).join('');
            }
        });
}

function loadGrowthRecords() {
    const plantId = document.getElementById('growthPlantFilter').value;
    fetch(`api/api_main.php?action=get_growth_records&user_plant_id=${plantId}`)
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                allGrowthRecords = res.data;
                updateStats(allGrowthRecords);
                renderGrowthLogs(allGrowthRecords);
            }
        });
}

function updateStats(items) {
    if (!items || items.length === 0) {
        document.getElementById('statLatestHeight').innerText = '0.0 cm';
        document.getElementById('statLeafCount').innerText = '0 Leaves';
        document.getElementById('statFloweringStatus').innerText = 'N/A';
        document.getElementById('statTotalLogs').innerText = '0 Logs';
        return;
    }

    const latest = items[items.length - 1];
    document.getElementById('statLatestHeight').innerText = `${latest.height_cm} cm`;
    document.getElementById('statLeafCount').innerText = `${latest.leaf_count} Leaves`;
    document.getElementById('statFloweringStatus').innerText = latest.flowering_status;
    document.getElementById('statTotalLogs').innerText = `${items.length} Logs`;
}

function renderGrowthLogs(items) {
    const container = document.getElementById('growthLogsGrid');
    if (!items || items.length === 0) {
        container.innerHTML = `
            <div class="empty-state-card" style="grid-column: 1 / -1;">
                <i class="fa-solid fa-chart-line fa-3x" style="color: var(--text-muted); margin-bottom: 15px;"></i>
                <h3>No Growth Journal Records Found</h3>
                <p>Click 'Add Growth Log' above to record heights, leaf counts, and upload progress photos over time.</p>
            </div>`;
        return;
    }

    // Render in reverse chronological order for progress timeline
    const sorted = [...items].reverse();

    container.innerHTML = sorted.map(item => {
        const image = item.progress_image_path || item.plant_cover || 'https://images.unsplash.com/photo-1614594975525-e45190c55d0b?auto=format&fit=crop&w=600&q=80';

        return `
            <div class="glass-card plant-card">
                <div class="card-image-wrapper">
                    <img src="${image}" alt="Progress Image" class="card-image">
                    <span class="badge badge-info" style="position: absolute; top: 12px; right: 12px;">
                        <i class="fa-regular fa-calendar"></i> ${formatDate(item.record_date)}
                    </span>
                </div>

                <div class="card-content">
                    <h3 class="card-title">${escapeHtml(item.plant_name || 'Plant')}</h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px; background: rgba(46,125,50,0.05); padding: 12px; border-radius: var(--border-radius-sm);">
                        <div>
                            <span style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase;">Height</span>
                            <h4 style="font-size: 1.1rem; color: var(--primary-green);">${item.height_cm} cm</h4>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase;">Leaves</span>
                            <h4 style="font-size: 1.1rem; color: var(--primary-green);">${item.leaf_count} Leaves</h4>
                        </div>
                    </div>

                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 12px;">
                        <i class="fa-solid fa-clover" style="color: #ffb74d; margin-right: 5px;"></i> Flowering: <strong>${escapeHtml(item.flowering_status)}</strong>
                    </p>

                    ${item.notes ? `<p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 15px; font-style: italic;">"${escapeHtml(item.notes)}"</p>` : ''}

                    <div class="card-actions" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: auto;">
                        <button class="btn btn-sm btn-outline" onclick="editGrowth(${item.id})" style="flex: 1;">
                            <i class="fa-solid fa-pen"></i> Edit Log
                        </button>
                        <button class="btn btn-sm btn-danger-outline" onclick="deleteGrowth(${item.id})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>`;
    }).join('');
}

function openAddGrowthModal() {
    document.getElementById('growthForm').reset();
    document.getElementById('growth_id').value = '';
    document.getElementById('growthModalTitle').innerHTML = '<i class="fa-solid fa-chart-line"></i> Record Growth Measurement';
    document.getElementById('growthModal').classList.add('active');
}

function editGrowth(id) {
    const item = allGrowthRecords.find(g => g.id == id);
    if (!item) return;

    document.getElementById('growth_id').value = item.id;
    document.getElementById('growth_user_plant_id').value = item.user_plant_id || '';
    document.getElementById('growth_record_date').value = item.record_date;
    document.getElementById('growth_height_cm').value = item.height_cm;
    document.getElementById('growth_leaf_count').value = item.leaf_count;
    document.getElementById('growth_flowering_status').value = item.flowering_status;
    document.getElementById('growth_image_url').value = item.progress_image_path || '';
    document.getElementById('growth_notes').value = item.notes || '';

    document.getElementById('growthModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Edit Growth Log';
    document.getElementById('growthModal').classList.add('active');
}

function closeGrowthModal() {
    document.getElementById('growthModal').classList.remove('active');
}

function handleGrowthSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('growthForm');
    const formData = new FormData(form);
    const id = document.getElementById('growth_id').value;
    const action = id ? 'edit_growth_record' : 'add_growth_record';

    fetch(`api/api_main.php?action=${action}`, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                closeGrowthModal();
                loadGrowthRecords();
            } else {
                alert(res.message);
            }
        });
}

function deleteGrowth(id) {
    if (!confirm('Are you sure you want to delete this growth record?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_growth_record', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadGrowthRecords();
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
