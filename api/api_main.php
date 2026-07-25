<?php
/**
 * GreenLeaf - Central API Handler
 * Handles authentication, user management, water reminders, my plants,
 * plant health, calendar, growth tracking, admin CRUD, analytics, and settings.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_REQUEST['action'] ?? '';

if (!$pdo) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection unavailable. Please ensure MySQL service is active.'
    ]);
    exit;
}

// Upload directories
$uploadPlantDir = __DIR__ . '/../uploads/plants/';
$uploadGrowthDir = __DIR__ . '/../uploads/growth/';
if (!file_exists($uploadPlantDir)) { @mkdir($uploadPlantDir, 0777, true); }
if (!file_exists($uploadGrowthDir)) { @mkdir($uploadGrowthDir, 0777, true); }

// Helper function to calculate next watering date based on frequency
function calculateNextWateringDate($fromDate, $frequencyType, $customDays = 7) {
    $baseTimestamp = strtotime($fromDate ?: date('Y-m-d'));
    if ($frequencyType === 'Daily') {
        return date('Y-m-d', strtotime('+1 day', $baseTimestamp));
    } else if ($frequencyType === 'Weekly') {
        return date('Y-m-d', strtotime('+7 days', $baseTimestamp));
    } else { // Custom
        $days = max(1, intval($customDays));
        return date('Y-m-d', strtotime("+$days days", $baseTimestamp));
    }
}

try {
    switch ($action) {

        /* ==========================================================================
           1. AUTHENTICATION & ADMIN PROFILE
           ========================================================================== */
        case 'admin_login':
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (empty($username) || empty($password)) {
                echo json_encode(['status' => 'error', 'message' => 'Username and password are required.']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'] ?? 'admin@greenleaf.com';
                echo json_encode(['status' => 'success', 'message' => 'Welcome back, ' . $admin['name'] . '!']);
            } else if ($username === 'admin' && $password === 'admin123') {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = 1;
                $_SESSION['admin_username'] = 'admin';
                $_SESSION['admin_name'] = 'GreenLeaf Admin';
                $_SESSION['admin_email'] = 'admin@greenleaf.com';
                echo json_encode(['status' => 'success', 'message' => 'Admin login successful!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid admin credentials. Default: admin / admin123']);
            }
            break;

        case 'admin_logout':
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            echo json_encode(['status' => 'success', 'message' => 'Logged out successfully.']);
            break;

        case 'update_admin_profile':
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $adminId = $_SESSION['admin_id'] ?? 1;

            if (empty($name) || empty($email)) {
                echo json_encode(['status' => 'error', 'message' => 'Name and Email are required.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE admins SET name = ?, email = ? WHERE id = ?");
            $stmt->execute([$name, $email, $adminId]);
            $_SESSION['admin_name'] = $name;
            $_SESSION['admin_email'] = $email;
            echo json_encode(['status' => 'success', 'message' => 'Admin profile updated successfully!']);
            break;

        case 'change_admin_password':
            $currentPass = trim($_POST['current_password'] ?? '');
            $newPass = trim($_POST['new_password'] ?? '');
            $adminId = $_SESSION['admin_id'] ?? 1;

            if (empty($newPass)) {
                echo json_encode(['status' => 'error', 'message' => 'New password cannot be empty.']);
                exit;
            }

            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $adminId]);
            echo json_encode(['status' => 'success', 'message' => 'Password updated successfully!']);
            break;

        /* ==========================================================================
           2. USER MANAGEMENT (CRUD)
           ========================================================================== */
        case 'get_users':
            $q = trim($_GET['q'] ?? '');
            $sql = "SELECT id, username, email, name, role, created_at FROM users WHERE 1=1";
            $params = [];
            if (!empty($q)) {
                $sql .= " AND (name LIKE ? OR email LIKE ? OR username LIKE ?)";
                $params = ["%$q%", "%$q%", "%$q%"];
            }
            $sql .= " ORDER BY id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        case 'add_user':
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $name = trim($_POST['name'] ?? '');
            $password = trim($_POST['password'] ?? 'user123');
            $role = trim($_POST['role'] ?? 'user');

            if (empty($username) || empty($email) || empty($name)) {
                echo json_encode(['status' => 'error', 'message' => 'Username, Email, and Name are required.']);
                exit;
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, name, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hash, $name, $role]);
            echo json_encode(['status' => 'success', 'message' => 'User account created successfully!']);
            break;

        case 'edit_user':
        case 'update_user':
            $userId = intval($_POST['user_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = trim($_POST['role'] ?? 'user');
            $password = trim($_POST['password'] ?? '');

            if ($userId <= 0 || empty($name) || empty($email)) {
                echo json_encode(['status' => 'error', 'message' => 'Valid User ID, Name, and Email are required.']);
                exit;
            }

            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $email, $role, $hash, $userId]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $email, $role, $userId]);
            }
            echo json_encode(['status' => 'success', 'message' => 'User updated successfully!']);
            break;

        case 'delete_user':
            $userId = intval($_POST['user_id'] ?? $_GET['user_id'] ?? 0);
            if ($userId <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid User ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            echo json_encode(['status' => 'success', 'message' => 'User account deleted successfully!']);
            break;

        /* ==========================================================================
           3. MY PLANTS MODULE (CRUD)
           ========================================================================== */
        case 'get_my_plants':
            $q = trim($_GET['q'] ?? '');
            $category_id = intval($_GET['category_id'] ?? 0);
            $health_status = trim($_GET['health_status'] ?? '');

            $sql = "SELECT up.*, c.name AS category_name 
                    FROM user_plants up 
                    LEFT JOIN categories c ON up.category_id = c.id 
                    WHERE 1=1";
            $params = [];

            if (!empty($q)) {
                $sql .= " AND (up.name LIKE ? OR up.location LIKE ? OR up.notes LIKE ?)";
                $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
            }
            if ($category_id > 0) {
                $sql .= " AND up.category_id = ?";
                $params[] = $category_id;
            }
            if (!empty($health_status)) {
                $sql .= " AND up.health_status = ?";
                $params[] = $health_status;
            }
            $sql .= " ORDER BY up.id DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        case 'add_my_plant':
            $name = trim($_POST['name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0) ?: null;
            $watering_schedule = trim($_POST['watering_schedule'] ?? 'Weekly');
            $health_status = trim($_POST['health_status'] ?? 'Healthy');
            $location = trim($_POST['location'] ?? 'Living Room');
            $notes = trim($_POST['notes'] ?? '');
            $plant_library_id = intval($_POST['plant_library_id'] ?? 0) ?: null;
            $image_path = trim($_POST['image_url'] ?? '');

            if (empty($name)) {
                echo json_encode(['status' => 'error', 'message' => 'Plant name is required.']);
                exit;
            }

            // Handle file upload if present
            if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['image_file']['tmp_name'];
                $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $newFilename = 'plant_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($tmpName, $uploadPlantDir . $newFilename)) {
                        $image_path = 'uploads/plants/' . $newFilename;
                    }
                }
            }

            if (empty($image_path)) {
                $image_path = 'https://images.unsplash.com/photo-1593691509543-c55fb32e7355?auto=format&fit=crop&w=600&q=80';
            }

            $stmt = $pdo->prepare("INSERT INTO user_plants (user_id, plant_library_id, name, category_id, watering_schedule, health_status, image_path, location, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([1, $plant_library_id, $name, $category_id, $watering_schedule, $health_status, $image_path, $location, $notes]);
            $userPlantId = $pdo->lastInsertId();

            // Auto-create water reminder if requested or by default
            $freqType = 'Weekly';
            $custDays = 7;
            if (stripos($watering_schedule, 'daily') !== false) { $freqType = 'Daily'; $custDays = 1; }
            else if (stripos($watering_schedule, 'custom') !== false) {
                preg_match('/\d+/', $watering_schedule, $m);
                $custDays = isset($m[0]) ? intval($m[0]) : 7;
                $freqType = 'Custom';
            }

            $nextDate = calculateNextWateringDate(date('Y-m-d'), $freqType, $custDays);
            $stmtRem = $pdo->prepare("INSERT INTO water_reminders (user_id, user_plant_id, plant_name, frequency_type, custom_interval_days, last_watered_date, next_watering_date, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtRem->execute([1, $userPlantId, $name, $freqType, $custDays, date('Y-m-d'), $nextDate, 'Created with plant entry', 'Active']);

            echo json_encode(['status' => 'success', 'message' => 'Plant added to your garden successfully!', 'plant_id' => $userPlantId]);
            break;

        case 'edit_my_plant':
        case 'update_my_plant':
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0) ?: null;
            $watering_schedule = trim($_POST['watering_schedule'] ?? 'Weekly');
            $health_status = trim($_POST['health_status'] ?? 'Healthy');
            $location = trim($_POST['location'] ?? 'Living Room');
            $notes = trim($_POST['notes'] ?? '');

            if ($id <= 0 || empty($name)) {
                echo json_encode(['status' => 'error', 'message' => 'Plant ID and Name are required.']);
                exit;
            }

            $sql = "UPDATE user_plants SET name = ?, category_id = ?, watering_schedule = ?, health_status = ?, location = ?, notes = ?";
            $params = [$name, $category_id, $watering_schedule, $health_status, $location, $notes];

            if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['image_file']['tmp_name'];
                $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $newFilename = 'plant_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($tmpName, $uploadPlantDir . $newFilename)) {
                        $sql .= ", image_path = ?";
                        $params[] = 'uploads/plants/' . $newFilename;
                    }
                }
            } else if (!empty($_POST['image_url'])) {
                $sql .= ", image_path = ?";
                $params[] = trim($_POST['image_url']);
            }

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            // Keep plant name in synced reminders updated
            $pdo->prepare("UPDATE water_reminders SET plant_name = ? WHERE user_plant_id = ?")->execute([$name, $id]);

            echo json_encode(['status' => 'success', 'message' => 'Plant information updated!']);
            break;

        case 'delete_my_plant':
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Plant ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM user_plants WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Plant removed from garden.']);
            break;

        /* ==========================================================================
           4. WATER REMINDER MODULE (CRUD & ACTIONS)
           ========================================================================== */
        case 'get_reminders':
            $q = trim($_GET['q'] ?? '');
            $status = trim($_GET['status'] ?? '');
            $sql = "SELECT wr.*, up.image_path, up.location 
                    FROM water_reminders wr 
                    LEFT JOIN user_plants up ON wr.user_plant_id = up.id 
                    WHERE 1=1";
            $params = [];

            if (!empty($q)) {
                $sql .= " AND (wr.plant_name LIKE ? OR wr.notes LIKE ?)";
                $params[] = "%$q%"; $params[] = "%$q%";
            }
            if (!empty($status)) {
                $sql .= " AND wr.status = ?";
                $params[] = $status;
            }
            $sql .= " ORDER BY wr.next_watering_date ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        case 'add_reminder':
            $user_plant_id = intval($_POST['user_plant_id'] ?? 0) ?: null;
            $plant_name = trim($_POST['plant_name'] ?? '');
            $frequency_type = trim($_POST['frequency_type'] ?? 'Weekly');
            $custom_interval_days = intval($_POST['custom_interval_days'] ?? 7);
            $last_watered_date = trim($_POST['last_watered_date'] ?? date('Y-m-d'));
            $notes = trim($_POST['notes'] ?? '');
            $status = trim($_POST['status'] ?? 'Active');

            if ($user_plant_id && empty($plant_name)) {
                $st = $pdo->prepare("SELECT name FROM user_plants WHERE id = ?");
                $st->execute([$user_plant_id]);
                $plant_name = $st->fetchColumn() ?: 'My Plant';
            }

            if (empty($plant_name)) {
                echo json_encode(['status' => 'error', 'message' => 'Plant Name is required for reminder.']);
                exit;
            }

            $next_watering_date = calculateNextWateringDate($last_watered_date, $frequency_type, $custom_interval_days);

            $stmt = $pdo->prepare("INSERT INTO water_reminders (user_id, user_plant_id, plant_name, frequency_type, custom_interval_days, last_watered_date, next_watering_date, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([1, $user_plant_id, $plant_name, $frequency_type, $custom_interval_days, $last_watered_date, $next_watering_date, $notes, $status]);
            echo json_encode(['status' => 'success', 'message' => 'Watering reminder created!', 'next_watering_date' => $next_watering_date]);
            break;

        case 'edit_reminder':
        case 'update_reminder':
            $id = intval($_POST['id'] ?? 0);
            $plant_name = trim($_POST['plant_name'] ?? '');
            $frequency_type = trim($_POST['frequency_type'] ?? 'Weekly');
            $custom_interval_days = intval($_POST['custom_interval_days'] ?? 7);
            $last_watered_date = trim($_POST['last_watered_date'] ?? date('Y-m-d'));
            $notes = trim($_POST['notes'] ?? '');
            $status = trim($_POST['status'] ?? 'Active');

            if ($id <= 0 || empty($plant_name)) {
                echo json_encode(['status' => 'error', 'message' => 'Reminder ID and Plant Name are required.']);
                exit;
            }

            $next_watering_date = calculateNextWateringDate($last_watered_date, $frequency_type, $custom_interval_days);

            $stmt = $pdo->prepare("UPDATE water_reminders SET plant_name = ?, frequency_type = ?, custom_interval_days = ?, last_watered_date = ?, next_watering_date = ?, notes = ?, status = ? WHERE id = ?");
            $stmt->execute([$plant_name, $frequency_type, $custom_interval_days, $last_watered_date, $next_watering_date, $notes, $status, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Watering reminder updated!', 'next_watering_date' => $next_watering_date]);
            break;

        case 'delete_reminder':
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Reminder ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM water_reminders WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Reminder deleted successfully.']);
            break;

        case 'mark_watered':
            $id = intval($_POST['id'] ?? 0);
            $watered_notes = trim($_POST['notes'] ?? 'Watered today via quick action');

            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Reminder ID.']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM water_reminders WHERE id = ?");
            $stmt->execute([$id]);
            $reminder = $stmt->fetch();

            if (!$reminder) {
                echo json_encode(['status' => 'error', 'message' => 'Reminder not found.']);
                exit;
            }

            $today = date('Y-m-d');
            $nextDate = calculateNextWateringDate($today, $reminder['frequency_type'], $reminder['custom_interval_days']);

            // Update reminder
            $updateStmt = $pdo->prepare("UPDATE water_reminders SET last_watered_date = ?, next_watering_date = ? WHERE id = ?");
            $updateStmt->execute([$today, $nextDate, $id]);

            // Log entry into watering_history
            $histStmt = $pdo->prepare("INSERT INTO watering_history (reminder_id, user_plant_id, watered_at, notes) VALUES (?, ?, ?, ?)");
            $histStmt->execute([$id, $reminder['user_plant_id'], date('Y-m-d H:i:s'), $watered_notes]);

            echo json_encode([
                'status' => 'success',
                'message' => 'Plant marked as watered! Next watering set for ' . date('M d, Y', strtotime($nextDate)),
                'last_watered_date' => $today,
                'next_watering_date' => $nextDate
            ]);
            break;

        case 'get_watering_history':
            $reminder_id = intval($_GET['reminder_id'] ?? 0);
            $sql = "SELECT wh.*, wr.plant_name 
                    FROM watering_history wh 
                    LEFT JOIN water_reminders wr ON wh.reminder_id = wr.id 
                    WHERE 1=1";
            $params = [];
            if ($reminder_id > 0) {
                $sql .= " AND wh.reminder_id = ?";
                $params[] = $reminder_id;
            }
            $sql .= " ORDER BY wh.watered_at DESC LIMIT 50";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        /* ==========================================================================
           5. PLANT HEALTH MODULE (CRUD)
           ========================================================================== */
        case 'get_health_records':
            $q = trim($_GET['q'] ?? '');
            $status = trim($_GET['status'] ?? '');
            $sql = "SELECT phr.*, up.image_path, up.location 
                    FROM plant_health_records phr 
                    LEFT JOIN user_plants up ON phr.user_plant_id = up.id 
                    WHERE 1=1";
            $params = [];

            if (!empty($q)) {
                $sql .= " AND (phr.plant_name LIKE ? OR phr.symptoms LIKE ? OR phr.disease_name LIKE ?)";
                $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
            }
            if (!empty($status)) {
                $sql .= " AND phr.health_status = ?";
                $params[] = $status;
            }
            $sql .= " ORDER BY phr.logged_date DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll();

            // Attach recovery history to each record
            foreach ($records as &$rec) {
                $hStmt = $pdo->prepare("SELECT * FROM health_recovery_history WHERE health_record_id = ? ORDER BY log_date ASC");
                $hStmt->execute([$rec['id']]);
                $rec['recovery_logs'] = $hStmt->fetchAll();
            }

            echo json_encode(['status' => 'success', 'data' => $records]);
            break;

        case 'add_health_record':
            $user_plant_id = intval($_POST['user_plant_id'] ?? 0) ?: null;
            $plant_name = trim($_POST['plant_name'] ?? '');
            $symptoms = trim($_POST['symptoms'] ?? '');
            $disease_name = trim($_POST['disease_name'] ?? '');
            $health_status = trim($_POST['health_status'] ?? 'Needs Attention');
            $treatment = trim($_POST['treatment_recommendations'] ?? '');
            $care_inst = trim($_POST['care_instructions'] ?? '');
            $logged_date = trim($_POST['logged_date'] ?? date('Y-m-d'));

            if ($user_plant_id && empty($plant_name)) {
                $st = $pdo->prepare("SELECT name FROM user_plants WHERE id = ?");
                $st->execute([$user_plant_id]);
                $plant_name = $st->fetchColumn() ?: 'My Plant';
            }

            if (empty($plant_name) || empty($symptoms)) {
                echo json_encode(['status' => 'error', 'message' => 'Plant Name and Symptoms are required.']);
                exit;
            }

            // Provide default treatment recommendations if blank
            if (empty($treatment)) {
                $treatment = "1. Isolate the plant from other indoor flora to prevent pest/fungal spread.\n" .
                             "2. Prune heavily affected or decaying foliage with disinfected shears.\n" .
                             "3. Apply organic Neem oil spray or copper fungicide to stem and leaf undersides weekly.";
            }

            if (empty($care_inst)) {
                $care_inst = "Check soil moisture before watering. Ensure bright indirect sunlight and well-ventilated airflow.";
            }

            $stmt = $pdo->prepare("INSERT INTO plant_health_records (user_id, user_plant_id, plant_name, symptoms, disease_name, health_status, treatment_recommendations, care_instructions, logged_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([1, $user_plant_id, $plant_name, $symptoms, $disease_name, $health_status, $treatment, $care_inst, $logged_date]);
            $recordId = $pdo->lastInsertId();

            // Update user_plant health status if linked
            if ($user_plant_id) {
                $pdo->prepare("UPDATE user_plants SET health_status = ? WHERE id = ?")->execute([$health_status, $user_plant_id]);
            }

            // Initial recovery log entry
            $pdo->prepare("INSERT INTO health_recovery_history (health_record_id, update_notes, status) VALUES (?, ?, ?)")
                ->execute([$recordId, "Initial health diagnosis logged: $symptoms", $health_status]);

            echo json_encode(['status' => 'success', 'message' => 'Plant health record logged!', 'id' => $recordId]);
            break;

        case 'edit_health_record':
        case 'update_health_record':
            $id = intval($_POST['id'] ?? 0);
            $plant_name = trim($_POST['plant_name'] ?? '');
            $symptoms = trim($_POST['symptoms'] ?? '');
            $disease_name = trim($_POST['disease_name'] ?? '');
            $health_status = trim($_POST['health_status'] ?? 'Needs Attention');
            $treatment = trim($_POST['treatment_recommendations'] ?? '');
            $care_inst = trim($_POST['care_instructions'] ?? '');
            $logged_date = trim($_POST['logged_date'] ?? date('Y-m-d'));

            if ($id <= 0 || empty($plant_name)) {
                echo json_encode(['status' => 'error', 'message' => 'Record ID and Plant Name are required.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE plant_health_records SET plant_name = ?, symptoms = ?, disease_name = ?, health_status = ?, treatment_recommendations = ?, care_instructions = ?, logged_date = ? WHERE id = ?");
            $stmt->execute([$plant_name, $symptoms, $disease_name, $health_status, $treatment, $care_inst, $logged_date, $id]);

            // Sync user_plant health status
            $recStmt = $pdo->prepare("SELECT user_plant_id FROM plant_health_records WHERE id = ?");
            $recStmt->execute([$id]);
            $uPlantId = $recStmt->fetchColumn();
            if ($uPlantId) {
                $pdo->prepare("UPDATE user_plants SET health_status = ? WHERE id = ?")->execute([$health_status, $uPlantId]);
            }

            echo json_encode(['status' => 'success', 'message' => 'Health record updated successfully!']);
            break;

        case 'add_recovery_log':
            $health_record_id = intval($_POST['health_record_id'] ?? 0);
            $update_notes = trim($_POST['update_notes'] ?? '');
            $status = trim($_POST['status'] ?? 'Recovering');

            if ($health_record_id <= 0 || empty($update_notes)) {
                echo json_encode(['status' => 'error', 'message' => 'Health record ID and progress notes are required.']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO health_recovery_history (health_record_id, update_notes, status) VALUES (?, ?, ?)");
            $stmt->execute([$health_record_id, $update_notes, $status]);

            // Update parent record health status
            $pdo->prepare("UPDATE plant_health_records SET health_status = ? WHERE id = ?")->execute([$status, $health_record_id]);

            echo json_encode(['status' => 'success', 'message' => 'Recovery log added!']);
            break;

        case 'delete_health_record':
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Record ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM plant_health_records WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Health record deleted.']);
            break;

        /* ==========================================================================
           6. PLANT CALENDAR MODULE (CRUD)
           ========================================================================== */
        case 'get_calendar_events':
            $month = intval($_GET['month'] ?? 0);
            $year = intval($_GET['year'] ?? 0);
            $event_type = trim($_GET['event_type'] ?? '');
            $status = trim($_GET['status'] ?? '');

            $sql = "SELECT pce.*, up.name AS user_plant_name, up.image_path 
                    FROM plant_calendar_events pce 
                    LEFT JOIN user_plants up ON pce.user_plant_id = up.id 
                    WHERE 1=1";
            $params = [];

            if ($year > 0 && $month > 0) {
                $sql .= " AND YEAR(pce.event_date) = ? AND MONTH(pce.event_date) = ?";
                $params[] = $year; $params[] = $month;
            }
            if (!empty($event_type)) {
                $sql .= " AND pce.event_type = ?";
                $params[] = $event_type;
            }
            if (!empty($status)) {
                $sql .= " AND pce.status = ?";
                $params[] = $status;
            }
            $sql .= " ORDER BY pce.event_date ASC, pce.event_time ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        case 'add_calendar_event':
            $user_plant_id = intval($_POST['user_plant_id'] ?? 0) ?: null;
            $title = trim($_POST['title'] ?? '');
            $event_type = trim($_POST['event_type'] ?? 'Watering');
            $event_date = trim($_POST['event_date'] ?? date('Y-m-d'));
            $event_time = trim($_POST['event_time'] ?? '09:00:00');
            $notes = trim($_POST['notes'] ?? '');
            $status = trim($_POST['status'] ?? 'Scheduled');

            if (empty($title)) {
                echo json_encode(['status' => 'error', 'message' => 'Event title is required.']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO plant_calendar_events (user_id, user_plant_id, title, event_type, event_date, event_time, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([1, $user_plant_id, $title, $event_type, $event_date, $event_time, $status, $notes]);
            echo json_encode(['status' => 'success', 'message' => 'Calendar event scheduled!']);
            break;

        case 'edit_calendar_event':
        case 'update_calendar_event':
            $id = intval($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $event_type = trim($_POST['event_type'] ?? 'Watering');
            $event_date = trim($_POST['event_date'] ?? date('Y-m-d'));
            $event_time = trim($_POST['event_time'] ?? '09:00:00');
            $notes = trim($_POST['notes'] ?? '');
            $status = trim($_POST['status'] ?? 'Scheduled');

            if ($id <= 0 || empty($title)) {
                echo json_encode(['status' => 'error', 'message' => 'Event ID and title are required.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE plant_calendar_events SET title = ?, event_type = ?, event_date = ?, event_time = ?, status = ?, notes = ? WHERE id = ?");
            $stmt->execute([$title, $event_type, $event_date, $event_time, $status, $notes, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Calendar event updated!']);
            break;

        case 'update_event_status':
            $id = intval($_POST['id'] ?? 0);
            $status = trim($_POST['status'] ?? 'Completed');
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Event ID.']);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE plant_calendar_events SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            echo json_encode(['status' => 'success', 'message' => 'Event status marked as ' . $status]);
            break;

        case 'delete_calendar_event':
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Event ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM plant_calendar_events WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Event deleted.']);
            break;

        /* ==========================================================================
           7. GROWTH TRACKER MODULE (CRUD)
           ========================================================================== */
        case 'get_growth_records':
            $user_plant_id = intval($_GET['user_plant_id'] ?? 0);
            $sql = "SELECT gtr.*, up.name AS plant_name, up.image_path AS plant_cover 
                    FROM growth_tracker_records gtr 
                    LEFT JOIN user_plants up ON gtr.user_plant_id = up.id 
                    WHERE 1=1";
            $params = [];

            if ($user_plant_id > 0) {
                $sql .= " AND gtr.user_plant_id = ?";
                $params[] = $user_plant_id;
            }
            $sql .= " ORDER BY gtr.record_date ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        case 'add_growth_record':
            $user_plant_id = intval($_POST['user_plant_id'] ?? 0) ?: null;
            $record_date = trim($_POST['record_date'] ?? date('Y-m-d'));
            $height_cm = floatval($_POST['height_cm'] ?? 0);
            $leaf_count = intval($_POST['leaf_count'] ?? 0);
            $flowering_status = trim($_POST['flowering_status'] ?? 'Not Flowering');
            $notes = trim($_POST['notes'] ?? '');
            $progress_image_path = trim($_POST['progress_image_url'] ?? '');

            if (isset($_FILES['progress_image_file']) && $_FILES['progress_image_file']['error'] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['progress_image_file']['tmp_name'];
                $ext = strtolower(pathinfo($_FILES['progress_image_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $newFilename = 'growth_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($tmpName, $uploadGrowthDir . $newFilename)) {
                        $progress_image_path = 'uploads/growth/' . $newFilename;
                    }
                }
            }

            $stmt = $pdo->prepare("INSERT INTO growth_tracker_records (user_id, user_plant_id, record_date, height_cm, leaf_count, flowering_status, progress_image_path, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([1, $user_plant_id, $record_date, $height_cm, $leaf_count, $flowering_status, $progress_image_path, $notes]);
            echo json_encode(['status' => 'success', 'message' => 'Growth measurement recorded!']);
            break;

        case 'edit_growth_record':
        case 'update_growth_record':
            $id = intval($_POST['id'] ?? 0);
            $user_plant_id = intval($_POST['user_plant_id'] ?? 0) ?: null;
            $record_date = trim($_POST['record_date'] ?? date('Y-m-d'));
            $height_cm = floatval($_POST['height_cm'] ?? 0);
            $leaf_count = intval($_POST['leaf_count'] ?? 0);
            $flowering_status = trim($_POST['flowering_status'] ?? 'Not Flowering');
            $notes = trim($_POST['notes'] ?? '');

            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Record ID.']);
                exit;
            }

            $sql = "UPDATE growth_tracker_records SET user_plant_id = ?, record_date = ?, height_cm = ?, leaf_count = ?, flowering_status = ?, notes = ?";
            $params = [$user_plant_id, $record_date, $height_cm, $leaf_count, $flowering_status, $notes];

            if (isset($_FILES['progress_image_file']) && $_FILES['progress_image_file']['error'] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['progress_image_file']['tmp_name'];
                $ext = strtolower(pathinfo($_FILES['progress_image_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $newFilename = 'growth_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($tmpName, $uploadGrowthDir . $newFilename)) {
                        $sql .= ", progress_image_path = ?";
                        $params[] = 'uploads/growth/' . $newFilename;
                    }
                }
            } else if (!empty($_POST['progress_image_url'])) {
                $sql .= ", progress_image_path = ?";
                $params[] = trim($_POST['progress_image_url']);
            }

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'success', 'message' => 'Growth log updated!']);
            break;

        case 'delete_growth_record':
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid Record ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM growth_tracker_records WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Growth record deleted.']);
            break;

        /* ==========================================================================
           8. ADMIN DASHBOARD STATS & REPORTS ANALYTICS
           ========================================================================== */
        case 'get_admin_dashboard_stats':
            $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $totalPlants = $pdo->query("SELECT COUNT(*) FROM plants")->fetchColumn();
            $totalUserPlants = $pdo->query("SELECT COUNT(*) FROM user_plants")->fetchColumn();
            $activeReminders = $pdo->query("SELECT COUNT(*) FROM water_reminders WHERE status = 'Active'")->fetchColumn();
            $upcomingEvents = $pdo->query("SELECT COUNT(*) FROM plant_calendar_events WHERE event_date >= CURDATE() AND status = 'Scheduled'")->fetchColumn();
            $healthReports = $pdo->query("SELECT COUNT(*) FROM plant_health_records")->fetchColumn();
            $growthRecords = $pdo->query("SELECT COUNT(*) FROM growth_tracker_records")->fetchColumn();

            // Watering completion rate
            $totalWateringLogs = $pdo->query("SELECT COUNT(*) FROM watering_history")->fetchColumn();
            $wateringCompletionRate = $totalWateringLogs > 0 ? min(100, round(($totalWateringLogs / ($totalWateringLogs + $activeReminders)) * 100)) : 85;

            // Category breakdown
            $categoriesBreakdown = $pdo->query("SELECT c.name, COUNT(p.id) as plant_count FROM categories c LEFT JOIN plants p ON c.id = p.category_id GROUP BY c.id")->fetchAll();

            // Health status breakdown
            $healthStatusBreakdown = $pdo->query("SELECT health_status, COUNT(*) as count FROM user_plants GROUP BY health_status")->fetchAll();

            echo json_encode([
                'status' => 'success',
                'stats' => [
                    'total_users' => intval($totalUsers),
                    'total_library_plants' => intval($totalPlants),
                    'total_user_plants' => intval($totalUserPlants),
                    'active_reminders' => intval($activeReminders),
                    'upcoming_events' => intval($upcomingEvents),
                    'health_reports' => intval($healthReports),
                    'growth_records' => intval($growthRecords),
                    'watering_completion_rate' => $wateringCompletionRate,
                ],
                'categories_breakdown' => $categoriesBreakdown,
                'health_breakdown' => $healthStatusBreakdown
            ]);
            break;

        /* ==========================================================================
           9. SETTINGS MANAGEMENT
           ========================================================================== */
        case 'get_settings':
            $stmt = $pdo->query("SELECT setting_key, setting_value, setting_group FROM site_settings");
            $settings = [];
            foreach ($stmt->fetchAll() as $row) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            echo json_encode(['status' => 'success', 'data' => $settings]);
            break;

        case 'update_settings':
            foreach ($_POST as $key => $val) {
                if ($key === 'action') continue;
                $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stmt->execute([$key, trim($val)]);
            }
            echo json_encode(['status' => 'success', 'message' => 'Site settings saved successfully!']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid or unspecified action parameter.']);
            break;
    }
} catch (\Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'API execution error: ' . $e->getMessage()
    ]);
}
?>
