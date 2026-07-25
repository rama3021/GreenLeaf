<?php
/**
 * GreenLeaf - Plant Library (Public Exploration Interface)
 */
require_once 'config/db.php';
include_once 'includes/header.php';
?>

<section class="section-alt" style="padding-top: calc(var(--header-height) + 40px); min-height: 100vh;">
    <div style="max-width: 1300px; margin: 0 auto;">
        
        <!-- Header -->
        <div class="section-header" style="margin-bottom: 40px;">
            <span style="font-weight: 700; color: #6E8B7A; letter-spacing: 2px; text-transform: uppercase; font-size: 0.9rem;">BOTANICAL DIRECTORY</span>
            <h1 style="font-size: 3rem; color: #4A5D52; margin-top: 5px;">Plant Library</h1>
            <p style="color: #6E8B7A; font-size: 1.1rem; max-width: 650px; margin: 10px auto 0 auto;">
                Discover comprehensive plant profiles, scientific details, tailored watering schedules, sunlight requirements, and expert disease solutions.
            </p>
        </div>

        <!-- Search & Multi-Filter Control Toolbar -->
        <div class="action-bar" style="margin-bottom: 40px;">
            <div class="search-filter-wrapper">
                <!-- Search input -->
                <div class="search-box" style="flex: 2; min-width: 260px;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="public-plant-search" class="search-input" placeholder="Search by plant name or scientific name...">
                </div>

                <!-- Filter: Category -->
                <select id="public-category-filter" class="filter-select">
                    <option value="">All Categories</option>
                </select>

                <!-- Filter: Sunlight -->
                <select id="public-sunlight-filter" class="filter-select">
                    <option value="">All Sunlight</option>
                    <option value="Direct">Direct Sunlight</option>
                    <option value="Indirect">Indirect Bright Light</option>
                    <option value="Low">Low Light</option>
                    <option value="Full Sun">Full Sun</option>
                </select>

                <!-- Filter: Care Level -->
                <select id="public-care-filter" class="filter-select">
                    <option value="">All Care Levels</option>
                    <option value="Easy">Easy Care</option>
                    <option value="Medium">Medium Care</option>
                    <option value="Hard">Hard Care</option>
                </select>
            </div>
        </div>

        <!-- Plant Cards Grid -->
        <div class="features-grid" id="public-plants-grid" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px;">
            <div style="grid-column: 1 / -1; text-align: center; padding: 60px;">
                <i class="fa-solid fa-spinner fa-spin fa-3x" style="color: #6E8B7A;"></i>
                <p style="margin-top: 15px; color: #4A5D52; font-weight: 600;">Loading Plant Library...</p>
            </div>
        </div>

    </div>
</section>

<!-- Detailed Plant Overview & Care Guide Modal -->
<div class="modal-overlay" id="publicPlantDetailModal">
    <div class="modal-container" style="max-width: 850px;">
        <div class="modal-header">
            <h3 id="publicModalPlantTitle"><i class="fa-solid fa-leaf"></i> Plant Details</h3>
            <button class="close-modal" data-modal="publicPlantDetailModal">&times;</button>
        </div>
        <div class="modal-body" id="publicModalBody">
            <!-- Dynamic content loaded via JS -->
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    loadPublicCategories();
    loadPublicPlants();
    initPublicSearchAndFilters();
});

let publicPlants = [];

async function loadPublicCategories() {
    try {
        const res = await fetch('api/api_plants.php?action=get_categories');
        const data = await res.json();
        if (data.status === 'success') {
            const select = document.getElementById('public-category-filter');
            if (select) {
                select.innerHTML = '<option value="">All Categories</option>' +
                    data.data.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
            }
        }
    } catch(e) {}
}

