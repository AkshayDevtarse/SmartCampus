# SMART CAMPUS RESOURCE MANAGEMENT SYSTEM
## Complete Project & Technical Documentation

**Project Type:** Final Year B.Sc. Computer Science Project  
**Academic Year:** 2026–2027  
**Institution:** Trimurti Arts, Commerce & Science College, Trimurtinagar, Newasa Phata Parisar, Maharashtra, India  
**Project Guide:** Prof. Devtarse A.R.  
**Project Repository:** https://github.com/AkshayDevtarse/SmartCampus

> This document describes the source code and database structure currently present in the repository. It is a technical project document, not a claim that the application has passed live testing or an independent penetration test. Complete the test checklist on the target XAMPP installation before final submission.

---

# 1. Project Overview

The Smart Campus Resource Management System is a web-based application intended to organize the reservation and administration of campus resources such as computer laboratories, science laboratories, projectors and other academic equipment.

The system provides a shared platform for students and lecturers to request resources for academic activities. Administrators manage the resource catalogue, review booking requests, monitor availability, schedule maintenance, issue and receive equipment, review complaints, record fines and view operational reports.

The project replaces informal paper-based or verbal booking processes with a centralized, database-driven workflow.

## 1.1 Problem Statement

Educational institutions may manage laboratories and equipment through registers, spreadsheets, paper forms or informal communication. Such methods can lead to:

- Duplicate or overlapping booking requests.
- Difficulty checking resource availability.
- Delays in approval and communication.
- Poor visibility of equipment issue and return history.
- Difficulty coordinating maintenance periods.
- Limited reporting on resource utilization.
- Incomplete records of complaints and damage-related charges.

## 1.2 Proposed Solution

The proposed system centralizes the resource catalogue, booking workflow and administrative operations. Users can view resources and request a time slot. Administrators can approve or reject requests, check schedules, record maintenance, track issue/return activity and generate reports.

## 1.3 Objectives

1. Digitize campus laboratory and equipment booking.
2. Maintain a centralized catalogue of campus resources.
3. Reduce duplicate and overlapping booking requests.
4. Provide role-based access for administrators, students and lecturers.
5. Maintain booking approval and rejection history.
6. Record maintenance periods and prevent bookings during those periods.
7. Track resource issue and return operations.
8. Provide notifications, calendar visibility and complaint handling.
9. Record administrator-assessed fines and their status.
10. Provide QR labels and analytical summaries for better resource management.

## 1.4 Scope

**Included:** User accounts, login, resource catalogue, booking, approval, availability, maintenance, usage tracking, reports, user management, calendar, in-app notifications, complaints/feedback, manual fines, QR labels and analytics.

**Not currently included:** Online payment gateway, automated email/SMS/push notifications, automatic late-fine calculation, biometric access, RFID hardware integration, timetable synchronization and a mobile application.

---

# 2. Technology Stack

| Layer | Technology | Purpose |
|---|---|---|
| Client-side structure | HTML5 | Page structure and forms |
| Styling (existing pages) | CSS3, Bootstrap 5 | Responsive layouts and components |
| Styling (new tools) | Tailwind CSS CDN | Utility-first responsive interface |
| Icons | Bootstrap Icons | Navigation and action icons |
| Client-side scripting | Vanilla JavaScript | UI interactions and QR rendering |
| Server-side | PHP 8.x | Authentication, validation and application logic |
| Database | MySQL / MariaDB | Persistent application data |
| Database access | PDO | Prepared statements and database operations |
| Charts | Chart.js (dashboard) | Booking and status charts |
| QR generation | QRCode.js CDN | Printable resource QR labels |
| Fonts | Google Fonts (Inter / Outfit on selected pages) | Typography |

## 2.1 Why PHP and MySQL?

PHP is supported by XAMPP and can process form submissions and server-side business logic. MySQL stores users, resources, bookings and operational records in relational tables. PDO provides a consistent database interface and supports prepared statements.

## 2.2 Frontend Design Approach

The original application pages use Bootstrap and custom CSS. The newer tools use Tailwind CSS through its CDN and a shared layout in `src/includes/campus_layout.php`. Bootstrap Icons are used for iconography.

**Deployment note:** Tailwind's browser CDN is convenient for development and academic demonstration. For a production deployment, compile Tailwind into a static CSS file and serve pinned/local assets where possible. The application currently uses multiple external CDNs, so those assets require internet access unless locally hosted.

---

# 3. User Roles

## 3.1 Administrator

