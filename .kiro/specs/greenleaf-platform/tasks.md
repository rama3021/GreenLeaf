# Implementation Tasks

- [ ] 1. Extend database schema (init_db.php)
  - Add 8 new CREATE TABLE IF NOT EXISTS blocks to initGreenLeafDatabase() in config/init_db.php
  - Tables in FK-dependency order: users → my_plants → water_reminders → watering_logs → health_records → calendar_events → growth_records → site_settings
  - Add INSERT IGNORE seed for site_settings (site_name, site_description)
  - Keep all existing table blocks unchanged
  - _Requirements: R18_

- [ ] 2. Create shared helper functions (config/helpers.php)
  - Create config/helpers.php with two functions:
  - calculateNextWateringDate(string $frequencyType, int $frequencyDays, string $fromDate): string — uses DateTime + match()
  - handleImageUpload(array $file, string $uploadDir, string $prefix): string|false — validates jpg/jpeg/png/webp, generates unique filename with time()_rand(), creates dir if missing, moves file
  - _Requirements: R16, R2_

- [ ] 3. Build User Authentication API (api/api_users.php)
  - Create api/api_users.php with actions: register, login, logout, get_profile, update_profile, change_password
  - register: validate email unique + password ≥8 chars, password_hash(PASSWORD_DEFAULT), INSERT users, set session (user_id, user_name, user_email)
  - login: SELECT by email, password_verify, set session
  - logout: clear session array, expire cookie, session_destroy
  - get_profile: requireUserAuth(), return user row without password
  - update_profile: requireUserAuth(), UPDATE users name/email
  - change_password: requireUserAuth(), verify current password, hash new, UPDATE
  - Add requireUserAuth() helper function inside the file
  - _Requirements: R1, R17_

- [ ] 4. Update header.php for user auth state
  - Add PHP session_start() guard at top of includes/header.php
  - Replace the 5 static nav items (Water Reminder, My Plants, Plant Health, Plant Calendar, Growth Tracker) with their real page URLs
  - Add conditional block: if $_SESSION['user_id'] is set show user name + logout link; else show Login/Register link pointing to my-plants.php
  - _Requirements: R1_

- [ ] 5. Build Water Reminder API (api/api_reminders.php)
  - Create api/api_reminders.php with actions: get_reminders, save_reminder, delete_reminder, mark_watered, get_watering_history
  - get_reminders: SELECT with JOIN my_plants, compute is_overdue = (next_watering_date <= CURDATE())
  - save_reminder (new, id=0): validate my_plant_id belongs to user, Custom frequency ≥1 day, set next_watering_date = start_date, INSERT
  - save_reminder (edit, id>0): validate ownership, recalculate next_watering_date from last_watered_date using calculateNextWateringDate()
  - delete_reminder: validate ownership, DELETE (cascade removes watering_logs)
  - mark_watered: validate ownership, INSERT watering_logs, update last_watered_date=today, next_watering_date=calculateNextWateringDate(today)
  - get_watering_history: validate ownership, SELECT watering_logs WHERE reminder_id ORDER BY watered_at DESC
  - require config/helpers.php for calculateNextWateringDate
  - _Requirements: R2, R17_

- [ ] 6. Build My Plants API (api/api_my_plants.php)
  - Create api/api_my_plants.php with actions: get_my_plants, save_my_plant, delete_my_plant, get_categories
  - get_my_plants: SELECT with JOIN categories, WHERE user_id=session, support q/category_id/health_status filters using LIKE
  - save_my_plant: requireUserAuth(), handleImageUpload() for plant_image into uploads/myplants/, INSERT or UPDATE my_plants
  - delete_my_plant: requireUserAuth(), fetch image_path, unlink if local, DELETE (cascade removes linked records)
  - get_categories: SELECT from categories table (no auth needed)
  - require config/helpers.php for handleImageUpload
  - _Requirements: R3, R16, R17_

