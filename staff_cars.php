<?php
require 'header.php';
require_staff();

// ---------- handle the forms ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['action'] === 'add') {
            add_car($db, $_POST);
            flash('Car registered. Its status is "active".');
        } else {
            set_car_status($db, $_POST['plate_id'], $_POST['status']);
            flash('Car status updated.');
        }
    } catch (Exception $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('staff_cars.php');
}

$cars = get_all_cars($db);
$offices = get_offices($db);
?>
<h1>Manage cars</h1>

<!-- ============ register a new car ============ -->
<div class="card">
  <h2>Register a new car</h2>
  <form method="post" class="formgrid">
    <input type="hidden" name="action" value="add">
    <label>Plate id * <input name="plate_id" required></label>
    <label>Brand * <input name="brand" required></label>
    <label>Model * <input name="model" required></label>
    <label>Year <input type="number" name="year" value="<?= date('Y') ?>" required></label>
    <label>Color <input name="color" required></label>
    <label>Body type
      <select name="body_type"><option>Sedan</option><option>SUV</option><option>Hatchback</option><option>Van</option><option>Coupe</option></select>
    </label>
    <label>Transmission <select name="transmission"><option>Automatic</option><option>Manual</option></select></label>
    <label>Fuel <select name="fuel_type"><option>Petrol</option><option>Diesel</option><option>Hybrid</option><option>Electric</option></select></label>
    <label>Seats <input type="number" name="seats" value="5" min="1" required></label>
    <label>Daily rate <input type="number" name="daily_rate" step="0.01" min="1" value="50" required></label>
    <label>Office
      <select name="office_id">
        <?php foreach ($offices as $o): ?><option value="<?= $o['office_id'] ?>"><?= e($o['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button class="primary">Register car</button>
  </form>
</div>

<!-- ============ all cars, with status change ============ -->
<h2>All cars</h2>
<div class="table-wrap">
  <table>
    <tr><th>Plate</th><th>Car</th><th>Year</th><th>Color</th><th>Body</th><th>Gear</th><th>Fuel</th><th>Seats</th><th>Rate</th><th>Office</th><th>Status</th><th>Change status</th></tr>
    <?php foreach ($cars as $c): ?>
      <tr>
        <td><?= plate_badge($c['plate_id']) ?></td>
        <td><?= brand_icon($c['brand']) ?> <?= e($c['brand'] . ' ' . $c['model']) ?></td>
        <td><?= $c['year'] ?></td>
        <td><?= e($c['color']) ?></td>
        <td><?= e($c['body_type']) ?></td>
        <td><?= e($c['transmission']) ?></td>
        <td><?= e($c['fuel_type']) ?></td>
        <td><?= $c['seats'] ?></td>
        <td>$<?= number_format($c['daily_rate'], 2) ?></td>
        <td><?= e($c['city']) ?></td>
        <td><?= status_badge($c['status']) ?></td>
        <td>
          <?php if ($c['status'] !== 'rented'): ?>
            <form method="post" class="inline">
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="plate_id" value="<?= e($c['plate_id']) ?>">
              <select name="status" aria-label="New status"><option value="active">active</option><option value="out_of_service">out_of_service</option></select>
              <button>Update</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require 'footer.php'; ?>
