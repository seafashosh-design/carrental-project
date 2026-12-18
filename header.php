<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Car Rental System</title>
  <link rel="stylesheet" href="style.css">
  <script>
    // Apply the saved theme (or the computer's theme) before the page is drawn
    (function () {
      var saved = localStorage.getItem('theme');
      var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
      document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    })();
  </script>
</head>
<body>

<nav>
  <a class="brand" href="index.php"><span class="plate">CR</span> Car Rental</a>
  <a href="index.php">Search cars</a>
  <?php if (is_staff()): ?>
    <a href="staff_reservations.php">Reservation desk</a>
    <a href="staff_cars.php">Manage cars</a>
    <a href="reports.php">Reports</a>
  <?php elseif (is_logged_in()): ?>
    <a href="my_reservations.php">My reservations</a>
  <?php endif; ?>

  <span class="right">
    <button type="button" class="theme-btn" id="theme-btn" aria-label="Switch between light and dark mode">
      <span class="when-light">&#9790; Dark</span><span class="when-dark">&#9788; Light</span>
    </button>
    <?php if (is_logged_in()): ?>
      <span><?= e($_SESSION['user']['first_name']) ?><?= is_staff() ? ' (staff)' : '' ?></span>
      <a href="logout.php">Log out</a>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </span>
</nav>

<script>
  // Light / dark switch: remember the choice in the browser
  document.getElementById('theme-btn').addEventListener('click', function () {
    var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
  });
</script>

<main>
<?php if (!empty($_SESSION['flash'])): [$message, $type] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="msg <?= e($type) ?>"><?= e($message) ?></div>
<?php endif; ?>
