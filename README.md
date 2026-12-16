# WebContractorDemo

## About

WebContractorDemo is a PHP and MySQL prototype that demonstrates a possible design and user experience for the company's website. It is a demo project, not the deployed production website.

The production website is available separately at [akekasit.com](https://akekasit.com/).

## Features

- Public pages for About, Projects, Life, News, Events, Careers, and Contact.
- Admin-panel content management, including create, read, update, and delete operations for the Life page.
- Demo database schema and sample content for local development.

## My Contributions

- Developed the website header and the Life page, originally named **Life at ADNC** and later rebranded as **Life at WebContractor**.
- Implemented admin-panel CRUD features for managing Life page content.
- Updated the interface to align with the company's branding.

This was a team project. The remaining website sections and features were developed by two other teammates.

## Technology

- PHP
- MySQL or MariaDB
- HTML, CSS, and JavaScript

## Run Locally

1. Install XAMPP with Apache, PHP, and MySQL/MariaDB.
2. Place or clone this project under XAMPP's `htdocs` directory.
3. Copy `.env.example` to `.env`.
4. Import `database/schema.sql` using phpMyAdmin or the MySQL command line. The script creates the `webcontractor_demo` database and inserts demo content.
5. Edit `.env` with your local database username and password. Set `DB_PORT` if your MySQL server uses a port other than the default `3306`.
6. Start Apache and MySQL in XAMPP, then open `http://localhost/WebContractor/`.

To create the first local admin account, open `http://localhost/WebContractor/admin/register.php`, then sign in at `http://localhost/WebContractor/admin/login.php`. The registration page is restricted to local access.

## Notes

- Keep `.env` local; it contains database connection settings. Use `.env.example` as the template.
- The contact form currently uses `contact@example.com` as a demo placeholder. Replace it with the intended address before using the form for real submissions.
- Review uploaded images before publishing them, and include only assets you have permission to share.
