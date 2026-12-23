# HostelMate — Hostel & Mess Management System (Dual Portal)

A beginner-friendly **Hostel & Mess Management System** built with **HTML5, pure CSS3, Vanilla JavaScript (ES6), Plain PHP 8.x, and MySQL/MariaDB** — supporting two roles: **Admin** and **Student**.

---

## Portals & Features

### 1. Dual-Role Login (`login.php`, `logout.php`)
- **Admin Login:** `admin` / `admin123` → redirects to `dashboard.php`
- **Student Login:** `numl-f24-12345` / `student123` → redirects to `student_dashboard.php`

### 2. Admin Portal
- **Dashboard (`dashboard.php`)** — Live KPIs (Rooms, Active Students, Notices, Open Complaints), Today's Mess Menu, Recent Student Complaints, and Latest Notices.
- **Rooms (`rooms.php`)** — Floor-coded rooms (`G` = Ground, `F` = First, `S` = Second, e.g. `G15`, `S18`) with live bed occupancy.
- **Students (`students.php`)** — NUML roll number format (`numl-f24-12345`), room allocation, and automatic student portal login (`student123`).
- **Mess Menu (`mess.php`)** — 7-day Breakfast/Lunch/Dinner schedule editor.
- **Notice Board (`notices.php`)** — Create, edit, and delete official hostel notices visible to students.
- **Complaints (`complaints.php`)** — Review incoming student complaints, add Admin Remarks, update status, or resolve in one click.

### 3. Student Portal
- **Dashboard (`student_dashboard.php`)** — Student overview (allocated room, today's mess menu, latest notices, and complaint status).
- **Room & Mess (`student_room_mess.php`)** — Strictly **view-only** room details, roommates, and 7-day weekly mess menu.
- **Complaints (`student_complaints.php`)** — Register hostel/mess complaints directly to Admin and track status & admin responses.
- **Notice Board (`student_notices.php`)** — Strictly **view-only** hostel announcements posted by Admin.

---

## XAMPP Setup
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Import `database.sql` in `http://localhost/phpmyadmin`.
3. Open `http://localhost/hostelmate/login.php`.
