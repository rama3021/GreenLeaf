<?php
/**
 * GreenLeaf - Smart Plant Care Homepage
 */
require_once 'config/db.php';
include_once 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero" id="hero-section">
    <!-- Floating leaves container -->
    <div class="leaf-container" id="leaf-container"></div>

    <div class="hero-content">
        <span class="hero-tagline">SMART GARDENING CO-PILOT</span>
        <h1>Earth Laughs<br>in <span>Flowers</span></h1>
        <p class="hero-subtitle">Track, monitor and take care of your plants with us :)</p>
        <div class="hero-buttons">
            <a href="admin.php" class="btn btn-primary" id="btn-add-plant">
                <i class="fa-solid fa-plus" style="margin-right: 8px;"></i> Add Plant
            </a>
            <a href="plant-library.php" class="btn btn-secondary" id="btn-explore-plants">
                <i class="fa-solid fa-compass" style="margin-right: 8px;"></i> Explore Plants
            </a>
        </div>
    </div>

    <div class="hero-image-wrapper">
        <div class="hero-image-bg"></div>
        <img src="assets/images/hero-plants.png" alt="Smart Plant Care Illustration" class="hero-image" id="hero-plant-image">
    </div>
</section>

<!-- Modules Overview Section -->
<section class="section" id="library">
    <div class="section-header">
        <h2>Explore Our Features</h2>
        <p>GreenLeaf is packed with tools designed to keep your garden vibrant, healthy, and thriving throughout the seasons.</p>
    </div>

    <div class="features-grid">
        <!-- Feature 1: Plant Library -->
        <div class="feature-card" id="feature-library">
            <div class="feature-icon">
                <i class="fa-solid fa-book-open fa-xl"></i>
            </div>
            <h3>Plant Library</h3>
            <p>Access a vast database containing profiles of thousands of plants, detailed care requirements, soil preferences, and lighting conditions.</p>
            <a href="plant-library.php" class="feature-link">Browse Library <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <!-- Feature 2: Water Reminder -->
        <div class="feature-card" id="feature-reminder">
            <div class="feature-icon">
                <i class="fa-solid fa-droplet fa-xl"></i>
            </div>
            <h3>Water Reminder</h3>
            <p>Set personalized, smart watering schedules based on plant type, pot size, environment humidity, and receive alerts.</p>
            <a href="water-reminder.php" class="feature-link">Set Reminders <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <!-- Feature 3: My Plants -->
        <div class="feature-card" id="feature-myplants">
            <div class="feature-icon">
                <i class="fa-solid fa-seedling fa-xl"></i>
            </div>
            <h3>My Plants</h3>
            <p>Keep a virtual inventory of all your plants. Manage their individual logs, status reports, and group them by room location.</p>
            <a href="my-plants.php" class="feature-link">Go to Garden <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <!-- Feature 4: Plant Health -->
        <div class="feature-card" id="feature-health">
            <div class="feature-icon">
                <i class="fa-solid fa-heart-pulse fa-xl"></i>
            </div>
            <h3>Plant Health</h3>
            <p>Diagnose issues instantly by recording symptoms. Detect pests, yellowing causes, and get direct treatment guide sheets.</p>
            <a href="plant-health.php" class="feature-link">Check Health <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <!-- Feature 5: Plant Calendar -->
        <div class="feature-card" id="feature-calendar">
            <div class="feature-icon">
                <i class="fa-solid fa-calendar-days fa-xl"></i>
            </div>
            <h3>Plant Calendar</h3>
            <p>Get a comprehensive monthly timeline of all your garden tasks: fertilization, repotting, pruning, misting, and watering schedules.</p>
            <a href="plant-calendar.php" class="feature-link">View Calendar <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <!-- Feature 6: Plant Growth Tracker -->
        <div class="feature-card" id="feature-tracker">
            <div class="feature-icon">
                <i class="fa-solid fa-chart-line fa-xl"></i>
            </div>
            <h3>Plant Growth Tracker</h3>
            <p>Keep photo journals, track leaf count increases, height, and width stats over time. Track plant progress over time.</p>
            <a href="growth-tracker.php" class="feature-link">Track Growth <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
