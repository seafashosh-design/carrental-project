<?php
// ---------------------------------------------------------------
// functions.php - all database logic of the system.
// Pages call these functions; a function that cannot do its job throws an Exception
// with a message that the page shows to the user.
// ---------------------------------------------------------------

// ============ small lookups ============

function get_today($db) {
    return $db->query("SELECT CURDATE()")->fetchColumn();
}

function get_offices($db) {
    return $db->query("SELECT * FROM Office ORDER BY office_id")->fetchAll();
}

// Number of days from $from to $to, counting both days
function count_days($from, $to) {
    return (strtotime($to) - strtotime($from)) / 86400 + 1;
}

// ============ customers ============

function register_customer($db, $data, $password) {
    $needed = ['first_name', 'last_name', 'email', 'phone', 'country', 'license_no'];
    foreach ($needed as $field) {
        if (trim($data[$field]) === '') throw new Exception('Please fill in all the required fields.');
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) throw new Exception('Invalid email address.');
    if (strlen($password) < 6) throw new Exception('The password needs at least 6 characters.');

    try {
        $db->prepare("INSERT INTO Customer (first_name, last_name, email, password_hash, phone, country, address, license_no, role)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'customer')")
           ->execute([$data['first_name'], $data['last_name'], strtolower($data['email']), password_hash($password, PASSWORD_DEFAULT),
                      $data['phone'], $data['country'], $data['address'], $data['license_no']]);
    } catch (PDOException $e) {
        throw new Exception('This email or driving license number is already registered.');
    }
}

// Returns the customer row if the email and password are right, otherwise false
function check_login($db, $email, $password) {
    $st = $db->prepare("SELECT * FROM Customer WHERE email = ?");
    $st->execute([strtolower(trim($email))]);
    $user = $st->fetch();
    return ($user && password_verify($password, $user['password_hash'])) ? $user : false;
}

// ============ cars ============

// Cars that are not out of service and have no reservation overlapping the dates.
// $filters can hold any car spec; empty values are ignored.
function find_available_cars($db, $pickup, $return, $filters) {
    $status = $filters['status'] ?? 'any';
    $sql = "SELECT c.*, o.city AS office_city
            FROM Car c JOIN Office o ON o.office_id = c.office_id";
    $args = [];

    // status filter with conditional logic
    switch ($status) {
        case 'active':
            // Active cars available for new bookings: not out of service and no overlapping reservations
            $sql .= " WHERE c.status <> 'out_of_service'";
            $sql .= " AND NOT EXISTS (SELECT 1 FROM Reservation r
                          WHERE r.plate_id = c.plate_id
                            AND r.status IN ('reserved', 'picked_up')
                            AND r.pickup_date <= ? AND r.return_date >= ?)";
            $args = [$return, $pickup];
            break;

        case 'reserved':
            // "Reserved" - show cars that have a reservation with status 'reserved'
            // The reservation is still in 'reserved' state (the car has not been picked up yet)
            $sql .= " JOIN Reservation r ON r.plate_id = c.plate_id";
            $sql .= " WHERE r.status = 'reserved'";
            // No car status filter – show all reserved cars regardless of payment status
            // No date filter – show all reserved cars regardless of return date
            // Group by car to avoid duplicates if multiple reservations exist
            $sql .= " GROUP BY c.plate_id";
            $args = [];
            break;

        case 'rented':
            // Show cars with status 'rented' (currently rented out)
            $sql .= " WHERE c.status = 'rented'";
            $args = [];
            break;

        case 'out_of_service':
            // Show cars with status 'out_of_service'
            $sql .= " WHERE c.status = 'out_of_service'";
            $args = [];
            break;

        default: // 'any' - cars available for new bookings
            $sql .= " WHERE c.status <> 'out_of_service'";
            $sql .= " AND NOT EXISTS (SELECT 1 FROM Reservation r
                          WHERE r.plate_id = c.plate_id
                            AND r.status IN ('reserved', 'picked_up')
                            AND r.pickup_date <= ? AND r.return_date >= ?)";
            $args = [$return, $pickup];
            break;
    }

    // exact-match specs
    $exact = ['office_id', 'brand', 'model', 'body_type', 'color', 'transmission', 'fuel_type'];
    foreach ($exact as $column) {
        if (($filters[$column] ?? '') !== '') {
            $sql .= " AND c.$column = ?";
            $args[] = $filters[$column];
        }
    }
    // range specs
    if (($filters['seats'] ?? '') !== '')     { $sql .= " AND c.seats >= ?";      $args[] = (int)$filters['seats']; }
    if (($filters['max_rate'] ?? '') !== '')  { $sql .= " AND c.daily_rate <= ?"; $args[] = (float)$filters['max_rate']; }
    if (($filters['year_from'] ?? '') !== '') { $sql .= " AND c.year >= ?";       $args[] = (int)$filters['year_from']; }

    $st = $db->prepare($sql . " ORDER BY c.daily_rate");
    $st->execute($args);
    return $st->fetchAll();
}

