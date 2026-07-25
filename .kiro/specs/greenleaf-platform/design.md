# GreenLeaf Smart Plant Care Platform — Design Document

## 1. System Architecture Overview

### Request / Response Flow

```
Browser
  └─► PHP page (water-reminder.php, my-plants.php, …)
        └─► JS fetch()  [assets/js/*.js]
              └─► API endpoint  [api/api_*.php]
                    └─► PDO prepared statement
                          └─► MySQL (greenleaf_db)
                                └─► JSON response
                                      └─► JS renders / mutates DOM
```

Every API file follows the same envelope:

```json
{ "status": "success"|"error", "message": "...", "data": [...] }
```

### Session Namespaces

| Namespace | Key | Set by | Checked by |
|-----------|-----|--------|------------|
| User | `$_SESSION['user_id']` | `api_users.php` register/login | `requireUserAuth()` in every user API |
| User | `$_SESSION['user_name']` | same | `includes/header.php` (nav display) |
| User | `$_SESSION['user_email']` | same | profile actions |
| Admin | `$_SESSION['admin_logged_in']` | `api_plants.php` admin_login | `admin.php` gate + `api_admin.php` |
| Admin | `$_SESSION['admin_name']` | same | admin header banner |
| Admin | `$_SESSION['admin_username']` | same | change_admin_password |

The two namespaces are completely independent — a logged-in user does not gain admin access and vice versa.

### Static File Layout

```
Green Leaf/
├── index.php                   (homepage — existing, minor nav update)
├── plant-library.php           (existing, unchanged)
├── admin.php                   (existing, expanded with 9 new tabs)
├── water-reminder.php          NEW — user module page
├── my-plants.php               NEW — user module page
├── plant-health.php            NEW — user module page
├── plant-calendar.php          NEW — user module page
├── growth-tracker.php          NEW — user module page
│
├── api/
│   ├── api_plants.php          (existing — Plant Library + admin login)
│   ├── api_users.php           NEW — register, login, logout, profile
│   ├── api_reminders.php       NEW — water reminder CRUD + mark_watered
│   ├── api_my_plants.php       NEW — my plants CRUD + image upload
│   ├── api_health.php          NEW — health record CRUD
│   ├── api_calendar.php        NEW — calendar event CRUD + month fetch
│   ├── api_growth.php          NEW — growth record CRUD + image upload
│   └── api_admin.php           NEW — admin dashboard/users/modules/reports/settings
│
├── assets/
│   ├── css/style.css           (existing, new module classes appended at end)
│   └── js/
│       ├── admin.js            (existing, unchanged)
│       ├── main.js             (existing, unchanged)
│       ├── water-reminder.js   NEW
│       ├── my-plants.js        NEW
│       ├── plant-health.js     NEW
│       ├── plant-calendar.js   NEW
│       └── growth-tracker.js   NEW
│
├── config/
│   ├── db.php                  (existing, unchanged)
│   └── init_db.php             (existing, ADD 8 new table blocks)
│
├── includes/
│   ├── header.php              (existing, update nav for user auth state)
│   └── footer.php              (existing, unchanged)
│
└── uploads/
    ├── plants/                 (existing)
    ├── myplants/               NEW — created by handleImageUpload()
    └── growth/                 NEW — created by handleImageUpload()
```

---

## 2. New File Inventory

### New User-Facing Pages (root)

| File | Purpose |
|------|---------|
| `water-reminder.php` | Reminder cards grid, mark-as-watered, history modal |
| `my-plants.php` | Plant inventory with image upload, search, filter |
| `plant-health.php` | Health timeline per plant, recovery strip |
| `plant-calendar.php` | Month-view calendar with coloured event pills |
| `growth-tracker.php` | Growth list, stats bar, height-delta display |

### New API Files (api/)

| File | Responsibilities |
|------|----------------|
| `api_users.php` | register, login, logout, get/update profile, change_password |
| `api_reminders.php` | reminder CRUD, mark_watered, get_watering_history |
| `api_my_plants.php` | my_plant CRUD + image upload, get_categories proxy |
| `api_health.php` | health record CRUD |
| `api_calendar.php` | calendar event CRUD, get_events by year/month |
| `api_growth.php` | growth record CRUD + image upload |
| `api_admin.php` | dashboard stats, user mgmt, all-module mgmt, reports, settings |

### New JS Files (assets/js/)

Each module JS file owns: `load*()`, `render*()`, modal open/close, form submit, delete confirm, and `showToast()` (shared helper already defined in admin.js — re-implemented locally per page to keep files self-contained).

### Modified Existing Files

| File | Change |
|------|--------|
| `config/init_db.php` | Append 8 new `CREATE TABLE IF NOT EXISTS` blocks + seed site_settings |
| `includes/header.php` | Add PHP session check — show user name + module links when `$_SESSION['user_id']` is set; else show Login/Register |
| `admin.php` | Add 9 new tab buttons and tab-content panels after existing 4 tabs |
| `assets/css/style.css` | Append module-specific CSS classes at the end of the file |

---

## 3. Database Schema

All new table definitions are appended inside `initGreenLeafDatabase($pdo)` in `config/init_db.php`, after the existing four table blocks. They must be created in FK-dependency order.

```sql
-- ----------------------------------------------------------------
-- 1. users  (no FK dependencies)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- 2. my_plants  (FK → users, categories)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS my_plants (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT           NOT NULL,
    name              VARCHAR(150)  NOT NULL,
    category_id       INT           NULL,
    watering_schedule VARCHAR(255)  NULL,
    health_status     ENUM('Healthy','Needs Attention','Critical') DEFAULT 'Healthy',
    image_path        VARCHAR(255)  NULL,
    created_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- 3. water_reminders  (FK → users, my_plants)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS water_reminders (
    id                  INT  AUTO_INCREMENT PRIMARY KEY,
    user_id             INT  NOT NULL,
    my_plant_id         INT  NOT NULL,
    frequency_type      ENUM('Daily','Weekly','Custom') DEFAULT 'Weekly',
    frequency_days      INT  DEFAULT 7,
    last_watered_date   DATE NULL,
    next_watering_date  DATE NOT NULL,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (my_plant_id) REFERENCES my_plants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- 4. watering_logs  (FK → water_reminders)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS watering_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    reminder_id INT NOT NULL,
    watered_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reminder_id) REFERENCES water_reminders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- 5. health_records  (FK → users, my_plants)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS health_records (
    id               INT  AUTO_INCREMENT PRIMARY KEY,
    user_id          INT  NOT NULL,
    my_plant_id      INT  NOT NULL,
    health_status    ENUM('Healthy','Needs Attention','Critical') NOT NULL,
    symptoms         TEXT NULL,
    treatment_notes  TEXT NULL,
    record_date      DATE NOT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (my_plant_id) REFERENCES my_plants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- 6. calendar_events  (FK → users, my_plants nullable)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS calendar_events (
    id          INT  AUTO_INCREMENT PRIMARY KEY,
    user_id     INT  NOT NULL,
    my_plant_id INT  NULL,
    event_type  ENUM('Watering','Fertilizing','Pruning','Repotting','Harvesting') NOT NULL,
    event_date  DATE NOT NULL,
    notes       TEXT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (my_plant_id) REFERENCES my_plants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- 7. growth_records  (FK → users, my_plants)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS growth_records (
    id           INT           AUTO_INCREMENT PRIMARY KEY,
    user_id      INT           NOT NULL,
    my_plant_id  INT           NOT NULL,
    record_date  DATE          NOT NULL,
    height_cm    DECIMAL(6,2)  NOT NULL DEFAULT 0.00,
    leaf_count   INT           NOT NULL DEFAULT 0,
    is_flowering TINYINT(1)    DEFAULT 0,
    notes        TEXT          NULL,
    image_path   VARCHAR(255)  NULL,
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (my_plant_id) REFERENCES my_plants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- 8. site_settings  (standalone — no FK dependencies)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_settings (
    id            INT          AUTO_INCREMENT PRIMARY KEY,
    setting_key   VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT         NULL,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default site settings
INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
    ('site_name',        'GreenLeaf'),
    ('site_description', 'Smart Plant Care Platform');
```

