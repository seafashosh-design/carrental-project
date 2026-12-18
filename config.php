<?php
// ---------------------------------------------------------------
// config.php - database connection, login helpers, small display helpers
// ---------------------------------------------------------------

// XAMPP defaults: user "root" with an empty password. Change here if yours differs.
$DB_HOST = 'localhost';
$DB_NAME = 'car_rental';
$DB_USER = 'root';
$DB_PASS = '';

session_start();

try {
    $db = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Cannot connect to the database. Is MySQL running in XAMPP, and did you import sql/ddl.sql and sql/dml.sql?');
}

require_once __DIR__ . '/functions.php';

// ---------- general helpers ----------

// Escape text before printing it in HTML
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Show a one-time message on the next page ($type is 'ok' or 'err')
function flash($message, $type = 'ok') {
    $_SESSION['flash'] = [$message, $type];
}

function redirect($url) {
    header("Location: $url");
    exit;
}

// ---------- login checks ----------

function is_logged_in() {
    return isset($_SESSION['user']);
}

function is_staff() {
    return is_logged_in() && $_SESSION['user']['role'] === 'staff';
}

function require_login() {
    if (!is_logged_in()) {
        flash('Please log in first.', 'err');
        redirect('login.php');
    }
}

function require_staff() {
    if (!is_staff()) {
        flash('This page is for staff only.', 'err');
        redirect('login.php');
    }
}

// ---------- display helpers ----------

// Coloured status label, e.g. <span class="tag s-reserved">reserved</span>
function status_badge($status) {
    return '<span class="tag s-' . e($status) . '">' . e($status) . '</span>';
}

// Yellow licence-plate label
function plate_badge($plate) {
    return '<span class="plate">' . e($plate) . '</span>';
}

// Round brand icon. If you add a logo file at img/brands/<brand>.png it is used,
// otherwise a coloured circle with the brand's first letter is shown.
function brand_icon($brand) {
    $colors = ['toyota' => '#eb0a1e', 'hyundai' => '#002c5f', 'kia' => '#05141f', 'nissan' => '#c3002f',
               'honda' => '#cc0000', 'skoda' => '#2f8f3a', 'renault' => '#e6b800', 'tesla' => '#b80f1f',
               'mercedes' => '#2b2f33', 'bmw' => '#1c69d4'];
    $name = strtolower($brand);
    $file = "img/brands/$name.png";
    if (file_exists(__DIR__ . "/$file")) {
        return '<img class="brand-icon" src="' . e($file) . '" alt="' . e($brand) . '">';
    }
    $color = $colors[$name] ?? '#5d6f76';
    return '<span class="brand-icon" style="background:' . $color . '" title="' . e($brand) . '">' . e(strtoupper($brand[0])) . '</span>';
}

// Side-view drawing of a car, filled with the car's colour
function car_svg($body, $color) {
    $fills = ['White' => '#f7f7f4', 'Black' => '#23292c', 'Silver' => '#b9c1c7',
              'Blue' => '#2f5d9e', 'Red' => '#c0392b', 'Grey' => '#7b858c'];
    // [body outline, window]
    $shapes = [
        'Sedan'     => ['M8 58 L8 50 L24 42 L62 38 L84 20 L132 20 L158 38 L186 42 L194 52 L194 58 Z', 'M68 38 L88 25 L128 25 L148 38 Z'],
        'SUV'       => ['M8 58 L8 46 L20 38 L44 34 L58 14 L152 14 L170 34 L190 40 L194 58 Z',        'M62 34 L74 20 L146 20 L160 34 Z'],
        'Hatchback' => ['M8 58 L8 50 L24 42 L62 38 L84 20 L142 20 L172 38 L190 44 L194 58 Z',      'M68 38 L88 25 L136 25 L158 38 Z'],
        'Van'       => ['M8 58 L8 22 L128 18 L160 38 L190 44 L194 58 Z',                           'M120 25 L136 25 L152 38 L120 38 Z'],
        'Coupe'     => ['M8 58 L8 52 L30 44 L74 40 L100 22 L136 22 L172 42 L194 48 L194 58 Z',     'M82 40 L104 27 L132 27 L152 40 Z'],
    ];
    [$bodyPath, $windowPath] = $shapes[$body] ?? $shapes['Sedan'];
    $fill = $fills[$color] ?? '#8a949b';
    $wheel = function ($x) { return '<circle cx="' . $x . '" cy="58" r="11" fill="#10242b"/><circle cx="' . $x . '" cy="58" r="4.5" fill="#cdd7d9"/>'; };

    return '<svg viewBox="0 0 202 76" role="img" aria-label="' . e("$color $body") . '">'
         . '<path d="' . $bodyPath . '" fill="' . $fill . '" stroke="#10242b" stroke-width="2" stroke-linejoin="round"/>'
         . '<path d="' . $windowPath . '" fill="#cfe3ea" stroke="#10242b" stroke-width="1.5" stroke-linejoin="round"/>'
         . $wheel(48) . $wheel(154) . '</svg>';
}
