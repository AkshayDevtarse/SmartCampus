# Smart Campus: five-phase extension

## Phase 1 — Calendar and notifications
Monthly booking calendar; admin sees all bookings, other users see their own. Booking notifications are generated from the latest 100 bookings; read state is stored per user. Today's approved bookings produce a reminder. These are in-app, not email or background push notifications.
Run src/config/phase1_notifications.sql.

## Phase 2 — Feedback and complaints
Students and lecturers submit general or resource-specific feedback. Admin can reply and update status.
Run src/config/phase2_complaints.sql.

## Phase 3 — Resource fines
Admin records a fine against a returned resource and updates its payment status manually. Users see their own fines. This is not an online payment gateway or automatic fine calculation. Requires resource_usage from the earlier resource modules migration.
Run src/config/phase3_fines.sql.

## Phase 4 — QR labels
Admin generates and prints QR labels linking to authenticated resource details. The QR points to the current host; use a reachable LAN or hosted address for scanning on another device. Internet access is required for the CDN libraries. Resource details require login.

## Phase 5 — Analytics and UI
Admin analytics shows monthly bookings, top resources, role breakdown and maintenance status. New pages use Tailwind CSS via CDN and a shared responsive sidebar. Existing Bootstrap pages remain in place. Tailwind CDN is suitable for development; build a local stylesheet for production deployment.

## Local setup
1. Download the latest repository ZIP and copy changed files into your local project, preserving your local database configuration.
2. Run the three phase SQL files in order in phpMyAdmin or MySQL against lab_booking. If the resource_usage table is missing, first run src/config/migrate_resource_modules.sql.
3. Open login.php and navigate to Campus Tools in the dashboard.
4. Test as both admin and student/lecturer. Do not re-import database.sql over existing data.

## Functional acceptance checklist
- Calendar: previous/next month, user-specific bookings, admin all bookings.
- Notifications: pending admin requests, user status updates, today's approved reminder, mark read and reload.
- Complaints: submit, admin reply and status, user sees response.
- Fines: returned booking eligibility, record amount, update paid/waived, user sees own records.
- QR: print labels, scan from a device with access to the host, log in and open resource details.
- Analytics: empty data and populated data, monthly counts, resource counts, maintenance totals.
- Check mobile navigation and existing booking, approval, issue/return and report flows.

## Verification status
Source changes have been committed to the repository. PHP/MySQL runtime tests and independent security review have not been performed in the user's XAMPP environment. Test on a copy of the database before submission.
