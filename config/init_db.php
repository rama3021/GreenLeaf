<?php
/**
 * GreenLeaf - Complete Database Auto-Initializer & Seeder
 */

function initGreenLeafDatabase($pdo) {
    if (!$pdo) return;

    try {
        // 1. Categories Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 2. Plants (Library) Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS plants (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NULL,
            name VARCHAR(150) NOT NULL,
            scientific_name VARCHAR(150) NULL,
            care_level ENUM('Easy', 'Medium', 'Hard') DEFAULT 'Easy',
            plant_type VARCHAR(100) NULL,
            description TEXT NULL,
            benefits TEXT NULL,
            lifespan VARCHAR(100) NULL,
            image_path VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 3. Plant Care Guides Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS plant_care_guides (
            id INT AUTO_INCREMENT PRIMARY KEY,
            plant_id INT NOT NULL,
            soil_type VARCHAR(255) NULL,
            watering_schedule VARCHAR(255) NULL,
            fertilizer_details TEXT NULL,
            sunlight_requirement VARCHAR(150) NULL,
            temperature_range VARCHAR(100) NULL,
            humidity_level VARCHAR(100) NULL,
            pruning_instructions TEXT NULL,
            FOREIGN KEY (plant_id) REFERENCES plants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 4. Plant Diseases Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS plant_diseases (
            id INT AUTO_INCREMENT PRIMARY KEY,
            plant_id INT NULL,
            disease_name VARCHAR(150) NOT NULL,
            symptoms TEXT NULL,
            cause TEXT NULL,
            prevention TEXT NULL,
            treatment TEXT NULL,
            FOREIGN KEY (plant_id) REFERENCES plants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 5. Admins Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(100) DEFAULT 'System Administrator',
            email VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 6. Users Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(100) NOT NULL,
            role ENUM('user', 'admin') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 7. My Plants Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_plants (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT 1,
            plant_library_id INT NULL,
            name VARCHAR(150) NOT NULL,
            category_id INT NULL,
            watering_schedule VARCHAR(255) DEFAULT 'Weekly',
            health_status ENUM('Healthy', 'Needs Attention', 'Sick', 'Recovering') DEFAULT 'Healthy',
            image_path VARCHAR(255) NULL,
            location VARCHAR(100) DEFAULT 'Living Room',
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 8. Water Reminders Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS water_reminders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT 1,
            user_plant_id INT NULL,
            plant_name VARCHAR(150) NOT NULL,
            frequency_type ENUM('Daily', 'Weekly', 'Custom') DEFAULT 'Weekly',
            custom_interval_days INT DEFAULT 7,
            last_watered_date DATE NULL,
            next_watering_date DATE NOT NULL,
            notes TEXT NULL,
            status ENUM('Active', 'Paused') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_plant_id) REFERENCES user_plants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 9. Watering History Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS watering_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            reminder_id INT NULL,
            user_plant_id INT NULL,
            watered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            notes VARCHAR(255) NULL,
            FOREIGN KEY (reminder_id) REFERENCES water_reminders(id) ON DELETE CASCADE,
            FOREIGN KEY (user_plant_id) REFERENCES user_plants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 10. Plant Health Records Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS plant_health_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT 1,
            user_plant_id INT NULL,
            plant_name VARCHAR(150) NOT NULL,
            symptoms TEXT NOT NULL,
            disease_name VARCHAR(150) NULL,
            health_status ENUM('Healthy', 'Needs Attention', 'Sick', 'Recovering', 'Cured') DEFAULT 'Needs Attention',
            treatment_recommendations TEXT NULL,
            care_instructions TEXT NULL,
            logged_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_plant_id) REFERENCES user_plants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 11. Health Recovery History Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS health_recovery_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            health_record_id INT NOT NULL,
            update_notes TEXT NOT NULL,
            status ENUM('Needs Attention', 'Sick', 'Recovering', 'Cured') NOT NULL,
            log_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (health_record_id) REFERENCES plant_health_records(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 12. Plant Calendar Events Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS plant_calendar_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT 1,
            user_plant_id INT NULL,
            title VARCHAR(200) NOT NULL,
            event_type ENUM('Watering', 'Fertilizing', 'Pruning', 'Repotting', 'Harvesting', 'General Care') DEFAULT 'Watering',
            event_date DATE NOT NULL,
            event_time TIME DEFAULT '09:00:00',
            status ENUM('Scheduled', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_plant_id) REFERENCES user_plants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 13. Growth Tracker Records Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS growth_tracker_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT 1,
            user_plant_id INT NULL,
            record_date DATE NOT NULL,
            height_cm DECIMAL(6,2) DEFAULT 0.00,
            leaf_count INT DEFAULT 0,
            flowering_status ENUM('Not Flowering', 'Budding', 'In Bloom', 'Faded') DEFAULT 'Not Flowering',
            progress_image_path VARCHAR(255) NULL,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_plant_id) REFERENCES user_plants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 14. Site Settings Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT NULL,
            setting_group VARCHAR(50) DEFAULT 'general',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // --- Seed Default Admin if table is empty ---
        $adminCheck = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
        if ($adminCheck == 0) {
            $defaultUser = 'admin';
            $defaultPass = password_hash('admin123', PASSWORD_DEFAULT);
            $stmtAdmin = $pdo->prepare("INSERT INTO admins (username, password, name, email) VALUES (?, ?, ?, ?)");
            $stmtAdmin->execute([$defaultUser, $defaultPass, 'GreenLeaf Admin', 'admin@greenleaf.com']);
        }

        // --- Seed Default Categories if table is empty ---
        $catCheck = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        if ($catCheck == 0) {
            $defaultCategories = [
                ['Indoor Plants', 'Plants well suited for indoor household environments and low to bright indirect light.'],
                ['Outdoor Plants', 'Thriving under direct sunlight and ambient outdoor garden soil conditions.'],
                ['Flowering Plants', 'Vibrant ornamental flora producing colorful blooms throughout blooming seasons.'],
                ['Medicinal Plants', 'Healing and therapeutic botanicals used for wellness and home remedies.'],
                ['Succulents', 'Drought-tolerant plants with thick flesh leaves requiring low maintenance.'],
                ['Herbs', 'Aromatic culinary botanicals perfect for garden pots and kitchen fresh cooking.']
            ];

            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            foreach ($defaultCategories as $cat) {
                $stmt->execute($cat);
            }
        }

        // --- Seed Default Users if table is empty ---
        $userCheck = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($userCheck == 0) {
            $defaultPass = password_hash('user123', PASSWORD_DEFAULT);
            $stmtUser = $pdo->prepare("INSERT INTO users (username, email, password, name, role) VALUES (?, ?, ?, ?, ?)");
            $stmtUser->execute(['johndoe', 'john@example.com', $defaultPass, 'John Doe', 'user']);
            $stmtUser->execute(['emilyrose', 'emily@example.com', $defaultPass, 'Emily Rose', 'user']);
            $stmtUser->execute(['adminuser', 'admin@greenleaf.com', password_hash('admin123', PASSWORD_DEFAULT), 'GreenLeaf Admin', 'admin']);
        }

        // --- Seed Default Plants (Library) if table is empty ---
        $plantCheck = $pdo->query("SELECT COUNT(*) FROM plants")->fetchColumn();
        if ($plantCheck == 0) {
            $categories = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);
            $catIds = array_flip($categories);

            $seedPlants = [
                [
                    'name' => 'Snake Plant',
                    'category_id' => $catIds['Indoor Plants'] ?? 1,
                    'scientific_name' => 'Sansevieria trifasciata',
                    'care_level' => 'Easy',
                    'plant_type' => 'Evergreen Perennial',
                    'description' => 'Snake plants feature sleek, upright sword-like leaves with striking yellow margins. Virtually indestructible, they excel at purifying indoor air.',
                    'benefits' => 'Filters formaldehyde and xylene; converts CO2 into oxygen at night.',
                    'lifespan' => '10 to 25+ years',
                    'image_path' => 'https://images.unsplash.com/photo-1593691509543-c55fb32e7355?auto=format&fit=crop&w=600&q=80',
                    'care' => [
                        'soil_type' => 'Well-draining cactus or succulent soil mix',
                        'watering_schedule' => 'Every 2 to 3 weeks; allow soil to dry completely between waterings',
                        'fertilizer_details' => 'Feed with diluted 10-10-10 balanced fertilizer once in spring & summer',
                        'sunlight_requirement' => 'Low to Indirect Bright Light',
                        'temperature_range' => '15°C - 29°C (59°F - 85°F)',
                        'humidity_level' => 'Low to Moderate (30% - 50%)',
                        'pruning_instructions' => 'Trim yellowed or damaged leaves at base using sterilized shears.'
                    ],
                    'diseases' => [
                        [
                            'disease_name' => 'Root Rot',
                            'symptoms' => 'Yellowing, mushy leaves, foul odor near root base.',
                            'cause' => 'Overwatering and poorly draining soil.',
                            'prevention' => 'Ensure drainage holes in pot; water only when soil is thoroughly dry.',
                            'treatment' => 'Unpot plant, trim affected rotted roots, repot in fresh dry succulent mix.'
                        ]
                    ]
                ],
                [
                    'name' => 'Monstera Deliciosa',
                    'category_id' => $catIds['Indoor Plants'] ?? 1,
                    'scientific_name' => 'Monstera deliciosa',
                    'care_level' => 'Medium',
                    'plant_type' => 'Tropical Vine / Foliage',
                    'description' => 'Famous for its vibrant fenestrated green leaves, the Swiss Cheese plant brings tropical jungle aesthetic into any home space.',
                    'benefits' => 'Improves room humidity, purifies toxins, enhances mental focus.',
                    'lifespan' => '15 to 30 years',
                    'image_path' => 'https://images.unsplash.com/photo-1614594975525-e45190c55d0b?auto=format&fit=crop&w=600&q=80',
                    'care' => [
                        'soil_type' => 'Peat-based potting mix enriched with perlite and orchid bark',
                        'watering_schedule' => 'Weekly; water when top 2 inches of soil feel dry',
                        'fertilizer_details' => 'Liquid houseplant fertilizer every 4 weeks during growth season',
                        'sunlight_requirement' => 'Indirect Bright Light',
                        'temperature_range' => '18°C - 27°C (65°F - 80°F)',
                        'humidity_level' => 'High (60% - 80%)',
                        'pruning_instructions' => 'Prune aerial roots or trim leggy stems above node to encourage bushiness.'
                    ],
                    'diseases' => [
                        [
                            'disease_name' => 'Leaf Spot Rust',
                            'symptoms' => 'Small dark brown spots surrounded by yellow halos on mature leaves.',
                            'cause' => 'Fungal spores under stagnant damp air.',
                            'prevention' => 'Increase room ventilation; avoid splashing water on foliage.',
                            'treatment' => 'Apply copper fungicide spray weekly and remove infected leaves.'
                        ]
                    ]
                ],
                [
                    'name' => 'Aloe Vera',
                    'category_id' => $catIds['Medicinal Plants'] ?? 4,
                    'scientific_name' => 'Aloe barbadensis Miller',
                    'care_level' => 'Easy',
                    'plant_type' => 'Succulent / Medicinal',
                    'description' => 'Thick fleshy leaves packed with natural soothing gel known for healing sunburns, minor cuts, and skin hydration.',
                    'benefits' => 'Instant natural topical relief for burns, anti-inflammatory gel, purifies indoor air.',
                    'lifespan' => '5 to 12 years',
                    'image_path' => 'https://images.unsplash.com/photo-1509423350716-97f9360b4e09?auto=format&fit=crop&w=600&q=80',
                    'care' => [
                        'soil_type' => 'Gritty, sandy succulent or cactus potting blend',
                        'watering_schedule' => 'Every 3 weeks; deep soak then dry completely',
                        'fertilizer_details' => 'Feed sparingly once per year in spring with 10-40-10 mixture',
                        'sunlight_requirement' => 'Full Direct Sunlight',
                        'temperature_range' => '13°C - 27°C (55°F - 80°F)',
                        'humidity_level' => 'Low (20% - 40%)',
                        'pruning_instructions' => 'Harvest outer mature leaves at stem base using a clean sharp knife.'
                    ],
                    'diseases' => [
                        [
                            'disease_name' => 'Aloe Scale Insects',
                            'symptoms' => 'Small white or tan bumpy crusts clinging on leaf undersides.',
                            'cause' => 'Infestation by scale insects feeding on sap.',
                            'prevention' => 'Inspect new plants and keep leaves dust-free.',
                            'treatment' => 'Dab insects with isopropyl alcohol swab or spray neem oil emulsion.'
                        ]
                    ]
                ],
                [
                    'name' => 'Sweet Basil',
                    'category_id' => $catIds['Herbs'] ?? 6,
                    'scientific_name' => 'Ocimum basilicum',
                    'care_level' => 'Easy',
                    'plant_type' => 'Annual Herb',
                    'description' => 'Aromatic kitchen herb with sweet tender leaves staple in Italian pestos, pizzas, and fresh Mediterranean salads.',
                    'benefits' => 'Rich in antioxidants, essential oils, natural insect repellent.',
                    'lifespan' => '1 season (Annual)',
                    'image_path' => 'https://images.unsplash.com/photo-1608686207856-001b95cf60ca?auto=format&fit=crop&w=600&q=80',
                    'care' => [
                        'soil_type' => 'Moist, rich, well-draining organic soil',
                        'watering_schedule' => 'Every 1 to 2 days; keep soil consistently moist',
                        'fertilizer_details' => 'Organic fish emulsion every 2 weeks during peak growth',
                        'sunlight_requirement' => 'Full Sun (6+ hours daily)',
                        'temperature_range' => '20°C - 30°C (68°F - 86°F)',
                        'humidity_level' => 'Moderate (40% - 60%)',
                        'pruning_instructions' => 'Pinch top node leaf sets weekly to prevent flowering and promote bushy growth.'
                    ],
                    'diseases' => [
                        [
                            'disease_name' => 'Downy Mildew',
                            'symptoms' => 'Yellowing top leaf surfaces with grayish fuzzy fungal spores underneath.',
                            'cause' => 'Peronospora belbahrii fungus in humid stagnant conditions.',
                            'prevention' => 'Water at soil level in early morning; maximize air circulation.',
                            'treatment' => 'Remove infected stems immediately and treat with bio-fungicide.'
                        ]
                    ]
                ]
            ];

            $stmtPlant = $pdo->prepare("INSERT INTO plants (category_id, name, scientific_name, care_level, plant_type, description, benefits, lifespan, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtCare = $pdo->prepare("INSERT INTO plant_care_guides (plant_id, soil_type, watering_schedule, fertilizer_details, sunlight_requirement, temperature_range, humidity_level, pruning_instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtDis = $pdo->prepare("INSERT INTO plant_diseases (plant_id, disease_name, symptoms, cause, prevention, treatment) VALUES (?, ?, ?, ?, ?, ?)");

            foreach ($seedPlants as $p) {
                $stmtPlant->execute([
                    $p['category_id'],
                    $p['name'],
                    $p['scientific_name'],
                    $p['care_level'],
                    $p['plant_type'],
                    $p['description'],
                    $p['benefits'],
                    $p['lifespan'],
                    $p['image_path']
                ]);
                $plantId = $pdo->lastInsertId();

                if (isset($p['care'])) {
                    $c = $p['care'];
                    $stmtCare->execute([
                        $plantId,
                        $c['soil_type'],
                        $c['watering_schedule'],
                        $c['fertilizer_details'],
                        $c['sunlight_requirement'],
                        $c['temperature_range'],
                        $c['humidity_level'],
                        $c['pruning_instructions']
                    ]);
                }

                if (isset($p['diseases'])) {
                    foreach ($p['diseases'] as $d) {
                        $stmtDis->execute([
                            $plantId,
                            $d['disease_name'],
                            $d['symptoms'],
                            $d['cause'],
                            $d['prevention'],
                            $d['treatment']
                        ]);
                    }
                }
            }
        }

        // --- Seed Default User Plants (My Plants) if empty ---
        $uPlantCheck = $pdo->query("SELECT COUNT(*) FROM user_plants")->fetchColumn();
        if ($uPlantCheck == 0) {
            $categories = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);
            $catIds = array_flip($categories);

            $stmtUP = $pdo->prepare("INSERT INTO user_plants (user_id, plant_library_id, name, category_id, watering_schedule, health_status, image_path, location, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmtUP->execute([
                1, 1, 'My Office Snake Plant', $catIds['Indoor Plants'] ?? 1, 'Custom (Every 10 Days)', 'Healthy',
                'https://images.unsplash.com/photo-1593691509543-c55fb32e7355?auto=format&fit=crop&w=600&q=80',
                'Office Desk', 'Thriving well near window.'
            ]);
            $p1_id = $pdo->lastInsertId();

            $stmtUP->execute([
                1, 2, 'Living Room Monstera', $catIds['Indoor Plants'] ?? 1, 'Weekly', 'Needs Attention',
                'https://images.unsplash.com/photo-1614594975525-e45190c55d0b?auto=format&fit=crop&w=600&q=80',
                'Living Room Corner', 'Showing slight brown tips on lower leaves.'
            ]);
            $p2_id = $pdo->lastInsertId();

            $stmtUP->execute([
                1, 3, 'Balcony Aloe Vera', $catIds['Medicinal Plants'] ?? 4, 'Custom (Every 14 Days)', 'Healthy',
                'https://images.unsplash.com/photo-1509423350716-97f9360b4e09?auto=format&fit=crop&w=600&q=80',
                'Balcony Garden', 'Grown 3 new pups this spring.'
            ]);
            $p3_id = $pdo->lastInsertId();

            // Seed Water Reminders
            $stmtRem = $pdo->prepare("INSERT INTO water_reminders (user_id, user_plant_id, plant_name, frequency_type, custom_interval_days, last_watered_date, next_watering_date, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmtRem->execute([1, $p1_id, 'My Office Snake Plant', 'Custom', 10, date('Y-m-d', strtotime('-5 days')), date('Y-m-d', strtotime('+5 days')), 'Water lightly.', 'Active']);
            $rem1_id = $pdo->lastInsertId();

            $stmtRem->execute([1, $p2_id, 'Living Room Monstera', 'Weekly', 7, date('Y-m-d', strtotime('-6 days')), date('Y-m-d', strtotime('+1 day')), 'Mist leaves before watering.', 'Active']);
            $rem2_id = $pdo->lastInsertId();

            $stmtRem->execute([1, $p3_id, 'Balcony Aloe Vera', 'Custom', 14, date('Y-m-d', strtotime('-12 days')), date('Y-m-d', strtotime('+2 days')), 'Ensure soil dries out.', 'Active']);
            $rem3_id = $pdo->lastInsertId();

            // Seed Watering History
            $stmtHist = $pdo->prepare("INSERT INTO watering_history (reminder_id, user_plant_id, watered_at, notes) VALUES (?, ?, ?, ?)");
            $stmtHist->execute([$rem1_id, $p1_id, date('Y-m-d H:i:s', strtotime('-5 days')), 'Watered with filtered water']);
            $stmtHist->execute([$rem2_id, $p2_id, date('Y-m-d H:i:s', strtotime('-6 days')), 'Watered and added diluted fertilizer']);
            $stmtHist->execute([$rem3_id, $p3_id, date('Y-m-d H:i:s', strtotime('-12 days')), 'Deep soak']);

            // Seed Plant Health Record
            $stmtHealth = $pdo->prepare("INSERT INTO plant_health_records (user_id, user_plant_id, plant_name, symptoms, disease_name, health_status, treatment_recommendations, care_instructions, logged_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtHealth->execute([
                1, $p2_id, 'Living Room Monstera',
                'Brown crispy spots on leaf tips and pale yellow halos.',
                'Leaf Spot Rust / Low Humidity',
                'Needs Attention',
                'Trim brown tips with clean shears. Spray with mild neem oil emulsion or copper fungicide. Increase humidity with a misting bottle or pebble tray.',
                'Keep away from direct cold AC airflow. Water only when top 2 inches of soil are dry.',
                date('Y-m-d', strtotime('-3 days'))
            ]);
            $h1_id = $pdo->lastInsertId();

            // Seed Recovery log
            $pdo->exec("INSERT INTO health_recovery_history (health_record_id, update_notes, status, log_date) VALUES 
                ($h1_id, 'Applied copper fungicide spray and misted leaves twice daily.', 'Needs Attention', '" . date('Y-m-d H:i:s', strtotime('-2 days')) . "'),
                ($h1_id, 'Yellow halos have stopped spreading. New leaf unfolding.', 'Recovering', '" . date('Y-m-d H:i:s', strtotime('-1 day')) . "')");

            // Seed Calendar Events
            $stmtCal = $pdo->prepare("INSERT INTO plant_calendar_events (user_id, user_plant_id, title, event_type, event_date, event_time, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtCal->execute([1, $p2_id, 'Water Living Room Monstera', 'Watering', date('Y-m-d', strtotime('+1 day')), '09:00:00', 'Scheduled', 'Mist leaves before watering']);
            $stmtCal->execute([1, $p3_id, 'Fertilize Balcony Aloe Vera', 'Fertilizing', date('Y-m-d', strtotime('+3 days')), '10:30:00', 'Scheduled', 'Diluted 10-40-10 mixture']);
            $stmtCal->execute([1, $p1_id, 'Prune Snake Plant yellow leaves', 'Pruning', date('Y-m-d', strtotime('+5 days')), '16:00:00', 'Scheduled', 'Use sharp shears']);
            $stmtCal->execute([1, $p2_id, 'Repot Monstera into larger container', 'Repotting', date('Y-m-d', strtotime('+14 days')), '11:00:00', 'Scheduled', 'Use orchid bark and perlite mixture']);

            // Seed Growth Tracker Records
            $stmtGrowth = $pdo->prepare("INSERT INTO growth_tracker_records (user_id, user_plant_id, record_date, height_cm, leaf_count, flowering_status, progress_image_path, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtGrowth->execute([1, $p2_id, date('Y-m-d', strtotime('-30 days')), 45.0, 6, 'Not Flowering', 'https://images.unsplash.com/photo-1614594975525-e45190c55d0b?auto=format&fit=crop&w=600&q=80', 'Initial measurement when repotted.']);
            $stmtGrowth->execute([1, $p2_id, date('Y-m-d', strtotime('-15 days')), 49.5, 7, 'Not Flowering', 'https://images.unsplash.com/photo-1614594975525-e45190c55d0b?auto=format&fit=crop&w=600&q=80', 'New fenestrated leaf completely unrolled!']);
            $stmtGrowth->execute([1, $p2_id, date('Y-m-d'), 54.0, 8, 'Not Flowering', 'https://images.unsplash.com/photo-1614594975525-e45190c55d0b?auto=format&fit=crop&w=600&q=80', 'Gained 9cm height over past month!']);
        }

        // --- Seed Site Settings if empty ---
        $settingCheck = $pdo->query("SELECT COUNT(*) FROM site_settings")->fetchColumn();
        if ($settingCheck == 0) {
            $stmtSet = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?)");
            $stmtSet->execute(['site_title', 'GreenLeaf - Smart Plant Care & Management', 'general']);
            $stmtSet->execute(['admin_email', 'admin@greenleaf.com', 'general']);
            $stmtSet->execute(['enable_email_reminders', '1', 'notifications']);
            $stmtSet->execute(['reminder_alert_days', '1', 'notifications']);
            $stmtSet->execute(['default_care_level', 'Easy', 'plants']);
            $stmtSet->execute(['max_upload_size_mb', '5', 'system']);
        }

    } catch (\Exception $e) {
        error_log("Database initialization error: " . $e->getMessage());
    }
}
?>
