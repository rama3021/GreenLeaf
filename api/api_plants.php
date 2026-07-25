<?php
/**
 * GreenLeaf - Plant Library REST API & File Upload Handler
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

// Prepare uploads directory
$uploadDir = __DIR__ . '/../uploads/plants/';
if (!file_exists($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_REQUEST['action'] ?? '';

if (!$pdo) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection unavailable. Please ensure MySQL is running in XAMPP.'
    ]);
    exit;
}

try {
    switch ($action) {

        /* ==========================================================================
           0. ADMIN AUTHENTICATION
           ========================================================================== */
        case 'admin_login':
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if ($username === '' || $password === '') {
                echo json_encode(['status' => 'error', 'message' => 'Username and password are required.']);
                exit;
            }

            // Check database for admin user
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['name'];
                echo json_encode(['status' => 'success', 'message' => 'Admin login successful! Welcome back.']);
            } else if ($username === 'admin' && $password === 'admin123') {
                // Fallback default admin match
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = 'admin';
                $_SESSION['admin_name'] = 'GreenLeaf Admin';
                echo json_encode(['status' => 'success', 'message' => 'Admin login successful!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid credentials! Default Login is: Username: admin | Password: admin123']);
            }
            break;

        case 'admin_logout':
            // Clear all session variables first
            $_SESSION = [];
            // Expire the session cookie so the browser doesn't reuse it
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();
            echo json_encode(['status' => 'success', 'message' => 'Logged out successfully!']);
            break;

        /* ==========================================================================
           1. GET / FETCH OPERATIONS
           ========================================================================== */
        case 'get_plants':
            $q = trim($_GET['q'] ?? '');
            $category_id = trim($_GET['category_id'] ?? '');
            $sunlight = trim($_GET['sunlight'] ?? '');
            $plant_type = trim($_GET['plant_type'] ?? '');
            $care_level = trim($_GET['care_level'] ?? '');
            $plant_id = intval($_GET['plant_id'] ?? 0);

            $sql = "SELECT p.*, c.name AS category_name 
                    FROM plants p 
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN plant_care_guides cg ON p.id = cg.plant_id
                    WHERE 1=1";
            $params = [];

            if ($plant_id > 0) {
                $sql .= " AND p.id = ?";
                $params[] = $plant_id;
            }
            if ($q !== '') {
                $sql .= " AND (p.name LIKE ? OR p.scientific_name LIKE ? OR p.description LIKE ?)";
                $params[] = "%$q%";
                $params[] = "%$q%";
                $params[] = "%$q%";
            }
            if ($category_id !== '') {
                $sql .= " AND p.category_id = ?";
                $params[] = $category_id;
            }
            if ($sunlight !== '') {
                $sql .= " AND cg.sunlight_requirement LIKE ?";
                $params[] = "%$sunlight%";
            }
            if ($plant_type !== '') {
                $sql .= " AND p.plant_type LIKE ?";
                $params[] = "%$plant_type%";
            }
            if ($care_level !== '') {
                $sql .= " AND p.care_level = ?";
                $params[] = $care_level;
            }

            $sql .= " ORDER BY p.id DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $plants = $stmt->fetchAll();

            // Attach care guides and diseases to each plant
            foreach ($plants as &$plant) {
                // Fetch care guide
                $cgStmt = $pdo->prepare("SELECT * FROM plant_care_guides WHERE plant_id = ?");
                $cgStmt->execute([$plant['id']]);
                $plant['care_guide'] = $cgStmt->fetch() ?: null;

                // Fetch diseases
                $disStmt = $pdo->prepare("SELECT * FROM plant_diseases WHERE plant_id = ?");
                $disStmt->execute([$plant['id']]);
                $plant['diseases'] = $disStmt->fetchAll();
            }

            echo json_encode(['status' => 'success', 'data' => $plants]);
            break;

        case 'get_categories':
            $stmt = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM plants p WHERE p.category_id = c.id) AS plant_count FROM categories c ORDER BY c.name ASC");
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        case 'get_diseases':
            $plant_id = intval($_GET['plant_id'] ?? 0);
            if ($plant_id > 0) {
                $stmt = $pdo->prepare("SELECT d.*, p.name AS plant_name FROM plant_diseases d LEFT JOIN plants p ON d.plant_id = p.id WHERE d.plant_id = ? ORDER BY d.id DESC");
                $stmt->execute([$plant_id]);
            } else {
                $stmt = $pdo->query("SELECT d.*, p.name AS plant_name FROM plant_diseases d LEFT JOIN plants p ON d.plant_id = p.id ORDER BY d.id DESC");
            }
            echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
            break;

        /* ==========================================================================
           2. CATEGORY CRUD
           ========================================================================== */
        case 'save_category':
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if ($name === '') {
                echo json_encode(['status' => 'error', 'message' => 'Category name is required.']);
                exit;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                $stmt->execute([$name, $description, $id]);
                $msg = 'Category updated successfully!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $description]);
                $id = $pdo->lastInsertId();
                $msg = 'Category added successfully!';
            }

            echo json_encode(['status' => 'success', 'message' => $msg, 'id' => $id]);
            break;

        case 'delete_category':
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid category ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Category deleted successfully!']);
            break;

        /* ==========================================================================
           3. PLANT CRUD & IMAGE MANAGEMENT
           ========================================================================== */
        case 'save_plant':
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0) ?: null;
            $scientific_name = trim($_POST['scientific_name'] ?? '');
            $care_level = trim($_POST['care_level'] ?? 'Easy');
            $plant_type = trim($_POST['plant_type'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $benefits = trim($_POST['benefits'] ?? '');
            $lifespan = trim($_POST['lifespan'] ?? '');
            $existing_image_path = trim($_POST['existing_image_path'] ?? '');

            if ($name === '') {
                echo json_encode(['status' => 'error', 'message' => 'Plant name is required.']);
                exit;
            }

            // Image Upload Handling
            $image_path = $existing_image_path;
            if (isset($_FILES['plant_image']) && $_FILES['plant_image']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['plant_image']['tmp_name'];
                $fileName = $_FILES['plant_image']['name'];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];

                if (in_array($fileExt, $allowedExts)) {
                    $newFileName = 'plant_' . time() . '_' . rand(1000, 9999) . '.' . $fileExt;
                    $targetPath = $uploadDir . $newFileName;
                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $image_path = 'uploads/plants/' . $newFileName;
                    }
                }
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE plants SET category_id = ?, name = ?, scientific_name = ?, care_level = ?, plant_type = ?, description = ?, benefits = ?, lifespan = ?, image_path = ? WHERE id = ?");
                $stmt->execute([$category_id, $name, $scientific_name, $care_level, $plant_type, $description, $benefits, $lifespan, $image_path, $id]);
                $msg = 'Plant updated successfully!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO plants (category_id, name, scientific_name, care_level, plant_type, description, benefits, lifespan, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$category_id, $name, $scientific_name, $care_level, $plant_type, $description, $benefits, $lifespan, $image_path]);
                $id = $pdo->lastInsertId();
                $msg = 'Plant created successfully!';
            }

            // Save / Update Care Guide if details passed
            $soil_type = trim($_POST['soil_type'] ?? '');
            $watering_schedule = trim($_POST['watering_schedule'] ?? '');
            $fertilizer_details = trim($_POST['fertilizer_details'] ?? '');
            $sunlight_requirement = trim($_POST['sunlight_requirement'] ?? '');
            $temperature_range = trim($_POST['temperature_range'] ?? '');
            $humidity_level = trim($_POST['humidity_level'] ?? '');
            $pruning_instructions = trim($_POST['pruning_instructions'] ?? '');

            $cgCheck = $pdo->prepare("SELECT id FROM plant_care_guides WHERE plant_id = ?");
            $cgCheck->execute([$id]);
            $cgId = $cgCheck->fetchColumn();

            if ($cgId) {
                $stmtCg = $pdo->prepare("UPDATE plant_care_guides SET soil_type = ?, watering_schedule = ?, fertilizer_details = ?, sunlight_requirement = ?, temperature_range = ?, humidity_level = ?, pruning_instructions = ? WHERE plant_id = ?");
                $stmtCg->execute([$soil_type, $watering_schedule, $fertilizer_details, $sunlight_requirement, $temperature_range, $humidity_level, $pruning_instructions, $id]);
            } else {
                $stmtCg = $pdo->prepare("INSERT INTO plant_care_guides (plant_id, soil_type, watering_schedule, fertilizer_details, sunlight_requirement, temperature_range, humidity_level, pruning_instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtCg->execute([$id, $soil_type, $watering_schedule, $fertilizer_details, $sunlight_requirement, $temperature_range, $humidity_level, $pruning_instructions]);
            }

            echo json_encode(['status' => 'success', 'message' => $msg, 'id' => $id]);
            break;

        case 'delete_plant':
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid plant ID.']);
                exit;
            }

            // Fetch image path to delete file if local
            $imgStmt = $pdo->prepare("SELECT image_path FROM plants WHERE id = ?");
            $imgStmt->execute([$id]);
            $img = $imgStmt->fetchColumn();

            if ($img && strpos($img, 'uploads/plants/') === 0) {
                $filePath = __DIR__ . '/../' . $img;
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }

            $stmt = $pdo->prepare("DELETE FROM plants WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Plant deleted successfully!']);
            break;

        /* ==========================================================================
           4. CARE GUIDE CRUD
           ========================================================================== */
        case 'save_care_guide':
            $plant_id = intval($_POST['plant_id'] ?? 0);
            if ($plant_id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Plant ID is required for Care Guide.']);
                exit;
            }

            $soil_type = trim($_POST['soil_type'] ?? '');
            $watering_schedule = trim($_POST['watering_schedule'] ?? '');
            $fertilizer_details = trim($_POST['fertilizer_details'] ?? '');
            $sunlight_requirement = trim($_POST['sunlight_requirement'] ?? '');
            $temperature_range = trim($_POST['temperature_range'] ?? '');
            $humidity_level = trim($_POST['humidity_level'] ?? '');
            $pruning_instructions = trim($_POST['pruning_instructions'] ?? '');

            $check = $pdo->prepare("SELECT id FROM plant_care_guides WHERE plant_id = ?");
            $check->execute([$plant_id]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("UPDATE plant_care_guides SET soil_type = ?, watering_schedule = ?, fertilizer_details = ?, sunlight_requirement = ?, temperature_range = ?, humidity_level = ?, pruning_instructions = ? WHERE plant_id = ?");
                $stmt->execute([$soil_type, $watering_schedule, $fertilizer_details, $sunlight_requirement, $temperature_range, $humidity_level, $pruning_instructions, $plant_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO plant_care_guides (plant_id, soil_type, watering_schedule, fertilizer_details, sunlight_requirement, temperature_range, humidity_level, pruning_instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$plant_id, $soil_type, $watering_schedule, $fertilizer_details, $sunlight_requirement, $temperature_range, $humidity_level, $pruning_instructions]);
            }

            echo json_encode(['status' => 'success', 'message' => 'Care guide saved successfully!']);
            break;

        /* ==========================================================================
           5. PLANT DISEASE CRUD
           ========================================================================== */
        case 'save_disease':
            $id = intval($_POST['id'] ?? 0);
            $plant_id = intval($_POST['plant_id'] ?? 0) ?: null;
            $disease_name = trim($_POST['disease_name'] ?? '');
            $symptoms = trim($_POST['symptoms'] ?? '');
            $cause = trim($_POST['cause'] ?? '');
            $prevention = trim($_POST['prevention'] ?? '');
            $treatment = trim($_POST['treatment'] ?? '');

            if ($disease_name === '') {
                echo json_encode(['status' => 'error', 'message' => 'Disease name is required.']);
                exit;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE plant_diseases SET plant_id = ?, disease_name = ?, symptoms = ?, cause = ?, prevention = ?, treatment = ? WHERE id = ?");
                $stmt->execute([$plant_id, $disease_name, $symptoms, $cause, $prevention, $treatment, $id]);
                $msg = 'Disease information updated!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO plant_diseases (plant_id, disease_name, symptoms, cause, prevention, treatment) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$plant_id, $disease_name, $symptoms, $cause, $prevention, $treatment]);
                $id = $pdo->lastInsertId();
                $msg = 'Disease entry created successfully!';
            }

            echo json_encode(['status' => 'success', 'message' => $msg, 'id' => $id]);
            break;

        case 'delete_disease':
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid disease ID.']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM plant_diseases WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Disease entry deleted successfully!']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid or specified action required.']);
            break;
    }
} catch (\Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()]);
}
?>