> **Integration note:** Add the above SQL inside `initGreenLeafDatabase()` in `config/init_db.php` after the existing `admins` table block, wrapped in the existing `try/catch`. Because `categories` already exists before these blocks run, the `my_plants.category_id` FK is safe.

---

## 4. Authentication Design

### Session Key Reference

```php
// User session keys (set in api_users.php register/login)
$_SESSION['user_id']    = $userId;      // int
$_SESSION['user_name']  = $name;        // string
$_SESSION['user_email'] = $email;       // string

// Admin session keys (set in api_plants.php admin_login — existing)
$_SESSION['admin_logged_in'] = true;
$_SESSION['admin_name']      = $name;   // string
$_SESSION['admin_username']  = $username; // string
```

### requireUserAuth() Guard

Place at the top of every user write-action block in each API file:

```php
function requireUserAuth(): void {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized. Please log in.']);
        exit;
    }
}
```

### Registration Flow

1. Receive `name`, `email`, `password` via POST.
2. Validate: `email` not empty + valid format; `password` length ≥ 8.
3. Check `SELECT id FROM users WHERE email = ?` — if row exists, return error.
4. `password_hash($password, PASSWORD_DEFAULT)`.
5. `INSERT INTO users (name, email, password)`.
6. Set `$_SESSION['user_id']`, `user_name`, `user_email`.
7. Return `{status:'success', message:'Registration successful!', user_id: $id}`.

### Login Flow

1. Receive `email`, `password`.
2. `SELECT * FROM users WHERE email = ?`.
3. `password_verify($password, $row['password'])` — if fails, return error.
4. Set session keys.
5. Return `{status:'success', message:'Login successful!', user_name: $name}`.

### Logout Flow

```php
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
              $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
echo json_encode(['status' => 'success', 'message' => 'Logged out.']);
// JS: window.location.href = 'index.php';
```

### header.php Update

Add after the existing `<ul class="nav-menu">` items, using a PHP block:

```php
<?php if (!empty($_SESSION['user_id'])): ?>
    <!-- Authenticated user nav links -->
    <li class="nav-item"><a href="water-reminder.php">Water Reminder</a></li>
    <li class="nav-item"><a href="my-plants.php">My Plants</a></li>
    <li class="nav-item"><a href="plant-health.php">Plant Health</a></li>
    <li class="nav-item"><a href="plant-calendar.php">Plant Calendar</a></li>
    <li class="nav-item"><a href="growth-tracker.php">Growth Tracker</a></li>
    <li class="nav-item">
        <a href="#" onclick="logoutUser()" class="profile-nav-item">
            <i class="fa-solid fa-user"></i>
            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
        </a>
    </li>
<?php else: ?>
    <!-- Guest nav links (existing anchor hrefs updated to real pages) -->
    <li class="nav-item"><a href="water-reminder.php">Water Reminder</a></li>
    <li class="nav-item"><a href="my-plants.php">My Plants</a></li>
    <li class="nav-item"><a href="plant-health.php">Plant Health</a></li>
    <li class="nav-item"><a href="plant-calendar.php">Plant Calendar</a></li>
    <li class="nav-item"><a href="growth-tracker.php">Growth Tracker</a></li>
    <li class="nav-item">
        <a href="my-plants.php" class="profile-nav-item" style="background:#4A5D52;color:#FFF5E7;">
            <i class="fa-solid fa-right-to-bracket"></i> Login / Register
        </a>
    </li>
<?php endif; ?>
```

Replace the existing static `index.php#reminder`, `index.php#myplants`, etc. anchor hrefs with the real page URLs shown above.

---

## 5. Complete API Action Reference

All API files share this structure:

```php
<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!$pdo) { echo json_encode(['status'=>'error','message'=>'DB unavailable']); exit; }
$action = $_REQUEST['action'] ?? '';
try {
    switch ($action) {
        // ... cases ...
        default:
            echo json_encode(['status'=>'error','message'=>'Unknown action.']);
    }
} catch (\Exception $e) {
    echo json_encode(['status'=>'error','message'=>'Server error: '.$e->getMessage()]);
}
```

### api/api_users.php

| Action | Method | Auth | Input | Output |
|--------|--------|------|-------|--------|
| `register` | POST | none | name, email, password | `{status, message, user_id}` |
| `login` | POST | none | email, password | `{status, message, user_name}` |
| `logout` | POST | user | — | `{status, message}` |
| `get_profile` | GET | user | — | `{status, data:{id,name,email,created_at}}` |
| `update_profile` | POST | user | name, email | `{status, message}` |
| `change_password` | POST | user | current_password, new_password | `{status, message}` |

### api/api_reminders.php

| Action | Method | Auth | Input | Output |
|--------|--------|------|-------|--------|
| `get_reminders` | GET | user | — | `{status, data:[{id,my_plant_id,plant_name,frequency_type,frequency_days,last_watered_date,next_watering_date,is_overdue}]}` |
| `save_reminder` | POST | user | id(0=new), my_plant_id, frequency_type, frequency_days, start_date | `{status, message, id}` |
| `delete_reminder` | POST | user | id | `{status, message}` |
| `mark_watered` | POST | user | reminder_id | `{status, message, next_watering_date}` |
| `get_watering_history` | GET | user | reminder_id | `{status, data:[{id,watered_at}]}` |

**mark_watered logic:**

```php
$today = date('Y-m-d');
// INSERT watering_log
$pdo->prepare("INSERT INTO watering_logs (reminder_id) VALUES (?)")->execute([$reminderId]);
// Fetch frequency
$r = $pdo->prepare("SELECT frequency_type, frequency_days FROM water_reminders WHERE id=? AND user_id=?");
$r->execute([$reminderId, $_SESSION['user_id']]);
$reminder = $r->fetch();
$next = calculateNextWateringDate($reminder['frequency_type'], $reminder['frequency_days'], $today);
// UPDATE reminder
$pdo->prepare("UPDATE water_reminders SET last_watered_date=?, next_watering_date=? WHERE id=? AND user_id=?")
    ->execute([$today, $next, $reminderId, $_SESSION['user_id']]);
```

**is_overdue** computed in SELECT: `(next_watering_date <= CURDATE()) AS is_overdue`

### api/api_my_plants.php

| Action | Method | Auth | Input | Output |
|--------|--------|------|-------|--------|
| `get_my_plants` | GET | user | q, category_id, health_status | `{status, data:[{id,name,category_name,watering_schedule,health_status,image_path}]}` |
| `save_my_plant` | POST | user | id, name, category_id, watering_schedule, health_status + file:plant_image | `{status, message, id}` |
| `delete_my_plant` | POST | user | id | `{status, message}` — also deletes image file |
| `get_categories` | GET | none | — | `{status, data:[{id,name}]}` — proxies categories table |

**Image upload directory:** `uploads/myplants/`  
**delete_my_plant:** fetch `image_path`, unlink if starts with `uploads/myplants/`, then DELETE row (cascade handles child rows).

### api/api_health.php

| Action | Method | Auth | Input | Output |
|--------|--------|------|-------|--------|
| `get_health_records` | GET | user | my_plant_id | `{status, data:[{id,health_status,symptoms,treatment_notes,record_date}]}` ORDER BY record_date DESC |
| `save_health_record` | POST | user | id, my_plant_id, health_status, symptoms, treatment_notes, record_date | `{status, message, id}` |
| `delete_health_record` | POST | user | id | `{status, message}` |

### api/api_calendar.php

| Action | Method | Auth | Input | Output |
|--------|--------|------|-------|--------|
| `get_events` | GET | user | year, month | `{status, data:[{id,my_plant_id,plant_name,event_type,event_date,notes}]}` |
| `save_event` | POST | user | id, my_plant_id, event_type, event_date, notes | `{status, message, id}` |
| `delete_event` | POST | user | id | `{status, message}` |
| `get_my_plants_list` | GET | user | — | `{status, data:[{id,name}]}` |

