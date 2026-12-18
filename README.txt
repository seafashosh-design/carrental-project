CAR RENTAL SYSTEM - simple PHP + MySQL website for XAMPP
========================================================

Run it
  1. Start Apache and MySQL in the XAMPP Control Panel.
  2. Copy this folder to  C:\xampp\htdocs\  (result: C:\xampp\htdocs\carrental\).
  3. Open http://localhost/phpmyadmin -> Import -> choose sql/ddl.sql -> Go. Then import sql/dml.sql the same way.
  4. Open http://localhost/carrental/

Logins (from the test data)
  Customer: ahmed.hassan@example.com / pass1234   (every sample customer uses pass1234)
  Staff:    admin@carrental.com / admin123
If your MySQL root user has a password, set it in config.php.

What the project requires, and where it is
  Register a car / update its status ......... staff_cars.php          (functions: add_car, set_car_status)
  Customer account + reserve ................. register.php, reserve.php (register_customer, create_reservation)
  Pick up, return, payment ................... staff_reservations.php  (pick_up_car, return_car, record_payment)
  Search by any car spec ..................... index.php               (find_available_cars)
  The four reports ........................... reports.php             (report_* functions, also sql/reports.sql)
  Test data .................................. sql/dml.sql

Files
  sql/ddl.sql, sql/dml.sql, sql/reports.sql   database
  config.php       connection, login checks, small display helpers
  functions.php    ALL database logic (one function per action)
  header.php, footer.php, style.css            page layout, light/dark theme
  index.php login.php register.php logout.php reserve.php my_reservations.php
  staff_reservations.php staff_cars.php reports.php
  img/brands/      optional brand logo PNGs (see the README in that folder)
