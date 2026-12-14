# CLU Admission System

A web-based student admission and registration system built as a graduation project. It lets applicants apply online, students enroll in courses and view schedules, and administrators manage admissions, academics and site settings.

- **Backend:** Laravel 13 REST API with Laravel Sanctum token authentication
- **Frontend:** Vue 3 + TypeScript single-page app (Vite)
- **Database:** MySQL (`student_permission_db.sql`)

---

## Features

**Authentication & roles**
- Register and log in with email and a hashed password; the API issues a Sanctum token
- Role-based access via `user_role`: `admin`, `instructor`, `student`, `applicant`
- Token stored in the browser as `clu_token` (user data as `clu_user`) and sent as a Bearer header
- Route guards redirect unauthenticated users to `/login`

**Admissions**
- Public online application form
- Document upload and verification
- Application status updates and full application history

**Academics & enrollment**
- Departments, programs, semesters, courses, classrooms and course schedules
- Student enrollment and drop, with configurable add/drop periods
- Instructor and student management

**Portal & notifications**
- Student portal tabs: Courses, Enrollments, Schedule, Application, Profile
- Notifications with per-user notification settings, plus admin announcements
- Editable site settings

---

## Tech stack

| Layer    | Technology                                              |
| -------- | ------------------------------------------------------- |
| Backend  | PHP 8.3+, Laravel 13, Laravel Sanctum                   |
| Frontend | Vue 3, Vue Router 4, Axios, TypeScript, Vite            |
| Database | MySQL  (e.g. via XAMPP Laragon and phpMyAdmin)         |

---

## Project structure

```
CLU_Website/
├── backend/                  # Laravel API
│   ├── app/Http/Controllers/Api/
│   ├── app/Models/
│   └── routes/api.php
├── frontend/                 # Vue 3 app
│   └── src/
│       ├── router/           # routes and guards
│       ├── services/api.ts   # Axios instance (API base URL)
│       └── views/            # admin, auth, public, student, shared
└── student_admissionmission_db.sql # database dump
```

---

## Getting started

### Prerequisites

- PHP 8.3 or newer and [Composer](https://getcomposer.org/)
- Node.js and npm
- MySQL or MariaDB (XAMPP works well on Windows)

### 1. Database

1. Start **Apache** and **MySQL** in XAMPP.
2. Open phpMyAdmin and create a database named `student_permission_db`.
3. Import `student_permission_db.sql` into it.

### 2. Backend

```bash
cd backend
composer install
cp .env.example .env        # on Windows: copy .env.example .env
php artisan key:generate
```

`.env.example` uses SQLite by default. Edit `.env` to use MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=student_permission_db
DB_USERNAME=root
DB_PASSWORD=
```

Then start the API:

```bash
php artisan serve
```

The API runs at `http://127.0.0.1:8000/api`.

> If you imported the SQL dump, the tables already exist. Only run `php artisan migrate` if you are starting from an empty database.

### 3. Frontend

```bash
cd frontend
npm install
npm run dev
```

Open the local URL that Vite prints in the terminal. The API address is set in `frontend/src/services/api.ts` (`http://127.0.0.1:8000/api`); change it there if your backend runs elsewhere.

To build for production:

```bash
npm run build
```

---

## API overview

All routes are prefixed with `/api`.

**Public**

| Method | Endpoint                          | Purpose                  |
| ------ | --------------------------------- | ------------------------ |
| POST   | `/register`                       | Create an account        |
| POST   | `/login`                          | Log in and get a token   |
| GET    | `/departments`, `/programs`       | Public catalog           |
| GET    | `/site-settings`                  | Public site settings     |
| POST   | `/applications`                   | Submit an application    |

**Protected** (`auth:sanctum`, send `Authorization: Bearer <token>`)

| Area           | Endpoints (examples)                                                  |
| -------------- | --------------------------------------------------------------------- |
| Session        | `GET /me`, `POST /logout`                                             |
| Applications   | `/applications`, `/applications/{id}/documents`, `/applications/{id}/history` |
| Enrollment     | `POST /enrollments`, `DELETE /enrollments/{id}`, `GET /students/{id}/enrollments` |
| Notifications  | `/notifications`, `/notification-settings`                            |
| Academics      | `/courses`, `/semesters`, `/course-schedules`, `/classrooms`, `/add-drop-periods` |
| Administration | `/users`, `/students`, `/instructors`, `/departments`, `/programs`, `/announcements`, `/site-settings` |

See `backend/routes/api.php` for the complete list.

---

## Database overview

| Group              | Tables                                                              |
| ------------------ | ------------------------------------------------------------------- |
| Users & profiles   | `users`, `students`, `instructors`                                  |
| Admissions         | `admissions`, `application_documents`, `application_histories`      |
| Academics          | `departments`, `programs`, `semesters`, `courses`, `schedules`, `enrollments` |
| Alerts & settings  | `notifications`, `notification_settings`, `site_settings`           |

---

## Author

Group 1 graduation project.