**get_events SQL:** `WHERE user_id=? AND YEAR(event_date)=? AND MONTH(event_date)=? ORDER BY event_date ASC`

### api/api_growth.php

| Action | Method | Auth | Input | Output |
|--------|--------|------|-------|--------|
| `get_growth_records` | GET | user | my_plant_id | `{status, data:[…]}` ORDER BY record_date ASC |
| `save_growth_record` | POST | user | id, my_plant_id, record_date, height_cm(≥0), leaf_count(≥0), is_flowering, notes + file:progress_image | `{status, message, id}` |
| `delete_growth_record` | POST | user | id | `{status, message}` — also unlinks image in `uploads/growth/` |

**Image upload directory:** `uploads/growth/`

### api/api_admin.php

All actions require: `if (empty($_SESSION['admin_logged_in'])) { echo json_encode(['status'=>'error','message'=>'Unauthorized']); exit; }`

| Action | Method | Output summary |
|--------|--------|----------------|
| `get_dashboard_stats` | GET | `{total_users, total_my_plants, active_reminders, events_this_month, total_health_records, total_growth_records}` |
| `get_users` | GET | `[{id,name,email,created_at,plant_count}]` |
| `save_user` | POST | create/update user; bcrypt hash on password |
| `delete_user` | POST | DELETE users WHERE id — cascades all child data |
| `get_all_reminders` | GET | JOIN users + my_plants; supports `q` filter |
| `save_reminder_admin` | POST | update frequency_type, frequency_days; recalculate next_watering_date |
| `delete_reminder_admin` | POST | DELETE water_reminders WHERE id |
| `get_all_my_plants` | GET | JOIN users + categories; supports `q`, `category_id`, `user_id` |
| `delete_my_plant_admin` | POST | DELETE my_plants WHERE id; cascade + image cleanup |
| `get_all_health_records` | GET | JOIN users + my_plants; supports `health_status`, `user_id` |
| `save_health_record_admin` | POST | update health_status, symptoms, treatment_notes |
| `delete_health_record_admin` | POST | DELETE health_records WHERE id |
| `get_all_events` | GET | JOIN users + my_plants; supports `event_type`, `user_id` |
| `save_event_admin` | POST | update event_type, event_date, notes |
| `delete_event_admin` | POST | DELETE calendar_events WHERE id |
| `get_all_growth_records` | GET | JOIN users + my_plants; supports `user_id`, `q` |
| `save_growth_record_admin` | POST | update height_cm, leaf_count, is_flowering, notes |
| `delete_growth_record_admin` | POST | DELETE growth_records + image file |
| `get_reports` | GET | aggregate stats (see Reports section) |
| `get_settings` | GET | `{site_name, site_description}` |
| `save_settings` | POST | UPSERT site_settings for site_name, site_description |
| `update_admin_profile` | POST | UPDATE admins SET name=?, email=? WHERE id=? |
| `change_admin_password` | POST | verify current, bcrypt new, UPDATE admins |

**get_reports SQL sketch:**

```php
$usersTotal   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$plantsTotal  = $pdo->query("SELECT COUNT(*) FROM my_plants")->fetchColumn();
$wateringLogs = $pdo->query("SELECT COUNT(*) FROM watering_logs")->fetchColumn();
$totalReminders = $pdo->query("SELECT COUNT(*) FROM water_reminders")->fetchColumn();
$overdueCount = $pdo->query("SELECT COUNT(*) FROM water_reminders WHERE next_watering_date <= CURDATE()")->fetchColumn();
$overduePct   = $totalReminders > 0 ? round($overdueCount / $totalReminders * 100, 1) : 0;
$healthStats  = $pdo->query("SELECT health_status, COUNT(*) AS cnt FROM health_records GROUP BY health_status")->fetchAll();
$growthTotal  = $pdo->query("SELECT COUNT(*) FROM growth_records")->fetchColumn();
$growthAvg    = $pdo->query("SELECT AVG(height_cm) FROM growth_records")->fetchColumn();
$topCats      = $pdo->query("SELECT c.name, COUNT(mp.id) AS cnt FROM categories c LEFT JOIN my_plants mp ON mp.category_id=c.id GROUP BY c.id ORDER BY cnt DESC LIMIT 5")->fetchAll();
$monthly      = $pdo->query("SELECT MONTH(watered_at) AS m, COUNT(*) AS watering_logs FROM watering_logs WHERE YEAR(watered_at)=YEAR(CURDATE()) GROUP BY m")->fetchAll();
// Similar queries for health_records and calendar_events by month
```

---

## 6. Shared Utility Functions

Place these two functions in a shared block near the top of any API file that uses them (after the `session_start()` call, before the `switch`), or extract to `config/helpers.php` and `require_once` it.

### calculateNextWateringDate

```php
function calculateNextWateringDate(string $frequencyType, int $frequencyDays, string $fromDate): string {
    $date = new DateTime($fromDate);
    match ($frequencyType) {
        'Daily'  => $date->modify('+1 day'),
        'Weekly' => $date->modify('+7 days'),
        default  => $date->modify("+{$frequencyDays} days"),
    };
    return $date->format('Y-m-d');
}
```

Used by: `api_reminders.php` (save_reminder, mark_watered) and `api_admin.php` (save_reminder_admin).

### handleImageUpload

```php
/**
 * @param  array  $file      $_FILES['field_name']
 * @param  string $uploadDir Absolute path, trailing slash — created if missing
 * @param  string $prefix    Filename prefix, e.g. 'plant' or 'growth'
 * @return string|false      Relative path from project root, or false on failure
 */
function handleImageUpload(array $file, string $uploadDir, string $prefix): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return false;
    if (!file_exists($uploadDir)) @mkdir($uploadDir, 0777, true);
    $filename = $prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) return false;
    return $filename;
}
```

**Caller pattern in api_my_plants.php:**

```php
$imagePath = null;
if (!empty($_FILES['plant_image']['name'])) {
    $dir = __DIR__ . '/../uploads/myplants/';
    $filename = handleImageUpload($_FILES['plant_image'], $dir, 'plant');
    if ($filename === false) {
        echo json_encode(['status'=>'error','message'=>'Image upload failed. Accepted: JPG, PNG, WEBP.']);
        exit;
    }
    $imagePath = 'uploads/myplants/' . $filename;
}
```

**Caller pattern in api_growth.php:**

```php
$imagePath = null;
if (!empty($_FILES['progress_image']['name'])) {
    $dir = __DIR__ . '/../uploads/growth/';
    $filename = handleImageUpload($_FILES['progress_image'], $dir, 'growth');
    if ($filename === false) {
        echo json_encode(['status'=>'error','message'=>'Image upload failed. Accepted: JPG, PNG, WEBP.']);
        exit;
    }
    $imagePath = 'uploads/growth/' . $filename;
}
```

**Image delete pattern** (used in delete_my_plant, delete_growth_record, delete_my_plant_admin, delete_growth_record_admin):

```php
if ($row['image_path'] && str_starts_with($row['image_path'], 'uploads/')) {
    $abs = __DIR__ . '/../' . $row['image_path'];
    if (file_exists($abs)) @unlink($abs);
}
```

---

## 7. Page Layout Designs

All user module pages follow this PHP skeleton:

```php
<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/db.php';
include_once 'includes/header.php';
// Auth gate — redirect guests to my-plants.php (which shows login/register)
if (empty($_SESSION['user_id'])) {
    header('Location: my-plants.php');
    exit;
}
?>
<div class="module-page">
    <!-- page content -->
</div>
<script src="assets/js/PAGE-NAME.js"></script>
<?php include_once 'includes/footer.php'; ?>
```

`my-plants.php` is the exception: guests land there and see a login/register form inline instead of being redirected.

---

### water-reminder.php

**PHP:** session_start → auth check (redirect if not logged in) → include header.

**HTML structure:**