The administrator is responsible for system operations.

Main capabilities:

- View the administrative dashboard.
- Add, edit, search and manage campus resources.
- Review, approve or reject booking requests.
- View resource availability and schedules.
- Create and complete maintenance records.
- Issue and receive resources against approved bookings.
- View reports and manage registered users.
- Review complaints and provide replies.
- Record fines and update fine status.
- Generate QR labels.
- View advanced analytics.

## 3.2 Student

A student can:

- Register and log in.
- Browse campus resources.
- Submit a booking request with date, time and purpose.
- View personal booking history and status.
- Cancel eligible pending requests.
- View personal calendar entries and notifications.
- Submit feedback or complaints.
- View fines associated with their bookings.
- Update profile details and password.

## 3.3 Lecturer

The lecturer workflow uses the same general user-facing resource and booking features as a student. Lecturer accounts are distinguished by their role in the users table and are included in role-based analytics. The detailed reporting page currently has student-specific report sections; lecturer-specific reporting can be added as an enhancement.

**Important:** Public registration allows the roles `student` and `lecturer`. Administrator accounts should be created or promoted through a controlled administrative/database process, not through public self-registration.

---

# 4. Complete Module Description

The project contains the original core modules and the additional modules delivered in the five-phase extension.

## Module 1 — User Registration and Authentication

**Main files:** `login.php`, `src/register.php`, `src/logout.php`, `src/includes/functions.php`

Purpose:
- Allow students and lecturers to create accounts.
- Authenticate existing users.
- Maintain login state through PHP sessions.
- Redirect users to the dashboard after successful login.
- End the session on logout.

Registration fields include full name, username, email, password and role. The registration page validates required fields, email format, field lengths and permitted roles. Passwords are stored using PHP `password_hash()`; login verifies them using `password_verify()`.

The shared helper file provides functions such as `isLoggedIn()`, `hasRole()`, `redirect()` and input handling.

**Expected workflow:** Register → Login → Dashboard → Use permitted modules → Logout.

## Module 2 — Admin Dashboard and User Dashboard

**Main file:** `src/dashboard.php`

Purpose:
- Provide a role-specific overview after login.
- Display important counts and recent activity.
- Give quick navigation to frequently used pages.

Administrator dashboard data includes registered users, resources, availability, booking totals and booking statuses. It also displays recent bookings/users and visual summaries using Chart.js.

The non-admin dashboard shows the user's booking total, status summary and recent bookings.

## Module 3 — Campus Resource Management

**Main file:** `src/items.php`

Purpose:
- Maintain the central catalogue of laboratories and equipment.

Resource fields include name, type, description, image URL and status. Resource types are `lab` and `equipment`. Resource statuses are `available`, `maintenance` and `unavailable`.

Administrator functions:
- Add resources.
- Edit resource information.
- Search and filter resources.
- View resource statistics.
- Delete a resource only when it has no booking history; otherwise mark it unavailable to preserve history.

User functions:
- Browse resources.
- Search by name/description.
- Filter by resource type.
- View booking eligibility and proceed to booking.

## Module 4 — Resource Booking

**Main file:** `src/book.php`

Purpose:
- Let authenticated students and lecturers request a resource for a date and time slot.

The booking form collects:
- Resource.
- Booking date.
- Start time.
- End time.
- Academic purpose.

Validation checks include date/time formats, past dates, end time after start time and purpose length. The server checks resource status, maintenance schedules and overlapping pending/approved bookings. A database transaction and resource row lock are used to reduce simultaneous booking conflicts.

A booking is initially stored with status `pending`. It is not a confirmed reservation until approved by an administrator.

## Module 5 — Booking Approval and Allocation

**Main file:** `src/admin_requests.php`

Purpose:
- Allow administrators to process pending requests.

The administrator can review the booking details and approve or reject a pending request, optionally adding an administrative remark. Approval checks that the booking is still pending, has not already started, does not fall in a maintenance period, uses a permitted resource and does not overlap another approved booking.

Booking statuses:
- `pending`
- `approved`
- `rejected`
- `cancelled`

Users can view their own booking history in `src/my_bookings.php`. The user page allows cancellation of eligible pending bookings and provides status filters.

## Module 6 — Resource Availability

**Main file:** `src/availability.php`

Purpose:
- Give administrators a date-based view of resource bookings and maintenance.

The administrator selects a date and optionally a resource. The page lists pending and approved bookings for that date and displays maintenance schedules that overlap it. Resource status is interpreted against the selected date to help administrators understand scheduled availability.

