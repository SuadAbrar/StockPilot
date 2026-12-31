# StockPilot — Pharmacy Inventory Management System

<p align="center">
  <img src="https://img.shields.io/badge/Project-StockPilot-16865B?style=for-the-badge" alt="StockPilot" />
  <img src="https://img.shields.io/badge/Status-In%20Development-orange?style=for-the-badge" alt="In Development" />
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel" />
  <img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
</p>
<p align="center">
  <img src="https://img.shields.io/badge/Vue.js-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white" alt="Vue.js" />
  <img src="https://img.shields.io/badge/TypeScript-3178C6?style=for-the-badge&logo=typescript&logoColor=white" alt="TypeScript" />
  <img src="https://img.shields.io/badge/Pinia-FFD859?style=for-the-badge&logo=vue.js&logoColor=black" alt="Pinia" />
  <img src="https://img.shields.io/badge/Vue_Router-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white" alt="Vue Router" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS" />
  <img src="https://img.shields.io/badge/Vite-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite" />
</p>
<p align="center">
  <img src="https://img.shields.io/badge/Git-F05032?style=for-the-badge&logo=git&logoColor=white" alt="Git" />
  <img src="https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white" alt="GitHub" />
</p>

<p align="center">
  **A modern pharmacy inventory management system designed to simplify stock control, batch tracking, expiry monitoring, and inventory operations.**
</p>

<p align="center">
  Built for GreenCross Pharmacy as a practical, scalable solution for managing pharmacy inventory through a centralized web application.
</p>

---

## Overview

**StockPilot** is a web-based Pharmacy Inventory Management System designed to help pharmacies manage their inventory efficiently, maintain accurate stock records, monitor batch expiration dates, and make informed inventory decisions.

The system provides centralized management of pharmaceutical products, categories, suppliers, batches, stock movements, and inventory reports.

One of its key features is **First Expiry, First Out (FEFO)** inventory management, which prioritizes batches with the earliest expiration dates when issuing stock. This helps pharmacies reduce expiry-related losses and maintain better control over their inventory.

StockPilot is being developed using a separate Vue.js frontend and Laravel REST API backend, following a modular monolithic architecture.

## Project Objectives

- Centralize pharmacy inventory management.
- Maintain accurate product and batch-level stock records.
- Implement FEFO-based stock issuing.
- Monitor low-stock products and approaching expiration dates.
- Track stock-in, stock-out, and adjustment transactions.
- Provide inventory insights through dashboards and reports.
- Improve inventory traceability and data consistency.
- Establish a foundation for secure, role-based pharmacy operations.

## Technology Stack

### Frontend

