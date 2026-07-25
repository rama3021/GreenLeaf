# Requirements Document

## Introduction

This document defines the requirements for the GreenLeaf Smart Plant Care Platform — a PHP + MySQL (XAMPP) web application extending the existing Plant Library module with five new user-facing modules (Water Reminder, My Plants, Plant Health, Plant Calendar, Growth Tracker) and a full-featured Admin Panel covering dashboards, user management, module management, reporting, and settings.

The system builds on an existing database (`greenleaf_db`) with tables: `plants`, `categories`, `plant_care_guides`, `plant_diseases`, `admins`. All new modules extend this schema with new tables while preserving existing data and APIs.

---

## Glossary

- **System**: The GreenLeaf Smart Plant Care web application.
- **User**: A registered member of the platform who manages personal plants.
- **Admin**: An authenticated administrator who manages all platform data via the Admin Panel.
- **Reminder**: A scheduled watering task associated with a user's plant, containing frequency and next-due-date information.
- **MyPlant**: A user-owned plant record that may reference a master plant from the Plant Library or be defined independently.
- **HealthRecord**: A time-stamped log entry documenting the observed health status, symptoms, and treatment of a MyPlant.
- **CalendarEvent**: A scheduled gardening activity (watering, fertilizing, pruning, repotting, harvesting) associated with a MyPlant and a date.
- **GrowthRecord**: A time-stamped measurement log for a MyPlant, including height, leaf count, flowering status, notes, and an optional progress image.
- **WateringLog**: A time-stamped record created each time a user marks a plant as watered.
- **NextWateringDate**: The calculated future date on which a plant is due for watering, derived from the last watering date and the reminder frequency.
- **Frequency**: The watering interval for a reminder — one of Daily, Weekly, or a Custom integer number of days.
- **HealthStatus**: A categorical assessment of a plant's condition — one of Healthy, Needs Attention, or Critical.
- **EventType**: The category of a CalendarEvent — one of Watering, Fertilizing, Pruning, Repotting, or Harvesting.
- **API**: A PHP endpoint (under `api/`) that receives HTTP requests and responds with JSON.
- **Admin Panel**: The authenticated management interface accessible at `admin.php`.
- **Plant Library**: The existing module providing a public browsing interface and admin CRUD for master plant profiles.
- **ProgressImage**: An uploaded image file associated with a GrowthRecord, stored in `uploads/growth/`.

---

## Requirements

---

### Requirement 1: User Registration and Authentication

**User Story:** As a visitor, I want to register for an account and log in, so that I can save and manage my personal plants, reminders, and health records.

#### Acceptance Criteria

1. WHEN a visitor submits a registration form with a unique email address, a display name, and a password of at least 8 characters, THE System SHALL create a new user account and store the password as a bcrypt hash.
2. IF a visitor submits a registration form with an email address that already exists in the database, THEN THE System SHALL return an error message stating the email is already registered.
3. IF a visitor submits a registration form with a password shorter than 8 characters, THEN THE System SHALL return a validation error before persisting any data.
4. WHEN a registered user submits valid login credentials, THE System SHALL create an authenticated session and redirect the user to the dashboard.
5. IF a user submits an incorrect email or password during login, THEN THE System SHALL return an error message and SHALL NOT create a session.
6. WHEN an authenticated user requests logout, THE System SHALL destroy the session and redirect the user to the homepage.
7. WHILE a user is authenticated, THE System SHALL display the user's display name in the navigation bar.
8. THE System SHALL associate all MyPlants, Reminders, HealthRecords, CalendarEvents, and GrowthRecords with the authenticated user's account ID.

---

### Requirement 2: Water Reminder — User-Facing Module

**User Story:** As a user, I want to set and manage watering reminders for my plants, so that I never miss a watering and can track my watering history.

#### Acceptance Criteria

