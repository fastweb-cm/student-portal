# Student Portal

A PHP/MySQL web application for students and administrators to manage academic records, request transcripts, download PDF semester results, and apply and pay for resit examinations.

## Core Features

- **Results Checking:** Students can view continuous assessment, exam scores, grades, and GPA/standing per semester.
- **Semester Result PDF Downloads:** Generate and download formatted PDF copies of semester results and grade reports.
- **Transcript Applications:** Submit transcript requests, track processing status, and manage fulfillment records.
- **Resit Exam Applications & Payments:** Select eligible failed/resit courses, submit resit applications, and process/verify exam fee payments.
- **Admin & Staff Workflows:** Manage student records, publish results, review transcript/resit requests, and export spreadsheets (`PhpSpreadsheet`) or send notifications (`PHPMailer`).

## Tech Stack

- **Backend:** PHP 8.1 (Apache with `mod_rewrite`, `mysqli`, `gd`, `zip`, `mbstring`)
- **Database:** MySQL (`initdb.sql`)
- **Dependencies (`Composer`):**
  - `dompdf/dompdf` — PDF generation for semester results and documents
  - `phpoffice/phpspreadsheet` — Spreadsheet import/export
  - `phpmailer/phpmailer` — Email notifications
  - `vlucas/phpdotenv` — Environment variable loading
- **Frontend & Tooling:** HTML/CSS/JS, Gulp (`gulpfile.js`, `gulp-tasks/`), VS Code + `php-cs-fixer`
- **Containerization:** Docker & Docker Compose (`Dockerfile`, `docker-compose.yml`)

## Project Structure

```text
├── app-assets/       # Application-specific assets
├── assets/           # Static frontend assets
├── captcha/          # Captcha verification files
├── config/           # App and database configuration
├── controller/       # Request handlers and business logic
├── gulp-tasks/       # Gulp build/task definitions
├── model/            # Database models and queries
├── src/              # Additional source modules
├── tools/            # Utility scripts and helpers
├── view/             # PHP templates and UI views
├── composer.json     # PHP dependencies and scripts
├── docker-compose.yml# Local multi-container setup
├── Dockerfile        # PHP 8.1 Apache image definition
├── gulpfile.js       # Gulp entry point
├── index.php         # Application entry point
└── initdb.sql        # Initial database schema and seed data
```