| Technology                                    | Purpose                                      |
| --------------------------------------------- | -------------------------------------------- |
| [Vue 3](https://vuejs.org/)                   | Frontend framework                           |
| [TypeScript](https://www.typescriptlang.org/) | Static typing and maintainable frontend code |
| [Vite](https://vite.dev/)                     | Frontend development and build tooling       |
| [Pinia](https://pinia.vuejs.org/)             | State management                             |
| [Vue Router](https://router.vuejs.org/)       | Client-side routing                          |
| [Tailwind CSS v4](https://tailwindcss.com/)   | Utility-first styling                        |

### Backend

| Technology                                        | Purpose                               |
| ------------------------------------------------- | ------------------------------------- |
| [PHP](https://www.php.net/)                       | Backend programming language          |
| [Laravel 13](https://laravel.com/)                | Backend framework                     |
| [Laravel REST API](https://laravel.com/docs)      | API development and business logic    |
| [Eloquent ORM](https://laravel.com/docs/eloquent) | Database operations and relationships |

### Database

| Technology                                                | Purpose                        |
| --------------------------------------------------------- | ------------------------------ |
| [MySQL 8](https://www.mysql.com/)                         | Relational database management |
| [Laravel Migrations](https://laravel.com/docs/migrations) | Database schema management     |
| [Laravel Seeders](https://laravel.com/docs/seeding)       | Development and sample data    |

### Development and Testing Tools

| Tool                                                          | Purpose                        |
| ------------------------------------------------------------- | ------------------------------ |
| [Git](https://git-scm.com/)                                   | Version control                |
| [GitHub](https://github.com/)                                 | Source code hosting            |
| [Composer](https://getcomposer.org/)                          | PHP dependency management      |
| [Node.js](https://nodejs.org/)                                | JavaScript runtime             |
| [npm](https://www.npmjs.com/)                                 | Frontend dependency management |
| [PHPUnit / Laravel Testing](https://laravel.com/docs/testing) | Backend automated testing      |

---

## Core Features

### 1. Dashboard

A centralized overview of pharmacy inventory and operational activity.

- Inventory quantity and valuation summaries.
- Available and expired stock monitoring.
- Low-stock product indicators.
- Expiring and expired batch summaries.
- Recent stock movement activity.

### 2. Product Management

Manage pharmaceutical product information.

- Create, view, update, and manage products.
- Assign products to categories.
- Maintain SKU and product information.
- Configure selling prices and reorder levels.
- Monitor product stock availability.

### 3. Category Management

Organize pharmacy products into categories.

Initial categories:

- Antibiotics
- Antiviral
- Antifungal
- Antihypertensive
- Antidepressant
- Antacid

### 4. Supplier Management

Maintain supplier information and associate suppliers with inventory batches.

- Supplier registration and management.
- Supplier contact information.
- Supplier status management.
- Supplier-related inventory records.

### 5. Batch and Expiry Management

Manage inventory at the batch level rather than tracking only total product quantities.

- Batch number tracking.
- Supplier association.
- Expiration date monitoring.
- Batch quantity management.
- Expired and non-expired stock identification.

### 6. Stock-In Management

Record incoming pharmaceutical inventory.

- Product and supplier selection.
- Batch registration.
- Expiration date and received quantity.
- Unit acquisition cost.
- Stock-in movement recording.
- Transactional inventory updates.

### 7. FEFO-Based Stock-Out

Implement **First Expiry, First Out (FEFO)** for stock issuing.

- Prioritize batches with the earliest expiration dates.
- Exclude expired and depleted batches.
- Support issuing quantities across multiple batches.
- Record stock-out transactions.
- Prevent issuing more stock than is available.

### 8. Stock Adjustments and Movement History

Maintain a traceable inventory movement ledger.

- Stock-in movements.
- Stock-out movements.
- Positive and negative stock adjustments.
- Previous and resulting stock balances.
- Transaction references and notes.
- Historical movement records.

### 9. Alerts and Reports

Provide inventory monitoring and reporting capabilities.

- Low-stock alerts.
- Expiring batch alerts.
- Expired inventory monitoring.
- Stock-level reports.
- Inventory valuation reports.
- Stock movement reports.
- Expiry reports.

_Features are being implemented incrementally as part of the development roadmap._

---

## System Architecture

StockPilot follows a **modular monolithic architecture** with a separate frontend and backend.

The Vue application communicates with the Laravel backend through RESTful APIs, while Laravel manages business rules, validation, inventory calculations, and database operations.

```text
                 STOCKPILOT SYSTEM
                         |
          +--------------+--------------+
          |                             |
     FRONTEND                       BACKEND
          |                             |
     Vue 3 + TypeScript             Laravel 13
          |                             |
     Vue Router                    REST API
          |                             |
     Pinia Stores                  Controllers
          |                             |
     API Services                  Form Requests
          |                             |
     Axios / HTTP                  API Resources
          |                             |
          +---------- HTTP ------------+
                                        |
                                  Eloquent ORM
                                        |
                                      MySQL
```

### Backend Structure

```text
backend/
├── app/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Models/
│   └── Services/
├── bootstrap/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── routes/
├── tests/
├── config/
└── composer.json
```

### Frontend Structure

```text
frontend/
├── public/
├── src/
│   ├── assets/
│   ├── components/
│   ├── composables/
│   ├── layouts/
│   ├── router/
│   ├── services/
│   ├── stores/
│   ├── types/
│   └── views/
├── index.html
├── package.json
└── vite.config.ts
```

_The folder structures represent the intended modular organization; individual modules are being developed incrementally._

---

## Inventory Management Logic

StockPilot uses batch-level inventory calculations to maintain accurate stock information.

### Physical Stock

The total quantity across all positive inventory batches, including expired stock.

### Available Stock

The quantity in positive batches that have not expired.

### Expired Stock

The quantity in positive batches whose expiration dates have passed.

### FEFO (First Expiry, First Out)

When issuing inventory, the system prioritizes eligible batches according to their expiration dates, starting with the earliest expiration date.

This helps ensure that older-expiring inventory is issued before later-expiring inventory.

### Inventory Valuation

Inventory valuation is calculated using the acquisition cost recorded for each batch:

`Inventory Value = Quantity on Hand × Unit Cost`

The system distinguishes physical, available, and expired inventory valuations.

---

## Getting Started

Follow these instructions to run the project locally.

### Prerequisites

Ensure the following tools are installed:

- PHP 8.3 or a version compatible with Laravel 13.
- Composer.
- Node.js and npm.
- MySQL 8.
- Git.

### 1. Clone the Repository

```bash
git clone https://github.com/SuadAbrar/StockPilot.git
```

Navigate into the project:

```bash
cd StockPilot
```

### 2. Backend Setup

Navigate to the backend:

```bash
cd backend
```

Install PHP dependencies:

```bash
composer install
```

Create your environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Create a MySQL database named:

```sql
CREATE DATABASE stockpilot_db;
```

Configure your `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=stockpilot_db
DB_USERNAME=root
DB_PASSWORD=your_mysql_password
```

Run database migrations:

```bash
php artisan migrate
```

Run the category seeder:

```bash
php artisan db:seed
```

Start the Laravel development server:

```bash
php artisan serve
```

Backend API:

```text
http://127.0.0.1:8000
```

### 3. Frontend Setup

Open another terminal and navigate to the frontend:

```bash
cd frontend
```

Install dependencies:

```bash
npm install
```

Create the frontend environment file:

```env
VITE_API_BASE_URL=http://localhost:8000/api
```

Start the Vue development server:

```bash
npm run dev
```

Frontend application:

```text
http://localhost:5173
```

Use the same hostname (`localhost`) for both the frontend and API so Sanctum session and CSRF cookies are shared with credentialed requests.

---

## Testing

The backend uses Laravel's automated testing capabilities.

Run the backend test suite:

```bash
php artisan test
```

Run the frontend development build:

```bash
npm run build
```

Tests should cover:

- API validation.
- Product and supplier operations.
- Batch management.
- Stock-in and stock-out transactions.
- FEFO allocation.
- Inventory adjustments.
- Expiry and stock calculations.
- API response structures.

---

## Development Roadmap

StockPilot is being developed incrementally, starting with a functional MVP and progressing toward a complete pharmacy inventory management system.

| Stage                 | Description                                                                                | Status                                  |
| --------------------- | ------------------------------------------------------------------------------------------ | --------------------------------------- |
| Phase 1               | API Foundation and Database Schema                                                         | Completed                               |
| Phase 2               | Master Data CRUD APIs                                                                      | Completed                               |
| Phase 3               | Batch Inventory, Stock-In and FEFO Stock-Out                                               | Implemented; final verification ongoing |
| Phase 4               | Alerts, Dashboard and Reports                                                              | Planned / in progress                   |
| Phase 5               | Vue 3 Frontend Integration                                                                 | Planned                                 |
| Full System Expansion | Authentication, RBAC, advanced inventory management, and additional blueprint requirements | Planned                                 |
| Final Stage           | Integration Testing, Security and Deployment                                               | Planned                                 |

---

## Design Philosophy

StockPilot is designed around the following principles:

- **Accuracy:** Maintain consistent inventory quantities and financial values.
- **Traceability:** Record inventory operations at the batch level.
- **Reliability:** Use database transactions to protect stock operations.
- **Maintainability:** Separate validation, business logic, data models, and API response formatting.
- **Usability:** Provide a clean and intuitive pharmacy management interface.
- **Scalability:** Build a modular foundation that supports future system enhancements.

---

## Future Enhancements

The full-system development roadmap includes:

- Secure authentication and role-based access control.
- User and permission management.
- Expanded pharmaceutical product information.
- Improved batch traceability and stock-out reasons.
- Inventory audit trails.
- Advanced reporting and CSV exports.
- In-app notifications.
- Additional operational and security improvements.

These enhancements will be implemented according to the approved project specification.

---

## Project Information

| Item               | Details                                         |
| ------------------ | ----------------------------------------------- |
| Project Name       | StockPilot                                      |
| Application        | Pharmacy Inventory Management System            |
| Pharmacy           | GreenCross Pharmacy                             |
| Architecture       | Modular Monolith with Separate SPA and REST API |
| Frontend           | Vue 3 + TypeScript                              |
| Backend            | Laravel 13 + PHP                                |
| Database           | MySQL 8                                         |
| Development Status | In Development                                  |

---

<p align="center">
  **StockPilot — Smarter Pharmacy Inventory Management.**
</p>

<p align="center">
  Built with Vue.js, Laravel, PHP, and MySQL.
</p>