1. WHEN an authenticated user submits a new reminder with a plant reference, a frequency (Daily, Weekly, or Custom interval in days), and a start date, THE System SHALL create a Reminder record and calculate the initial NextWateringDate as the start date.
2. IF a user submits a reminder with a Custom frequency less than 1 day, THEN THE System SHALL return a validation error and SHALL NOT persist the reminder.
3. WHEN an authenticated user updates an existing reminder's frequency or start date, THE System SHALL recalculate and persist the updated NextWateringDate.
4. WHEN an authenticated user deletes a reminder, THE System SHALL remove the Reminder record and all associated WateringLog entries.
5. WHEN an authenticated user marks a plant as watered, THE System SHALL create a WateringLog entry with the current timestamp and recalculate the NextWateringDate as the current date plus the reminder's frequency interval.
6. THE System SHALL display all reminders for the authenticated user, showing plant name, frequency, last watered date, and NextWateringDate.
7. WHILE a reminder's NextWateringDate is equal to or earlier than the current date, THE System SHALL visually flag that reminder as overdue.
8. THE System SHALL display the watering history for each reminder as a chronological list of WateringLog entries.

#### Correctness Properties

- **NextWateringDate Invariant**: For any reminder with a frequency of N days, after the user marks the plant as watered on date D, the stored NextWateringDate SHALL equal D + N days. This property holds regardless of whether the watering was performed on time, early, or late.
- **WateringLog Idempotency of Count**: After a user marks a plant as watered K times, the total count of WateringLog entries for that reminder SHALL equal K. Marking as watered does not reduce or reset the log count.
- **Overdue Flag Monotonicity**: WHILE the current date advances beyond NextWateringDate, the reminder's overdue flag SHALL evaluate to true. The flag SHALL evaluate to false for all reminders whose NextWateringDate is strictly greater than the current date.

---

### Requirement 3: My Plants — User-Facing Module

**User Story:** As a user, I want to maintain a personal inventory of my plants, so that I can track each plant's details, health status, and care schedule in one place.

#### Acceptance Criteria

1. WHEN an authenticated user adds a new plant with a name and category, THE System SHALL create a MyPlant record associated with the user's account.
2. WHERE a user uploads an image during plant creation or update, THE System SHALL store the uploaded file in `uploads/myplants/` and persist the relative file path in the MyPlant record.
3. WHEN an authenticated user updates a MyPlant's name, category, watering schedule description, or health status, THE System SHALL persist all provided changes.
4. WHEN an authenticated user deletes a MyPlant, THE System SHALL remove the MyPlant record, all linked Reminders, HealthRecords, CalendarEvents, and GrowthRecords.
5. THE System SHALL display all MyPlants belonging to the authenticated user, showing plant name, category, watering schedule, and current HealthStatus.
6. WHEN a user enters a search term, THE System SHALL filter the displayed MyPlants list to show only records whose name contains the search term (case-insensitive).
7. WHEN a user selects a category filter, THE System SHALL display only MyPlants belonging to that category.
8. THE System SHALL allow a search and category filter to be applied simultaneously, showing only MyPlants that match both criteria.

#### Correctness Properties

- **Filter Subset Invariant**: The count of displayed MyPlants after applying any filter SHALL be less than or equal to the count of displayed MyPlants before applying that filter. Applying a more restrictive filter SHALL never increase the result count.
- **Search Round-Trip Visibility**: For any MyPlant with name N in the user's collection, a search for any contiguous substring of N SHALL include that MyPlant in the results.
- **Delete Cascade Completeness**: After deleting a MyPlant with ID P, no Reminder, HealthRecord, CalendarEvent, or GrowthRecord in the database SHALL reference P.

---

### Requirement 4: Plant Health — User-Facing Module

**User Story:** As a user, I want to record and track the health of my plants, so that I can diagnose issues, apply treatments, and monitor recovery over time.

#### Acceptance Criteria

1. WHEN an authenticated user submits a new HealthRecord for a MyPlant with a HealthStatus, observed symptoms, and a date, THE System SHALL persist the record linked to both the user and the MyPlant.
2. IF a user submits a HealthRecord without specifying a MyPlant or a HealthStatus, THEN THE System SHALL return a validation error and SHALL NOT persist the record.
3. WHEN an authenticated user updates an existing HealthRecord's symptoms, HealthStatus, or treatment notes, THE System SHALL persist the updated values.
4. WHEN an authenticated user deletes a HealthRecord, THE System SHALL remove that record from the database.
5. THE System SHALL display a care recommendation message when a HealthRecord has HealthStatus of Needs Attention or Critical, based on the recorded symptoms.
6. THE System SHALL display the full health history for a selected MyPlant, sorted by date descending, showing HealthStatus, symptoms, treatment, and date for each record.
7. THE System SHALL display a recovery timeline for a MyPlant, showing the sequence of HealthStatus values from oldest to newest record.

