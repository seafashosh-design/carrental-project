# Car Rental System

Simple PHP + MySQL website for XAMPP - Database Final Project

## Setup Instructions

1. **Start XAMPP**: Launch Apache and MySQL in the XAMPP Control Panel

2. **Copy to htdocs**: Copy this entire folder to `C:\xampp\htdocs\carrental\`

3. **Import Database**:
   - Open `http://localhost/phpmyadmin`
   - Click "Import" and choose `sql/ddl.sql` -> Go
   - Then import `sql/dml.sql` the same way

4. **Access the site**: Open `http://localhost/carrental/`

## Logins (from test data)

**Customer** (every sample customer uses `pass1234`):
- ahmed.hassan@example.com

**Staff**:
- admin@carrental.com / admin123

*If your MySQL root user has a password, set it in `config.php`.*

## What the Project Includes

### Customer Features
- **Register** a new account (`register.php`)
- **Search** cars by dates, office, and specifications (`index.php`)
- **Reserve** a car (`reserve.php`)
- **View** your reservations (`my_reservations.php`)
- **Cancel** reserved reservations (`cancel_reservation.php`)

### Staff Features
- **Manage cars**: add cars and change status (`staff_cars.php`)
- **Reservation desk**: pick up, return cars and record payments (`staff_reservations.php`)
- **Four reports**:
  1. All reservations within a period
  2. Status of all cars on a specific day
  3. All reservations of a specific customer
  4. Daily payments within a period

### Core Files
- `config.php` - Database connection, login checks, display helpers
- `functions.php` - All database logic (one function per action)
- `header.php`, `footer.php` - Page layout
- `style.css` - Full stylesheet with light/dark theme support

### Database Files (required for setup)
- `sql/ddl.sql` - Database schema
- `sql/dml.sql` - Test data
- `sql/reports.sql` - Report SQL queries

### Optional: Brand Logos
- Place PNG files at `img/brands/<brand>.png` (e.g., `img/brands/toyota.png`)
- See `style.css` for how brand icons work

## Project Structure

```
carrental/
├── config.php
├── functions.php
├── header.php
├── footer.php
├── style.css
├── index.php
├── login.php
├── register.php
├── logout.php
├── reserve.php
├── my_reservations.php
├── cancel_reservation.php
├── reports.php
├── staff_cars.php
├── staff_reservations.php
├── img/
│   └── brands/     (optional PNG logos)
├── sql/
│   ├── ddl.sql
│   ├── dml.sql
│   └── reports.sql
└── README.md
```

## Features

- Light/dark theme support (remembered in browser localStorage)
- Car availability search with multiple filters
- Reservation system with status tracking (active → reserved → picked_up → returned)
- Payment recording system
- Comprehensive reporting for staff
- Brand icons with optional logo images
- SVG car drawings with color-coded bodies