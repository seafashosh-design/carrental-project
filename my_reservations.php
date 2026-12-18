<?php
require 'header.php';
require_login();

$reservations = get_reservations($db, $_SESSION['user']['customer_id']);
?>
<h1>My reservations</h1>

<?php if (!$reservations): ?>
  <div class="empty">You have no reservations yet. <a href="index.php">Find a car</a> for your dates.</div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <tr><th>#</th><th>Car</th><th>Plate</th><th>Office</th><th>Pickup</th><th>Return</th><th>Status</th><th>Total</th><th>Paid</th><th>Actions</th></tr>
      <?php foreach ($reservations as $r): ?>
        <tr>
          <td><?= $r['reservation_id'] ?></td>
          <td><?= e($r['brand'] . ' ' . $r['model']) ?></td>
          <td><?= plate_badge($r['plate_id']) ?></td>
          <td><?= e($r['office_city']) ?></td>
          <td><?= e($r['pickup_date']) ?></td>
          <td><?= e($r['return_date']) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td>$<?= number_format($r['total_amount'], 2) ?></td>
          <td>$<?= number_format($r['paid'], 2) ?></td>
          <td>
            <?php if ($r['status'] === 'reserved' && $r['paid'] < $r['total_amount']): ?>
              <div style="display: flex; gap: 6px;">
                <form method="post" style="display:inline" action="cancel_reservation.php">
                  <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                  <button class="small" type="submit">Cancel</button>
                </form>
                <form method="post" style="display:inline" action="record_payment.php">
                  <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                  <input type="hidden" name="amount" value="<?= $r['total_amount'] - $r['paid'] ?>">
                  <button class="small" type="submit">Pay Online</button>
                </form>
              </div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php endif; ?>
<?php require 'footer.php'; ?>
