<?php
require 'header.php';

$fields = ['first_name', 'last_name', 'email', 'phone', 'country', 'address', 'license_no'];
$form = array_fill_keys($fields, '');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) $form[$field] = trim($_POST[$field] ?? '');
    try {
        register_customer($db, $form, $_POST['password'] ?? '');
        flash('Account created. You can log in now.');
        redirect('login.php');
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<div class="card auth wide">
  <h1>Create an account</h1>
  <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="formgrid">
    <label>First name * <input name="first_name" value="<?= e($form['first_name']) ?>" required></label>
    <label>Last name * <input name="last_name" value="<?= e($form['last_name']) ?>" required></label>
    <label>Email * <input type="email" name="email" value="<?= e($form['email']) ?>" required></label>
    <label>Password * (at least 6 characters) <input type="password" name="password" required></label>
    <label>Phone * <input name="phone" value="<?= e($form['phone']) ?>" required></label>
    <label>Country * <input name="country" value="<?= e($form['country']) ?>" required></label>
    <label>Address <input name="address" value="<?= e($form['address']) ?>"></label>
    <label>Driving license no. * <input name="license_no" value="<?= e($form['license_no']) ?>" required></label>
    <button class="primary">Create account</button>
  </form>
  <p class="hint">Already registered? <a href="login.php">Log in</a>.</p>
</div>
<?php require 'footer.php'; ?>
