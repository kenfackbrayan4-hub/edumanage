# EduManage v2.0 — Setup Guide
## IME University, Douala

---

## STEP 1 — Copy the folder to XAMPP

1. Extract the **edumanage.zip** file you downloaded
2. Copy the **edumanage** folder into:
   ```
   C:\xampp\htdocs\edumanage
   ```
   So the path looks like: `C:\xampp\htdocs\edumanage\index.php`

---

## STEP 2 — Start XAMPP Services

1. Open **XAMPP Control Panel**
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**
4. Both should show green status

---

## STEP 3 — Create the Database

1. Open your browser and go to:
   ```
   http://localhost/phpmyadmin
   ```
2. Click **"New"** in the left sidebar
3. Name the database: `edumanage`
4. Click **"Create"**
5. Click on the **edumanage** database in the left sidebar
6. Click the **"Import"** tab at the top
7. Click **"Choose File"** and select:
   ```
   C:\xampp\htdocs\edumanage\database\schema.sql
   ```
8. Click **"Go"** at the bottom

✅ You should see "Import has been successfully finished"

---

## STEP 4 — Open the Application

Go to:
```
http://localhost/edumanage
```

---

## STEP 5 — Login

### Default Accounts:

| Role | Email | Password |
|------|-------|----------|
| **Admin** | admin@edumanage.cm | password |
| **Director** | director@edumanage.cm | password |

> ⚠️ **Important:** These passwords use the hash for "password". After logging in, go to **Profile** and change your password immediately!

---

## STEP 6 — First-Time Setup (as Admin)

Follow this order to set up the system:

### 1. Add Classrooms
- Go to **Admin → Classrooms**
- Click **"Add Classroom"**
- Enter: Name (e.g. L1-INFO-A), Specialty (Software Engineering), Level (1)

### 2. Add Students
- Go to **Admin → Students**
- Click **"Add Student"** or use **"Bulk Import"**
- Use the format: `Jean Fotso, IME2024001` (one per line for bulk)

### 3. Create Teacher Accounts
- Go to **Admin → Users & Accounts**
- Click **"Create Account"**
- Select Role: **Teacher**
- Fill in name, email, password, faculty

### 4. Create Delegate Accounts
- Go to **Admin → Users & Accounts**
- Click **"Create Account"**
- Select Role: **Delegate**
- Assign their classroom from the dropdown

### 5. Set Up Timetables
- Go to **Admin → Timetables**
- Click **"Add Timetable Slot"**
- Select teacher, classroom, subject, day, and time

---

## HOW EACH ROLE WORKS

### 🔴 Admin
- Creates all accounts (teachers, delegates, directors)
- Manages classrooms and student lists
- Sets up personalized timetables per teacher
- Validates teacher check-in: teachers come to the admin PC and enter their **email + password** to check in
- Handles requests from teachers and delegates
- Views all reports and statistics

### 🟣 Director
- Views school-wide dashboard with live statistics
- Sees which teachers are absent/present
- Views student absences by class
- Sends requests to admin
- Receives notifications

### 🔵 Teacher
- Views their personalized timetable
- Views their student lists per class
- Adds marks/grades per student per subject
- Checks in at admin PC (enters email + password)
- Views their own attendance hours

### 🟢 Delegate
- Marks student attendance per session
- Fills the class logbook after each session
- Views class timetable
- Submits requests to admin (e.g., teacher no-show)
- Receives notifications

---

## TEACHER CHECK-IN SYSTEM

This is done at the **Admin's computer**:

1. Go to **Admin → Teacher Check-In**
2. The teacher walks to the admin PC
3. Types their **email** and **password**
4. Clicks **"Validate Check-In"**
5. The system records their arrival time
6. At end of day, same process for **Check-Out**
7. Hours are automatically calculated

---

## TROUBLESHOOTING

**"Access denied" error:**
- Make sure Apache and MySQL are both running in XAMPP
- Check that the database was imported correctly

**"Database connection failed":**
- Open `edumanage/includes/db.php`
- Verify `DB_USER = 'root'` and `DB_PASS = ''` (XAMPP defaults)

**Page not found:**
- Make sure the folder is named exactly `edumanage` (lowercase)
- Check it's directly in `htdocs`, not inside another folder

**Login not working:**
- The default password hash is for "password" (lowercase)
- If it still fails, go to phpMyAdmin → edumanage → users table
- Update password_hash with: `$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi`

---

## WHAT WAS CHANGED FROM THE ORIGINAL

| Feature | Original | New v2.0 |
|---------|----------|-----------|
| Design | Unstyled / broken | Professional dark sidebar, responsive |
| Login page | Missing | Beautiful animated login page |
| Admin dashboard | Incomplete | Live stats, charts, quick actions |
| Teacher accounts | Not working | Full personalized dashboard + timetable |
| Delegate accounts | Partial | Full attendance + logbook + requests |
| Director dashboard | Missing | Full school overview with charts |
| Teacher check-in | Missing | Password-validated terminal system |
| Timetable | Partial | Per-teacher, per-class, set by admin |
| Student management | Missing | Add, bulk import, manage per class |
| Marks system | Missing | Teachers add marks per student/subject |
| Notifications | Basic | Real-time badge, send to groups |
| Requests system | Partial | Full submit/handle/respond workflow |
| Reports | Missing | Charts for teacher hours + student absences |
| Mobile responsive | No | Full mobile responsive design |
| API structure | Incomplete | All 15+ endpoints fully functional |
---

## Upgrade note for messaging build

If you are creating a fresh XAMPP database, import `database/schema.sql`.

If you already imported an older EduManage v3 database, import
`database/upgrade_v3_messages.sql` once before testing the new messaging,
faculty, timetable, and director student-status features.