- [ ] 7. Build Plant Health API (api/api_health.php)
  - Create api/api_health.php with actions: get_health_records, save_health_record, delete_health_record
  - get_health_records: requireUserAuth(), SELECT WHERE user_id=session AND my_plant_id=param ORDER BY record_date DESC
  - save_health_record: requireUserAuth(), validate my_plant_id+health_status not empty, INSERT or UPDATE health_records
  - delete_health_record: requireUserAuth(), verify ownership (user_id=session), DELETE
  - _Requirements: R4, R17_

- [ ] 8. Build Plant Calendar API (api/api_calendar.php)
  - Create api/api_calendar.php with actions: get_events, save_event, delete_event, get_my_plants_list
  - get_events: requireUserAuth(), SELECT WHERE user_id=session AND YEAR(event_date)=? AND MONTH(event_date)=? with LEFT JOIN my_plants for plant_name, ORDER BY event_date ASC
  - save_event: requireUserAuth(), validate event_type+event_date not empty, INSERT or UPDATE calendar_events
  - delete_event: requireUserAuth(), verify ownership, DELETE
  - get_my_plants_list: requireUserAuth(), SELECT id,name FROM my_plants WHERE user_id=session
  - _Requirements: R5, R17_

- [ ] 9. Build Growth Tracker API (api/api_growth.php)
  - Create api/api_growth.php with actions: get_growth_records, save_growth_record, delete_growth_record
  - get_growth_records: requireUserAuth(), SELECT WHERE user_id=session AND my_plant_id=param ORDER BY record_date ASC
  - save_growth_record: requireUserAuth(), validate height_cm≥0 and leaf_count≥0, handleImageUpload() for progress_image into uploads/growth/, INSERT or UPDATE
  - delete_growth_record: requireUserAuth(), verify ownership, unlink image if local in uploads/growth/, DELETE
  - require config/helpers.php for handleImageUpload
  - _Requirements: R6, R16, R17_

- [ ] 10. Build Admin API (api/api_admin.php)
  - Create api/api_admin.php — all actions check $_SESSION['admin_logged_in'] at top
  - get_dashboard_stats: 6 COUNT queries in one response (users, my_plants, water_reminders, calendar_events this month, health_records, growth_records)
  - get_users / save_user / delete_user: full user CRUD; delete cascades all user data; protect self-delete
  - get_all_reminders / save_reminder_admin / delete_reminder_admin: admin view of all reminders with user JOIN, edit frequency + recalculate next_watering_date
  - get_all_my_plants / delete_my_plant_admin: admin view all my_plants with owner JOIN, delete with image cleanup
  - get_all_health_records / save_health_record_admin / delete_health_record_admin: admin view all health records
  - get_all_events / save_event_admin / delete_event_admin: admin view all calendar events
  - get_all_growth_records / save_growth_record_admin / delete_growth_record_admin: admin view all growth records with image cleanup
  - get_reports: aggregate stats for reports tab (overdue%, health breakdown, avg height, top 5 categories, monthly activity by 12 months)
  - get_settings / save_settings: read/write site_settings table (site_name, site_description)
  - update_admin_profile: UPDATE admins name/email WHERE id=current admin session
  - change_admin_password: verify current password, bcrypt new, UPDATE admins
  - require config/helpers.php for calculateNextWateringDate
  - _Requirements: R7, R8, R9, R10, R11, R12, R13, R14, R15, R17_

- [ ] 11. Add module CSS to style.css
  - Append the new CSS block to the END of assets/css/style.css
  - Add: .module-page, .module-header, .stat-cards-grid, .stat-card (.stat-icon, .stat-number, .stat-label), .reminder-cards-grid, .reminder-card, .reminder-card.overdue, .plant-grid, .health-status-badge (.healthy, .needs-attention, .critical), .health-timeline, .health-timeline-item, .calendar-wrapper, .calendar-nav, .calendar-grid, .calendar-day-header, .calendar-day (.today, .other-month), .event-pill (.watering, .fertilizing, .pruning, .repotting, .harvesting), .growth-list, .growth-item, .growth-thumb
  - Add responsive @media (max-width:768px) and (max-width:480px) breakpoints for module grids and calendar
  - _Requirements: R2, R3, R4, R5, R6_