This module helps identify scheduling conflicts before approving requests or arranging maintenance.

## Module 7 — Maintenance Management

**Main file:** `src/maintenance.php`

Purpose:
- Record maintenance work and periods when resources should not be booked.

The administrator can create a maintenance record with resource, description, start date and optional end date. Date validation prevents invalid ranges. The system checks approved bookings that conflict with the proposed maintenance period. Records can be tracked as `ongoing` or `completed`.

Maintenance records are stored in `resource_maintenance`. Booking and approval workflows check maintenance periods before allowing a request or approval.

## Module 8 — Resource Issue and Return Tracking

**Main file:** `src/resource_usage.php`

Purpose:
- Record the physical handover and return of a resource against an approved booking.

The administrator records an issue operation during the approved booking time slot. The system checks that the booking is approved, the resource is available and there is no active issue record for the same resource. Return operation records the return timestamp and remarks.

Stored information includes:
- Booking reference.
- Issuing administrator.
- Returning administrator.
- Check-out timestamp.
- Check-in timestamp.
- Issue remarks.
- Return remarks.

This module creates an operational record beyond the booking approval itself.

## Module 9 — Reports

**Main file:** `src/reports.php`

Purpose:
- Provide administrators with date-filtered operational reports.

Report sections include booking totals and status counts, resource-wise booking summaries, student-wise summaries, detailed bookings and resource usage/issue-return information. The date range is validated before querying the database.

The report page is intended for monitoring resource utilization and reviewing past activity. Verify each report section and any print/export action in the installed XAMPP environment before relying on it for official records.

## Module 10 — User Management

**Main file:** `src/users.php`

Purpose:
- Allow administrators to review registered accounts.

Functions include user search, role filtering, pagination, user counts by role and CSV export. Export output includes spreadsheet-formula protection for values beginning with formula-triggering characters.

The current page is primarily a user overview and export tool; it is not a full account suspension, password reset or role-editing interface.

## Module 11 — Profile Management

**Main file:** `src/profile.php`

Purpose:
- Let a logged-in user update their profile information.

Users can update full name and email. Password changes require the current password, a valid new password length and matching confirmation. The user's session display name is updated after a successful profile change.

## Module 12 — Notifications and Booking Calendar (Phase 1)

**Files:** `src/notifications.php`, `src/booking_calendar.php`, `src/config/phase1_notifications.sql`

### Notifications
The notifications page derives in-app updates from recent booking records. Administrators see pending booking requests. Students and lecturers see their own booking status updates. Users also receive a same-day reminder entry for approved bookings. Read state is saved per user in `notification_reads`.

**Current limitation:** These are database-derived in-app notifications, not a background notification queue. There is no email, SMS, browser push or real-time delivery service.

### Booking Calendar
The calendar displays a monthly grid with previous/next month navigation. Administrators see bookings across the system; other users see only their own bookings. Booking resource, start time and status are shown on the relevant date.

## Module 13 — Feedback and Complaint Management (Phase 2)

**Files:** `src/complaints.php`, `src/config/phase2_complaints.sql`

Students and lecturers can submit general feedback or a resource-specific complaint with a subject and description. Administrators can view submitted entries, reply and change the status.

Complaint statuses:
- `open`
- `in_progress`
- `resolved`

The `campus_complaints` table stores the submitter, optional resource, subject, description, status, administrator reply and timestamps.

## Module 14 — Resource Return and Fine Management (Phase 3)

**Files:** `src/fines.php`, `src/config/phase3_fines.sql`

Purpose:
- Record an administrator-assessed fine associated with a resource booking after the resource has been returned.

Only returned bookings without an existing fine are offered for assessment. The administrator enters the amount and reason. Fine status can be changed to `pending`, `paid` or `waived`. Users can view fines belonging to their own bookings.

**Current limitation:** Fine amounts are entered manually. The application does not automatically calculate late fees and does not process online payments. A `paid` status is an administrative record, not confirmation from a payment gateway.

## Module 15 — QR Resource Labels (Phase 4)

**Main file:** `src/resource_qr.php`

Purpose:
- Generate printable QR labels for resources.

Administrators can display QR labels for resources and print them. Each QR code contains a URL to the resource detail route. A logged-in user scanning the label can open the resource details page.

**Deployment requirements:** The QR code contains the current web address. For scanning from a phone, the XAMPP server must be reachable from that phone over the same network or through a deployed host. A QR code containing `localhost` will point to the scanning phone itself and will not reach the computer running XAMPP. QR generation uses an external QRCode.js CDN.

