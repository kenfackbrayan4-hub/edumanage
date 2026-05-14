-- ============================================================
--  EduManage v3.0 — Complete Database Schema
--  MySQL 8+ / MariaDB 10.4+
--  Run this ONCE in phpMyAdmin after creating the database
-- ============================================================

CREATE DATABASE IF NOT EXISTS edumanage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edumanage;

-- ── 1. USERS ─────────────────────────────────────────────────
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(150)  UNIQUE NOT NULL,
  password_hash VARCHAR(255)  NOT NULL,
  role          ENUM('admin','director','teacher','delegate') NOT NULL,
  faculty       VARCHAR(100)  DEFAULT NULL,
  phone         VARCHAR(20)   DEFAULT NULL,
  photo         VARCHAR(255)  DEFAULT NULL,
  is_active     TINYINT(1)    DEFAULT 1,
  created_at    DATETIME      DEFAULT CURRENT_TIMESTAMP
);

-- ── 2. CLASSROOMS ─────────────────────────────────────────────
CREATE TABLE classrooms (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100)  NOT NULL,
  faculty       VARCHAR(100)  NOT NULL DEFAULT 'General',
  specialty     VARCHAR(100)  NOT NULL,
  level         INT           NOT NULL,
  delegate_id   INT           DEFAULT NULL,
  academic_year VARCHAR(10)   DEFAULT '2024-2025',
  FOREIGN KEY (delegate_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ── 3. STUDENTS ───────────────────────────────────────────────
CREATE TABLE students (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  student_number VARCHAR(30)  UNIQUE NOT NULL,
  classroom_id   INT          NOT NULL,
  email          VARCHAR(150) DEFAULT NULL,
  phone          VARCHAR(20)  DEFAULT NULL,
  password_hash  VARCHAR(255) DEFAULT NULL,
  last_login     DATETIME     DEFAULT NULL,
  is_active      TINYINT(1)   DEFAULT 1,
  created_at     DATETIME     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE
);

-- ── 4. TIMETABLE ──────────────────────────────────────────────
CREATE TABLE timetable (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  classroom_id          INT            NOT NULL,
  teacher_id            INT            NOT NULL,
  subject               VARCHAR(150)   NOT NULL,
  day_of_week           ENUM('monday','tuesday','wednesday','thursday','friday','saturday') NOT NULL,
  start_time            TIME           NOT NULL,
  end_time              TIME           NOT NULL,
  hours_per_week        DECIMAL(4,1)   DEFAULT 1.5,
  total_hours_semester  DECIMAL(6,1)   DEFAULT 30.0,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id)   REFERENCES users(id)      ON DELETE CASCADE
);

-- ── 5. TEACHER ATTENDANCE ─────────────────────────────────────
CREATE TABLE teacher_attendance (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id    INT          NOT NULL,
  date          DATE         NOT NULL,
  expected_time TIME         DEFAULT NULL,
  check_in      TIME         DEFAULT NULL,
  check_out     TIME         DEFAULT NULL,
  hours_done    DECIMAL(4,2) DEFAULT 0.00,
  minutes_late  INT          DEFAULT 0,
  status        ENUM('on_time','late','absent') DEFAULT 'absent',
  validated     TINYINT(1)   DEFAULT 0,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_teacher_date (teacher_id, date)
);

-- ── 6. STUDENT SESSIONS ───────────────────────────────────────
CREATE TABLE student_sessions (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  classroom_id INT          NOT NULL,
  timetable_id INT          DEFAULT NULL,
  delegate_id  INT          NOT NULL,
  subject      VARCHAR(150) DEFAULT NULL,
  semester     ENUM('1','2') DEFAULT '1',
  date         DATE         NOT NULL,
  submitted_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE,
  FOREIGN KEY (timetable_id) REFERENCES timetable(id)  ON DELETE SET NULL,
  FOREIGN KEY (delegate_id)  REFERENCES users(id)       ON DELETE CASCADE
);

-- ── 7. STUDENT ATTENDANCE ENTRIES ────────────────────────────
CREATE TABLE student_attendance_entries (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT  NOT NULL,
  student_id INT  NOT NULL,
  status     ENUM('present','absent','late','justified') NOT NULL DEFAULT 'present',
  FOREIGN KEY (session_id) REFERENCES student_sessions(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id)         ON DELETE CASCADE
);

-- ── 8. LOGBOOK ENTRIES ────────────────────────────────────────
CREATE TABLE logbook_entries (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  session_id    INT          NOT NULL,
  delegate_id   INT          NOT NULL,
  topic_covered VARCHAR(255) NOT NULL,
  chapter       VARCHAR(150) DEFAULT NULL,
  notes         TEXT         DEFAULT NULL,
  date          DATE         NOT NULL,
  submitted_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (session_id)  REFERENCES student_sessions(id) ON DELETE CASCADE,
  FOREIGN KEY (delegate_id) REFERENCES users(id)            ON DELETE CASCADE
);