```html
<div class="module-page">
  <div class="module-header">
    <h1><i class="fa-solid fa-droplet"></i> Water Reminders</h1>
    <button class="btn btn-primary" id="btn-add-reminder">+ Add Reminder</button>
  </div>

  <!-- Reminder cards grid -->
  <div class="reminder-cards-grid" id="reminders-grid">
    <!-- JS renders .reminder-card elements here -->
  </div>
</div>

<!-- Add/Edit Reminder Modal -->
<div class="modal-overlay" id="reminderModal">
  <div class="modal-container" style="max-width:520px;">
    <div class="modal-header"><h3 id="reminderModalTitle">...</h3>
      <button class="close-modal" data-modal="reminderModal">&times;</button></div>
    <form id="reminderForm">
      <input type="hidden" name="action" value="save_reminder">
      <input type="hidden" name="id" id="reminder_id" value="0">
      <div class="modal-body">
        <div class="form-group">
          <label>Plant *</label>
          <select name="my_plant_id" id="reminder_plant_select" class="form-control" required></select>
        </div>
        <div class="form-group">
          <label>Frequency</label>
          <div style="display:flex;gap:16px;margin-top:4px;">
            <label><input type="radio" name="frequency_type" value="Daily"> Daily</label>
            <label><input type="radio" name="frequency_type" value="Weekly" checked> Weekly</label>
            <label><input type="radio" name="frequency_type" value="Custom"> Custom</label>
          </div>
        </div>
        <div class="form-group" id="custom-days-group" style="display:none;">
          <label>Every N days</label>
          <input type="number" name="frequency_days" id="frequency_days" class="form-control" min="1" value="7">
        </div>
        <div class="form-group">
          <label>Start Date *</label>
          <input type="date" name="start_date" id="reminder_start_date" class="form-control" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary close-modal" data-modal="reminderModal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Reminder</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Watering History Modal -->
<div class="modal-overlay" id="historyModal">
  <div class="modal-container" style="max-width:460px;">
    <div class="modal-header"><h3>Watering History</h3>
      <button class="close-modal" data-modal="historyModal">&times;</button></div>
    <div class="modal-body" id="historyModalBody"></div>
  </div>
</div>
```

**Rendered .reminder-card HTML (JS template):**

```html
<div class="reminder-card ${isOverdue ? 'overdue' : ''}" data-id="${r.id}">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;">
    <h3>${escapeHtml(r.plant_name)}</h3>
    ${isOverdue ? '<span class="badge" style="background:#e57373;color:#fff;">Overdue</span>' : ''}
  </div>
  <p><i class="fa-solid fa-rotate"></i> ${escapeHtml(r.frequency_type)}
     ${r.frequency_type==='Custom' ? '(every '+r.frequency_days+' days)' : ''}</p>
  <p><i class="fa-solid fa-calendar-check"></i> Last watered: ${r.last_watered_date || 'Never'}</p>
  <p><i class="fa-solid fa-calendar-days"></i> Next due: <strong>${r.next_watering_date}</strong></p>
  <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap;">
    <button class="btn btn-primary btn-sm" onclick="markWatered(${r.id})">
      <i class="fa-solid fa-droplet"></i> Mark Watered
    </button>
    <button class="btn-sm btn-info" onclick="openHistory(${r.id})">History</button>
    <button class="btn-sm btn-edit" onclick="editReminder(${r.id})">Edit</button>
    <button class="btn-sm btn-danger" onclick="deleteReminder(${r.id})">Delete</button>
  </div>
</div>
```

---

### my-plants.php

**Auth:** If not logged in, show an inline login/register card (not a redirect) so guests can register.

**HTML structure:**

```html
<div class="module-page">
  <!-- Guest view: login + register tabs -->
  <div id="auth-section" style="display:<?= empty($_SESSION['user_id']) ? 'block' : 'none' ?>;">
    <!-- tab: Login / Register forms -->
  </div>

  <!-- Authenticated view -->
  <div id="plants-section" style="display:<?= !empty($_SESSION['user_id']) ? 'block' : 'none' ?>;">
    <div class="module-header">
      <h1><i class="fa-solid fa-seedling"></i> My Plants</h1>
      <button class="btn btn-primary" id="btn-add-plant">+ Add Plant</button>
    </div>
    <div class="action-bar">
      <div class="search-filter-wrapper">
        <div class="search-box">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" id="plant-search" class="search-input" placeholder="Search plants...">
        </div>
        <select id="plant-cat-filter" class="filter-select"><option value="">All Categories</option></select>
        <select id="plant-health-filter" class="filter-select">
          <option value="">All Health</option>
          <option value="Healthy">Healthy</option>
          <option value="Needs Attention">Needs Attention</option>
          <option value="Critical">Critical</option>
        </select>
      </div>
    </div>
    <div class="plant-grid" id="my-plants-grid"></div>
  </div>
</div>

<!-- Add/Edit Plant Modal (enctype multipart) -->
<div class="modal-overlay" id="plantModal"> ... </div>
```

**Plant card JS template:**

```html
<div class="plant-grid-card">
  <img src="${imgSrc}" style="width:100%;height:200px;object-fit:cover;border-radius:10px 10px 0 0;">
  <div style="padding:16px;">
    <span class="badge badge-category">${escapeHtml(p.category_name||'Uncategorized')}</span>
    <h3 style="margin:8px 0 4px;">${escapeHtml(p.name)}</h3>
    <span class="health-status-badge ${healthClass(p.health_status)}">${escapeHtml(p.health_status)}</span>
    <p style="margin-top:8px;font-size:0.88rem;color:#6E8B7A;">
      <i class="fa-solid fa-droplet"></i> ${escapeHtml(p.watering_schedule||'No schedule set')}
    </p>
    <div class="action-btns" style="margin-top:12px;">
      <button class="btn-sm btn-edit" onclick="editPlant(${p.id})">Edit</button>
      <button class="btn-sm btn-danger" onclick="deletePlant(${p.id})">Delete</button>
    </div>
  </div>
</div>
```

Where `healthClass(s)` returns `'healthy'`, `'needs-attention'`, or `'critical'` matching CSS badge modifiers.

---

### plant-health.php

```html
<div class="module-page">
  <div class="module-header">
    <h1><i class="fa-solid fa-heart-pulse"></i> Plant Health</h1>
    <button class="btn btn-primary" id="btn-add-health">+ Add Health Record</button>
  </div>

  <div class="action-bar">
    <div class="form-group" style="margin:0;">
      <label>Select Plant</label>
      <select id="health-plant-select" class="filter-select" style="min-width:240px;">
        <option value="">— Choose a plant —</option>
      </select>
    </div>
  </div>

  <!-- Recovery strip: sequence of status badges oldest→newest -->
  <div id="recovery-strip" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px;"></div>

  <!-- Health timeline -->
  <div class="health-timeline" id="health-timeline">
    <p style="color:#6E8B7A;">Select a plant above to view its health history.</p>
  </div>
</div>
```

**Timeline item JS template:**

```html
<div class="health-timeline-item">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
    <span class="health-status-badge ${healthClass(r.health_status)}">${r.health_status}</span>
    <span style="font-size:0.85rem;color:#6E8B7A;">${r.record_date}</span>
  </div>
  ${r.symptoms ? '<p><strong>Symptoms:</strong> '+escapeHtml(r.symptoms)+'</p>' : ''}
  ${r.treatment_notes ? '<p><strong>Treatment:</strong> '+escapeHtml(r.treatment_notes)+'</p>' : ''}
  <div class="action-btns" style="margin-top:8px;">
    <button class="btn-sm btn-edit" onclick="editRecord(${r.id})">Edit</button>
    <button class="btn-sm btn-danger" onclick="deleteRecord(${r.id})">Delete</button>
  </div>
</div>
```

**Care recommendation strip:** When a record with status `Needs Attention` or `Critical` is displayed, show a coloured alert box:

```html
<div style="background:rgba(244,67,54,0.08);border-left:4px solid #e57373;padding:14px 18px;border-radius:8px;margin-bottom:16px;">
  <strong style="color:#c62828;"><i class="fa-solid fa-triangle-exclamation"></i> Care Needed:</strong>
  <p style="margin-top:4px;color:#4A5D52;">Based on recorded symptoms, check for overwatering, pest infestation, or nutrient deficiency. Isolate the plant if Critical.</p>
</div>
```

---

### plant-calendar.php

```html
<div class="module-page">
  <div class="module-header">
    <h1><i class="fa-solid fa-calendar-days"></i> Plant Calendar</h1>
    <button class="btn btn-primary" id="btn-add-event">+ Add Event</button>
  </div>

  <div class="calendar-wrapper">
    <div class="calendar-nav">
      <button id="cal-prev" class="btn btn-secondary" style="padding:8px 18px;">&#8249; Prev</button>
      <h2 id="cal-title" style="font-size:1.4rem;color:#4A5D52;"></h2>
      <button id="cal-next" class="btn btn-secondary" style="padding:8px 18px;">Next &#8250;</button>
    </div>

    <div class="calendar-grid" id="cal-grid">
      <!-- 7 header cells + up to 42 day cells rendered by JS -->
    </div>
  </div>
</div>

<!-- Event detail modal (click on day) -->
<div class="modal-overlay" id="dayEventsModal">
  <div class="modal-container" style="max-width:480px;">
    <div class="modal-header"><h3 id="dayModalTitle">Events</h3>
      <button class="close-modal" data-modal="dayEventsModal">&times;</button></div>
    <div class="modal-body" id="dayEventsBody"></div>
  </div>
</div>

<!-- Add/Edit event modal -->
<div class="modal-overlay" id="eventModal"> ... </div>
```

---

### growth-tracker.php

```html
<div class="module-page">
  <div class="module-header">
    <h1><i class="fa-solid fa-chart-line"></i> Growth Tracker</h1>
    <button class="btn btn-primary" id="btn-add-growth">+ Add Record</button>
  </div>

  <div class="action-bar">
    <select id="growth-plant-select" class="filter-select" style="min-width:240px;">
      <option value="">— Choose a plant —</option>
    </select>
  </div>

  <!-- Stats bar -->
  <div class="stat-cards-grid" id="growth-stats" style="margin-bottom:28px;">
    <div class="stat-card">
      <div class="stat-number" id="stat-total-records">0</div>
      <div class="stat-label">Total Records</div>
    </div>
    <div class="stat-card">
      <div class="stat-number" id="stat-height-gained">0.0 cm</div>
      <div class="stat-label">Height Gained</div>
    </div>
    <div class="stat-card">
      <div class="stat-number" id="stat-leaf-count">0</div>
      <div class="stat-label">Current Leaf Count</div>
    </div>
  </div>

  <div class="growth-list" id="growth-list">
    <p style="color:#6E8B7A;">Select a plant to view its growth history.</p>
  </div>
</div>
```

**Growth item JS template:**

```html
<div class="growth-item">
  ${r.image_path
    ? `<img src="${escapeHtml(r.image_path)}" class="growth-thumb" alt="Progress photo">`
    : `<div class="growth-thumb" style="background:#FFF5E7;display:flex;align-items:center;justify-content:center;">
         <i class="fa-solid fa-seedling" style="color:#AFC1B3;font-size:1.6rem;"></i></div>`
  }
  <div style="flex:1;">
    <div style="display:flex;justify-content:space-between;">
      <strong>${r.record_date}</strong>
      ${r.is_flowering ? '<span class="badge" style="background:rgba(171,71,188,0.15);color:#ab47bc;">🌸 Flowering</span>' : ''}
    </div>
    <p style="margin:4px 0;"><i class="fa-solid fa-ruler-vertical"></i> ${r.height_cm} cm &nbsp;
       <i class="fa-solid fa-leaf"></i> ${r.leaf_count} leaves</p>
    ${r.notes ? '<p style="color:#6E8B7A;font-size:0.88rem;">'+escapeHtml(r.notes)+'</p>' : ''}
    <div class="action-btns" style="margin-top:8px;">
      <button class="btn-sm btn-edit" onclick="editGrowth(${r.id})">Edit</button>
      <button class="btn-sm btn-danger" onclick="deleteGrowth(${r.id})">Delete</button>
    </div>
  </div>
</div>
```

---

## 8. Admin Panel New Tab Structure

### Tab Button Additions

In `admin.php`, **after** the existing four `<button class="admin-tab-btn">` elements, append:

```html
<button class="admin-tab-btn active" data-tab="dashboard-tab">
    <i class="fa-solid fa-gauge-high"></i> Dashboard
</button>
<button class="admin-tab-btn" data-tab="users-tab">
    <i class="fa-solid fa-users"></i> Users
</button>
<button class="admin-tab-btn" data-tab="reminders-admin-tab">
    <i class="fa-solid fa-droplet"></i> Water Reminders
</button>
<button class="admin-tab-btn" data-tab="myplants-admin-tab">
    <i class="fa-solid fa-seedling"></i> My Plants
</button>
<button class="admin-tab-btn" data-tab="health-admin-tab">
    <i class="fa-solid fa-heart-pulse"></i> Plant Health
</button>
<button class="admin-tab-btn" data-tab="calendar-admin-tab">
    <i class="fa-solid fa-calendar-days"></i> Calendar Events
</button>
<button class="admin-tab-btn" data-tab="growth-admin-tab">
    <i class="fa-solid fa-chart-line"></i> Growth Tracker
</button>
<button class="admin-tab-btn" data-tab="reports-tab">
    <i class="fa-solid fa-chart-pie"></i> Reports &amp; Analytics
</button>
<button class="admin-tab-btn" data-tab="settings-tab">
    <i class="fa-solid fa-sliders"></i> Settings
</button>
```

> Remove `active` from the first Plants tab button and set Dashboard as the default active tab. Update `initAdminTabs()` in `admin.js` — or ensure the existing tab JS already picks up the newly active button — so Dashboard loads its stats on page load.

---

### Dashboard Tab (`#dashboard-tab`)

```html
<div class="tab-content" id="dashboard-tab">
  <div class="stat-cards-grid" id="admin-dashboard-stats">
    <!-- 6 cards rendered by JS on tab load -->
  </div>
</div>
```

**JS:** On `DOMContentLoaded` (or dashboard tab click), fetch `api/api_admin.php?action=get_dashboard_stats` and render:

```javascript
async function loadDashboardStats() {
    const res = await fetch('api/api_admin.php?action=get_dashboard_stats');
    const data = await res.json();
    if (data.status !== 'success') return;
    const s = data.data;
    const icons = ['fa-users','fa-seedling','fa-droplet','fa-calendar-check','fa-heart-pulse','fa-chart-line'];
    const labels = ['Total Users','Total My Plants','Active Reminders',
                    'This Month Events','Health Records','Growth Records'];
    const values = [s.total_users, s.total_my_plants, s.active_reminders,
                    s.events_this_month, s.total_health_records, s.total_growth_records];
    const grid = document.getElementById('admin-dashboard-stats');
    grid.innerHTML = labels.map((l, i) => `
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid ${icons[i]}"></i></div>
            <div class="stat-number">${values[i]}</div>
            <div class="stat-label">${l}</div>
        </div>
    `).join('');
}
```

---

### Users Tab (`#users-tab`)

```html
<div class="tab-content" id="users-tab">
  <div class="action-bar">
    <div class="search-box">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="text" id="user-search" class="search-input" placeholder="Search users...">
    </div>
    <button class="btn btn-primary" id="btn-add-user">+ Add User</button>
  </div>
  <div class="table-card">
    <table class="custom-table">
      <thead><tr>
        <th>Name</th><th>Email</th><th>Registered</th><th>Plants</th><th>Actions</th>
      </tr></thead>
      <tbody id="users-table-body"></tbody>
    </table>
  </div>
</div>
```

User modal: name (text), email (email), password (password, required on new, optional on edit with placeholder "Leave blank to keep current").