async function loadPublicPlants() {
    const q = document.getElementById('public-plant-search')?.value || '';
    const cat = document.getElementById('public-category-filter')?.value || '';
    const sun = document.getElementById('public-sunlight-filter')?.value || '';
    const care = document.getElementById('public-care-filter')?.value || '';

    const grid = document.getElementById('public-plants-grid');
    grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 60px;"><i class="fa-solid fa-spinner fa-spin fa-3x" style="color: #6E8B7A;"></i><p style="margin-top:15px; color:#4A5D52;">Loading Plant Library...</p></div>';

    try {
        const url = `api/api_plants.php?action=get_plants&q=${encodeURIComponent(q)}&category_id=${encodeURIComponent(cat)}&sunlight=${encodeURIComponent(sun)}&care_level=${encodeURIComponent(care)}`;
        const res = await fetch(url);
        const data = await res.json();

        if (data.status === 'success') {
            publicPlants = data.data;
            renderPublicPlantsGrid(publicPlants);
        }
    } catch(e) {
        grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #c62828;">Failed to load plants from database.</div>';
    }
}

function renderPublicPlantsGrid(plants) {
    const grid = document.getElementById('public-plants-grid');
    if (!grid) return;

    if (plants.length === 0) {
        grid.innerHTML = `
            <div style="grid-column: 1 / -1; text-align: center; padding: 60px; background: #ffffff; border-radius: var(--border-radius-md); border: 1px solid #E6CDB5;">
                <i class="fa-solid fa-seedling fa-3x" style="color: #AFC1B3; margin-bottom: 15px;"></i>
                <h3 style="color: #4A5D52;">No Plants Found</h3>
                <p style="color: #6E8B7A; margin-top: 5px;">Try adjusting your search query or filter options.</p>
            </div>
        `;
        return;
    }

    grid.innerHTML = plants.map(p => {
        const imgSrc = p.image_path ? p.image_path : 'https://images.unsplash.com/photo-1545241047-6083a3684587?auto=format&fit=crop&w=600&q=80';
        const cg = p.care_guide || {};
        const careBadgeClass = p.care_level === 'Easy' ? 'badge-easy' : (p.care_level === 'Medium' ? 'badge-medium' : 'badge-hard');

        return `
            <div class="plant-card">
                <div class="plant-card-img-wrapper">
                    <img src="${escapeHtml(imgSrc)}" class="plant-card-img" alt="${escapeHtml(p.name)}" onerror="this.src='https://images.unsplash.com/photo-1545241047-6083a3684587?auto=format&fit=crop&w=600&q=80'">
                    <span class="plant-card-badge"><i class="fa-solid fa-tag"></i> ${escapeHtml(p.category_name || 'Plant')}</span>
                </div>
                <div class="plant-card-content">
                    <h3 class="plant-card-title">${escapeHtml(p.name)}</h3>
                    <p class="plant-card-scientific">${escapeHtml(p.scientific_name || '')}</p>
                    <p class="plant-card-desc">${escapeHtml(p.description || 'No description available.')}</p>
                    
                    <div class="plant-card-meta">
                        <span class="meta-item"><i class="fa-solid fa-gauge-high"></i> <strong class="${careBadgeClass}" style="padding: 2px 8px; border-radius: 10px;">${escapeHtml(p.care_level || 'Easy')}</strong></span>
                        <span class="meta-item"><i class="fa-solid fa-sun"></i> ${escapeHtml(cg.sunlight_requirement || 'Sunlight N/A')}</span>
                        <span class="meta-item"><i class="fa-solid fa-droplet"></i> ${escapeHtml(cg.watering_schedule || 'Watering N/A')}</span>
                    </div>

                    <button class="btn btn-primary" style="margin-top: 20px; width: 100%; border-radius: var(--border-radius-sm);" onclick="openPublicPlantDetail(${p.id})">
                        <i class="fa-solid fa-book-open" style="margin-right: 8px;"></i> View Details & Care Guide
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

function initPublicSearchAndFilters() {
    const searchInput = document.getElementById('public-plant-search');
    const catSelect = document.getElementById('public-category-filter');
    const sunSelect = document.getElementById('public-sunlight-filter');
    const careSelect = document.getElementById('public-care-filter');

    let timer;
    const trigger = () => {
        clearTimeout(timer);
        timer = setTimeout(loadPublicPlants, 300);
    };

    if (searchInput) searchInput.addEventListener('input', trigger);
    if (catSelect) catSelect.addEventListener('change', trigger);
    if (sunSelect) sunSelect.addEventListener('change', trigger);
    if (careSelect) careSelect.addEventListener('change', trigger);

    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('publicPlantDetailModal').classList.remove('active');
        });
    });
}

function openPublicPlantDetail(id) {
    const p = publicPlants.find(x => x.id == id);
    if (!p) return;

    const modalTitle = document.getElementById('publicModalPlantTitle');
    const modalBody = document.getElementById('publicModalBody');

    modalTitle.innerHTML = `<i class="fa-solid fa-leaf"></i> ${escapeHtml(p.name)} <span style="font-size: 0.9rem; font-style: italic; opacity: 0.8;">(${escapeHtml(p.scientific_name || '')})</span>`;

    const imgSrc = p.image_path ? p.image_path : 'https://images.unsplash.com/photo-1545241047-6083a3684587?auto=format&fit=crop&w=600&q=80';
    const cg = p.care_guide || {};
    const diseases = p.diseases || [];

    modalBody.innerHTML = `
        <div style="display: flex; gap: 25px; flex-wrap: wrap; margin-bottom: 25px;">
            <img src="${escapeHtml(imgSrc)}" style="width: 100%; max-width: 280px; height: 260px; object-fit: cover; border-radius: var(--border-radius-md); border: 2px solid #6E8B7A;" alt="${escapeHtml(p.name)}">
            <div style="flex: 1; min-width: 260px;">
                <span class="badge badge-category" style="margin-bottom: 10px;">${escapeHtml(p.category_name || 'Plant')}</span>
                <h2 style="color: #4A5D52; font-size: 1.8rem; margin: 5px 0;">${escapeHtml(p.name)}</h2>
                <p style="font-style: italic; color: #6E8B7A; margin-bottom: 15px;">${escapeHtml(p.scientific_name || '')}</p>
                <p style="color: #4A5D52; line-height: 1.6; margin-bottom: 15px;">${escapeHtml(p.description || '')}</p>
                
                <div style="background: #FFF5E7; padding: 15px; border-radius: var(--border-radius-sm); border-left: 4px solid #6E8B7A;">
                    <strong style="color: #4A5D52;"><i class="fa-solid fa-star" style="color: #6E8B7A;"></i> Key Benefits:</strong>
                    <p style="color: #6E8B7A; margin-top: 3px; font-size: 0.95rem;">${escapeHtml(p.benefits || 'N/A')}</p>
                </div>
            </div>
        </div>

        <h3 style="color: #4A5D52; margin-bottom: 15px; border-bottom: 2px solid #E6CDB5; padding-bottom: 6px;"><i class="fa-solid fa-hand-holding-droplet" style="color: #6E8B7A;"></i> Care Guide</h3>
        <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin-bottom: 25px;">
            <div style="background: #FFF5E7; padding: 12px 16px; border-radius: 10px; border: 1px solid #E6CDB5;">
                <span style="font-size: 0.8rem; color: #6E8B7A; text-transform: uppercase; font-weight: 700;">Soil Type</span>
                <p style="font-weight: 600; color: #4A5D52; margin-top: 3px;">${escapeHtml(cg.soil_type || 'N/A')}</p>
            </div>
            <div style="background: #FFF5E7; padding: 12px 16px; border-radius: 10px; border: 1px solid #E6CDB5;">
                <span style="font-size: 0.8rem; color: #6E8B7A; text-transform: uppercase; font-weight: 700;">Watering Schedule</span>
                <p style="font-weight: 600; color: #4A5D52; margin-top: 3px;"><i class="fa-solid fa-droplet" style="color: #4fc3f7;"></i> ${escapeHtml(cg.watering_schedule || 'N/A')}</p>
            </div>
            <div style="background: #FFF5E7; padding: 12px 16px; border-radius: 10px; border: 1px solid #E6CDB5;">
                <span style="font-size: 0.8rem; color: #6E8B7A; text-transform: uppercase; font-weight: 700;">Sunlight Requirement</span>
                <p style="font-weight: 600; color: #4A5D52; margin-top: 3px;"><i class="fa-solid fa-sun" style="color: #ffb74d;"></i> ${escapeHtml(cg.sunlight_requirement || 'N/A')}</p>
            </div>
            <div style="background: #FFF5E7; padding: 12px 16px; border-radius: 10px; border: 1px solid #E6CDB5;">
                <span style="font-size: 0.8rem; color: #6E8B7A; text-transform: uppercase; font-weight: 700;">Temperature Range</span>
                <p style="font-weight: 600; color: #4A5D52; margin-top: 3px;">${escapeHtml(cg.temperature_range || 'N/A')}</p>
            </div>
            <div style="background: #FFF5E7; padding: 12px 16px; border-radius: 10px; border: 1px solid #E6CDB5;">
                <span style="font-size: 0.8rem; color: #6E8B7A; text-transform: uppercase; font-weight: 700;">Humidity Level</span>
                <p style="font-weight: 600; color: #4A5D52; margin-top: 3px;">${escapeHtml(cg.humidity_level || 'N/A')}</p>
            </div>
            <div style="background: #FFF5E7; padding: 12px 16px; border-radius: 10px; border: 1px solid #E6CDB5;">
                <span style="font-size: 0.8rem; color: #6E8B7A; text-transform: uppercase; font-weight: 700;">Fertilizer Details</span>
                <p style="font-weight: 600; color: #4A5D52; margin-top: 3px;">${escapeHtml(cg.fertilizer_details || 'N/A')}</p>
            </div>
        </div>

        ${cg.pruning_instructions ? `
            <div style="background: #FFF5E7; padding: 15px; border-radius: 10px; border: 1px solid #E6CDB5; margin-bottom: 25px;">
                <strong style="color: #4A5D52;"><i class="fa-solid fa-scissors" style="color: #6E8B7A;"></i> Pruning Instructions:</strong>
                <p style="color: #6E8B7A; margin-top: 5px;">${escapeHtml(cg.pruning_instructions)}</p>
            </div>
        ` : ''}

        <h3 style="color: #4A5D52; margin-bottom: 15px; border-bottom: 2px solid #E6CDB5; padding-bottom: 6px;"><i class="fa-solid fa-bug-slash" style="color: #c62828;"></i> Common Diseases & Solutions</h3>
        ${diseases.length === 0 ? `
            <p style="color: #6E8B7A; font-style: italic;">No specific disease hazards reported for this plant.</p>
        ` : diseases.map(d => `
            <div style="background: #ffffff; padding: 20px; border-radius: var(--border-radius-sm); border: 1px solid #E6CDB5; box-shadow: var(--shadow-sm); margin-bottom: 15px;">
                <h4 style="color: #c62828; font-size: 1.1rem; margin-bottom: 8px;"><i class="fa-solid fa-bug"></i> ${escapeHtml(d.disease_name)}</h4>
                <p style="font-size: 0.93rem; margin-bottom: 6px;"><strong>Symptoms:</strong> ${escapeHtml(d.symptoms || 'N/A')}</p>
                <p style="font-size: 0.93rem; margin-bottom: 6px;"><strong>Cause:</strong> ${escapeHtml(d.cause || 'N/A')}</p>
                <p style="font-size: 0.93rem; margin-bottom: 6px; color: #2e7d32;"><strong>Prevention:</strong> ${escapeHtml(d.prevention || 'N/A')}</p>
                <p style="font-size: 0.93rem; color: #6E8B7A;"><strong>Treatment:</strong> ${escapeHtml(d.treatment || 'N/A')}</p>
            </div>
        `).join('')}
    `;

    document.getElementById('publicPlantDetailModal').classList.add('active');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
</script>

<?php
include_once 'includes/footer.php';
?>
