# 🏥 ROJA Clinic Appointment System

### Smart • Simple • Efficient Clinic Management

A PHP and MySQL-powered web application designed to simplify clinic operations through appointment booking, patient management, doctor management, and administrative tools.

[![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql)](https://www.mysql.com/)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3)](https://developer.mozilla.org/en-US/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

[View Repository](https://github.com/rojasri02/Clinic-Appointment-System)

---

## 📌 About The Project

ROJA Clinic Appointment System is a web-based clinic management application developed using PHP, MySQL, HTML, CSS, JavaScript, and Bootstrap.

It provides a centralized platform for clinic administrators to manage appointments, patient records, doctor information, and administrative activities.

The application uses MySQL for persistent data storage and includes server-side validation, secure database queries, session-based authentication, and interactive appointment management.

## ✨ Key Features

### 🔐 Authentication & Security
- Admin authentication using PHP sessions.
- Session-based access control.
- CSRF token generation and verification.
- Prepared statements for database queries.
- Server-side form validation.
- XSS prevention using safe HTML output encoding.

### 📊 Dashboard
- Centralized clinic administration dashboard.
- Overview of clinic activities.
- Database connection status indicator.

### 📅 Appointment Management
- Book new appointments.
- View appointment records.
- Edit appointment details.
- Confirm appointments.
- Mark appointments as completed.
- Cancel appointments.
- Delete appointment records.
- Manage appointment statuses.
- Duplicate active appointment slot checking.
- Cancelled appointments do not block the same slot.
- Search and filter appointment records.
- Sort appointment records.
- Pagination with configurable page sizes.
- Previous and Next page navigation.
- Empty-state handling.

### 👥 Patient Management
- Store patient information in MySQL.
- Retrieve patient records from the database.
- View and manage patient information.
- Search and access patient details.

### 👨‍⚕️ Doctor Management
- Display doctor information.
- View doctor specializations.
- Manage doctor records.
- Display doctor images.

### 👤 Profile Management
- Administrator profile information.
- Dedicated profile page.

### 🎨 User Interface
- Lavender, Soft Pink, and Ivory visual theme.
- Interactive navigation.
- Form validation and user feedback.

## 🛠️ Technology Stack

| Category | Technologies |
|---|---|
| Frontend | HTML5, CSS3, JavaScript |
| UI Framework | Bootstrap |
| Backend | PHP |
| Database | MySQL |
| Database Access | MySQLi |
| Server | Apache |
| Development Environment | XAMPP |
| Code Editor | Visual Studio Code |
| Version Control | Git & GitHub |

## 🏗️ Application Architecture

- **Presentation Layer:** HTML, CSS, JavaScript, and Bootstrap.
- **Application Layer:** PHP handles business logic, form submissions, and validation.
- **Database Layer:** MySQL stores appointment and patient information.
- **Authentication Layer:** PHP sessions manage administrator access.
- **Security Layer:** CSRF protection, prepared statements, and output escaping.
- **Shared Components:** Reusable header, navigation, footer, and configuration files.

## 📂 Project Structure

```text
roja-clinic/
│
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── booking.php
├── appointments.php
├── search_appointments.php
├── edit_appointment.php
├── patients.php
├── doctors.php
├── profile.php
│
├── auth.php
├── config.php
├── db.php
├── header.php
├── navbar.php
├── footer.php
│
├── css/
│   └── style.css
│
├── js/
│   └── script.js
│
├── database/
│   └── roja_clinic.sql
│
├── images/
│   ├── admin-avatar.jpg
│   ├── clinic-login.jpg
│   ├── doctor-cardiology.jpg
│   ├── doctor-dermatology.jpg
│   └── doctor-pediatrics.jpg
│
├── uploads/
│   └── doctors/
│
├── screenshots/
│   ├── login.png
│   ├── dashboard.png
│   ├── booking.png
│   ├── appointments.png
│   ├── patients.png
│   ├── doctors.png
│   └── admin.png
│
├── Appointment.jpeg
├── Database.jpeg
├── book appointment.jpeg
├── README.md
└── .gitignore
```

## 🚀 Installation & Setup

### Prerequisites

- XAMPP with Apache, PHP, and MySQL.
- Visual Studio Code (recommended).
- Git.
- A modern web browser.

### 1. Clone the Repository

```bash
git clone https://github.com/rojasri02/Clinic-Appointment-System.git roja-clinic
```

### 2. Project Location

Place the project inside:

```text
C:\xampp\htdocs\roja-clinic
```

### 3. Start XAMPP

1. Open XAMPP Control Panel.
2. Start Apache.
3. Start MySQL.
4. Confirm both services are running.

### 4. Create the MySQL Database

1. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

2. Create a database named:

   `roja_clinic`

3. Select the newly created database.
4. Open the Import tab.
5. Choose `database/roja_clinic.sql`.
6. Click Import.

### 5. Configure Project Files

First, create the required configuration files.

Open PowerShell in the project folder and run:

```powershell
Copy-Item config.example.php config.php
Copy-Item db.example.php db.php
```

Open `db.php` and check your MySQL database settings.

Do not upload `config.php` or `db.php` to GitHub.

### 6. Launch the Application

Open your browser:

```text
http://localhost/roja-clinic/index.php
```

### 7. Login

Use the administrator credentials configured for your application..

## 🔒 Security & Validation

- Session-based administrator authentication.
- CSRF token generation and verification.
- MySQL prepared statements.
- Server-side input validation.
- Email format validation.
- Indian mobile number validation.
- XSS prevention through output escaping.
- Duplicate appointment slot checking.
- Database transaction handling during appointment booking.

## 💾 Database Management

The application uses MySQL for persistent data storage.

**Database Name:** `roja_clinic`

**SQL File:** `database/roja_clinic.sql`

Database integration supports:

- Appointment records.
- Patient information.
- Doctor-related information.
- Appointment status updates.
- Database-backed appointment management.
- Database-backed patient management.

The reusable database connection is handled through `db.php`.

## 🧪 Testing & Validation

The application includes testing of the following functionalities:

- Admin login and session handling.
- Appointment booking and management.
- Appointment editing and status updates.
- Appointment search and status filtering.
- Sorting by appointment details.
- Pagination and page navigation.
- Patient record management.
- Database connectivity.
- Form validation and CSRF protection.

## 📸 Project Screenshots

### Login Page

![Login Page](screenshots/login.png)

### Admin Dashboard

![Admin Dashboard](screenshots/dashboard.png)

### Appointment Booking

![Appointment Booking](screenshots/booking.png)

### Appointment Management

![Appointment Management](screenshots/appointments.png)

### Patient Management

![Patient Management](screenshots/patients.png)

### Doctor Management

![Doctor Management](screenshots/doctors.png)

### Admin Profile

![Admin Profile](screenshots/admin.png)

## 🎯 Project Objectives

- Develop a practical PHP and MySQL web application.
- Implement database-driven clinic management.
- Understand server-side programming.
- Apply authentication and security practices.
- Implement CRUD operations.
- Build interactive appointment management features.
- Gain hands-on experience with database integration and web development.

## 🔮 Future Enhancements

- Doctor availability and working-hour management.
- Doctor leave and holiday management.
- Advanced appointment rescheduling.
- Patient medical history.
- Dashboard analytics and charts.
- PDF and Excel report generation.
- Role-based access for administrators, receptionists, and doctors.
- Email appointment notifications.
- QR code appointment check-in.

## 👩‍💻 Developer

**Rojasri K.**

B.Tech – Information Technology

GitHub: [@rojasri02](https://github.com/rojasri02)

Project Repository: [Clinic Appointment System](https://github.com/rojasri02/Clinic-Appointment-System)

## 📄 License

This project is developed for educational and portfolio purposes.

---

**ROJA Clinic Appointment System**

*Making Clinic Management Simpler.*