## Module 16 — Advanced Analytics (Phase 5)

**Main file:** `src/analytics.php`

Purpose:
- Give administrators a compact analytical view of campus resource operations.

Current visual summaries include:
- Monthly booking totals over the recent 12-month period.
- Most booked resources.
- Booking counts grouped by user role.
- Maintenance counts grouped by maintenance status.

The page uses responsive Tailwind utility classes and database aggregate queries. It displays an empty-data message when a category has no records.

---

# 5. Application Workflow

## 5.1 Standard Booking Workflow

1. User registers or logs in.
2. User opens Campus Resources.
3. User searches for a laboratory or equipment item.
4. User selects a resource and opens the booking form.
5. User selects a future date, start time, end time and purpose.
6. The application validates the request and checks maintenance and time conflicts.
7. The booking is saved as pending.
8. Administrator reviews the request.
9. Administrator approves or rejects it.
10. User checks the updated status in My Bookings or Notifications.
11. For an approved booking, the administrator records issue and return activity.
12. If applicable, the administrator records a fine manually.

## 5.2 Maintenance Workflow

1. Administrator opens Maintenance.
2. Selects a resource and maintenance period.
3. Enters a description and saves the record.
4. System checks for approved bookings in the selected period.
5. The resource is shown as under maintenance according to the schedule.
6. Administrator marks the maintenance record completed when work is finished.

## 5.3 Complaint Workflow

1. Student/lecturer submits feedback or complaint.
2. Record is stored with open status.
3. Administrator reviews the complaint.
4. Administrator adds a reply and updates status.
5. User revisits the complaint page to view the response.

## 5.4 Fine Workflow

1. Resource is issued against an approved booking.
2. Administrator records the return.
3. The returned booking becomes eligible for fine assessment.
4. Administrator enters amount and reason.
5. User views the fine.
6. Administrator records pending, paid or waived status.

---

# 6. Database Design

Database name: `lab_booking`

The SQL files are stored in `src/config/`.

## 6.1 Main Tables

### users

| Field | Description |
|---|---|
| id | Primary key |
| username | Unique login username |
| password | Password hash |
| email | Unique email |
| full_name | User's display name |
| role | student / lecturer / admin |
| created_at | Account creation timestamp |

### items

| Field | Description |
|---|---|
| id | Primary key |
| name | Resource name |
| type | lab / equipment |
| description | Resource details |
| image_url | Optional resource image |
| status | available / maintenance / unavailable |
| created_at | Record creation timestamp |

### bookings

| Field | Description |
|---|---|
| id | Primary key |
| user_id | References users.id |
| item_id | References items.id |
| booking_date | Requested date |
| start_time | Start time |
| end_time | End time |
| status | pending / approved / rejected / cancelled |
| purpose | Academic purpose |
| admin_remark | Administrator's remark |
| created_at | Request timestamp |

### resource_maintenance

Stores resource maintenance history: resource ID, administrator ID, description, start/end dates, ongoing/completed status, completion timestamp and creation timestamp.

### resource_usage

Stores the issue/return record for an approved booking. The booking ID is unique so that one booking has at most one usage record. It stores issuer, returner, check-out/check-in timestamps and remarks.

### notification_reads

Composite primary key: `user_id + event_key`. Stores which derived notification has been marked read by a user.

### campus_complaints

Stores user ID, optional resource ID, subject, description, complaint status, administrator reply and created/updated timestamps.

### resource_fines

Stores a unique booking ID, fine amount, reason, status and creation timestamp. Fine status is pending, paid or waived.

## 6.2 Table Relationship Summary

- One user can create many bookings.
- One resource can be associated with many bookings.
- One resource can have many maintenance records.
- One approved booking can have one resource usage record.
- One user can submit many complaints.
- One booking can have at most one fine record.
- Notification read state is stored per user and event key.

## 6.3 SQL Installation Files

| File | Purpose |
|---|---|
| `src/config/database.sql` | Full initial schema, sample administrator and sample resources; includes core, maintenance and usage tables |
| `src/config/migrate_resource_modules.sql` | Adds maintenance and usage tables to an existing older database |
| `src/config/phase1_notifications.sql` | Adds notification read-state table |
| `src/config/phase2_complaints.sql` | Adds complaint table |
| `src/config/phase3_fines.sql` | Adds fine table |

**Do not import the complete `database.sql` repeatedly into a database containing real data.** It contains initial sample INSERT statements. For an existing database, use only the required migration scripts after taking a backup.