- [ ] 12. Build Water Reminder page (water-reminder.php)
  - Create water-reminder.php: include header.php, session auth check (redirect to my-plants.php if no user session), include footer.php
  - HTML: .module-page wrapper, .module-header with "+ Add Reminder" button, .reminder-cards-grid container
  - Add/Edit Reminder modal: my_plant_id select (populated from api_my_plants get_categories + get_my_plants), frequency_type radio (Daily/Weekly/Custom), frequency_days input shown only when Custom selected, start_date date input
  - Watering history modal
  - Include assets/js/water-reminder.js
  - _Requirements: R2_

- [ ] 13. Build Water Reminder JS (assets/js/water-reminder.js)
  - Create assets/js/water-reminder.js
  - On DOMContentLoaded: loadMyPlantsForSelect(), loadReminders()
  - loadReminders(): fetch api/api_reminders.php?action=get_reminders, render .reminder-card elements with overdue class when is_overdue=1
  - markWatered(reminderId): POST mark_watered, update card display with new next_watering_date, show toast
  - openHistory(reminderId): fetch get_watering_history, render list in history modal
  - Form submit save_reminder: POST save_reminder, reload reminders, close modal
  - Delete: confirm + POST delete_reminder, reload
  - Frequency radio change: show/hide frequency_days input
  - escapeHtml() helper, showToast() helper, openModal()/closeModal() helpers
  - _Requirements: R2_

- [ ] 14. Build My Plants page (my-plants.php)
  - Create my-plants.php: include header.php, NO forced redirect — show auth form if not logged in
  - Guest section (shown when no user session): tab UI with Login form + Register form side by side
  - Authenticated section (shown when user session exists): .module-header with "+ Add Plant", .action-bar with search/category/health filters, .plant-grid container
  - Add/Edit Plant modal (enctype="multipart/form-data"): name, category_id select, watering_schedule, health_status select, image upload with preview
  - Include assets/js/my-plants.js
  - _Requirements: R1, R3_

- [ ] 15. Build My Plants JS (assets/js/my-plants.js)
  - Create assets/js/my-plants.js
  - Handle login form submit: POST api_users.php action=login, on success reload page (session will now be set)
  - Handle register form submit: POST api_users.php action=register, on success reload page
  - logoutUser(): POST api_users.php action=logout, redirect to index.php (also wire up logout link in header)
  - loadCategories(): populate category filter + modal select
  - loadMyPlants(): fetch get_my_plants with q/category_id/health_status params, render .plant-grid cards
  - Search/filter: debounced input listeners call loadMyPlants()
  - Plant form submit (multipart): POST save_my_plant, reload, close modal
  - Image preview on file input change
  - deletePlant(id): confirm + POST delete_my_plant, reload
  - healthClass(status): returns 'healthy'|'needs-attention'|'critical' for badge CSS
  - escapeHtml(), showToast(), openModal(), closeModal()
  - _Requirements: R1, R3_

- [ ] 16. Build Plant Health page (plant-health.php)
  - Create plant-health.php: include header.php, auth redirect to my-plants.php, include footer.php
  - HTML: .module-header with "+ Add Health Record", plant selector dropdown, recovery strip div, .health-timeline container
  - Add/Edit HealthRecord modal: my_plant_id select, health_status select (Healthy/Needs Attention/Critical), symptoms textarea, treatment_notes textarea, record_date date input
  - Include assets/js/plant-health.js
  - _Requirements: R4_

- [ ] 17. Build Plant Health JS (assets/js/plant-health.js)
  - Create assets/js/plant-health.js
  - loadMyPlantsForSelect(): populate plant selector from api_my_plants get_my_plants
  - On plant selector change: loadHealthRecords(plantId)
  - loadHealthRecords(plantId): fetch get_health_records, render .health-timeline-item elements sorted date DESC, render recovery strip (status badges in chronological order, oldest→newest), show care recommendation alert if any record is Needs Attention or Critical
  - Form submit: POST save_health_record, reload records, close modal
  - Delete: confirm + POST delete_health_record, reload
  - healthClass(), escapeHtml(), showToast(), openModal(), closeModal()
  - _Requirements: R4_

