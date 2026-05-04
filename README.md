# ApexCare Hospital Management System

PHP + MySQL hospital management system designed for XAMPP.

## Features

- Secure login with admin, doctor, and staff roles
- Dashboard with live patient, appointment, and billing summaries
- Patient management with medical history tracking
- Doctor management with specialization, fees, and availability
- Appointment scheduling with conflict checks for doctor time slots
- Billing module with invoice creation and payment status tracking
- Admin user management for role and account status control

## XAMPP Setup

1. Copy the project folder to `C:\xampp\htdocs\hospital_management_system`.
2. Start `Apache` and `MySQL` from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Create or import the database by running [database.sql](/c:/Users/saurav/OneDrive/Documents/hospital_management_system/database.sql:1).
5. Confirm the database name in [config/database.php](/c:/Users/saurav/OneDrive/Documents/hospital_management_system/config/database.php:1) is `hms_db`.
6. Open `http://localhost/hospital_management_system`.

## Demo Login

- Admin: `admin / admin123`
- Doctor: `doctor / admin123`
- Staff: `staff / admin123`

## Notes

- The billing module uses the `bills` folder as the primary route.
- Legacy `pages/billing/*` routes redirect to the new billing pages.
- If the project folder name changes, the app will auto-detect the new base URL.
