# 🌿 GreenLeaf - Plant Care & Management System

**GreenLeaf** is an all-in-one web application designed for plant enthusiasts, gardeners, and plant owners to effortlessly manage, monitor, and care for their plant collection. Built with PHP, MySQL, Vanilla JavaScript, and CSS, GreenLeaf combines plant care knowledge with intelligent tracking tools such as watering reminders, growth tracking, health diagnosis, and an interactive care calendar.

---

## 🌟 Key Features & Modules

### 1. 🪴 My Plants Collection (`my-plants.php`)
- Personal plant collection manager to organize household and garden plants.
- Store location tags (e.g., *Living Room*, *Balcony*, *Garden*), care notes, and customized watering schedules.
- Image upload support to showcase individual plants.

### 2. 📚 Plant Library & Knowledge Base (`plant-library.php`)
- Comprehensive catalog of plant species with scientific names, categories, and difficulty levels (*Easy*, *Medium*, *Hard*).
- Detailed care instructions covering soil composition, light requirements, ideal temperature, humidity, and fertilizer needs.
- Search and filter plants by category or care level.

### 3. 🩺 Plant Health & Disease Diagnosis (`plant-health.php`)
- Log plant symptoms and obtain automated disease diagnoses and treatment recommendations.
- Keep a complete history of health records and monitor plant recovery over time.

### 4. 💧 Smart Water Reminders (`water-reminder.php`)
- Automated watering schedule calculator supporting Daily, Weekly, and Custom interval reminders.
- One-click "Mark as Watered" action with automatic calculation of the next due date.
- Complete watering history logger for tracking past routines.

### 5. 📅 Interactive Plant Care Calendar (`plant-calendar.php`)
- Visual event calendar for all care tasks: **Watering**, **Fertilizing**, **Pruning**, **Repotting**, and **Harvesting**.
- Status management (*Scheduled*, *Completed*, *Cancelled*) with task details.

### 6. 📈 Plant Growth Tracker (`growth-tracker.php`)
- Record milestone progress over time: height (cm), leaf counts, and flowering stages (*Not Flowering*, *Budding*, *In Bloom*, *Faded*).
- Visual progress log with uploaded milestone images and timeline charts.

### 7. 🛡️ Admin Dashboard (`admin.php`)
- Powerful administrative control panel for system management.
- CRUD operations for Plant Categories, Library Catalog, Care Guides, and Disease definitions.
- User management, system analytics overview, and site configuration options.

---

## 🛠️ Technology Stack

- **Backend Language:** PHP (PDO Extension with MySQL driver)
- **Database:** MySQL / MariaDB (`greenleaf_db`)
- **Frontend:** HTML5, CSS3 (Responsive, Glassmorphic Modern UI), Vanilla JavaScript (Fetch API / AJAX)
- **Web Server:** Apache (XAMPP / WAMP / LAMP stack compatible)

---

## 📂 Project Structure

```text
Green Leaf/
├── admin.php              # Administrative control panel & analytics dashboard
├── growth-tracker.php     # Growth milestones & height/leaf progress tracker
├── index.php              # Main landing page & dashboard overview
├── my-plants.php          # Personal plant collection manager
├── plant-calendar.php     # Interactive plant care task calendar
├── plant-health.php       # Health symptom logger & disease recovery manager
├── plant-library.php      # Plant catalog & comprehensive care guides
├── water-reminder.php     # Smart watering reminder & schedule manager
│
├── api/
│   ├── api_main.php       # Central REST API handler (Auth, Reminders, Health, Calendar, Growth, Admin)
│   └── api_plants.php     # Specialized plant library search & care guide API handler
│
├── config/
│   ├── db.php             # PDO connection bootstrap & auto database creator
│   └── init_db.php        # Schema auto-initializer & default seeder script (14 tables)
│
├── includes/
│   ├── header.php         # Shared site navigation bar & header template
│   └── footer.php         # Shared page footer & scripts template
│
├── assets/                # Stylesheets, JavaScript scripts, icons & design assets
└── uploads/               # User-uploaded images (plants & growth progress photos)
```

---

## 🗄️ Database Architecture

The application uses an automatic schema generator located in `config/init_db.php`. Upon launching the application for the first time, the database `greenleaf_db` and the following 14 tables are initialized automatically:

1. `categories` – Plant classification categories.
2. `plants` – Plant library directory and species details.
3. `plant_care_guides` – Care specifications (Soil, Light, Water, Temp, Humidity).
4. `plant_diseases` – Disease definitions, symptoms, and treatment procedures.
5. `admins` – Administrative system accounts.
6. `users` – User accounts.
7. `user_plants` – Personal plant collection linked to users.
8. `water_reminders` – Active watering schedules and next due dates.
9. `watering_history` – Historical watering logs.
10. `plant_health_records` – Logged symptoms and health diagnosis entries.
11. `health_recovery_history` – Step-by-step health recovery updates.
12. `plant_calendar_events` – Calendar schedule items.
13. `growth_tracker_records` – Height, leaf count, and flowering state logs.
14. `site_settings` – Global portal configuration key-value pairs.

---

## ⚡ Quick Start & Installation

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (or any PHP 7.4+ and MySQL server stack).

### Setup Instructions

1. **Place Project in Web Directory:**
   Copy or clone the project folder into your web server root:
   - For XAMPP Windows: `C:\xampp\htdocs\Green Leaf`

2. **Start Web & Database Server:**
   - Open **XAMPP Control Panel**.
   - Start **Apache** and **MySQL** services.

3. **Database Setup (Automated):**
   - No manual SQL import is required!
   - Simply open your browser and navigate to `http://localhost/Green%20Leaf/`
   - The application automatically connects to MySQL, creates the database `greenleaf_db` if missing, builds all tables, and seeds initial default data.

4. **Default Admin Credentials:**
   - **Username:** `admin`
   - **Password:** `admin123`

---

## 🔌 API Endpoints Summary

All dynamic interactions are driven by backend JSON APIs:

| Endpoint | Method | Action Parameter | Description |
| :--- | :--- | :--- | :--- |
| `api/api_main.php` | `POST` | `admin_login` | Admin authentication |
| `api/api_main.php` | `GET/POST` | `get_user_plants` / `add_user_plant` | Personal plant collection endpoints |
| `api/api_main.php` | `GET/POST` | `get_water_reminders` / `mark_watered` | Water schedule & history tracking |
| `api/api_main.php` | `GET/POST` | `get_health_records` / `log_health_issue` | Health symptom diagnosis & recovery |
| `api/api_main.php` | `GET/POST` | `get_calendar_events` / `add_calendar_event` | Care task event scheduling |
| `api/api_main.php` | `GET/POST` | `get_growth_records` / `add_growth_record` | Milestone growth progress logs |
| `api/api_plants.php`| `GET/POST` | `get_plants` / `get_plant_details` | Plant library search and detailed care guides |

---

## 📜 License & Acknowledgments

- **Application:** GreenLeaf Plant Care System
- **Built for:** Green thumbs, indoor plant lovers, and garden management enthusiasts.
