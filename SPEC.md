# Hospital Management System - Specification Document

## 1. Project Overview

**Project Name:** Hospital Management System (HMS)  
**Project Type:** Web Application (PHP + MySQL)  
**Core Functionality:** A comprehensive hospital management system to manage patients, appointments, doctors, and billing with XAMPP as the database backend.  
**Target Users:** Hospital administrators, doctors, and staff

---

## 2. Technology Stack

- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
- **Backend:** PHP 8.x
- **Database:** MySQL (via XAMPP)
- **Server:** Apache (XAMPP)
- **Architecture:** MVC Pattern

---

## 3. UI/UX Specification

### Layout Structure

- **Sidebar Navigation:** Fixed left sidebar (260px width)
- **Main Content Area:** Fluid width, right of sidebar
- **Header:** Top bar with user info and logout (60px height)
- **Responsive:** Desktop-first (min-width: 1024px)

### Visual Design

**Color Palette:**
- Primary: `#2c3e50` (Dark Blue-Gray)
- Secondary: `#3498db` (Bright Blue)
- Accent: `#27ae60` (Green - success)
- Warning: `#e74c3c` (Red)
- Background: `#f5f6fa` (Light Gray)
- Card Background: `#ffffff`
- Text Primary: `#2c3e50`
- Text Secondary: `#7f8c8d`
- Border: `#dcdde1`

**Typography:**
- Font Family: `'Segoe UI', Tahoma, Geneva, Verdana, sans-serif`
- Headings: 24px (h1), 20px (h2), 16px (h3)
- Body: 14px
- Small: 12px

**Spacing:**
- Base unit: 8px
- Card padding: 24px
- Section margin: 24px

**Visual Effects:**
- Card shadow: `0 2px 10px rgba(0,0,0,0.08)`
- Hover transitions: 0.3s ease
- Button hover: darken 10%

### Components

- **Cards:** White background, rounded corners (8px), subtle shadow
- **Buttons:** Primary (blue), Success (green), Danger (red), Warning (orange)
- **Tables:** Striped rows, hover highlight, sortable headers
- **Forms:** Floating labels, validation states
- **Modals:** Centered, overlay background
- **Sidebar Items:** Icon + text, active state highlight

---

## 4. Database Schema

### Tables

**users**
| Column | Type | Constraints |
|--------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| username | VARCHAR(50) | UNIQUE, NOT NULL |
| password | VARCHAR(255) | NOT NULL |
| full_name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(100) | UNIQUE |
| role | ENUM('admin','doctor','staff') | DEFAULT 'staff' |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

**patients**
| Column | Type | Constraints |
|--------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| patient_id | VARCHAR(20) | UNIQUE, NOT NULL |
| first_name | VARCHAR(50) | NOT NULL |
| last_name | VARCHAR(50) | NOT NULL |
| gender | ENUM('male','female','other') | NOT NULL |
| date_of_birth | DATE | NOT NULL |
| phone | VARCHAR(20) | |
| email | VARCHAR(100) | |
| address | TEXT | |
| blood_group | VARCHAR(5) | |
| medical_history | TEXT | |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

**doctors**
| Column | Type | Constraints |
|--------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| doctor_id | VARCHAR(20) | UNIQUE, NOT NULL |
| first_name | VARCHAR(50) | NOT NULL |
| last_name | VARCHAR(50) | NOT NULL |
| specialization | VARCHAR(100) | NOT NULL |
| qualification | VARCHAR(100) | |
| phone | VARCHAR(20) | |
| email | VARCHAR(100) | |
| consultation_fee | DECIMAL(10,2) | DEFAULT 0.00 |
| available_days | VARCHAR(50) | |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

**appointments**
| Column | Type | Constraints |
|--------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| appointment_id | VARCHAR(20) | UNIQUE, NOT NULL |
| patient_id | INT | FOREIGN KEY |
| doctor_id | INT | FOREIGN KEY |
| appointment_date | DATE | NOT NULL |
| appointment_time | TIME | NOT NULL |
| reason | TEXT | |
| status | ENUM('scheduled','completed','cancelled') | DEFAULT 'scheduled' |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

**bills**
| Column | Type | Constraints |
|--------|------|-------------|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| bill_id | VARCHAR(20) | UNIQUE, NOT NULL |
| patient_id | INT | FOREIGN KEY |
| appointment_id | INT | FOREIGN KEY |
| doctor_fee | DECIMAL(10,2) | |
| medicine_cost | DECIMAL(10,2) | |
| lab_cost | DECIMAL(10,2) | |
| other_charges | DECIMAL(10,2) | |
| total_amount | DECIMAL(10,2) | NOT NULL |
| payment_status | ENUM('paid','pending','partial') | DEFAULT 'pending' |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP |

---

## 5. Functionality Specification

### Authentication
- Login page with username/password
- Session-based authentication
- Role-based access control (admin, doctor, staff)
- Logout functionality

### Dashboard
- Overview statistics (total patients, doctors, appointments, revenue)
- Quick action buttons
- Recent appointments list

### Patient Management
- List all patients with search/filter
- Add new patient
- View patient details
- Edit patient information
- Delete patient

### Doctor Management
- List all doctors
- Add new doctor
- View doctor details
- Edit doctor information
- Delete doctor

### Appointment System
- List all appointments with filters (date, status, doctor)
- Create new appointment (select patient, doctor, date, time)
- Update appointment status
- Cancel appointment

### Billing System
- Generate bill for patient
- View bill details
- Update payment status
- List all bills with filters

---

## 6. File Structure

```
hospital_management_system/
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── pages/
│   ├── login.php
│   ├── dashboard.php
│   ├── patients/
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   └── view.php
│   ├── doctors/
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   └── view.php
│   ├── appointments/
│   │   ├── index.php
│   │   ├── add.php
│   │   └── view.php
│   └── bills/
│       ├── index.php
│       ├── add.php
│       └── view.php
├── css/
│   └── style.css
├── js/
│   └── main.js
├── index.php
└── database.sql
```

---

## 7. Acceptance Criteria

1. ✅ User can log in with valid credentials
2. ✅ Dashboard displays accurate statistics
3. ✅ Can add, view, edit, delete patients
4. ✅ Can add, view, edit, delete doctors
5. ✅ Can create and manage appointments
6. ✅ Can generate and manage bills
7. ✅ All forms have proper validation
8. ✅ UI is consistent with color scheme
9. ✅ Application is fast and responsive
10. ✅ Database operations are secure (prepared statements)