<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (current_user($pdo)) redirect('dashboard.php');

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif ($pass === '') {
        $errors[] = 'Password is required.';
    } else {
        $s = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $s->execute([$email]);
        $u = $s->fetch();

        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $u['id'];
            redirect('dashboard.php');
        }

        $errors[] = 'Invalid email or password.';
    }
}

require_once 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card p-4">
            <h3 class="fw-bold">Login</h3>
            <p class="small-muted">Access your expense groups.</p>
            <?php if ($errors): ?>
                <div class="alert alert-danger"><strong>Please fix this:</strong><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?=e($err)?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" autocomplete="off" novalidate>
                <label class="form-label">Email</label>
                <input class="form-control mb-3" type="email" name="email" value="<?=e($email)?>" required>

                <label class="form-label">Password</label>
                <input class="form-control mb-3" type="password" name="password" required>

                <button class="btn btn-primary w-100">Login</button>
            </form>
            <p class="mt-3 mb-0">No account? <a href="register.php">Register</a></p>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
