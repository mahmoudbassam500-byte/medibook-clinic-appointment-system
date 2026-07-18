# MediBook - Clinic Appointment System

MediBook is a web-based clinic appointment system that allows patients to book medical appointments online and helps administrators and doctors manage clinic operations.

## Project Information

- Project: MediBook - Clinic Appointment System
- Course: Software Engineering Project
- Student: Mahmoud Bassam Al-Qadi
- Student ID: 1320225182
- Supervisor: Eng. Firas Fouad Al-ijla
- University: Al-Aqsa University

## Main Users

The system supports three user roles:

### Administrator

- Manage doctors.
- View registered patients.
- Manage medical departments.
- Manage doctor schedules.
- Approve or reject appointment requests.
- Add administrative notes.
- View system statistics and notifications.

### Doctor

- View assigned schedules.
- View patient appointments.
- View patient information and appointment notes.
- Mark approved appointments as completed.
- View notifications.

### Patient

- Create a patient account.
- Browse doctors and departments.
- View available appointment times.
- Submit and cancel appointment requests.
- View appointment status and notifications.

## Main Features

- Patient registration and login.
- Secure password hashing.
- Role-based access control.
- Separate dashboards for administrators, doctors, and patients.
- Doctor and patient management.
- Medical department management.
- Doctor schedule management.
- Online appointment booking.
- Appointment approval, rejection, cancellation, and completion.
- Notification system.
- Search and filtering.
- Responsive web interface.
- Input validation.
- Prepared SQL statements using PDO.

## Technologies Used

- HTML5
- CSS3
- PHP
- MySQL
- PDO
- XAMPP
- Apache
- phpMyAdmin
- Visual Studio Code

## Project Structure

```text
medibook/
├── admin/
├── assets/
│   └── css/
├── config/
├── database/
│   └── medibook_db.sql
├── doctor/
├── includes/
├── patient/
├── index.php
├── login.php
├── logout.php
├── notifications.php
├── register.php
├── setup_admin.php
└── README.md
```

## Database Tables

The database contains the following tables:

- users
- admins
- patients
- doctors
- departments
- schedules
- appointments
- notifications

## Installation Instructions

1. Install and open XAMPP.
2. Start Apache and MySQL.
3. Copy the `medibook` folder to:

```text
C:\xampp\htdocs\
```

4. Open phpMyAdmin:

```text
http://localhost:8080/phpmyadmin
```

5. Create a database named:

```text
medibook_db
```

6. Import the following SQL file:

```text
database/medibook_db.sql
```

7. Open the project:

```text
http://localhost:8080/medibook/
```

## Database Configuration

The database connection file is:

```text
config/db.php
```

Default local settings:

```text
Host: localhost
Database: medibook_db
Username: root
Password: empty
```

## Demonstration Accounts

### Administrator

```text
Email: admin@medibook.com
Password: Admin@123
```

### Doctor

```text
Email: doctor@medibook.com
Password: Doctor@123
```

### Patient

```text
Email: mahmoud@test.com
Password: 123456
```

These accounts are provided for local demonstration and testing only.

## Appointment Workflow

1. The administrator adds a doctor.
2. The administrator creates an available schedule.
3. The patient selects a doctor and available time.
4. The patient submits an appointment request.
5. The administrator approves or rejects the request.
6. The doctor views approved appointments.
7. The doctor marks the appointment as completed.
8. The final appointment status appears for all authorized users.

## Security

- Passwords are stored using password hashing.
- PDO prepared statements are used for database operations.
- User input is validated.
- Displayed data is escaped.
- Sessions are used for authentication.
- Protected pages verify the user role.
- Unauthorized users are prevented from accessing restricted pages.

## Testing

The following functions were tested successfully:

- Patient registration.
- Login for all user roles.
- Role-based authorization.
- Doctor creation and management.
- Patient account management.
- Department management.
- Doctor schedule creation.
- Appointment booking.
- Appointment approval and rejection.
- Appointment completion.
- Notification display.
- Search and filtering.

## Project Status

The main MediBook features have been implemented and tested successfully.

## Developer

Developed by **Mahmoud Bassam Al-Qadi** for the Software Engineering Project course at Al-Aqsa University.