<?php
require 'header.php';

// ---------- read the search form ----------
$today  = get_today($db);
$pickup = $_GET['pickup'] ?? date('Y-m-d', strtotime("$today +1 day"));
$return = $_GET['ret']    ?? date('Y-m-d', strtotime("$today +4 days"));
$offices = get_offices($db);

$error = '';
$cars  = [];
if ($return < $pickup)      $error = 'The return date cannot be before the pickup date.';
elseif ($pickup < $today)   $error = 'The pickup date cannot be in the past.';
else                        $cars = find_available_cars($db, $pickup, $return, $_GET);

$days = max(1, count_days($pickup, $return));
$extra_filters_used = count(array_filter(array_diff_key($_GET, ['pickup' => 1, 'ret' => 1, 'office_id' => 1]), 'strlen')) > 0;

// Prints <option> tags for a filter drop-down
function filter_options($db, $column) {
    $selected = $_GET[$column] ?? '';
    echo '<option value="">Any</option>';
    foreach (get_car_values($db, $column) as $value) {
        echo '<option' . ($value == $selected ? ' selected' : '') . '>' . e($value) . '</option>';
    }
}
?>

<!-- ============ search form ============ -->
<section class="hero">
  <h1>Find a car for your dates</h1>
  <p>Choose your dates and pickup office, then narrow the list down by any car spec.</p>

  <form method="get">
    <div class="row">
      <label>Pickup date <input type="date" name="pickup" value="<?= e($pickup) ?>" min="<?= e($today) ?>"></label>
      <label>Return date <input type="date" name="ret" value="<?= e($return) ?>" min="<?= e($today) ?>"></label>
      <label>Pickup office
        <select name="office_id">
          <option value="">Any office</option>
          <?php foreach ($offices as $o): ?>
            <option value="<?= $o['office_id'] ?>" <?= ($_GET['office_id'] ?? '') == $o['office_id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="primary">Search cars</button>
    </div>

    <details class="more" <?= $extra_filters_used ? 'open' : '' ?>>
      <summary>More filters</summary>
      <div class="row">
        <label>Brand        <select name="brand"><?php filter_options($db, 'brand'); ?></select></label>
        <label>Model        <select name="model"><?php filter_options($db, 'model'); ?></select></label>
        <label>Body type    <select name="body_type"><?php filter_options($db, 'body_type'); ?></select></label>
        <label>Color        <select name="color"><?php filter_options($db, 'color'); ?></select></label>
        <label>Transmission <select name="transmission"><?php filter_options($db, 'transmission'); ?></select></label>
        <label>Fuel         <select name="fuel_type"><?php filter_options($db, 'fuel_type'); ?></select></label>
        <label>Minimum seats <input type="number" name="seats" min="1" value="<?= e($_GET['seats'] ?? '') ?>"></label>
        <label>Maximum price per day <input type="number" name="max_rate" min="1" value="<?= e($_GET['max_rate'] ?? '') ?>"></label>
        <label>Year from <input type="number" name="year_from" value="<?= e($_GET['year_from'] ?? '') ?>"></label>
      </div>
    </details>
  </form>
</section>

<!-- ============ results ============ -->
<?php if ($error): ?>
  <div class="msg err"><?= e($error) ?></div>

<?php else: ?>
  <div class="result-head">
    <h2><?= count($cars) ?> car<?= count($cars) == 1 ? '' : 's' ?> available</h2>
    <span><?= e(date('j M', strtotime($pickup))) ?> to <?= e(date('j M Y', strtotime($return))) ?>, <?= $days ?> day<?= $days == 1 ? '' : 's' ?></span>
  </div>

  <?php if (!$cars): ?>
    <div class="empty">No cars match these dates and filters. Try other dates or remove a filter.</div>
  <?php endif; ?>

  <div class="cars">
  <?php foreach ($cars as $car): ?>
    <article class="car">
      <div class="art">
        <?php
        $plate = $car['plate_id'];
        $src = "img/cars/$plate.png";
        if (file_exists(__DIR__ . "/$src")) {
            echo '<img src="' . e($src) . '" alt="Car ' . e($plate) . '" class="car-image">';
        } else {
            echo car_svg($car['body_type'], $car['color']);
        }
        ?>
        <?= plate_badge($car['plate_id']) ?>
        <span class="where"><?= e($car['office_city']) ?></span>
        <span class="car-status-badge <?= $car['status'] ?>"><?= ucfirst($car['status']) ?></span>
      </div>

      <div class="info">
        <h3><?= brand_icon($car['brand']) ?> <?= e($car['brand'] . ' ' . $car['model']) ?> <small><?= $car['year'] ?></small></h3>
        <div class="chips">
          <span><?= e($car['transmission']) ?></span><span><?= e($car['fuel_type']) ?></span>
          <span><?= $car['seats'] ?> seats</span><span><?= e($car['color']) ?></span><span><?= e($car['body_type']) ?></span>
        </div>

        <div class="buy">
          <div class="price">$<?= number_format($car['daily_rate'], 0) ?> <small>per day</small></div>
          <div class="total">$<?= number_format($car['daily_rate'] * $days, 2) ?> for <?= $days ?> day<?= $days == 1 ? '' : 's' ?></div>
          <form method="post" action="reserve.php">
            <input type="hidden" name="plate_id" value="<?= e($car['plate_id']) ?>">
            <input type="hidden" name="pickup" value="<?= e($pickup) ?>">
            <input type="hidden" name="ret" value="<?= e($return) ?>">
            <button class="primary">Reserve this car</button>
          </form>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require 'footer.php'; ?>