#### Correctness Properties

- **Health History Ordering**: For any MyPlant with N health records, retrieving the health history SHALL return exactly N records sorted by date descending. Adding a new record with the most recent date SHALL place it at position 1 in the sorted list.
- **Status Transition Completeness**: The recovery timeline for any MyPlant SHALL contain one entry per HealthRecord in insertion-date order. No HealthRecord SHALL be omitted from the timeline regardless of HealthStatus value.

---

### Requirement 5: Plant Calendar — User-Facing Module

**User Story:** As a user, I want to schedule and view gardening events on a calendar, so that I can plan watering, fertilizing, pruning, repotting, and harvesting activities.

#### Acceptance Criteria

1. WHEN an authenticated user creates a CalendarEvent with an EventType, a date, and a MyPlant reference, THE System SHALL persist the event linked to the user.
2. IF a user creates a CalendarEvent without an EventType or a date, THEN THE System SHALL return a validation error and SHALL NOT persist the event.
3. WHEN an authenticated user updates a CalendarEvent's EventType, date, or associated MyPlant, THE System SHALL persist the updated values.
4. WHEN an authenticated user deletes a CalendarEvent, THE System SHALL remove that event from the database.
5. THE System SHALL render a monthly calendar view displaying all CalendarEvents for the authenticated user in the current month, placed on their respective dates.
6. WHEN a user navigates to a different month, THE System SHALL load and display CalendarEvents for that month.
7. WHEN a user clicks on a date cell containing events, THE System SHALL display a detail list of all events on that date with their EventType and associated plant name.
8. THE System SHALL support all five EventTypes: Watering, Fertilizing, Pruning, Repotting, and Harvesting.

#### Correctness Properties

- **Calendar Completeness**: For any selected month M and year Y, the calendar view SHALL display all CalendarEvents where the event date falls within M/Y. No event within M/Y SHALL be omitted from the rendered calendar.
- **Event Date Integrity**: After creating a CalendarEvent on date D, retrieving the events for the month containing D SHALL include that event. After updating the event's date to D2, retrieving events for month D SHALL no longer include the event, and retrieving events for month D2 SHALL include it.

---

### Requirement 6: Growth Tracker — User-Facing Module

**User Story:** As a user, I want to record and view the growth progress of my plants over time, so that I can celebrate milestones and identify growth patterns.

#### Acceptance Criteria

1. WHEN an authenticated user submits a GrowthRecord for a MyPlant with a date, height in centimeters, and leaf count, THE System SHALL persist the record linked to the user and MyPlant.
2. IF a user submits a GrowthRecord with a negative height or a negative leaf count, THEN THE System SHALL return a validation error and SHALL NOT persist the record.
3. WHERE a user uploads a ProgressImage with a GrowthRecord, THE System SHALL store the image in `uploads/growth/` and persist the file path in the GrowthRecord.
4. WHEN an authenticated user updates a GrowthRecord's height, leaf count, flowering status, or notes, THE System SHALL persist the updated values.
5. WHEN an authenticated user deletes a GrowthRecord, THE System SHALL remove the record and, IF a ProgressImage was stored locally, THE System SHALL delete the associated image file from `uploads/growth/`.
6. THE System SHALL display the complete growth history for a selected MyPlant as a list sorted by date ascending, showing date, height, leaf count, flowering status, notes, and progress image thumbnail where available.
7. THE System SHALL calculate and display the total height gained from the first to the most recent GrowthRecord for a MyPlant.

#### Correctness Properties

- **Growth History Ordering**: For any MyPlant with N growth records, the growth history view SHALL return exactly N records sorted by date ascending. Adding a new record dated after all existing records SHALL place it at position N+1.
- **Height Delta Correctness**: The displayed total height gained SHALL equal the height value in the most recent record minus the height value in the oldest record. This property holds for any non-empty set of records.
- **Non-Negative Measurement Invariant**: For all persisted GrowthRecords, height SHALL be greater than or equal to 0 and leaf count SHALL be greater than or equal to 0.

---

### Requirement 7: Admin Dashboard

**User Story:** As an Admin, I want a central dashboard summarizing platform activity, so that I can quickly assess the health and usage of the GreenLeaf platform.

