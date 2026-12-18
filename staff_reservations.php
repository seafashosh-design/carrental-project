<?php
require 'header.php';
require_staff();

// ---------- handle the buttons (pick up / return / payment) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['reservation_id'];
    try {
        switch ($_POST['action']) {
            case 'pickup':
                pick_up_car($db, $id);
                flash('Car handed over. Its status is now "rented".');
                break;
            case 'return':
                return_car($db, $id);
                flash('Car returned. It is active again.');
                break;
            case 'pay':
                record_payment($db, $id, (float)$_POST['amount'], $_POST['method']);
                flash('Payment recorded.');
                break;
        }
    } catch (Exception $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('staff_reservations.php');
}

// ---------- show the list ----------
$status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$reservations = get_reservations($db, null, $status, $search);
?>
<h1>Reservation desk</h1>

<div class="card">
  <form method="get" class="formgrid">
    <label>Status
      <select name="status">
        <option value="">All</option>
        <?php foreach (['reserved', 'picked_up', 'returned'] as $s): ?>
          <option <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Search (customer, plate or number) <input name="q" value="<?= e($search) ?>"></label>
    <button>Filter</button>
  </form>
</div>

<div class="table-wrap">
  <table>
    <tr><th>#</th><th>Customer</th><th>Car</th><th>Plate</th><th>Pickup</th><th>Return</th><th>Status</th><th>Total</th><th>Paid</th><th>Actions</th></tr>
    <?php foreach ($reservations as $r): $due = $r['total_amount'] - $r['paid']; ?>
      <tr>
        <td><?= $r['reservation_id'] ?></td>
        <td><?= e($r['customer']) ?></td>
        <td><?= e($r['brand'] . ' ' . $r['model']) ?></td>
        <td><?= plate_badge($r['plate_id']) ?></td>
        <td><?= e($r['pickup_date']) ?></td>
        <td><?= e($r['return_date']) ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td>$<?= number_format($r['total_amount'], 2) ?></td>
        <td>$<?= number_format($r['paid'], 2) ?></td>
        <td>
          <?php if ($r['status'] === 'reserved'): ?>
            <form method="post" class="inline">
              <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
              <input type="hidden" name="action" value="pickup">
              <button class="green">Pick up</button>
            </form>
          <?php elseif ($r['status'] === 'picked_up'): ?>
            <form method="post" class="inline">
              <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
              <input type="hidden" name="action" value="return">
              <button>Return</button>
            </form>
          <?php endif; ?>

          <?php if ($due > 0.001): ?>
            <form method="post" class="inline">
              <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
              <input type="hidden" name="action" value="pay">
              <input type="number" name="amount" step="0.01" min="0.01" max="<?= $due ?>" value="<?= number_format($due, 2, '.', '') ?>" aria-label="Amount">
              <select name="method" aria-label="Payment method"><option>Cash</option><option>Credit Card</option><option>Debit Card</option><option>Online</option></select>
              <button class="green">Pay</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require 'footer.php'; ?>