- [ ] 18. Build Plant Calendar page (plant-calendar.php)
  - Create plant-calendar.php: include header.php, auth redirect, include footer.php
  - HTML: .module-header with "+ Add Event", .calendar-wrapper with .calendar-nav (Prev/Title/Next) and .calendar-grid
  - Day events detail modal (click on day cell)
  - Add/Edit Event modal: my_plant_id select (optional), event_type select (5 options), event_date date input, notes textarea
  - Include assets/js/plant-calendar.js
  - _Requirements: R5_

- [ ] 19. Build Plant Calendar JS (assets/js/plant-calendar.js)
  - Create assets/js/plant-calendar.js
  - State: calendarYear, calendarMonth (initialised to current date)
  - loadCalendar(year, month): fetch get_events, cache in cachedEvents, call renderCalendar()
  - renderCalendar(year, month, events): build calendar-grid HTML — 7 day-name headers + offset empty cells + day cells with event pills + trailing empty cells; update cal-title; highlight today
  - openDayEvents(dateStr): filter cachedEvents for that date, render in day events modal
  - Prev/Next button click handlers with month/year rollover
  - loadMyPlantsForSelect(): populate plant dropdown in event modal from get_my_plants_list
  - Form submit: POST save_event, reload calendar, close modal
  - deleteEvent(id): confirm + POST delete_event, reload
  - Event pill CSS class mapping: watering→'watering', Fertilizing→'fertilizing', etc.
  - escapeHtml(), showToast(), openModal(), closeModal()
  - _Requirements: R5_

- [ ] 20. Build Growth Tracker page (growth-tracker.php)
  - Create growth-tracker.php: include header.php, auth redirect, include footer.php
  - HTML: .module-header with "+ Add Record", plant selector dropdown, .stat-cards-grid with 3 stat cards (Total Records, Height Gained, Current Leaf Count), .growth-list container
  - Add/Edit Growth Record modal (enctype="multipart/form-data"): my_plant_id select, record_date date input, height_cm number input (min=0, step=0.1), leaf_count number input (min=0), is_flowering checkbox, notes textarea, progress_image file input with preview
  - Include assets/js/growth-tracker.js
  - _Requirements: R6_

- [ ] 21. Build Growth Tracker JS (assets/js/growth-tracker.js)
  - Create assets/js/growth-tracker.js
  - loadMyPlantsForSelect(): populate plant selector
  - On plant selector change: loadGrowthRecords(plantId)
  - loadGrowthRecords(plantId): fetch get_growth_records (sorted ASC by API), render .growth-item elements, call updateStatsBar(records)
  - calcHeightGained(records): returns (last.height_cm - first.height_cm).toFixed(1), min 0
  - updateStatsBar(records): set stat-total-records, stat-height-gained (calcHeightGained), stat-leaf-count (latest record leaf_count)
  - Form submit (multipart): POST save_growth_record, reload, close modal
  - Image preview on file input change
  - deleteGrowth(id): confirm + POST delete_growth_record, reload
  - editGrowth(id): populate modal fields from cached records array, open modal
  - escapeHtml(), showToast(), openModal(), closeModal()
  - _Requirements: R6_