-- ── 9. MARKS ──────────────────────────────────────────────────
CREATE TABLE marks (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  student_id   INT            NOT NULL,
  teacher_id   INT            NOT NULL,
  classroom_id INT            NOT NULL,
  subject      VARCHAR(150)   NOT NULL,
  mark_type    VARCHAR(50)    DEFAULT 'exam',
  score        DECIMAL(5,2)   NOT NULL,
  max_score    DECIMAL(5,2)   DEFAULT 20.00,
  comment      TEXT           DEFAULT NULL,
  date         DATE           NOT NULL,
  created_at   DATETIME       DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id)   REFERENCES students(id)   ON DELETE CASCADE,
  FOREIGN KEY (teacher_id)   REFERENCES users(id)       ON DELETE CASCADE,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id)  ON DELETE CASCADE
);

-- ── 10. REQUESTS ──────────────────────────────────────────────
CREATE TABLE requests (
  id             INT  AUTO_INCREMENT PRIMARY KEY,
  sender_id      INT  NOT NULL,
  recipient_id   INT  DEFAULT NULL,
  type           ENUM('no_show_teacher','complaint','event_permission','marks_issue','other') NOT NULL,
  description    TEXT NOT NULL,
  session_id     INT  DEFAULT NULL,
  status         ENUM('pending','resolved','rejected') DEFAULT 'pending',
  admin_response TEXT DEFAULT NULL,
  submitted_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  handled_by     INT  DEFAULT NULL,
  FOREIGN KEY (sender_id)  REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ── 11. NOTIFICATIONS ─────────────────────────────────────────
CREATE TABLE notifications (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  recipient_id INT          NOT NULL,
  sender_id    INT          DEFAULT NULL,
  message      TEXT         NOT NULL,
  type         VARCHAR(50)  DEFAULT 'info',
  link         VARCHAR(255) DEFAULT NULL,
  is_read      TINYINT(1)   DEFAULT 0,
  sent_at      DATETIME     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 12. STUDENT FEES ──────────────────────────────────────────
CREATE TABLE student_fees (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  student_id    INT           NOT NULL,
  academic_year VARCHAR(10)   NOT NULL DEFAULT '2024-2025',
  amount_due    DECIMAL(10,2) DEFAULT 0.00,
  amount_paid   DECIMAL(10,2) DEFAULT 0.00,
  status        ENUM('paid','partial','unpaid') DEFAULT 'unpaid',
  last_payment  DATE          DEFAULT NULL,
  notes         TEXT          DEFAULT NULL,
  updated_at    DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  UNIQUE KEY unique_student_year (student_id, academic_year)
);

-- ── 13. ACADEMIC CALENDAR ─────────────────────────────────────
CREATE TABLE academic_calendar (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  event_type  ENUM('holiday','exam_period','break','special') NOT NULL DEFAULT 'holiday',
  start_date  DATE         NOT NULL,
  end_date    DATE         NOT NULL,
  all_day     TINYINT(1)   DEFAULT 1,
  description TEXT         DEFAULT NULL,
  created_by  INT          DEFAULT NULL,
  created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- 14. CHAT CONVERSATIONS
CREATE TABLE chat_conversations (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) DEFAULT NULL,
  type        ENUM('direct','group','announcement') NOT NULL DEFAULT 'direct',
  faculty     VARCHAR(100) DEFAULT NULL,
  classroom_id INT DEFAULT NULL,
  created_by_type ENUM('user','student') NOT NULL,
  created_by_id INT NOT NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE SET NULL
);

-- 15. CHAT PARTICIPANTS
CREATE TABLE chat_participants (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  participant_type ENUM('user','student') NOT NULL,
  participant_id   INT NOT NULL,
  last_read_at     DATETIME DEFAULT NULL,
  joined_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_chat_member (conversation_id, participant_type, participant_id),
  FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE
);

-- 16. CHAT MESSAGES
CREATE TABLE chat_messages (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  sender_type     ENUM('user','student') NOT NULL,
  sender_id       INT NOT NULL,
  body            TEXT NOT NULL,
  sent_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE
);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Staff accounts  (password: "password")
INSERT INTO users (name, email, password_hash, role) VALUES
('Administrateur',   'admin@edumanage.cm',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Directeur Général','director@edumanage.cm', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'director');

-- Cameroon academic calendar 2024-2025
INSERT INTO academic_calendar (title, event_type, start_date, end_date, description) VALUES
('Youth Day',           'holiday',     '2025-02-11', '2025-02-11', 'Fête de la Jeunesse'),
('Christmas Break',     'break',       '2024-12-23', '2025-01-05', 'School closed for Christmas holiday'),
('Semester 1 Exams',    'exam_period', '2025-01-13', '2025-01-31', 'End of semester 1 examinations'),
('Easter Break',        'break',       '2025-04-18', '2025-04-21', 'Easter holiday'),
('National Day',        'holiday',     '2025-05-20', '2025-05-20', 'Fête Nationale du Cameroun'),
('Semester 2 Exams',    'exam_period', '2025-06-09', '2025-06-30', 'End of semester 2 examinations'),
('End of Year Break',   'break',       '2025-07-01', '2025-08-31', 'Summer break');

-- NOTE: Default password hash above is for "password"
-- After first login go to Profile and change your password!
