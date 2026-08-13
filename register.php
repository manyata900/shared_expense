<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (current_user($pdo)) redirect('dashboard.php');

$errors = [];
$form = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim($_POST['name'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($form['name'] === '') $errors[] = 'Full name is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $confirm) $errors[] = 'Password and confirm password must match.';

    if (!$errors) {
        try {
            $s = $pdo->prepare('INSERT INTO users(name, email, password_hash) VALUES(?, ?, ?)');
            $s->execute([$form['name'], $form['email'], password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Registration successful. Please login.');
            redirect('login.php');
        } catch (PDOException $e) {
            $errors[] = 'This email is already registered.';
        }
    }
}

require_once 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card p-4">
            <h3 class="fw-bold">Create Account</h3>
            <p class="small-muted">Register to create groups and split expenses.</p>
            <?php if ($errors): ?>
                <div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" autocomplete="off" novalidate>
                <label class="form-label">Full Name</label>
                <input class="form-control mb-3" name="name" value="<?=e($form['name'])?>" required>

                <label class="form-label">Email</label>
                <input class="form-control mb-3" type="email" name="email" value="<?=e($form['email'])?>" required>

                <label class="form-label">Password</label>
                <input class="form-control mb-3" type="password" name="password" minlength="6" required>

                <label class="form-label">Confirm Password</label>
                <input class="form-control mb-3" type="password" name="confirm" required>

                <button class="btn btn-primary w-100">Register</button>
            </form>
            <p class="mt-3 mb-0">Already have an account? <a href="login.php">Login</a></p>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