---

# 7. Project Folder Structure

The repository is organized approximately as follows:

```text
SmartCampus/
├── login.php
├── README.md
├── FIVE_PHASE_PLAN.md
├── docs/
│   └── PROJECT_DOCUMENTATION.md
└── src/
    ├── dashboard.php
    ├── register.php
    ├── logout.php
    ├── items.php
    ├── book.php
    ├── admin_requests.php
    ├── my_bookings.php
    ├── availability.php
    ├── maintenance.php
    ├── resource_usage.php
    ├── reports.php
    ├── users.php
    ├── profile.php
    ├── booking_calendar.php
    ├── notifications.php
    ├── complaints.php
    ├── fines.php
    ├── resource_qr.php
    ├── analytics.php
    ├── config/
    │   ├── db_config.php
    │   ├── database.sql
    │   ├── migrate_resource_modules.sql
    │   ├── phase1_notifications.sql
    │   ├── phase2_complaints.sql
    │   └── phase3_fines.sql
    └── includes/
        ├── functions.php
        ├── style.php
        └── campus_layout.php
```

---

# 8. XAMPP Installation and Configuration (Windows)

This section describes a local development installation using XAMPP.

## 8.1 Requirements

- Windows 10/11 computer.
- XAMPP containing Apache, PHP 8.x and MySQL/MariaDB.
- A modern browser (Chrome, Edge or Firefox).
- Internet access for external CSS, icon, font, chart and QR libraries.
- SmartCampus repository ZIP.

## 8.2 Install XAMPP

1. Download XAMPP from the official Apache Friends website: https://www.apachefriends.org/
2. Run the installer.
3. Install at `C:\xampp` (recommended for the paths in this guide).
4. Ensure Apache, MySQL and phpMyAdmin components are selected.
5. Complete installation and open XAMPP Control Panel.

## 8.3 Start Apache and MySQL

1. Open XAMPP Control Panel.
2. Click **Start** beside Apache.
3. Click **Start** beside MySQL.
4. Confirm both services show as running.
5. Open `http://localhost/` in the browser to verify Apache.

If Apache's default port 80 is already occupied, configure Apache to use an available port and use that port in the browser URL (for example `http://localhost:8080/`). Do not change ports without checking which application is using them.

## 8.4 Download and Extract the Project

1. Open https://github.com/AkshayDevtarse/SmartCampus
2. Select **Code → Download ZIP**.
3. Extract the ZIP.
4. Copy the extracted project folder into:

```text
C:\xampp\htdocs\SmartCampus
```

5. Confirm that the following file exists:

```text
C:\xampp\htdocs\SmartCampus\login.php
```

If the ZIP extracts into a nested folder such as `SmartCampus-main`, either use that actual folder name in the browser URL or rename the folder to `SmartCampus`.

## 8.5 Configure the MySQL Connection

Open:

```text
C:\xampp\htdocs\SmartCampus\src\config\db_config.php
```

Current repository configuration:

```php
$host = '127.0.0.1';
$port = 3307;
$db   = 'lab_booking';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
```

The port in this file must match the MySQL port configured in the local XAMPP installation.

- If MySQL is listening on port **3307**, keep `$port = 3307`.
- If a standard XAMPP installation is listening on port **3306**, change it to `$port = 3306`.
- If MySQL root has a password, enter it in `$pass`.
- Keep the database name as `lab_booking` unless you also update the configuration.

Example for the standard port:

```php
$host = '127.0.0.1';
$port = 3306;
$db   = 'lab_booking';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';
```

The project uses PDO with exception mode, associative fetch mode and native prepared statements.

**Security note:** A blank root password is only a local-development convenience. Do not use a blank-password root account on a public or production server. Create a dedicated database user with only the permissions required by the application.

## 8.6 Open phpMyAdmin

Open:

```text
http://localhost/phpmyadmin
```

If Apache is configured on a non-default port, include that port in the URL.

If MySQL uses a custom port, phpMyAdmin must also be configured to connect to the same MySQL port. The phpMyAdmin connection port and the application's PDO port are separate settings; both must point to the intended MySQL service.

## 8.7 Create the Database — Fresh Installation

For a completely new installation:

1. Open phpMyAdmin.
2. Select **Import** (or create the database manually first).
3. Select `src/config/database.sql`.
4. Click **Import/Go**.
5. Confirm that database `lab_booking` is created.
6. Confirm that the core tables and maintenance/usage tables exist.

