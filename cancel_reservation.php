<?php
// ---------------------------------------------------------------
// cancel_reservation.php - Cancel a reserved (unpaid) reservation
// ---------------------------------------------------------------
require 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my_reservations.php');
}

$reservation_id = (int)$_POST['reservation_id'];

try {
    $r = get_reservation($db, $reservation_id);

    // Only allow cancelling reserved reservations that are not fully paid
    if ($r['status'] !== 'reserved') {
        flash('This reservation cannot be cancelled (status: ' . $r['status'] . ').', 'err');
        redirect('my_reservations.php');
    }
    if ($r['paid'] >= $r['total_amount']) {
        flash('This reservation is already fully paid and cannot be cancelled.', 'err');
        redirect('my_reservations.php');
    }

    // Update reservation status to cancelled
    $db->prepare("UPDATE Reservation SET status = 'cancelled' WHERE reservation_id = ?")
       ->execute([$reservation_id]);

    // Set the car back to active status
    $db->prepare("UPDATE Car SET status = 'active' WHERE plate_id = ?")
       ->execute([$r['plate_id']]);

    flash('Reservation cancelled successfully. The car is now available again.');
} catch (Exception $e) {
    flash($e->getMessage(), 'err');
}

redirect('my_reservations.php');