#### Acceptance Criteria

1. THE Admin Panel Dashboard SHALL display the total count of registered users.
2. THE Admin Panel Dashboard SHALL display the total count of MyPlant records across all users.
3. THE Admin Panel Dashboard SHALL display the count of active Reminders (reminders that have not been deleted).
4. THE Admin Panel Dashboard SHALL display the count of CalendarEvents scheduled for the current calendar month.
5. THE Admin Panel Dashboard SHALL display the total count of HealthRecords submitted across all users.
6. THE Admin Panel Dashboard SHALL display the total count of GrowthRecords submitted across all users.
7. WHEN the Admin Panel Dashboard page loads, THE System SHALL fetch all six statistics in a single API request.

---

### Requirement 8: Admin User Management

**User Story:** As an Admin, I want to view, add, edit, and delete user accounts, so that I can manage platform access and assist users.

#### Acceptance Criteria

1. THE Admin SHALL be able to view a paginated list of all registered users, displaying name, email, registration date, and the count of their MyPlants.
2. WHEN an Admin submits a new user record with a unique email, display name, and password, THE System SHALL create the user account with the password stored as a bcrypt hash.
3. IF an Admin submits a new user record with an email that already exists, THEN THE System SHALL return an error and SHALL NOT create a duplicate account.
4. WHEN an Admin updates a user's display name or email, THE System SHALL persist the changes.
5. WHEN an Admin deletes a user account, THE System SHALL remove the user record and all associated MyPlants, Reminders, HealthRecords, CalendarEvents, and GrowthRecords.
6. IF an Admin attempts to delete their own admin account via the User Management interface, THEN THE System SHALL return an error and SHALL NOT delete the account.

#### Correctness Properties

- **User Delete Cascade**: After an Admin deletes user U, the database SHALL contain zero MyPlants, Reminders, HealthRecords, CalendarEvents, and GrowthRecords whose `user_id` equals U's ID.

---

### Requirement 9: Admin Water Reminder Management

**User Story:** As an Admin, I want to view and manage all watering reminders across all users, so that I can audit and correct reminder data.

#### Acceptance Criteria

1. THE Admin SHALL be able to view a list of all Reminders across all users, displaying the user name, plant name, frequency, last watered date, and NextWateringDate.
2. WHEN an Admin updates a reminder's frequency or dates, THE System SHALL recalculate and persist the NextWateringDate using the same formula as the user-facing module.
3. WHEN an Admin deletes a reminder, THE System SHALL remove the Reminder record and all associated WateringLog entries.
4. THE Admin SHALL be able to filter the reminders list by user name or plant name.

---

### Requirement 10: Admin My Plants Management

**User Story:** As an Admin, I want to view and manage all user-owned plants, so that I can correct data and assist users with their plant records.

#### Acceptance Criteria

1. THE Admin SHALL be able to view all MyPlant records across all users, displaying owner name, plant name, category, and health status.
2. WHEN an Admin updates a MyPlant's name, category, watering schedule, or health status, THE System SHALL persist the changes.
3. WHEN an Admin deletes a MyPlant, THE System SHALL cascade and remove all linked Reminders, HealthRecords, CalendarEvents, and GrowthRecords.
4. THE Admin SHALL be able to filter MyPlants by user or by category.

---

### Requirement 11: Admin Plant Health Management

**User Story:** As an Admin, I want to view and manage all plant health records, so that I can audit health data and remove invalid entries.

#### Acceptance Criteria

1. THE Admin SHALL be able to view all HealthRecords across all users, displaying owner name, plant name, HealthStatus, symptoms, and record date.
2. WHEN an Admin updates a HealthRecord's HealthStatus, symptoms, or treatment notes, THE System SHALL persist the changes.
3. WHEN an Admin deletes a HealthRecord, THE System SHALL remove that record from the database.
4. THE Admin SHALL be able to filter HealthRecords by HealthStatus or by user.

---

### Requirement 12: Admin Plant Calendar Management

**User Story:** As an Admin, I want to view and manage all gardening calendar events, so that I can audit scheduled activities across all users.

#### Acceptance Criteria

