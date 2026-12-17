# Stock Management System

An inventory management web application built with native PHP and MySQL/MariaDB. It demonstrates relational data modeling, role-based workflows and stock movement tracking without a full-stack framework.

## Features

- Product, category and supplier management.
- Stock entries, exits and adjustments with movement history.
- Dashboard, low-stock alerts, search and filtering.
- User administration and role-based access.
- Inventory reports and CSV exports.

## Technology stack

PHP 8+ · PDO · MySQL / MariaDB · HTML · CSS · JavaScript

## Local development

Prerequisites: PHP 8+, PDO MySQL, Apache (for example XAMPP), MySQL/MariaDB.

1. Clone this repository into your local web server document root (for XAMPP, `htdocs/gestion_stock`).
2. Copy `.env.example` to `.env` and set your own local database configuration.
3. Import [database/schema.sql](database/schema.sql) into a disposable development database.
4. Optionally import [database/seed.sql](database/seed.sql) for local demonstration records.
5. Start Apache and MySQL, then open `http://localhost/gestion_stock/`.

Seed accounts are for isolated local development only. Replace default credentials before any network-accessible deployment. Do not use real business data in the demo.

## Project documentation

| Document | Contents |
| --- | --- |
| [Architecture](docs/ARCHITECTURE.md) | Application structure and modules |
| [Database](docs/DATABASE.md) | Data model |
| [API and workflows](docs/API.md) | Application interfaces |
| [Analysis and design](docs/analyse-conception/) | Requirements and UML design |
| [Project status](docs/PROJECT_STATUS.md) | Implementation and outstanding validation |

## Engineering roadmap

- Run integration tests against a fresh database.
- Review access controls, session configuration, upload validation and secrets.
- Add automated tests and continuous integration.
- Improve pagination and reporting.

## Status

Portfolio project. Features and previous checks are described in the repository documentation; end-to-end behavior and security have not been independently verified.
