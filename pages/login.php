<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

ensure_session();
require_secure_auth_transport();

if (current_user_id() !== null) {
    $destination = in_array(
        current_user_role(),
        ['Administrator', 'Super-admin'],
        true
    )
        ? '/admin/dashboard.php'
        : '/pages/profiles.php';
    header('Location: ' . $destination, true, 303);
    exit;
}

$errorMessage = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Your form expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $errorMessage = 'Enter your email and password.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare(
            'SELECT
                u.user_id,
                u.full_name,
                u.password_hash,
                u.account_status,
                r.role_name
             FROM users u
             JOIN roles r ON r.role_id = u.role_id
             WHERE u.email = :email'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (
            $user === false ||
            $user['password_hash'] === null ||
            !password_verify($password, $user['password_hash']) ||
            $user['account_status'] !== 'active' ||
            !in_array(
                $user['role_name'],
                ['Student', 'Parent', 'Administrator', 'Super-admin'],
                true
            )
        ) {
            $errorMessage = 'Email or password is incorrect.';
        } else {
            sign_in_user(
                (int) $user['user_id'],
                $user['role_name'],
                $user['full_name']
            );
            $destination = in_array(
                $user['role_name'],
                ['Administrator', 'Super-admin'],
                true
            )
                ? '/admin/dashboard.php'
                : '/pages/profiles.php';
            header('Location: ' . $destination, true, 303);
            exit;
        }
    }
}

$pageTitle = 'Sign In | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" style="max-width: 560px;" tabindex="-1">
    <h1 class="mb-4">Sign In</h1>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= e($errorMessage) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="card card-body">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" class="form-control mb-3"
               required autocomplete="username" value="<?= e($email) ?>">

        <label for="password" class="form-label">Password</label>
        <input id="password" name="password" type="password"
               class="form-control mb-3" required autocomplete="current-password">

        <button class="btn btn-primary" type="submit">Sign in</button>
        <p class="mt-3 mb-0">
            New here? <a href="/pages/register.php">Create an account</a>.
        </p>
    </form>
</main>

<?php require_once $projectRoot . '/includes/footer.php'; ?>