---

### Water Reminders Admin Tab (`#reminders-admin-tab`)

```html
<div class="action-bar">
  <div class="search-box">...<input id="reminder-admin-search" ...></div>
</div>
<table class="custom-table">
  <thead><tr>
    <th>User</th><th>Plant</th><th>Frequency</th>
    <th>Last Watered</th><th>Next Due</th><th>Status</th><th>Actions</th>
  </tr></thead>
  <tbody id="reminders-admin-body"></tbody>
</table>
```

Edit modal: frequency_type (select: Daily/Weekly/Custom), frequency_days (number, shown when Custom).

---

### My Plants Admin Tab (`#myplants-admin-tab`)

Filters: user_id select (populated from `get_users`), category_id select.  
Table columns: Owner, Plant Name, Category, Health Status, Actions (Edit name/category/status, Delete).

---

### Plant Health Admin Tab (`#health-admin-tab`)

Filters: health_status select (Healthy / Needs Attention / Critical), user_id select.  
Table columns: Owner, Plant, Status Badge, Symptoms (truncated 60 chars), Date, Actions.

---

### Calendar Events Admin Tab (`#calendar-admin-tab`)

Filters: event_type select (5 options), user_id select.  
Table columns: Owner, Plant, Event Type, Date, Notes (truncated), Actions.

---

### Growth Tracker Admin Tab (`#growth-admin-tab`)

Filters: user_id select, plant search input.  
Table columns: Owner, Plant, Date, Height (cm), Leaves, Flowering (Yes/No), Photo Thumbnail, Actions.

---

### Reports Tab (`#reports-tab`)

```html
<div class="tab-content" id="reports-tab">
  <!-- Row 1: summary stats -->
  <div class="stat-cards-grid" style="grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:24px;">
    <div class="stat-card"><div class="stat-number" id="rpt-users"></div><div class="stat-label">Total Users</div></div>
    <div class="stat-card"><div class="stat-number" id="rpt-plants"></div><div class="stat-label">Total My Plants</div></div>
    <div class="stat-card">
      <div class="stat-number" id="rpt-watering-logs"></div>
      <div class="stat-label">Watering Events Logged</div>
      <div style="font-size:0.85rem;color:#e57373;margin-top:4px;" id="rpt-overdue-pct"></div>
    </div>
  </div>

  <!-- Row 2: health breakdown -->
  <h3 style="margin-bottom:14px;color:#4A5D52;">Health Status Breakdown</h3>
  <div style="display:flex;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <div class="stat-card" style="border-left:4px solid #4caf50;">
      <div class="stat-number" id="rpt-healthy" style="color:#2e7d32;"></div>
      <div class="stat-label">Healthy</div>
    </div>
    <div class="stat-card" style="border-left:4px solid #ff9800;">
      <div class="stat-number" id="rpt-needs-attention" style="color:#e65100;"></div>
      <div class="stat-label">Needs Attention</div>
    </div>
    <div class="stat-card" style="border-left:4px solid #f44336;">
      <div class="stat-number" id="rpt-critical" style="color:#c62828;"></div>
      <div class="stat-label">Critical</div>
    </div>
  </div>

  <!-- Row 3: growth stats -->
  <h3 style="margin-bottom:14px;color:#4A5D52;">Growth Statistics</h3>
  <div class="stat-cards-grid" style="grid-template-columns:repeat(2,1fr);gap:20px;margin-bottom:24px;">
    <div class="stat-card"><div class="stat-number" id="rpt-growth-total"></div><div class="stat-label">Total Growth Records</div></div>
    <div class="stat-card"><div class="stat-number" id="rpt-growth-avg"></div><div class="stat-label">Avg Height (cm)</div></div>
  </div>

  <!-- Row 4: top categories -->
  <h3 style="margin-bottom:14px;color:#4A5D52;">Top 5 Plant Categories</h3>
  <ol id="rpt-top-categories" style="padding-left:20px;line-height:2;color:#4A5D52;"></ol>

  <!-- Row 5: monthly activity -->
  <h3 style="margin:24px 0 14px;color:#4A5D52;">Monthly Activity (Current Year)</h3>
  <div class="table-card">
    <table class="custom-table" id="rpt-monthly-table">
      <thead><tr>
        <th>Month</th><th>Watering Logs</th><th>Health Records</th><th>Calendar Events</th>
      </tr></thead>
      <tbody id="rpt-monthly-body"></tbody>
    </table>
  </div>
</div>
```

---

### Settings Tab (`#settings-tab`)

Three independent forms, each POSTing to `api/api_admin.php`:

```html
<div class="tab-content" id="settings-tab">
  <div style="display:grid;gap:24px;max-width:700px;">

    <!-- Form 1: Site Settings -->
    <div class="table-card" style="padding:28px;">
      <h3 class="form-section-title"><i class="fa-solid fa-globe"></i> Site Settings</h3>
      <form id="settingsForm">
        <input type="hidden" name="action" value="save_settings">
        <div class="form-group"><label>Site Name</label>
          <input type="text" name="site_name" id="set-site-name" class="form-control"></div>
        <div class="form-group" style="margin-top:14px;"><label>Site Description</label>
          <textarea name="site_description" id="set-site-desc" class="form-control"></textarea></div>
        <div class="modal-footer" style="border:none;padding:16px 0 0;justify-content:flex-start;">
          <button type="submit" class="btn btn-primary">Save Site Settings</button>
        </div>
      </form>
    </div>

    <!-- Form 2: Admin Profile -->
    <div class="table-card" style="padding:28px;">
      <h3 class="form-section-title"><i class="fa-solid fa-user-shield"></i> Admin Profile</h3>
      <form id="adminProfileForm">
        <input type="hidden" name="action" value="update_admin_profile">
        <div class="form-group"><label>Display Name</label>
          <input type="text" name="name" id="set-admin-name" class="form-control"></div>
        <div class="form-group" style="margin-top:14px;"><label>Email</label>
          <input type="email" name="email" id="set-admin-email" class="form-control"></div>
        <div class="modal-footer" style="border:none;padding:16px 0 0;justify-content:flex-start;">
          <button type="submit" class="btn btn-primary">Save Profile</button>
        </div>
      </form>
    </div>

    <!-- Form 3: Change Password -->
    <div class="table-card" style="padding:28px;">
      <h3 class="form-section-title"><i class="fa-solid fa-lock"></i> Change Password</h3>
      <form id="adminPasswordForm">
        <input type="hidden" name="action" value="change_admin_password">
        <div class="form-group"><label>Current Password</label>
          <input type="password" name="current_password" class="form-control" required></div>
        <div class="form-group" style="margin-top:14px;"><label>New Password (min 8 chars)</label>
          <input type="password" name="new_password" id="admin-new-pass" class="form-control" required minlength="8"></div>
        <div class="form-group" style="margin-top:14px;"><label>Confirm New Password</label>
          <input type="password" id="admin-confirm-pass" class="form-control" required></div>
        <div class="modal-footer" style="border:none;padding:16px 0 0;justify-content:flex-start;">
          <button type="submit" class="btn btn-primary">Change Password</button>
        </div>
      </form>
    </div>

  </div>
</div>
```

Confirm-password validation (client-side only):

```javascript
document.getElementById('adminPasswordForm').addEventListener('submit', (e) => {
    const np = document.getElementById('admin-new-pass').value;
    const cp = document.getElementById('admin-confirm-pass').value;
    if (np !== cp) { e.preventDefault(); showToast('Passwords do not match.', 'error'); }
});
```

---

## 9. Calendar Grid JS Algorithm

