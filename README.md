# Placxia — College Placement Management System

## Setup Instructions

### Prerequisites
- PHP 8.0+ (`php --version`)
- MySQL 5.7+ or MariaDB 10.3+

---

### 1. Database Setup

Open your MySQL client and run:

```bash
mysql -u root -p < db/schema.sql
```

This creates the `placxia` database with all tables and seeds:
- **Officer**: `officer@placxia.edu` / `password`
- **Student**: `rahul@placxia.edu` / `student123`
- **Recruiter**: `priya@techcorp.com` / `password`

**Update DB credentials** in `config/db.php` if needed:
```php
define('DB_USER', 'root');
define('DB_PASS', '');
```

---

### 2. Start Dev Server

```bash
cd /Users/mayank/.gemini/antigravity/scratch/placxia
php -S localhost:8080 router.php
```

Then open → **[http://localhost:8080](http://localhost:8080)**

---

### 3. Application URLs

| Page | URL |
|------|-----|
| Landing | http://localhost:8080 |
| Login | http://localhost:8080/auth/login.html |
| Register | http://localhost:8080/auth/register.html |
| Student Dashboard | http://localhost:8080/dashboard/student.html |
| Recruiter Dashboard | http://localhost:8080/dashboard/recruiter.html |
| Officer Dashboard | http://localhost:8080/dashboard/officer.html |

---

### 4. Demo Workflow

1. **Login as Officer** → approve TechCorp company (if not already approved)
2. **Login as Recruiter** → post a new job
3. **Login as Officer** → approve the job (students get notified)
4. **Login as Student** → browse eligible jobs → apply
5. **Login as Recruiter** → view applicants → shortlist / offer
6. **Login as Student** → see updated status in "My Applications"
7. **Login as Officer** → schedule an interview, view analytics

---

### File Structure

```
placxia/
├── index.html              # Landing page
├── router.php              # PHP dev server router
├── config/
│   ├── db.php              # Database connection
│   └── session.php         # Session + response helpers
├── db/
│   └── schema.sql          # MySQL schema + seed data
├── api/
│   ├── auth/               # login, register, logout, me
│   ├── student/            # profile, jobs, apply, applications
│   ├── recruiter/          # jobs (CRUD), applicants, shortlist
│   ├── officer/            # companies, jobs, interviews, analytics
│   └── notifications.php   # notifications (list + mark read)
├── auth/
│   ├── login.html
│   └── register.html
├── dashboard/
│   ├── student.html
│   ├── recruiter.html
│   └── officer.html
└── assets/
    ├── css/main.css        # Full design system
    └── js/
        ├── api.js          # Fetch wrapper, toast, tabs, modals
        └── auth.js         # Session guard + role redirect
```