1. THE Admin SHALL be able to view all CalendarEvents across all users, displaying owner name, plant name, EventType, and scheduled date.
2. WHEN an Admin updates a CalendarEvent's EventType, date, or plant reference, THE System SHALL persist the changes.
3. WHEN an Admin deletes a CalendarEvent, THE System SHALL remove that event from the database.
4. THE Admin SHALL be able to filter CalendarEvents by EventType or by user.

---

### Requirement 13: Admin Growth Tracker Management

**User Story:** As an Admin, I want to view and manage all growth tracker records, so that I can audit growth data and manage uploaded progress images.

#### Acceptance Criteria

1. THE Admin SHALL be able to view all GrowthRecords across all users, displaying owner name, plant name, date, height, leaf count, and a progress image thumbnail where available.
2. WHEN an Admin updates a GrowthRecord's height, leaf count, flowering status, or notes, THE System SHALL persist the changes.
3. WHEN an Admin deletes a GrowthRecord, THE System SHALL remove the record and, IF a ProgressImage was stored locally in `uploads/growth/`, THE System SHALL delete the associated image file.
4. THE Admin SHALL be able to filter GrowthRecords by user or by MyPlant name.

---

### Requirement 14: Reports and Analytics

**User Story:** As an Admin, I want to view platform-wide reports and statistics, so that I can understand usage patterns and make informed decisions.

#### Acceptance Criteria

1. THE Admin Reports page SHALL display the total count of registered users.
2. THE Admin Reports page SHALL display the total count of MyPlant records.
3. THE Admin Reports page SHALL display watering completion statistics: total watering events logged and the percentage of reminders that are currently overdue.
4. THE Admin Reports page SHALL display plant health statistics: the count of HealthRecords grouped by HealthStatus (Healthy, Needs Attention, Critical).
5. THE Admin Reports page SHALL display growth progress statistics: total GrowthRecords submitted and average height measurement across all records.
6. THE Admin Reports page SHALL display the top 5 most used plant categories, ordered by the count of MyPlants assigned to each category.
7. THE Admin Reports page SHALL display monthly activity counts for the current calendar year, showing the number of WateringLog entries, HealthRecords, and CalendarEvents created per month.

#### Correctness Properties

- **Overdue Percentage Correctness**: The displayed overdue reminder percentage SHALL equal (count of reminders where NextWateringDate ≤ current date) / (total reminder count) × 100, rounded to one decimal place. This calculation SHALL yield 0 when no reminders are overdue and 100 when all reminders are overdue.
- **Category Ranking Invariant**: The top-5 category list SHALL be ordered such that for any two adjacent entries at positions i and i+1, the plant count at position i SHALL be greater than or equal to the plant count at position i+1.

---

### Requirement 15: Admin Settings

**User Story:** As an Admin, I want to configure platform-wide settings, manage categories, and update my own admin profile, so that I can keep the platform current and secure.

#### Acceptance Criteria

1. THE Admin SHALL be able to update website settings including the site name and site description, and THE System SHALL persist these values in a `site_settings` table.
2. THE Admin SHALL be able to add, edit, and delete plant categories from the Settings page, using the same category management logic as the existing Plant Library module.
3. THE Admin SHALL be able to update their own admin display name and email via the profile settings form.
4. WHEN an Admin submits a password change with a correct current password and a new password of at least 8 characters, THE System SHALL hash the new password with bcrypt and persist it.
5. IF an Admin submits a password change with an incorrect current password, THEN THE System SHALL return an error and SHALL NOT update the stored password.
6. IF an Admin submits a new password shorter than 8 characters, THEN THE System SHALL return a validation error and SHALL NOT update the stored password.

---

### Requirement 16: Image Upload Handling (Cross-Module)

**User Story:** As a user or Admin, I want to upload plant images across all modules, so that visual records accompany plant data.

#### Acceptance Criteria

1. THE System SHALL accept image uploads in JPG, JPEG, PNG, and WEBP formats for all modules that support image upload (MyPlants, Growth Tracker).
2. IF a user uploads a file in an unsupported format, THEN THE System SHALL return an error message identifying the supported formats and SHALL NOT store the file.
3. THE System SHALL store uploaded MyPlant images in `uploads/myplants/` and GrowthRecord images in `uploads/growth/`, generating a unique filename using a timestamp and random suffix to prevent collisions.
4. WHEN a MyPlant record is deleted, THE System SHALL delete any locally stored image from `uploads/myplants/`.
5. WHEN a GrowthRecord is deleted, THE System SHALL delete any locally stored image from `uploads/growth/`.

