# Quiz Management System (QuizFlow)

Welcome to **QuizFlow**, a comprehensive Quiz Management System built to streamline the process of creating, assigning, and evaluating quizzes. This system offers an intuitive interface for Admins, Teachers, and Students, complete with robust analytics, ERP integration, and automated grading.

---

## 📸 Screenshots

![Dashboard Placeholder](assets/dashboard_screenshot.png)
*(Note: Add a screenshot of the dashboard and name it `dashboard_screenshot.png` in the `assets/` folder)*

---

## ✨ Features

- **Role-Based Access Control:** Dedicated dashboards and permissions for Admins, Teachers, and Students.
- **Quiz Management:** Easily create, edit, and archive quizzes with time limits, passing marks, and scheduling.
- **Multiple Question Types:** Support for Multiple Choice Questions (MCQ), True/False, and Short Answer.
- **Automated Grading & Results:** Instant calculation of marks with detailed attempt history and certificates generation.
- **Analytics & Leaderboard:** Visual reports for admins/teachers and competitive leaderboards for students.
- **ERP Module Integrations:** Built-in Academic Management for Departments, Sessions, Classes, and Course Allocation.
- **Bulk Operations:** Bulk add or import questions for quicker quiz setup.
- **Audit Logs:** System activity tracking for admins to monitor usage.
- **Responsive Design:** Mobile-friendly interface powered by AdminLTE 3.

---

## 💻 Tech Stack

- **Backend:** PHP (Vanilla)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, JavaScript
- **Framework/UI:** Bootstrap 4, AdminLTE 3
- **Libraries:** jQuery, Chart.js, FontAwesome

---

## 🚀 How to Use (Installation)

1. **Clone the Repository**
   Place the project folder (`quiz_management`) into your local server's web root (e.g., `htdocs` for XAMPP or `www` for WAMP).

2. **Database Setup**
   - Open your MySQL management tool (e.g., phpMyAdmin).
   - Create a new database named `quiz_management`.
   - Import the `db/database.sql` file into this new database. This single file contains all the necessary schema and initial seed data.

3. **Database Configuration**
   If you used a different database name, username, or password, update the `config/database.php` file:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'quiz_management');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Run the Application**
   Open your browser and navigate to `http://localhost/quiz_management/`.

---

## 🔑 Default User Credentials

You can log in immediately using the following seed data accounts:

| Role    | Email Address         | Password |
|---------|-----------------------|----------|
| Admin   | admin@example.com     | password |
| Teacher | teacher@example.com   | password |
| Student | student@example.com   | password |

---

## 📂 File / Folder Structure

```
quiz_management/
├── assets/                 # Frontend assets (CSS, JS, images, fonts)
├── config/                 # Core configuration (database connection)
├── db/                     # Single database SQL file (database.sql)
├── views/                  # Shared UI layout templates (header, sidebar, footer)
├── index.php               # Main dashboard for all roles
├── login.php               # Authentication entry point
├── take_quiz.php           # Interface for students to attempt quizzes
├── academic_management.php # ERP module for managing departments and classes
├── admin_attempts.php      # Audit view for quiz attempts
├── ...                     # Other core PHP modules
└── README.md               # Project Documentation
```

---

## 🔮 Future Integrations

- **Email Notifications:** Automated email dispatch for quiz assignments and results.
- **Advanced Export/Import:** Support for Excel/CSV formats for results and bulk question uploads.
- **Payment Gateway Integration:** Monetize quizzes or courses for external students.
- **Proctoring System:** Web-cam and screen-lock integration to prevent cheating during attempts.
- **AI Question Generation:** Integration with LLMs (like OpenAI) to automatically generate quiz questions based on topics.
