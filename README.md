# HeartCare Clinic Management System

CSC 3215 Web Technologies, Fall 2026-27, Group 08.
Procedural PHP, MySQL (MySQLi procedural), HTML, CSS and JavaScript in MVC folders. No framework.

| Member | Module |
| --- | --- |
| Fairuz Faiyaz (leader) | Administrator, shared base |
| Badhon Pal | Doctor |
| Nazibha Tabassum | Patient |
| Aurpita Roy Sreya | Lab technician |

## Run it in XAMPP

1. Put this folder in `C:\xampp\htdocs\` with the name `heartcare`.
2. If `config/config.php` is missing, copy `config/config.example.php` and name the copy `config.php`.
3. Start Apache and MySQL, then import `database/heartcare_db.sql` in phpMyAdmin.
   Importing it again resets all data. The sample dates are counted from the day of the import.
4. Open <http://localhost/heartcare/>.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@heartcare.com | Admin123! |
| Doctor | doctor@heartcare.com | Doctor123! |
| Patient | patient@heartcare.com | Patient123! |
| Lab technician | labtech@heartcare.com | Labtech123! |

`islam@heartcare.com` is an inactive doctor: the login is refused.

## How the modules work together

1. A patient registers and books a free time.
2. The doctor confirms the visit and records the consultation. This completes the visit and creates an invoice.
3. The doctor writes a prescription and orders lab tests. The order creates a second invoice.
4. The lab technician collects the sample and enters the results. PHP marks each one Low, Normal or High.
5. The patient reads the results and pays the invoices (simulated, no real money).
6. The admin sees the visit, the revenue and every step in the reports and the audit log.

## Structure

| Folder | Job |
| --- | --- |
| `index.php` | The entry point of all pages: `index.php?page=NAME` calls a controller |
| `config/` | Settings, database connection, start of every request |
| `controllers/` | Read the request, call models, choose a view. No SQL, no HTML |
| `models/` | All SQL and the validation of the forms |
| `views/` | HTML. No SQL |
| `helpers/` | Validation, session and CSRF, menus, formatting, JSON |
| `api/` | PHP files that answer with JSON |
| `css/`, `js/`, `images/`, `database/` | Styles, scripts, pictures, tables with sample data |

The database has 19 tables and 25 foreign keys: [docs/er-diagram.png](docs/er-diagram.png).

## CO4 criteria

| Component | Where to look |
| --- | --- |
| PHP validation and MVC | `validate_...()` in `models/`, `helpers/validation.php`; `index.php`, `controllers/`, `models/`, `views/` |
| MySQL and login | `database/heartcare_db.sql`, `config/db.php`, `helpers/session.php`, `controllers/AuthController.php` |
| AJAX, JSON and API | `api/` and the scripts in the table below |
| Basic web security | The table "Security" |

## API

An error is always `{"error": "..."}` with a status such as 400, 401, 403, 404, 405 or 409.

| Address | Method | Role | Used by |
| --- | --- | --- | --- |
| `api/email-check.php` | GET | everybody | `js/register.js` |
| `api/doctors.php` | GET | admin | `js/admin-doctors.js` |
| `api/doctor-status.php` | POST | admin | `js/admin-doctors.js` |
| `api/free-slots.php` | GET | admin | `js/admin-appointments.js` |
| `api/confirm-appointment.php` | POST | doctor | `js/doctor-appointments.js` |
| `api/medicines.php` | GET | doctor | `js/doctor-prescription.js` |
| `api/booking-slots.php` | GET | patient | `js/patient-booking.js` |
| `api/collect-sample.php` | POST | lab technician | `js/lab-queue.js` |
| `api/lab-counts.php` | GET | lab technician | `js/lab-dashboard.js` |

## Security

| Risk | Protection | File |
| --- | --- | --- |
| SQL injection | Prepared statements | `config/db.php`, `models/` |
| XSS | `htmlspecialchars()` through `esc()`, `textContent` in JavaScript | `views/`, `js/` |
| CSRF | Secret token checked for every POST | `index.php`, `api/`, `helpers/session.php` |
| Stolen passwords | `password_hash()` and `password_verify()` | `models/User.php`, `controllers/AuthController.php` |
| Password guessing | 5 wrong tries pause that email for 5 minutes | `models/LoginAttempt.php` |
| Wrong role | `require_role()` before every module page, `api_role()` in the API | `controllers/`, `api/` |
| Reading records of others | The queries check the owner, such as `find_invoice($id, $patient_id)` | `models/` |
| Double booking | Transaction with a row lock | `models/PatientAppointment.php` |
