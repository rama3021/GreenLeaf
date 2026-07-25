<?php
/**
 * GreenLeaf - My Plants Module
 */
require_once 'config/db.php';
include_once 'includes/header.php';
?>

<div class="container section">
    <!-- Header Banner -->
    <div class="module-header-banner">
        <div>
            <span class="badge badge-primary"><i class="fa-solid fa-seedling"></i> MODULE 2</span>
            <h1 class="page-title">My Garden &amp; Plants Inventory</h1>
            <p class="page-subtitle">Manage all your personal plants, track room locations, edit details, update health status, and upload custom images.</p>
        </div>
        <button class="btn btn-primary" onclick="openAddPlantModal()">
            <i class="fa-solid fa-plus"></i> Add New Plant
        </button>
    </div>

    <!-- Filter & Search Controls -->
    <div class="filter-bar">
        <div class="search-input-wrapper">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" id="plantSearchInput" class="form-control" placeholder="Search plant name, room location, or notes..." oninput="filterPlants()">
        </div>

        <div class="filter-group">
            <select id="plantCategoryFilter" class="form-control" onchange="filterPlants()">
                <option value="">All Categories</option>
            </select>

            <select id="plantHealthFilter" class="form-control" onchange="filterPlants()">
                <option value="">All Health Statuses</option>
                <option value="Healthy">Healthy</option>
                <option value="Needs Attention">Needs Attention</option>
                <option value="Sick">Sick</option>
                <option value="Recovering">Recovering</option>
            </select>
        </div>
    </div>

    <!-- My Plants Cards Grid -->
    <div id="myPlantsGrid" class="cards-grid">
        <div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><p>Loading your plants...</p></div>
    </div>
</div>

<!-- ==========================================================================
     MODAL: ADD / EDIT MY PLANT
     ========================================================================== -->
<div id="plantModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="plantModalTitle"><i class="fa-solid fa-seedling"></i> Add New Plant</h3>
            <button class="modal-close" onclick="closePlantModal()">&times;</button>
        </div>
        <form id="plantForm" onsubmit="handlePlantSubmit(event)" enctype="multipart/form-data">
            <input type="hidden" id="plant_id" name="id">

            <div class="form-row">
                <div class="form-group">
                    <label for="plant_name">Plant Name *</label>
                    <input type="text" id="plant_name" name="name" class="form-control" placeholder="e.g. Living Room Monstera" required>
                </div>

                <div class="form-group">
                    <label for="plant_category_id">Category</label>
                    <select id="plant_category_id" name="category_id" class="form-control">
                        <option value="">Select Category...</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="plant_location">Room Location</label>
                    <input type="text" id="plant_location" name="location" class="form-control" placeholder="e.g. Living Room Window, Balcony">
                </div>

                <div class="form-group">
                    <label for="plant_watering_schedule">Watering Schedule</label>
                    <input type="text" id="plant_watering_schedule" name="watering_schedule" class="form-control" placeholder="e.g. Weekly, Every 3 days">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="plant_health_status">Health Status</label>
                    <select id="plant_health_status" name="health_status" class="form-control">
                        <option value="Healthy">Healthy</option>
                        <option value="Needs Attention">Needs Attention</option>
                        <option value="Sick">Sick</option>
                        <option value="Recovering">Recovering</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="plant_image_url">Image URL (Optional)</label>
                    <input type="url" id="plant_image_url" name="image_url" class="form-control" placeholder="https://example.com/plant.jpg">
                </div>
            </div>

            <div class="form-group">
                <label for="plant_image_file">Or Upload Image File</label>
                <input type="file" id="plant_image_file" name="image_file" class="form-control" accept="image/*">
            </div>

            <div class="form-group">
                <label for="plant_notes">Notes &amp; Care Details</label>
                <textarea id="plant_notes" name="notes" class="form-control" rows="3" placeholder="e.g. Pruned in spring, likes humid ambient misting."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closePlantModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Plant</button>
            </div>
        </form>
    </div>
</div>

<script>
let allUserPlants = [];
let categoriesList = [];

document.addEventListener('DOMContentLoaded', () => {
    loadCategories();
    loadMyPlants();
});

function loadCategories() {
    fetch('api/api_plants.php?action=get_categories')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                categoriesList = res.data;
                const selectFilter = document.getElementById('plantCategoryFilter');
                const selectForm = document.getElementById('plant_category_id');

                selectFilter.innerHTML = '<option value="">All Categories</option>' + 
                    categoriesList.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
                selectForm.innerHTML = '<option value="">Select Category...</option>' + 
                    categoriesList.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
            }
        });
}

function loadMyPlants() {
    fetch('api/api_main.php?action=get_my_plants')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                allUserPlants = res.data;
                renderMyPlants(allUserPlants);
            }
        });
}

function filterPlants() {
    const q = document.getElementById('plantSearchInput').value.toLowerCase();
    const catId = document.getElementById('plantCategoryFilter').value;
    const health = document.getElementById('plantHealthFilter').value;

    const filtered = allUserPlants.filter(item => {
        const matchQ = item.name.toLowerCase().includes(q) || 
                       (item.location && item.location.toLowerCase().includes(q)) || 
                       (item.notes && item.notes.toLowerCase().includes(q));
        const matchCat = catId === '' || item.category_id == catId;
        const matchHealth = health === '' || item.health_status === health;
        return matchQ && matchCat && matchHealth;
    });

    renderMyPlants(filtered);
}