function get_all_cars($db) {
    return $db->query("SELECT c.*, o.city FROM Car c JOIN Office o ON o.office_id = c.office_id ORDER BY c.plate_id")->fetchAll();
}

// Values for a filter drop-down, e.g. every brand in the fleet
function get_car_values($db, $column) {
    $allowed = ['brand', 'model', 'body_type', 'color', 'transmission', 'fuel_type'];
    if (!in_array($column, $allowed)) return [];
    return $db->query("SELECT DISTINCT $column FROM Car ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
}

function add_car($db, $car) {
    foreach (['plate_id', 'brand', 'model', 'color'] as $field) {
        if (trim($car[$field] ?? '') === '') throw new Exception('Please fill in all the required fields.');
    }
    $year = (int)$car['year'];
    if ($year < 1990 || $year > (int)date('Y') + 1) throw new Exception('Please enter a valid model year (1990 to ' . ((int)date('Y') + 1) . ').');
    if ((int)$car['seats'] < 1 || (int)$car['seats'] > 20) throw new Exception('Seats must be between 1 and 20.');
    if ((float)$car['daily_rate'] <= 0) throw new Exception('The daily rate must be greater than zero.');
    $offices = $db->prepare("SELECT 1 FROM Office WHERE office_id = ?");
    $offices->execute([(int)$car['office_id']]);
    if (!$offices->fetch()) throw new Exception('Please choose a valid office.');

    try {
        $db->prepare("INSERT INTO Car (plate_id, brand, model, year, color, body_type, transmission, fuel_type, seats, daily_rate, status, office_id)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)")
           ->execute([strtoupper(trim($car['plate_id'])), trim($car['brand']), trim($car['model']), (int)$car['year'], trim($car['color']),
                      $car['body_type'], $car['transmission'], $car['fuel_type'], (int)$car['seats'], (float)$car['daily_rate'], (int)$car['office_id']]);
    } catch (PDOException $e) {
        throw new Exception('Could not register the car. The plate id may already exist.');
    }
}

// Staff can switch a car between "active" and "out_of_service".
// ("rented" is set automatically when a car is picked up.)
function set_car_status($db, $plate, $new_status) {
    $st = $db->prepare("SELECT status FROM Car WHERE plate_id = ?");
    $st->execute([$plate]);
    $current = $st->fetchColumn();

    if ($current === false)            throw new Exception('Car not found.');
    if ($current === 'rented')         throw new Exception('The car is rented right now. It becomes active when it is returned.');
    if ($current === $new_status)      throw new Exception('The car already has this status.');

    if ($new_status === 'out_of_service') {
        $st = $db->prepare("SELECT 1 FROM Reservation WHERE plate_id = ? AND status = 'reserved'");
        $st->execute([$plate]);
        if ($st->fetch()) throw new Exception('This car has upcoming reservations. Finish them first.');
        // remember when the car went out of service (used by the "status on a day" report)
        $db->prepare("INSERT INTO CarStatusHistory (plate_id, status, from_date, to_date) VALUES (?, 'out_of_service', CURDATE(), NULL)")->execute([$plate]);
    } else {
        $db->prepare("UPDATE CarStatusHistory SET to_date = CURDATE() WHERE plate_id = ? AND status = 'out_of_service' AND to_date IS NULL")->execute([$plate]);
    }
    $db->prepare("UPDATE Car SET status = ? WHERE plate_id = ?")->execute([$new_status, $plate]);
}

// ============ reservations ============

function create_reservation($db, $customer_id, $plate, $pickup, $return) {
    $db->beginTransaction();
    try {
        // lock the car row so two customers cannot book the same car at the same time
        $st = $db->prepare("SELECT * FROM Car WHERE plate_id = ? FOR UPDATE");
        $st->execute([$plate]);
        $car = $st->fetch();

        if (!$car || $car['status'] === 'out_of_service')      throw new Exception('This car is not available.');
        if ($return < $pickup || $pickup < get_today($db))     throw new Exception('Please choose valid dates.');

        $st = $db->prepare("SELECT 1 FROM Reservation WHERE plate_id = ? AND status IN ('reserved', 'picked_up')
                            AND pickup_date <= ? AND return_date >= ?");
        $st->execute([$plate, $return, $pickup]);
        if ($st->fetch()) throw new Exception('Sorry, this car was just booked for those dates.');

        $total = count_days($pickup, $return) * $car['daily_rate'];
        $db->prepare("INSERT INTO Reservation (customer_id, plate_id, office_id, reserved_on, pickup_date, return_date, status, total_amount)
                      VALUES (?, ?, ?, CURDATE(), ?, ?, 'reserved', ?)")
           ->execute([$customer_id, $plate, $car['office_id'], $pickup, $return, $total]);
        $db->commit();
        return $total;
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
}

// Reservations with car info and the amount paid so far. Optional filters for the staff desk.
function get_reservations($db, $customer_id = null, $status = '', $search = '') {
    $sql = "SELECT r.*, CONCAT(cu.first_name, ' ', cu.last_name) AS customer,
                   c.brand, c.model, o.city AS office_city,
                   (SELECT COALESCE(SUM(amount), 0) FROM Payment p WHERE p.reservation_id = r.reservation_id) AS paid
            FROM Reservation r
            JOIN Customer cu ON cu.customer_id = r.customer_id
            JOIN Car c       ON c.plate_id = r.plate_id
            JOIN Office o    ON o.office_id = r.office_id
            WHERE 1 = 1";
    $args = [];
    if ($customer_id) { $sql .= " AND r.customer_id = ?"; $args[] = $customer_id; }
    if ($status !== '') { $sql .= " AND r.status = ?"; $args[] = $status; }
    if ($search !== '') {
        $sql .= " AND (CONCAT(cu.first_name, ' ', cu.last_name) LIKE ? OR r.plate_id LIKE ? OR r.reservation_id = ?)";
        array_push($args, "%$search%", "%$search%", (int)$search);
    }
    $st = $db->prepare($sql . " ORDER BY r.pickup_date DESC LIMIT 200");
    $st->execute($args);
    return $st->fetchAll();
}

function get_reservation($db, $id) {
    $st = $db->prepare("SELECT r.*, c.status AS car_status,
                        (SELECT COALESCE(SUM(amount), 0) FROM Payment WHERE reservation_id = r.reservation_id) AS paid
                        FROM Reservation r JOIN Car c ON c.plate_id = r.plate_id WHERE r.reservation_id = ?");
    $st->execute([$id]);
    $reservation = $st->fetch();
    if (!$reservation) throw new Exception('Reservation not found.');
    return $reservation;
}

// Hand the car to the customer
function pick_up_car($db, $reservation_id) {
    $r = get_reservation($db, $reservation_id);
    if ($r['status'] !== 'reserved')         throw new Exception('This reservation was already picked up.');
    if (get_today($db) < $r['pickup_date'])  throw new Exception('Too early. The pickup date is ' . $r['pickup_date'] . '.');
    if ($r['car_status'] !== 'active')       throw new Exception('The car is not available right now.');

    $db->prepare("UPDATE Reservation SET status = 'picked_up', actual_pickup = CURDATE() WHERE reservation_id = ?")->execute([$reservation_id]);
    $db->prepare("UPDATE Car SET status = 'rented' WHERE plate_id = ?")->execute([$r['plate_id']]);
}

// Customer brings the car back
function return_car($db, $reservation_id) {
    $r = get_reservation($db, $reservation_id);
    if ($r['status'] !== 'picked_up') throw new Exception('This car is not out on rent.');

    $db->prepare("UPDATE Reservation SET status = 'returned', actual_return = CURDATE() WHERE reservation_id = ?")->execute([$reservation_id]);
    $db->prepare("UPDATE Car SET status = 'active' WHERE plate_id = ?")->execute([$r['plate_id']]);
}

function record_payment($db, $reservation_id, $amount, $method) {
    $r = get_reservation($db, $reservation_id);
    $due = $r['total_amount'] - $r['paid'];
    if ($amount <= 0 || $amount > $due + 0.001) throw new Exception('The amount must be between 0.01 and ' . number_format($due, 2) . '.');

    $db->prepare("INSERT INTO Payment (reservation_id, payment_date, amount, method) VALUES (?, CURDATE(), ?, ?)")
       ->execute([$reservation_id, $amount, $method]);
}

// ============ the four reports ============

// 1. All reservations within a period, with all car and customer information
function report_reservations($db, $from, $to) {
    $st = $db->prepare("SELECT r.reservation_id, r.status, r.pickup_date, r.return_date, r.total_amount,
                               c.plate_id, c.brand, c.model, c.year, c.color, c.body_type, c.transmission, c.fuel_type, c.seats, c.daily_rate,
                               cu.customer_id, CONCAT(cu.first_name, ' ', cu.last_name) AS customer_name, cu.email, cu.phone, cu.country, cu.license_no,
                               o.name AS office
                        FROM Reservation r
                        JOIN Car c       ON c.plate_id = r.plate_id
                        JOIN Customer cu ON cu.customer_id = r.customer_id
                        JOIN Office o    ON o.office_id = r.office_id
                        WHERE r.pickup_date <= ? AND r.return_date >= ?      -- overlaps the period
                        ORDER BY r.pickup_date, r.reservation_id");
    $st->execute([$to, $from]);
    return $st->fetchAll();
}

// 2. Status of all cars on a specific day
function report_car_status($db, $day) {
    $st = $db->prepare("SELECT c.plate_id, c.brand, c.model, c.year,
        CASE
            -- picked up and not yet returned on that day
            WHEN EXISTS (SELECT 1 FROM Reservation r WHERE r.plate_id = c.plate_id AND r.status IN ('picked_up', 'returned')
                         AND ? BETWEEN r.actual_pickup AND COALESCE(r.actual_return, r.return_date)) THEN 'rented'
            WHEN EXISTS (SELECT 1 FROM CarStatusHistory h WHERE h.plate_id = c.plate_id AND h.status = 'out_of_service'
                         AND ? >= h.from_date AND (h.to_date IS NULL OR ? <= h.to_date)) THEN 'out_of_service'
            WHEN EXISTS (SELECT 1 FROM Reservation r WHERE r.plate_id = c.plate_id AND r.status = 'reserved'
                         AND ? BETWEEN r.pickup_date AND r.return_date) THEN 'reserved'
            ELSE 'active'
        END AS status_on_day
        FROM Car c ORDER BY c.plate_id");
    $st->execute([$day, $day, $day, $day]);
    return $st->fetchAll();
}

// 3. All reservations of a specific customer, with customer info, car model and plate id
function report_customer_reservations($db, $customer_id) {
    $st = $db->prepare("SELECT cu.customer_id, CONCAT(cu.first_name, ' ', cu.last_name) AS customer_name, cu.email, cu.phone, cu.country, cu.license_no,
                               r.reservation_id, c.model, c.plate_id, r.pickup_date, r.return_date, r.status, r.total_amount
                        FROM Customer cu
                        JOIN Reservation r ON r.customer_id = cu.customer_id
                        JOIN Car c         ON c.plate_id = r.plate_id
                        WHERE cu.customer_id = ?
                        ORDER BY r.pickup_date");
    $st->execute([$customer_id]);
    return $st->fetchAll();
}

// 4. Daily payments within a specific period
function report_daily_payments($db, $from, $to) {
    $st = $db->prepare("SELECT payment_date, COUNT(*) AS payments_count, SUM(amount) AS total_paid
                        FROM Payment WHERE payment_date BETWEEN ? AND ?
                        GROUP BY payment_date ORDER BY payment_date");
    $st->execute([$from, $to]);
    return $st->fetchAll();
}