#### Correctness Properties

- **Filename Uniqueness**: For any two image uploads performed within the same system, the generated filenames SHALL be distinct. Generating filenames using `time() + rand(1000,9999)` produces a unique path with high probability across concurrent uploads.
- **Upload-Delete Round Trip**: After uploading an image and then deleting the owning record, the image file SHALL no longer exist on the filesystem at the previously recorded path.

---

### Requirement 17: API Consistency and Error Handling (Cross-Module)

**User Story:** As a developer, I want all API endpoints to return consistent JSON responses, so that the frontend JavaScript can reliably handle success and error states.

#### Acceptance Criteria

1. THE System SHALL return all API responses as JSON objects containing a `status` field with value `"success"` or `"error"`.
2. WHEN an API action completes successfully, THE System SHALL include a `message` field and, where applicable, a `data` field containing the returned records.
3. IF an API action fails due to a validation error, THEN THE System SHALL return a JSON object with `status: "error"` and a `message` field describing the specific validation failure.
4. IF an API action fails due to a database error, THEN THE System SHALL return a JSON object with `status: "error"` and a `message` field, without exposing raw SQL error details to the client.
5. THE System SHALL require an active authenticated session for all write operations (create, update, delete) on user-facing module endpoints, and SHALL return `status: "error"` with message "Unauthorized" for unauthenticated requests.

#### Correctness Properties

- **Response Schema Round Trip**: For any API endpoint E, the JSON response for a success case SHALL always contain a `status` field equal to `"success"`. For any failure case, the `status` field SHALL equal `"error"`. There SHALL be no response that contains neither value.
- **Validation-Persistence Invariant**: For any API write request R that is rejected with `status: "error"`, the database state after the rejection SHALL be identical to the database state before the request was processed. No partial write SHALL be committed on a validation failure.

---

### Requirement 18: Database Schema Extensions

**User Story:** As a developer, I want the new tables to be automatically created at startup, so that the platform is self-initializing consistent with the existing `init_db.php` pattern.

#### Acceptance Criteria

1. THE System SHALL automatically create the following tables on startup if they do not exist: `users`, `water_reminders`, `watering_logs`, `my_plants`, `health_records`, `calendar_events`, `growth_records`, `site_settings`.
2. THE `users` table SHALL contain: `id`, `name`, `email` (unique), `password` (bcrypt hash), `created_at`.
3. THE `water_reminders` table SHALL contain: `id`, `user_id` (FK → users), `my_plant_id` (FK → my_plants), `frequency_type` (ENUM: Daily, Weekly, Custom), `frequency_days` (INT), `last_watered_date`, `next_watering_date`, `created_at`.
4. THE `watering_logs` table SHALL contain: `id`, `reminder_id` (FK → water_reminders), `watered_at` (TIMESTAMP).
5. THE `my_plants` table SHALL contain: `id`, `user_id` (FK → users), `name`, `category_id` (FK → categories, nullable), `watering_schedule`, `health_status` (ENUM: Healthy, Needs Attention, Critical), `image_path`, `created_at`, `updated_at`.
6. THE `health_records` table SHALL contain: `id`, `user_id` (FK → users), `my_plant_id` (FK → my_plants), `health_status` (ENUM: Healthy, Needs Attention, Critical), `symptoms`, `treatment_notes`, `record_date`, `created_at`.
7. THE `calendar_events` table SHALL contain: `id`, `user_id` (FK → users), `my_plant_id` (FK → my_plants, nullable), `event_type` (ENUM: Watering, Fertilizing, Pruning, Repotting, Harvesting), `event_date` (DATE), `notes`, `created_at`.
8. THE `growth_records` table SHALL contain: `id`, `user_id` (FK → users), `my_plant_id` (FK → my_plants), `record_date` (DATE), `height_cm` (DECIMAL 6,2), `leaf_count` (INT), `is_flowering` (TINYINT 0/1), `notes`, `image_path`, `created_at`.
9. THE `site_settings` table SHALL contain: `id`, `setting_key` (unique), `setting_value`, `updated_at`.
10. WHEN the database is initialized, THE System SHALL seed a default site_settings row for `site_name` with value `GreenLeaf` if no rows exist.