function renderMyPlants(items) {
    const container = document.getElementById('myPlantsGrid');
    if (!items || items.length === 0) {
        container.innerHTML = `
            <div class="empty-state-card" style="grid-column: 1 / -1;">
                <i class="fa-solid fa-leaf fa-3x" style="color: var(--text-muted); margin-bottom: 15px;"></i>
                <h3>No Plants Saved in Your Garden</h3>
                <p>Click 'Add New Plant' above to register a plant with photos and care notes.</p>
            </div>`;
        return;
    }

    container.innerHTML = items.map(item => {
        const image = item.image_path || 'https://images.unsplash.com/photo-1593691509543-c55fb32e7355?auto=format&fit=crop&w=600&q=80';
        let healthBadgeClass = 'badge-success';
        if (item.health_status === 'Needs Attention') healthBadgeClass = 'badge-warning';
        else if (item.health_status === 'Sick') healthBadgeClass = 'badge-danger';
        else if (item.health_status === 'Recovering') healthBadgeClass = 'badge-info';

        return `
            <div class="glass-card plant-card">
                <div class="card-image-wrapper">
                    <img src="${image}" alt="${escapeHtml(item.name)}" class="card-image">
                    <span class="badge ${healthBadgeClass}" style="position: absolute; top: 12px; right: 12px;">
                        <i class="fa-solid fa-heart-pulse"></i> ${item.health_status || 'Healthy'}
                    </span>
                    <span class="badge badge-primary" style="position: absolute; top: 12px; left: 12px;">
                        ${escapeHtml(item.category_name || 'Plant')}
                    </span>
                </div>

                <div class="card-content">
                    <h3 class="card-title">${escapeHtml(item.name)}</h3>
                    
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 6px;">
                        <i class="fa-solid fa-location-dot" style="color: var(--accent-green); margin-right: 5px;"></i> Location: <strong>${escapeHtml(item.location || 'Indoor')}</strong>
                    </p>

                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 15px;">
                        <i class="fa-solid fa-droplet" style="color: #4fc3f7; margin-right: 5px;"></i> Schedule: <strong>${escapeHtml(item.watering_schedule || 'Weekly')}</strong>
                    </p>

                    ${item.notes ? `<p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 15px; background: rgba(0,0,0,0.02); padding: 8px 12px; border-radius: 6px;">"${escapeHtml(item.notes)}"</p>` : ''}

                    <div class="card-actions" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: auto;">
                        <a href="water-reminder.php" class="btn btn-sm btn-outline" style="flex: 1; text-align: center;">
                            <i class="fa-solid fa-droplet"></i> Reminder
                        </a>
                        <a href="growth-tracker.php" class="btn btn-sm btn-outline" style="flex: 1; text-align: center;">
                            <i class="fa-solid fa-chart-line"></i> Growth
                        </a>
                        <button class="btn btn-sm btn-secondary" onclick="editPlant(${item.id})">
                            <i class="fa-solid fa-pen"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger-outline" onclick="deletePlant(${item.id})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>`;
    }).join('');
}

function openAddPlantModal() {
    document.getElementById('plantForm').reset();
    document.getElementById('plant_id').value = '';
    document.getElementById('plantModalTitle').innerHTML = '<i class="fa-solid fa-seedling"></i> Add New Plant';
    document.getElementById('plantModal').classList.add('active');
}

function editPlant(id) {
    const item = allUserPlants.find(p => p.id == id);
    if (!item) return;

    document.getElementById('plant_id').value = item.id;
    document.getElementById('plant_name').value = item.name;
    document.getElementById('plant_category_id').value = item.category_id || '';
    document.getElementById('plant_location').value = item.location || '';
    document.getElementById('plant_watering_schedule').value = item.watering_schedule || '';
    document.getElementById('plant_health_status').value = item.health_status || 'Healthy';
    document.getElementById('plant_image_url').value = item.image_path || '';
    document.getElementById('plant_notes').value = item.notes || '';

    document.getElementById('plantModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Edit Plant Details';
    document.getElementById('plantModal').classList.add('active');
}

function closePlantModal() {
    document.getElementById('plantModal').classList.remove('active');
}

function handlePlantSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('plantForm');
    const formData = new FormData(form);
    const id = document.getElementById('plant_id').value;
    const action = id ? 'edit_my_plant' : 'add_my_plant';

    fetch(`api/api_main.php?action=${action}`, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                alert(res.message);
                closePlantModal();
                loadMyPlants();
            } else {
                alert(res.message);
            }
        });
}

function deletePlant(id) {
    if (!confirm('Are you sure you want to remove this plant from your garden?')) return;
    const formData = new FormData();
    formData.append('id', id);

    fetch('api/api_main.php?action=delete_my_plant', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                loadMyPlants();
            } else {
                alert(res.message);
            }
        });
}

function escapeHtml(str) {
    return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}
</script>

<?php include_once 'includes/footer.php'; ?>