</section>

<!-- Additional Care Tip Section for Visual Variety -->
<section class="section-alt" id="care-tips">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 50px; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 300px;">
            <span style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 2px; color: var(--accent-green); font-weight: 700;">DID YOU KNOW?</span>
            <h2 style="font-size: 2.2rem; margin: 15px 0; font-family: 'Outfit', sans-serif;">Plants Make People Happier</h2>
            <p style="color: var(--text-secondary); margin-bottom: 20px; font-size: 1.05rem;">Keeping live plants indoors has been shown to reduce stress, improve memory and cognitive focus, clean air pollutants, and add warmth to any workspace. With GreenLeaf, you don't need a green thumb to experience these benefits.</p>
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <div style="background: #ffffff; padding: 15px 20px; border-radius: var(--border-radius-sm); border: 1px solid var(--glass-border); display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-wind" style="color: var(--accent-green);"></i>
                    <div>
                        <h4 style="font-size: 0.95rem;">Pure Air</h4>
                        <p style="font-size: 0.8rem; color: var(--text-secondary);">Natural filtration</p>
                    </div>
                </div>
                <div style="background: #ffffff; padding: 15px 20px; border-radius: var(--border-radius-sm); border: 1px solid var(--glass-border); display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-brain" style="color: var(--accent-green);"></i>
                    <div>
                        <h4 style="font-size: 0.95rem;">Focus Boost</h4>
                        <p style="font-size: 0.8rem; color: var(--text-secondary);">Reduces fatigue</p>
                    </div>
                </div>
            </div>
        </div>
        <div style="flex: 1; min-width: 300px; display: flex; justify-content: center; position: relative;">
            <!-- Glass card mockup showing simulated sensors/care level -->
            <div style="background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.5); padding: 35px; border-radius: var(--border-radius-lg); box-shadow: var(--shadow-lg); width: 100%; max-width: 420px; position: relative; z-index: 2;">
                <h3 style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">Monstera Deliciosa <span style="font-size: 0.8rem; padding: 4px 10px; background: rgba(46, 125, 50, 0.1); color: var(--accent-green); border-radius: 20px;">Healthy</span></h3>
                
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.9rem;">
                            <span><i class="fa-solid fa-droplet" style="color: #4fc3f7; margin-right: 5px;"></i> Soil Moisture</span>
                            <strong>68%</strong>
                        </div>
                        <div style="height: 6px; background: #e0e0e0; border-radius: 3px; overflow: hidden;">
                            <div style="width: 68%; height: 100%; background: #4fc3f7; border-radius: 3px;"></div>
                        </div>
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.9rem;">
                            <span><i class="fa-solid fa-sun" style="color: #ffb74d; margin-right: 5px;"></i> Sun Exposure</span>
                            <strong>Moderate (Indirect)</strong>
                        </div>
                        <div style="height: 6px; background: #e0e0e0; border-radius: 3px; overflow: hidden;">
                            <div style="width: 80%; height: 100%; background: #ffb74d; border-radius: 3px;"></div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 15px; margin-top: 10px;">
                        <div style="flex: 1; background: #ffffff; padding: 12px; border-radius: var(--border-radius-sm); border: 1px solid #eee; text-align: center;">
                            <p style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase;">Next Water</p>
                            <h4 style="color: var(--primary-green); font-size: 1.1rem; margin-top: 3px;">In 2 Days</h4>
                        </div>
                        <div style="flex: 1; background: #ffffff; padding: 12px; border-radius: var(--border-radius-sm); border: 1px solid #eee; text-align: center;">
                            <p style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase;">Temperature</p>
                            <h4 style="color: var(--primary-green); font-size: 1.1rem; margin-top: 3px;">22&deg;C</h4>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Decorative circle -->
            <div style="position: absolute; bottom: -20px; right: -20px; width: 150px; height: 150px; background: linear-gradient(135deg, #a5d6a7 0%, rgba(242, 250, 245, 0) 70%); border-radius: 50%; z-index: 1;"></div>
        </div>
    </div>
</section>

<?php
include_once 'includes/footer.php';
?>
