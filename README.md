# MediDesk

### SaaS Medical Practice Management Platform

MediDesk is a modular medical practice management platform designed to streamline daily clinical and administrative operations in healthcare practices.

The platform brings patient management, appointment scheduling, clinical documentation, prescriptions, invoicing, payments, and operational reporting together in one integrated system.

Built with Laravel and a modern web stack, MediDesk is designed with maintainability, scalability, and a clear separation of application responsibilities in mind.

**Repository:** [github.com/mohsen-sojoudi/medidesk](https://github.com/mohsen-sojoudi/medidesk)

---

## Screenshots

The following screenshots show the current application interface.

### Dashboard

![MediDesk Dashboard](docs/screenshots/dashboard.jpg)

### Patient Management

![Patient Management](docs/screenshots/patients.jpg)

### Appointment Management

![Appointment Management](docs/screenshots/appointments.jpg)

### Financial Management

![Financial Management](docs/screenshots/finance.jpg)

---

## Key Features

### 1. Patient Management
- Patient registration and profile management
- Medical record number generation
- Patient contact information
- Emergency contact management
- Patient history and clinical records

### 2. Appointment Management
- Appointment scheduling and management
- Doctor, room, patient, and service assignment
- Appointment status tracking
- Appointment-related clinical workflows
- Doctor availability and working hours

### 3. Clinical Management
- Clinical encounter management
- Clinical notes and documentation
- Vital signs recording
- Clinical diagnosis management
- Encounter completion and tracking

### 4. Prescription Management
- Prescription creation and management
- Drug catalogue
- Prescription items and dosage details
- Prescription status management

### 5. Financial Management
- Invoice generation
- Service-based invoice items
- Payment recording
- Outstanding balance tracking
- Financial reporting

### 6. Practice Administration
- Doctor and specialty management
- Medical services and service categories
- Consultation rooms
- Doctor-specific service pricing
- Practice profile and settings

### 7. Reporting and Analytics
- Dashboard summaries
- Appointment reports
- Patient reports
- Doctor performance reports
- Financial reports

### 8. Security and Access Control
- Authentication
- Role-based access control
- Permission management
- API authentication with Laravel Sanctum
- Audit logging

---

## Technology Stack

| Layer | Technologies |
|---|---|
| Backend | PHP, Laravel 13 |
| Database | MySQL |
| Frontend | Blade, Alpine.js |
| Styling | Tailwind CSS 4 |
| API | RESTful API |
| Authentication | Laravel Sanctum |
| Authorization | Spatie Laravel Permission |
| Build Tools | Vite, Node.js, npm |
| Testing | PHPUnit, Laravel Testing Tools |
| Version Control | Git, GitHub |

---

## Architecture

MediDesk follows a modular Laravel application architecture.

The application separates major business domains into dedicated components, including:

- Patient Management
- Appointment Management
- Clinical Encounters
- Prescription Management
- Financial Management
- Doctor and Service Management
- Reporting
- User and Permission Management

The application provides both web-based interfaces and REST API endpoints, with business logic organized around Laravel controllers, models, validation requests, and database relationships.

### Core Data Domains

- Users and Roles
- Practice Profiles and Settings
- Doctors and Specialties
- Patients and Contacts
- Services and Service Categories
- Rooms and Doctor Schedules
- Appointments
- Clinical Encounters and Notes
- Diagnoses and Vital Signs
- Prescriptions and Prescription Items
- Invoices and Payments

---

## Installation and Setup

### Requirements

- PHP 8.3 or higher
- Composer
- MySQL
- Node.js and npm
- Laravel-compatible web server

### 1. Clone the repository

```bash
git clone https://github.com/mohsen-sojoudi/medidesk.git
cd medidesk
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Configure the environment

```bash
cp .env.example .env
```

Configure your database connection in the `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medidesk
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate the application key

```bash
php artisan key:generate
```

### 5. Run database migrations

```bash
php artisan migrate
```

### 6. Install frontend dependencies

```bash
npm install
npm run build
```

### 7. Start the development server

```bash
php artisan serve
```

Open the application at:

`http://127.0.0.1:8000`

---

## Demo Data

MediDesk includes a demo data seeder to populate the application with sample records for development and interface evaluation.

Run:

```bash
php artisan db:seed --class="Database\Seeders\DemoDataSeeder"
```

The demo dataset includes sample patients, doctors, appointments, clinical encounters, prescriptions, invoices, and related records.

**Note:** Demo data is intended for development and demonstration purposes only. Do not use synthetic records as real patient information.

---

## Testing and Quality Assurance

The project includes automated tests and a custom QA command for checking important application workflows.

Run the test suite:

```bash
php artisan test
```

Run the MediDesk QA command:

```bash
php artisan medidesk:qa
```

---

## Project Status

MediDesk is an actively developed software project.

The current implementation includes core medical practice workflows, administrative modules, financial operations, reporting, authentication, and access control.

Further development will focus on expanding the platform's capabilities and improving its operational readiness.

---

## Roadmap

Planned areas for further development include:

- Expanded multi-tenant SaaS infrastructure
- Advanced scheduling and calendar workflows
- Enhanced reporting and analytics
- Additional integrations with external healthcare services
- Extended automated test coverage
- Further performance and security improvements

---

## Author

**Dr. Mohsen Sojoudi**

Senior Software Engineer | Enterprise Applications | Backend Development

Founder & Senior Software Engineer at Farabegir

- GitHub: [mohsen-sojoudi](https://github.com/mohsen-sojoudi)
- LinkedIn: [linkedin.com/in/drsojoudi](https://www.linkedin.com/in/drsojoudi)

---

## License

This project is currently published as a portfolio and development project.

No open-source license has been granted unless explicitly specified in the repository.