```javascript
// State variables — module-level scope in plant-calendar.js
let calendarYear  = new Date().getFullYear();
let calendarMonth = new Date().getMonth() + 1; // 1–12

// ── Entry point ──────────────────────────────────────────────────
async function loadCalendar(year, month) {
    const res  = await fetch(`api/api_calendar.php?action=get_events&year=${year}&month=${month}`);
    const data = await res.json();
    if (data.status === 'success') {
        renderCalendar(year, month, data.data);
    }
}

// ── Renderer ─────────────────────────────────────────────────────
const MONTH_NAMES = ['January','February','March','April','May','June',
                     'July','August','September','October','November','December'];
const DAY_NAMES   = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

function renderCalendar(year, month, events) {
    // Update title
    document.getElementById('cal-title').textContent =
        MONTH_NAMES[month - 1] + ' ' + year;

    // Index events by YYYY-MM-DD for O(1) lookup
    const byDate = {};
    events.forEach(e => {
        if (!byDate[e.event_date]) byDate[e.event_date] = [];
        byDate[e.event_date].push(e);
    });

    const firstDayOfWeek = new Date(year, month - 1, 1).getDay(); // 0=Sun
    const daysInMonth    = new Date(year, month, 0).getDate();
    const todayStr       = new Date().toISOString().slice(0, 10);

    const grid = document.getElementById('cal-grid');

    // Build 7 day-name header cells
    let html = DAY_NAMES.map(d =>
        `<div class="calendar-day-header">${d}</div>`
    ).join('');

    // Empty offset cells before day 1
    for (let i = 0; i < firstDayOfWeek; i++) {
        html += `<div class="calendar-day other-month"></div>`;
    }

    // Day cells
    for (let d = 1; d <= daysInMonth; d++) {
        const dateStr  = `${year}-${String(month).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
        const isToday  = dateStr === todayStr;
        const dayEvents = byDate[dateStr] || [];

        const pills = dayEvents.map(e => {
            const typeClass = e.event_type.toLowerCase().replace(' ','');
            return `<span class="event-pill ${typeClass}" title="${escapeHtml(e.plant_name||'')} — ${escapeHtml(e.event_type)}"
                         onclick="event.stopPropagation();openDayEvents('${dateStr}')">
                        ${escapeHtml(e.event_type)}
                    </span>`;
        }).join('');

        html += `
            <div class="calendar-day${isToday ? ' today' : ''}${dayEvents.length ? ' has-events' : ''}"
                 onclick="openDayEvents('${dateStr}')">
                <span style="font-size:0.82rem;font-weight:700;color:${isToday ? '#4A5D52' : '#6E8B7A'};">${d}</span>
                ${pills}
            </div>`;
    }

    // Fill remaining cells to complete the last week row
    const totalCells = firstDayOfWeek + daysInMonth;
    const remainder  = totalCells % 7;
    if (remainder > 0) {
        for (let i = 0; i < 7 - remainder; i++) {
            html += `<div class="calendar-day other-month"></div>`;
        }
    }

    grid.innerHTML = html;
}

// ── Day detail modal ─────────────────────────────────────────────
function openDayEvents(dateStr) {
    // Filter globally-cached events array for this date
    const eventsOnDay = cachedEvents.filter(e => e.event_date === dateStr);
    document.getElementById('dayModalTitle').textContent = 'Events on ' + dateStr;
    const body = document.getElementById('dayEventsBody');

    if (eventsOnDay.length === 0) {
        body.innerHTML = '<p style="color:#6E8B7A;">No events on this day.</p>';
    } else {
        body.innerHTML = eventsOnDay.map(e => `
            <div style="padding:10px 0;border-bottom:1px solid #E6CDB5;">
                <span class="event-pill ${e.event_type.toLowerCase()}" style="margin-bottom:6px;">
                    ${escapeHtml(e.event_type)}
                </span>
                <p style="margin:4px 0;font-weight:700;">${escapeHtml(e.plant_name||'General')}</p>
                ${e.notes ? `<p style="font-size:0.88rem;color:#6E8B7A;">${escapeHtml(e.notes)}</p>` : ''}
                <div class="action-btns" style="margin-top:6px;">
                    <button class="btn-sm btn-edit" onclick="editEvent(${e.id})">Edit</button>
                    <button class="btn-sm btn-danger" onclick="deleteEvent(${e.id})">Delete</button>
                </div>
            </div>
        `).join('');
    }
    openModal('dayEventsModal');
}

// ── Prev / Next navigation ────────────────────────────────────────
document.getElementById('cal-prev').addEventListener('click', () => {
    calendarMonth--;
    if (calendarMonth < 1) { calendarMonth = 12; calendarYear--; }
    loadCalendar(calendarYear, calendarMonth);
});

document.getElementById('cal-next').addEventListener('click', () => {
    calendarMonth++;
    if (calendarMonth > 12) { calendarMonth = 1; calendarYear++; }
    loadCalendar(calendarYear, calendarMonth);
});
```

---

## 10. Growth Height Delta

```javascript
/**
 * Calculate total height gained between the first and last growth records.
 * Records must be sorted by record_date ASC (as returned by the API).
 *
 * @param  {Array}  records  Array of growth record objects
 * @returns {string}         Delta formatted to 1 decimal place, e.g. "12.5"
 */
function calcHeightGained(records) {
    if (!records || records.length < 2) return '0.0';
    const first = parseFloat(records[0].height_cm);
    const last  = parseFloat(records[records.length - 1].height_cm);
    return Math.max(0, last - first).toFixed(1);
}
```

**Usage in growth-tracker.js:**

```javascript
function updateStatsBar(records) {
    document.getElementById('stat-total-records').textContent = records.length;
    document.getElementById('stat-height-gained').textContent =
        calcHeightGained(records) + ' cm';
    const latest = records[records.length - 1];
    document.getElementById('stat-leaf-count').textContent =
        latest ? latest.leaf_count : 0;
}
```

---

## 11. New CSS Classes to Add

Append the following block to the **end** of `assets/css/style.css`. It uses only the design tokens already defined in `:root`, so no new custom properties are needed.

```css
/* ==========================================================================
   GreenLeaf User Modules — Component Styles
   ========================================================================== */

/* ── Module Page Wrapper ─────────────────────────────────────────── */
.module-page {
    padding-top: calc(var(--header-height) + 30px);
    padding-bottom: 60px;
    padding-left: 5%;
    padding-right: 5%;
    min-height: 100vh;
    background: #FFF5E7;
}

.module-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 16px;
}

/* ── Stat Cards Grid ─────────────────────────────────────────────── */
.stat-cards-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.stat-card {
    background: #ffffff;
    border: 1px solid #E6CDB5;
    border-radius: var(--border-radius-md);
    padding: 24px;
    box-shadow: var(--shadow-sm);
    text-align: center;
}

.stat-card .stat-icon {
    width: 50px;
    height: 50px;
    background: var(--accent-green);
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 1.2rem;
    margin-bottom: 12px;
}

.stat-card .stat-number {
    font-size: 2.5rem;
    font-weight: 800;
    color: #4A5D52;
    line-height: 1;
    margin-bottom: 6px;
}

.stat-card .stat-label {
    font-size: 0.9rem;
    color: #6E8B7A;
}

/* ── Reminder Cards Grid ─────────────────────────────────────────── */
.reminder-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 24px;
}

.reminder-card {
    background: #ffffff;
    border: 1px solid #E6CDB5;
    border-radius: var(--border-radius-md);
    padding: 24px;
    box-shadow: var(--shadow-sm);
    transition: var(--transition-smooth);
}

.reminder-card:hover {
    box-shadow: var(--shadow-md);
}

.reminder-card.overdue {
    border-left: 4px solid #e57373;
}

/* ── My Plants Grid ──────────────────────────────────────────────── */
.plant-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 24px;
}

/* ── Health Status Badges ────────────────────────────────────────── */
.health-status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
}

.health-status-badge.healthy {
    background: rgba(76, 175, 80, 0.15);
    color: #2e7d32;
}

.health-status-badge.needs-attention {
    background: rgba(255, 152, 0, 0.15);
    color: #e65100;
}

.health-status-badge.critical {
    background: rgba(244, 67, 54, 0.15);
    color: #c62828;
}

