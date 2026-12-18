<?php
require 'header.php';
require_staff();

// ---------- read the form ----------
$today  = get_today($db);
$report = (int)($_GET['r'] ?? 1);
$from   = $_GET['from'] ?? date('Y-m-d', strtotime("$today -30 days"));
$to     = $_GET['to']   ?? $today;
$day    = $_GET['day']  ?? $today;

$customers = $db->query("SELECT customer_id, CONCAT(first_name, ' ', last_name) AS name FROM Customer WHERE role = 'customer' ORDER BY name")->fetchAll();
$customer_id = (int)($_GET['customer_id'] ?? $customers[0]['customer_id']);

// ---------- run the chosen report ----------
if ($report === 1) {
    $title = 'All reservations within a period';
    $rows  = report_reservations($db, $from, $to);
} elseif ($report === 2) {
    $title = 'Status of all cars on ' . $day;
    $rows  = report_car_status($db, $day);
} elseif ($report === 3) {
    $title = 'All reservations of a customer';
    $rows  = report_customer_reservations($db, $customer_id);
} else {
    $title = 'Daily payments within a period';
    $rows  = report_daily_payments($db, $from, $to);
}
?>
<h1>Reports</h1>

<div class="card">
  <form method="get" class="formgrid">
    <label>Report
      <select name="r" onchange="this.form.submit()">
        <option value="1" <?= $report == 1 ? 'selected' : '' ?>>1. Reservations within a period</option>
        <option value="2" <?= $report == 2 ? 'selected' : '' ?>>2. Status of all cars on a day</option>
        <option value="3" <?= $report == 3 ? 'selected' : '' ?>>3. Reservations of a customer</option>
        <option value="4" <?= $report == 4 ? 'selected' : '' ?>>4. Daily payments within a period</option>
      </select>
    </label>

    <?php if ($report == 1 || $report == 4): ?>
      <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
      <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
    <?php elseif ($report == 2): ?>
      <label>Day <input type="date" name="day" value="<?= e($day) ?>"></label>
    <?php else: ?>
      <label>Customer
        <select name="customer_id">
          <?php foreach ($customers as $c): ?>
            <option value="<?= $c['customer_id'] ?>" <?= $c['customer_id'] == $customer_id ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>
    <button class="primary">Run report</button>
  </form>
</div>

<h2><?= e($title) ?></h2>
<div class="stat"><b><?= count($rows) ?></b> row(s)</div>
<?php if ($report == 4 && $rows): ?>
  <div class="stat">Total paid: <b>$<?= number_format(array_sum(array_column($rows, 'total_paid')), 2) ?></b></div>
<?php endif; ?>

<div class="table-wrap">
  <table>
    <?php if ($rows): ?>
      <tr><?php foreach (array_keys($rows[0]) as $heading): ?><th><?= e($heading) ?></th><?php endforeach; ?></tr>
      <?php foreach ($rows as $row): ?>
        <tr><?php foreach ($row as $value): ?><td><?= e($value) ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </table>
</div>
<?php require 'footer.php'; ?>
