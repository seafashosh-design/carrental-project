# Car Rental System - Final Project Summary

## Project Overview
A complete PHP + MySQL car rental website built as a Database final project. The system allows customers to search, reserve, and manage cars, while staff can manage the fleet, process reservations, and generate reports.

## Key Features

### Customer Interface
- **User Registration** (`register.php`) - Collects personal details, driver's license, and creates accounts
- **Login/Logout** (`login.php`, `logout.php`) - Authentication with role-based access
- **Car Search** (`index.php`) - Filter by dates, office, brand, model, body type, color, transmission, fuel type, seats, price, and year
- **Make Reservations** (`reserve.php`) - Book cars for date ranges with total amount calculation
- **View Reservations** (`my_reservations.php`) - See all reservations with status and payment info
- **Cancel Reservations** (`cancel_reservation.php`) - Cancel unpaid reserved bookings

### Staff Interface
- **Manage Cars** (`staff_cars.php`) - Add new cars and update status (active/out_of_service)
- **Reservation Desk** (`staff_reservations.php`) - Pick up cars, process returns, record payments
- **Four Reports** (`reports.php`):
  1. Reservations within a date period
  2. Car status on a specific day
  3. Customer reservation history
  4. Daily payment summaries

### Core System
- **Database Logic** (`functions.php`) - All 20+ database functions
- **Connection & Helpers** (`config.php`) - PDO connection, session management, display helpers
- **Page Layout** (`header.php`, `footer.php`) - Consistent navigation and footer

### Design & UX
- **Light/Dark Theme** - Full CSS variables, remembered in browser localStorage
- **Brand Icons** - Colored circles with first letter, or PNG logos from `img/brands/`
- **SVG Car Drawings** - Color-coded car silhouettes with wheels
- **Responsive Design** - Works on mobile and desktop
- **Status Badges** - Color-coded status indicators throughout

## Technology Stack
- **PHP 7+** with PDO for MySQL database interaction
- **MySQL/MariaDB** via XAMPP
- **HTML5** with semantic markup
- **CSS3** with custom properties (variables) for theming
- **JavaScript** - minimal, for theme switching

## Database Schema Key Tables
- `Customer` - User accounts with personal info and license numbers
- `Car` - Vehicle inventory with specs (brand, model, year, color, body type, etc.)
- `Office` - Pickup locations
- `Reservation` - Bookings linking customers, cars, and dates
- `Payment` - Payment records for reservations
- `CarStatusHistory` - Tracks when cars go out of service

## Test Accounts
| Role | Email | Password |
|------|-------|----------|
| Customer | ahmed.hassan@example.com | pass1234 |
| Staff | admin@carrental.com | admin123 |

## Setup Requirements
1. XAMPP installed with Apache + MySQL running
2. Copy project folder to `C:\xampp\htdocs\carrental\`
3. Import `sql/ddl.sql` then `sql/dml.sql` via phpMyAdmin
4. Access at `http://localhost/carrental/`

## Files Included in Repository
- `config.php` - DB connection, login checks
- `functions.php` - All database operations (20+ functions)
- `header.php` - Navigation and page header
- `footer.php` - Page footer
- `style.css` - Full stylesheet with light/dark theme
- `index.php` - Car search interface
- `login.php` - User authentication
- `register.php` - New account registration
- `logout.php` - Session termination
- `reserve.php` - Process car reservations
- `my_reservations.php` - Customer reservation view
- `cancel_reservation.php` - Cancel reservations
- `staff_cars.php` - Manage car inventory
- `staff_reservations.php` - Staff reservation desk
- `reports.php` - Four staff reports
- `sql/ddl.sql` - Database structure
- `sql/dml.sql` - Test data
- `sql/reports.sql` - Report queries
- `img/brands/` - Optional brand logos
- `README.md` - This documentation
- `.gitignore` - Git exclusions

## Future Enhancements (optional)
- User authentication with password reset
- Email notifications for reservations
- Payment gateway integration
- Advanced search with date picker ranges
- Car image gallery
- API endpoints for mobile app