/* ── Health Timeline ─────────────────────────────────────────────── */
.health-timeline {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.health-timeline-item {
    background: #ffffff;
    border: 1px solid #E6CDB5;
    border-radius: var(--border-radius-md);
    padding: 16px 20px;
    position: relative;
    box-shadow: var(--shadow-sm);
}

/* ── Calendar ────────────────────────────────────────────────────── */
.calendar-wrapper {
    background: #ffffff;
    border: 1px solid #E6CDB5;
    border-radius: var(--border-radius-md);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
}

.calendar-nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #E6CDB5;
    background: #FFF5E7;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
}

.calendar-day-header {
    text-align: center;
    padding: 10px 6px;
    font-size: 0.8rem;
    font-weight: 700;
    color: #6E8B7A;
    background: #FFF5E7;
    border-bottom: 1px solid #E6CDB5;
}

.calendar-day {
    min-height: 90px;
    border: 1px solid #F0EAE0;
    padding: 6px;
    vertical-align: top;
    cursor: pointer;
    transition: background 0.2s ease;
}

.calendar-day:hover {
    background: rgba(110, 139, 122, 0.06);
}

.calendar-day.today {
    background: rgba(110, 139, 122, 0.1);
    border-color: #6E8B7A;
}

.calendar-day.other-month {
    opacity: 0.4;
    cursor: default;
    background: #fafafa;
}

/* ── Event Pills ─────────────────────────────────────────────────── */
.event-pill {
    display: block;
    font-size: 0.72rem;
    padding: 2px 6px;
    border-radius: 4px;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: #ffffff;
    cursor: pointer;
    font-weight: 600;
}

.event-pill.watering    { background: #4fc3f7; }
.event-pill.fertilizing { background: #66bb6a; }
.event-pill.pruning     { background: #ffa726; }
.event-pill.repotting   { background: #ab47bc; }
.event-pill.harvesting  { background: #ffca28; color: #4A5D52; }

/* ── Growth List ─────────────────────────────────────────────────── */
.growth-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.growth-item {
    background: #ffffff;
    border: 1px solid #E6CDB5;
    border-radius: 10px;
    padding: 16px 20px;
    display: flex;
    gap: 16px;
    align-items: flex-start;
    box-shadow: var(--shadow-sm);
    transition: var(--transition-smooth);
}

.growth-item:hover {
    box-shadow: var(--shadow-md);
}

.growth-thumb {
    width: 70px;
    height: 70px;
    border-radius: 8px;
    object-fit: cover;
    flex-shrink: 0;
    border: 2px solid #E6CDB5;
}

/* ── Responsive Adjustments ──────────────────────────────────────── */
@media (max-width: 768px) {
    .stat-cards-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .reminder-cards-grid,
    .plant-grid {
        grid-template-columns: 1fr;
    }

    .module-header {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 480px) {
    .stat-cards-grid {
        grid-template-columns: 1fr;
    }

    .calendar-day {
        min-height: 60px;
        padding: 4px;
    }

    .event-pill {
        font-size: 0.65rem;
        padding: 1px 4px;
    }
}

/* ── End of Module Styles ─────────────────────────────────────────── */
```

---

## 12. Requirement Traceability Matrix

| Req ID | Requirement | Files Involved |
|--------|-------------|----------------|
| R1 | User Registration and Authentication | `api/api_users.php`, `includes/header.php`, `my-plants.php` (guest auth form) |
| R2 | Water Reminder — User Module | `water-reminder.php`, `api/api_reminders.php`, `assets/js/water-reminder.js` |
| R3 | My Plants — User Module | `my-plants.php`, `api/api_my_plants.php`, `assets/js/my-plants.js`, `uploads/myplants/` |
| R4 | Plant Health — User Module | `plant-health.php`, `api/api_health.php`, `assets/js/plant-health.js` |
| R5 | Plant Calendar — User Module | `plant-calendar.php`, `api/api_calendar.php`, `assets/js/plant-calendar.js` |
| R6 | Growth Tracker — User Module | `growth-tracker.php`, `api/api_growth.php`, `assets/js/growth-tracker.js`, `uploads/growth/` |
| R7 | Admin Dashboard | `admin.php` (dashboard-tab), `api/api_admin.php` (`get_dashboard_stats`) |
| R8 | Admin User Management | `admin.php` (users-tab), `api/api_admin.php` (`get_users`, `save_user`, `delete_user`) |
| R9 | Admin Water Reminder Management | `admin.php` (reminders-admin-tab), `api/api_admin.php` (`get_all_reminders`, `save_reminder_admin`, `delete_reminder_admin`) |
| R10 | Admin My Plants Management | `admin.php` (myplants-admin-tab), `api/api_admin.php` (`get_all_my_plants`, `delete_my_plant_admin`) |
| R11 | Admin Plant Health Management | `admin.php` (health-admin-tab), `api/api_admin.php` (`get_all_health_records`, `save_health_record_admin`, `delete_health_record_admin`) |
| R12 | Admin Plant Calendar Management | `admin.php` (calendar-admin-tab), `api/api_admin.php` (`get_all_events`, `save_event_admin`, `delete_event_admin`) |
| R13 | Admin Growth Tracker Management | `admin.php` (growth-admin-tab), `api/api_admin.php` (`get_all_growth_records`, `save_growth_record_admin`, `delete_growth_record_admin`) |
| R14 | Reports and Analytics | `admin.php` (reports-tab), `api/api_admin.php` (`get_reports`) |
| R15 | Admin Settings | `admin.php` (settings-tab), `api/api_admin.php` (`get_settings`, `save_settings`, `update_admin_profile`, `change_admin_password`) |
| R16 | Image Upload Handling | `handleImageUpload()` in `api/api_my_plants.php` + `api/api_growth.php`; upload dirs `uploads/myplants/` + `uploads/growth/` |
| R17 | API Consistency and Error Handling | `requireUserAuth()` + `try/catch` wrapper in every `api/*.php` file; consistent `{status, message, data}` envelope |
| R18 | Database Schema Extensions | `config/init_db.php` (8 new `CREATE TABLE IF NOT EXISTS` blocks + `INSERT IGNORE` site_settings seed) |

---

## 13. Implementation Notes

### Preserving Existing Behaviour

- `api/api_plants.php` is **not modified**. Admin login/logout, all Plant Library CRUD, and care guide / disease management remain there unchanged.
- `admin.js` is **not modified**. The four existing tabs continue to work as before. New admin JS for the nine additional tabs is either added to `admin.js` or placed in a new `assets/js/admin-modules.js` included after `admin.js` in `admin.php`.
- `config/db.php` is **not modified**. New tables are appended inside `initGreenLeafDatabase()` in `init_db.php`.

### Security Considerations

- All user write endpoints call `requireUserAuth()` before processing — unauthenticated requests receive a JSON error, never a data write.
- All admin endpoints check `$_SESSION['admin_logged_in']` at the top.
- Every SQL interaction uses PDO prepared statements — no raw string interpolation.
- Uploaded file extensions are whitelisted (`jpg`, `jpeg`, `png`, `webp`). `move_uploaded_file()` is used; `tmp_name` is never trust-executed.
- `htmlspecialchars()` is used on all PHP-rendered user-supplied strings. `escapeHtml()` is used in every JS template string.

### Upload Directory Bootstrap

Both upload directories are created on first use inside `handleImageUpload()` via `@mkdir($uploadDir, 0777, true)`. No manual XAMPP setup is needed.

### next_watering_date on save_reminder (new reminder, id=0)

```php
// start_date becomes next_watering_date directly
$nextDate = $startDate; // the user hasn't watered yet — next due is the start date
// INSERT water_reminders (..., next_watering_date, ...) VALUES (..., $nextDate, ...)
```

For updates (`id > 0`), recalculate from `last_watered_date` (if set) or from today's date:

```php
$base = $reminder['last_watered_date'] ?? date('Y-m-d');
$next = calculateNextWateringDate($frequencyType, $frequencyDays, $base);
```

### Admin module-badge update

Change `admin.php` header banner module badge text from `Module 1: Plant Library` to `Smart Plant Care Platform` once the new modules are live.