The full SQL creates the database and includes initial sample rows. Do not run it again on a database that already contains user or booking data.

## 8.8 Add the Phase 1–3 Tables

After the initial schema is imported, run these scripts in order:

1. `src/config/phase1_notifications.sql`
2. `src/config/phase2_complaints.sql`
3. `src/config/phase3_fines.sql`

In phpMyAdmin:
- Select database `lab_booking`.
- Open the **Import** tab.
- Select one SQL file.
- Click **Import/Go**.
- Repeat for the next file.

For an older database that does not yet contain maintenance and usage tables, first run:

`src/config/migrate_resource_modules.sql`

This migration is designed to create those tables if absent. It does not repair an existing table with an incompatible structure.

## 8.9 Verify Database Tables

In phpMyAdmin, select `lab_booking` and verify the following tables:

```text
users
items
bookings
resource_maintenance
resource_usage
notification_reads
campus_complaints
resource_fines
```

If a table is missing, check the SQL import error and confirm that the selected database is `lab_booking`.

## 8.10 Run the Project

Open:

```text
http://localhost/SmartCampus/login.php
```

If your folder is named `SmartCampus-main`, use:

```text
http://localhost/SmartCampus-main/login.php
```

Register a student or lecturer account, then sign in. For administrator access, use the administrator account already present in a fresh database only after verifying/resetting its password securely. Do not assume a sample password works unless it has been confirmed in your local database.

## 8.11 PHP Error and Database Troubleshooting

### Apache does not start
- Check whether another web server is using port 80 or 443.
- Review Apache logs in XAMPP Control Panel.
- Configure an available port and use the matching browser URL.

### MySQL does not start
- Check whether another MySQL service is already using the configured port.
- Confirm the MySQL port in XAMPP and `db_config.php`.
- Review MySQL logs before changing service settings.

### Database connection failed
- Confirm MySQL is running.
- Confirm host, port, database name, username and password in `db_config.php`.
- Confirm `lab_booking` exists.
- Confirm PHP's PDO MySQL extension is enabled.

### Table does not exist
- Select `lab_booking` before importing phase scripts.
- Run the appropriate migration.
- Check table spelling and database selection.

### Page shows a PHP parse error
- Check the reported PHP file and line number.
- Use PHP lint from Command Prompt or PowerShell:

```powershell
C:\xampp\php\php.exe -l .\src\dashboard.php
```

Run the command from the project directory and replace the path with the file that reported the error.

### PHP is not recognized
Use the full executable path:

```powershell
C:\xampp\php\php.exe -v
```

### PowerShell SQL import
PowerShell does not use the same input redirection behavior as traditional Command Prompt for every executable. A compatible import command for a local MySQL instance on port 3307 is:

```powershell
Get-Content .\src\config\database.sql -Raw | C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3307 -u root
```

Adjust the port and credentials to match your environment. For phase migrations, substitute the relevant SQL filename. phpMyAdmin Import is usually simpler for beginners.

---

# 9. Security Design and Important Hardening Work

The application contains several useful security practices in its current source:

- Password hashing with `password_hash()` and verification with `password_verify()`.
- PDO prepared statements in major database operations.
- Role checks on administrator pages.
- HTML output escaping with `htmlspecialchars()` in many views.
- CSRF tokens on several high-impact forms, including registration, resource changes, booking, approval, maintenance, usage and profile changes.
- Server-side validation of dates, times, statuses and field lengths.
- Transactions and row locks in booking/approval/usage workflows.
- CSV formula-injection mitigation in user export.

These controls are not a substitute for a complete security review. The following improvements should be completed before production use:

1. Add CSRF protection to every state-changing form, especially the newer notification, complaint and fine workflows.
2. Regenerate the session ID after successful login and configure secure session cookie settings.
3. Add login rate limiting and account abuse protection.
4. Avoid displaying raw database exception details to users; write diagnostic details to protected server logs.
5. Use a dedicated least-privilege MySQL account instead of root.
6. Enforce HTTPS and secure cookie flags on a hosted server.
7. Validate resource ownership and foreign-key relationships for optional complaint resource IDs.
8. Add audit logs for administrator actions such as approvals, maintenance changes and fine status updates.
9. Add pagination to large notification, complaint and booking lists.
10. Review access control and input validation for every endpoint, not only the visible page.
11. Pin and review external CDN dependencies; consider local hosting and Content Security Policy.
12. Add database backups, restore testing and production error logging.

