<?php
// ---------------------------------------------------------------
// record_payment.php - Record an online payment for a reservation
// ---------------------------------------------------------------
require 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my_reservations.php');
}

$reservation_id = (int)$_POST['reservation_id'];
$amount = (float)$_POST['amount'];

try {
    $r = get_reservation($db, $reservation_id);

    // Validate: reservation must be reserved and partially paid
    if ($r['status'] !== 'reserved') {
        flash('This reservation cannot be paid (status: ' . $r['status'] . ').', 'err');
        redirect('my_reservations.php');
    }
    if ($r['paid'] >= $r['total_amount']) {
        flash('This reservation is already fully paid.', 'err');
        redirect('my_reservations.php');
    }
    if ($amount <= 0 || $amount > ($r['total_amount'] - $r['paid'])) {
        flash('Invalid payment amount.', 'err');
        redirect('my_reservations.php');
    }

    // Record the payment
    record_payment($db, $reservation_id, $amount, 'Online');

    // After payment, mark the car as rented (since payment indicates the car is now in use)
    $db->prepare("UPDATE Car SET status = 'rented' WHERE plate_id = ?")
       ->execute([$r['plate_id']]);

    // Optionally, you could also update reservation status, but the car status is the key change.
    // Keep reservation status as 'reserved' until pickup.

    flash('Payment of $' . number_format($amount, 2) . ' recorded successfully. Car status set to rented. Thank you!');
} catch (Exception $e) {
    flash($e->getMessage(), 'err');
}

redirect('my_reservations.php');