- [ ] 22. Expand Admin Panel (admin.php)
  - Add 9 new tab buttons to the admin nav tabs section in admin.php (after existing 4 tabs): Dashboard, Users, Water Reminders, My Plants, Plant Health, Calendar Events, Growth Tracker, Reports & Analytics, Settings
  - Make Dashboard the first/default active tab (move .active class from Plants tab to Dashboard tab)
  - Add 9 new tab-content div panels for each new tab (keep existing 4 panels unchanged)
  - Dashboard tab: .stat-cards-grid container with id="admin-dashboard-stats"
  - Users tab: search bar + table (Name, Email, Registered, Plants, Actions) + Add User button
  - Users tab Add/Edit modal: name, email, password fields
  - Reminders admin tab: search bar + table (User, Plant, Frequency, Last Watered, Next Due, Overdue badge, Actions)
  - Reminders admin edit modal: frequency_type select, frequency_days input
  - My Plants admin tab: user filter + category filter + table (Owner, Plant, Category, Health, Actions)
  - Health admin tab: health_status filter + user filter + table (Owner, Plant, Status, Symptoms preview, Date, Actions)
  - Calendar admin tab: event_type filter + user filter + table (Owner, Plant, Type, Date, Notes, Actions)
  - Growth admin tab: user filter + plant search + table (Owner, Plant, Date, Height, Leaves, Flowering, Thumbnail, Actions)
  - Reports tab: HTML structure for all 5 report rows (stat cards, health breakdown, growth stats, top categories list, monthly activity table)
  - Settings tab: 3 forms (Site Settings, Admin Profile, Change Password)
  - Change admin-module-badge text from "Module 1: Plant Library" to "Smart Plant Care Platform"
  - _Requirements: R7, R8, R9, R10, R11, R12, R13, R14, R15_

- [ ] 23. Build Admin JS for new tabs (assets/js/admin.js additions)
  - Add to the bottom of assets/js/admin.js (or in a new admin-modules.js included after admin.js):
  - loadDashboardStats(): fetch get_dashboard_stats, render 6 stat cards in admin-dashboard-stats grid
  - Call loadDashboardStats() on DOMContentLoaded when admin is logged in (detect by checking if admin-dashboard-stats element exists)
  - loadAdminUsers(q): fetch get_users, render users table
  - User form submit: POST save_user, reload users, close modal
  - deleteUser(id): confirm + POST delete_user, reload
  - loadAdminReminders(q): fetch get_all_reminders, render table with overdue badge
  - Reminder admin edit submit: POST save_reminder_admin, reload, close modal
  - deleteReminderAdmin(id): confirm + POST delete_reminder_admin, reload
  - loadAdminMyPlants(userId, catId): fetch get_all_my_plants, render table
  - deleteMyPlantAdmin(id): confirm + POST delete_my_plant_admin, reload
  - loadAdminHealthRecords(status, userId): fetch get_all_health_records, render table
  - Health admin edit submit: POST save_health_record_admin, reload, close modal
  - deleteHealthRecordAdmin(id): confirm + POST delete_health_record_admin, reload
  - loadAdminEvents(type, userId): fetch get_all_events, render table
  - Event admin edit submit: POST save_event_admin, reload, close modal
  - deleteEventAdmin(id): confirm + POST delete_event_admin, reload
  - loadAdminGrowthRecords(userId, q): fetch get_all_growth_records, render table
  - Growth admin edit submit: POST save_growth_record_admin, reload, close modal
  - deleteGrowthRecordAdmin(id): confirm + POST delete_growth_record_admin, reload
  - loadReports(): fetch get_reports, populate all report elements
  - loadSettings(): fetch get_settings, populate settings form fields; also pre-fill admin profile form from admin session
  - Settings form submit, admin profile form submit, change password form submit — each POST to respective api_admin actions
  - Wire up tab click events to call appropriate load function when that tab becomes active
  - _Requirements: R7, R8, R9, R10, R11, R12, R13, R14, R15_

- [ ] 24. Update nav links in index.php hero buttons
  - In index.php, update the two hero CTA buttons: change href="#" + id="btn-explore-plants" to href="plant-library.php", keep btn-add-plant pointing to admin.php (or my-plants.php for user flow)
  - Update the 6 feature cards "feature-link" hrefs in index.php to point to the real page URLs: plant-library.php, water-reminder.php, my-plants.php, plant-health.php, plant-calendar.php, growth-tracker.php
  - _Requirements: R1_
