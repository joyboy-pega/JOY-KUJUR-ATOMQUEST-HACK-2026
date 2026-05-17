# Goal Tracker - In-House Goal Setting & Tracking Portal

> Built for ATOMQUEST HACK 2026

A complete MVP corporate performance goal management portal where Employees create goals, Managers approve/review them, and Admin controls workflows.

## Tech Stack

- **Backend:** Core PHP, PDO, MySQL
- **Frontend:** HTML5, Tailwind CSS (CDN), Vanilla JavaScript
- **Database:** MySQL (via XAMPP)

## Quick Setup

### 1. Import Database
Open phpMyAdmin (http://localhost/phpmyadmin) and:
1. Go to the **SQL** tab
2. Paste and run the contents of `database/schema.sql`
3. Paste and run the contents of `database/seed.sql`
4. Visit `http://localhost/JOY-KUJUR-ATOMQUEST-HACK-2026/database/seed_fix_passwords.php` to fix password hashes

### 2. Configure Database (if needed)
Edit `backend/config/db.php` if your MySQL credentials differ:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'atomquest_hack');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 3. Access the App
Visit: **http://localhost/JOY-KUJUR-ATOMQUEST-HACK-2026/**

## Demo Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@company.com | admin123 |
| Manager | manager@company.com | manager123 |
| Employee | employee@company.com | employee123 |

## Features

### Employee
- Create and manage goal sheets (draft → submit workflow)
- Dynamic add/remove goal rows with live weight validation
- Quarterly achievement tracking (Q1-Q4)
- Progress visualization with color-coded bars

### Manager
- Review team goal submissions
- Approve, reject, or send for rework
- Inline editing of targets and weightage
- Quarterly check-in reviews with comments
- Create and assign shared goals

### Admin
- Full user management (create, activate/deactivate, delete)
- Cycle phase management (open/close phases)
- View all goal sheets across the organization
- Unlock locked goals (override)
- Comprehensive audit logs
- Achievement reports with CSV export

## Validation Rules
- Total goal weight must equal exactly 100%
- Minimum individual goal weight = 10%
- Maximum 8 goals per employee
- Approved goals become locked (editable only by admin unlock)

## Progress Calculation
| UoM | Formula |
|-----|---------|
| Numeric (Higher is Better) | achievement / target × 100 |
| Numeric (Lower is Better) | target / achievement × 100 |
| Percentage | Direct value |
| Timeline | Days elapsed / total days |
| Zero-based | achievement = 0 → 100%, else 0% |

## Project Structure
```
/backend
  /config       - Database, session, constants
  /auth         - Login, logout
  /api          - REST-like API endpoints
  /includes     - Helper functions, validation, progress, audit
/frontend
  /components   - Header, sidebar, toast
  /layouts      - Main layout wrappers
  /admin        - Admin dashboard pages
  /manager      - Manager dashboard pages
  /employee     - Employee dashboard pages
  /assets       - CSS, JS
/database       - Schema, seed data
```

## Security
- PDO prepared statements (SQL injection protection)
- bcrypt password hashing
- CSRF token protection on all forms
- Secure session management with timeout
- Role-based access control on every page