**Known current-code review observations:**
- The new complaint, fine and notification pages currently do not implement the same CSRF-token checks used by several older modules. Add these before production use.
- The notification system derives notifications from booking records; it is not an independent durable event queue.
- Fine amounts and paid status are manually entered by an administrator.
- QR labels depend on a URL reachable from the scanning device.
- The Tailwind browser CDN is intended for development/demo use rather than an optimized production asset pipeline.

Do not describe the system as penetration-tested or production-secure until a qualified reviewer has tested the deployed application.

---

# 10. Testing Plan

Testing must be performed on the actual XAMPP setup with the correct database and user roles.

## 10.1 Authentication Tests

- [ ] Register a student account.
- [ ] Register a lecturer account.
- [ ] Confirm invalid email is rejected.
- [ ] Confirm duplicate username/email is rejected.
- [ ] Confirm a short password is rejected.
- [ ] Log in with valid credentials.
- [ ] Confirm invalid credentials are rejected.
- [ ] Log out and confirm protected pages require login.
- [ ] Confirm a normal user cannot open admin-only pages.

## 10.2 Resource Tests

- [ ] Admin adds a laboratory.
- [ ] Admin adds equipment.
- [ ] Admin edits resource details.
- [ ] Search and filters return expected records.
- [ ] Resource with booking history cannot be deleted.
- [ ] Unavailable resource cannot be booked.

## 10.3 Booking Tests

- [ ] Submit a valid future booking.
- [ ] Confirm initial status is pending.
- [ ] Reject a past date.
- [ ] Reject invalid date/time values.
- [ ] Reject end time earlier than or equal to start time.
- [ ] Reject overlapping pending/approved booking requests.
- [ ] Confirm maintenance date is blocked.
- [ ] Confirm user sees only their own bookings.
- [ ] Confirm only eligible pending bookings can be cancelled.

## 10.4 Approval and Availability Tests

- [ ] Admin approves a valid pending booking.
- [ ] Admin rejects a pending booking.
- [ ] Confirm an already processed booking cannot be processed again.
- [ ] Confirm an overlapping approved booking cannot be approved.
- [ ] Confirm a booking in a maintenance period cannot be approved.
- [ ] Confirm availability page filters by date and resource.

## 10.5 Maintenance and Usage Tests

- [ ] Create a valid maintenance period.
- [ ] Reject an invalid date range.
- [ ] Confirm approved bookings prevent conflicting maintenance scheduling.
- [ ] Complete a maintenance record.
- [ ] Issue an approved booking during its permitted time.
- [ ] Confirm a pending/rejected booking cannot be issued.
- [ ] Return an issued resource.
- [ ] Confirm an already returned resource cannot be returned again.
- [ ] Confirm a resource cannot have multiple simultaneous active issue records.

## 10.6 Reports and User Management Tests

- [ ] Select a valid date range.
- [ ] Reject or reset an invalid date range.
- [ ] Verify totals against database records.
- [ ] Verify resource-wise and student-wise results.
- [ ] Verify issue/return figures.
- [ ] Search users and filter by role.
- [ ] Test pagination.
- [ ] Export CSV and open it in spreadsheet software.

## 10.7 Phase 1 — Notifications and Calendar Tests

- [ ] Admin sees pending booking notifications.
- [ ] User sees their own booking status notifications.
- [ ] User does not see another user's booking details.
- [ ] Mark a notification read and refresh.
- [ ] Confirm today's approved booking reminder appears.
- [ ] Navigate previous and next month.
- [ ] Confirm calendar visibility is role-specific.

## 10.8 Phase 2 — Complaints Tests

- [ ] Submit general feedback.
- [ ] Submit resource-specific complaint.
- [ ] Confirm the user sees only their own records.
- [ ] Admin can view submitted complaints.
- [ ] Admin can reply and change status.
- [ ] User can see the administrator's reply.

## 10.9 Phase 3 — Fines Tests

- [ ] Confirm only returned bookings without an existing fine are eligible.
- [ ] Record a valid fine amount and reason.
- [ ] Confirm duplicate fine for the same booking is prevented.
- [ ] Update fine to paid.
- [ ] Update fine to waived.
- [ ] Confirm a user can view only their own fines.
- [ ] Confirm no online payment is implied by the paid status.

## 10.10 Phase 4 — QR Tests

- [ ] Admin opens QR Labels.
- [ ] QR images render while CDN is reachable.
- [ ] Print labels.
- [ ] Scan a label from a second device on the same reachable network.
- [ ] Confirm the QR URL uses the correct host address.
- [ ] Confirm login is required to view resource details.

