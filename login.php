<?php
require 'header.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = check_login($db, $_POST['email'], $_POST['password']);
    if ($user) {
        $_SESSION['user'] = ['customer_id' => $user['customer_id'], 'first_name' => $user['first_name'], 'role' => $user['role']];
        redirect($user['role'] === 'staff' ? 'staff_reservations.php' : 'index.php');
    }
    $error = 'Wrong email or password. Check both and try again.';
}
?>
<div class="card auth">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <label>Email <input type="email" name="email" required autofocus></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="primary">Log in</button>
  </form>
  <p class="hint">
    New here? <a href="register.php">Create an account</a>.<br>
    Demo customer: ahmed.hassan@example.com / pass1234<br>
    Demo staff: admin@carrental.com / admin123
  </p>
</div>
<?php require 'footer.php'; ?>
