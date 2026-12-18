<?php
// Receives the "Reserve" button from the search page
require 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

try {
    $total = create_reservation($db, $_SESSION['user']['customer_id'], $_POST['plate_id'], $_POST['pickup'], $_POST['ret']);
    flash('Reservation confirmed. Total: $' . number_format($total, 2) . '. You pay at the office when you pick up the car.');
    redirect('my_reservations.php');
} catch (Exception $e) {
    flash($e->getMessage(), 'err');
    redirect('index.php');
}