## 10.11 Phase 5 — Analytics and UI Tests

- [ ] Admin-only access is enforced.
- [ ] Monthly booking counts match the database.
- [ ] Top resources are ordered correctly.
- [ ] Role breakdown is correct.
- [ ] Maintenance totals are correct.
- [ ] Empty datasets display correctly.
- [ ] Test desktop, tablet and mobile widths.
- [ ] Test sidebar navigation and every new module link.

## 10.12 Security Tests

- [ ] Try accessing admin URLs as a student.
- [ ] Try changing record IDs in URLs and POST requests.
- [ ] Submit missing/invalid CSRF tokens on protected forms.
- [ ] Submit HTML/script payloads in text fields and confirm output is escaped.
- [ ] Test SQL-like input in search and form fields.
- [ ] Verify session ends on logout.
- [ ] Verify database credentials are not exposed in repository or public error pages.
- [ ] Review server logs for unexpected warnings and errors.

---

# 11. Known Limitations

1. Notifications are generated from recent booking records and do not use a scheduled background worker.
2. Email, SMS and browser push notifications are not integrated.
3. Fine amounts are manually assessed; no automatic late-return calculation is implemented.
4. Fine payment is manually recorded; no payment gateway is connected.
5. QR scanning from another device requires a reachable network address or hosted domain.
6. Tailwind CSS and QRCode.js are loaded through external CDNs in the current implementation.
7. The analytics module is a compact overview; advanced filters and downloadable chart reports can be added.
8. Lecturer-specific report breakdowns can be expanded.
9. The application has not been independently penetration-tested.
10. Final runtime compatibility depends on the installed PHP/MySQL versions and local configuration.

---

# 12. Future Enhancements

- Email and SMS notifications.
- Browser push notifications.
- Automatic late-return fine rules.
- Online payment gateway integration.
- Fine receipts and payment history.
- Timetable integration to prevent academic schedule conflicts.
- Department and course management.
- Resource damage reporting with image attachments.
- Admin audit log and activity history.
- Advanced filtering and downloadable PDF/Excel reports.
- QR-based issue/return workflow.
- RFID or NFC integration with hardware.
- Progressive Web App (PWA) support.
- Automated database backup and restore.
- Centralized deployment with HTTPS and role-based production configuration.

---

# 13. Expected Project Outcomes

After successful installation and verification, the system is expected to:

- Provide a centralized campus resource catalogue.
- Make resource booking requests traceable.
- Help administrators prevent scheduling conflicts.
- Maintain maintenance and usage records.
- Improve visibility of booking and return status.
- Preserve complaint and fine records.
- Provide useful administrative summaries.
- Reduce manual paperwork and improve resource accountability.

These are intended outcomes; actual operational benefits should be evaluated during user acceptance testing.

---

# 14. Conclusion

The Smart Campus Resource Management System is designed as a modular web application for managing academic laboratories and equipment. It combines user authentication, resource management, booking, approval, availability, maintenance, usage tracking and reporting with additional capabilities for notifications, calendars, complaints, fines, QR labels and analytics.

The use of PHP, MySQL, PDO, Bootstrap and Tailwind CSS provides a practical technology foundation for a final-year full-stack project. The modular structure also allows future extensions such as online payments, timetable integration and automated notifications.

Before academic demonstration or deployment, the project should be installed on the target XAMPP environment, the SQL scripts should be applied in the correct order, and the complete functional and security test checklist should be executed and documented.

---

# Appendix A — Quick Setup Checklist

- [ ] Install XAMPP.
- [ ] Start Apache and MySQL.
- [ ] Copy project into `C:\xampp\htdocs\SmartCampus`.
- [ ] Match MySQL port in `src/config/db_config.php`.
- [ ] Import `database.sql` into a fresh database only.
- [ ] Import phase1, phase2 and phase3 SQL files.
- [ ] For older databases, apply the resource modules migration if required.
- [ ] Verify all eight expected database tables.
- [ ] Open `http://localhost/SmartCampus/login.php`.
- [ ] Register student and lecturer test accounts.
- [ ] Verify administrator access.
- [ ] Run the complete test checklist.

# Appendix B — Important URLs

- Repository: https://github.com/AkshayDevtarse/SmartCampus
- XAMPP: https://www.apachefriends.org/
- Local application (default folder): http://localhost/SmartCampus/login.php
- phpMyAdmin (default Apache port): http://localhost/phpmyadmin
