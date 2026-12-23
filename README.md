![ROJA Clinic Banner](assets/roja-clinic-banner.png)

<div align="center">

# 🏥 ROJA Clinic Appointment System

### Smart • Simple • Efficient Clinic Management

A PHP-powered web application for managing clinic appointments, doctors, patients, and administrative activities through a clean and user-friendly interface.

[![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php)](https://www.php.net/)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3)](https://developer.mozilla.org/en-US/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

[View Repository](https://github.com/rojasri02/Clinic-Appointment-System)

</div>

---

## 📌 About The Project

ROJA Clinic Appointment System is a web-based clinic management application developed using PHP, HTML, CSS, and JavaScript.

It provides a centralized platform for clinic administrators to manage appointments, patient information, doctor details, and clinic activities.

The project demonstrates PHP session handling, server-side validation, reusable components, and basic web application security.

## ✨ Key Features

| Feature | Description |
|---|---|
| Admin Authentication | Session-based administrator access |
| Dashboard | Centralized clinic activity overview |
| Appointment Booking | Book appointments with doctor selection |
| Appointment Management | View and manage appointment records |
| Patient Management | Display patient information |
| Doctor Management | View doctors and specializations |
| Profile Management | Administrator profile details |
| Form Validation | Server-side input validation |
| Duplicate Prevention | Prevent duplicate appointment emails |
| CSRF Protection | Token-based form verification |
| XSS Prevention | Safe output using `htmlspecialchars()` |
| Responsive UI | User-friendly interface |

## 🛠️ Technology Stack

**Frontend**
- HTML5
- CSS3
- JavaScript
- Bootstrap Icons

**Backend**
- PHP
- PHP Sessions

**Development Tools**
- XAMPP
- Apache Server
- Visual Studio Code
- Git and GitHub

## 🏗️ Application Architecture

- **Presentation Layer:** HTML, CSS, and JavaScript.
- **Application Layer:** PHP handles form submissions, validation, and application logic.
- **Session Layer:** PHP sessions manage authentication and temporary records.
- **Shared Components:** Reusable header, navbar, footer, and configuration helpers.

## 📂 Project Structure

```text
roja-clinic/
│
├── index.php
├── dashboard.php
├── booking.php
├── appointments.php
├── patients.php
├── doctors.php
├── profile.php
├── logout.php
│
├── config.php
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
├── images/
│   ├── admin-avatar.jpg
│   ├── clinic-login.jpg
│   ├── doctor-cardiology.jpg
│   ├── doctor-dermatology.jpg
│   └── doctor-pediatrics.jpg
│
├── assets/
│   └── roja-clinic-banner.png
│
└── screenshots/
    ├── login.png
    ├── dashboard.png
    ├── booking.png
    ├── appointments.png
    ├── patients.png
    ├── doctors.png
    └── profile.png
```

## 🚀 Installation & Setup

### Prerequisites

- XAMPP with Apache and PHP
- Visual Studio Code (recommended)
- Modern web browser

### 1. Clone the Repository

```bash
git clone https://github.com/rojasri02/Clinic-Appointment-System.git
```

### 2. Move the Project

Place the project inside:

```text
C:\xampp\htdocs\
```

Rename the folder to `roja-clinic` if necessary.

### 3. Start Apache

1. Open XAMPP Control Panel.
2. Start Apache.
3. Confirm Apache is running.

### 4. Launch the Application

Open your browser:

```text
http://localhost/roja-clinic/index.php
```

### 5. Login

Use the administrator credentials configured for your local application.

## 🔒 Security & Validation

- Server-side input validation.
- Email format validation.
- Indian mobile number validation.
- Duplicate appointment email checking.
- CSRF token generation and verification.
- XSS prevention using `htmlspecialchars()`.
- Session-based administrator authentication.

## 💾 Data Management

This version uses PHP sessions instead of a database.

- Sample clinic records are initialized through `config.php`.
- Appointment and other records are stored temporarily in sessions.
- Records are not permanently stored.
- Data may disappear when the session expires or is cleared.

**Note:** MySQL or other database integration is not included in the current version.

## 📸 Application Screenshots

### 01. Login Page

![ROJA Clinic Login Page](screenshots/login.png)

### 02. Admin Dashboard

![ROJA Clinic Dashboard](screenshots/dashboard.png)

### 03. Appointment Booking

![ROJA Clinic Appointment Booking](screenshots/booking.png)

### 04. Appointment Management

![ROJA Clinic Appointments](screenshots/appointments.png)

### 05. Patient Management

![ROJA Clinic Patients](screenshots/patients.png)

### 06. Doctor Management

![ROJA Clinic Doctors](screenshots/doctors.png)

### 07. Admin Profile

![ROJA Clinic Admin Profile](screenshots/profile.png)

## 🎯 Project Objectives

- Develop a practical PHP-based web application.
- Understand server-side form processing.
- Implement session-based authentication.
- Apply validation and security practices.
- Build reusable components.
- Gain hands-on experience with local web server deployment.

## 🔮 Future Enhancements

- MySQL database integration.
- Permanent patient and appointment storage.
- Appointment search and filtering.
- Email appointment notifications.
- Doctor availability management.
- Role-based access control.

## 👩‍💻 Developer

**Rojasri K.**

B.Tech – Information Technology

GitHub: [@rojasri02](https://github.com/rojasri02)

## 📄 License

This project is developed for educational and portfolio purposes.

---

<div align="center">

**ROJA Clinic Appointment System**

*Making Clinic Management Simpler.*

</div>
