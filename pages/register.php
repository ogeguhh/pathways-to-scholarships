<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

ensure_session();
require_secure_auth_transport();

if (current_user_id() !== null) {
    header('Location: /pages/profiles.php', true, 303);
    exit;
}

$errors = [];
$fullName = '';
$email = '';
$roleName = 'Student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $roleName = (string) ($_POST['role_name'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form expired. Please try again.';
    }

    if ($fullName === '' || mb_strlen($fullName) > 150) {
        $errors[] = 'Enter a name of 1 to 150 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!in_array($roleName, ['Student', 'Parent'], true)) {
        $errors[] = 'Choose Student or Parent.';
    }

    if (strlen($password) < 12) {
        $errors[] = 'Password must be at least 12 characters.';
    }

    if (!hash_equals($password, $passwordConfirmation)) {
        $errors[] = 'The passwords do not match.';
    }

    if ($errors === []) {
        $pdo = getDBConnection();
        $roleStmt = $pdo->prepare(
            'SELECT role_id
             FROM roles
             WHERE role_name = :role_name'
        );
        $roleStmt->execute([':role_name' => $roleName]);
        $roleId = $roleStmt->fetchColumn();

        if ($roleId === false) {
            throw new RuntimeException('The selected account role is unavailable.');
        }

        $insert = $pdo->prepare(
            'INSERT INTO users
                (role_id, full_name, email, password_hash)
             VALUES
                (:role_id, :full_name, :email, :password_hash)'
        );

        try {
            $insert->execute([
                ':role_id' => (int) $roleId,
                ':full_name' => $fullName,
                ':email' => $email,
                ':password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
            ]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                $errors[] = 'An account already uses that email address.';
            } else {
                error_log('Account registration failed: ' . $error->getMessage());
                $errors[] = 'Your account could not be created. Please try again.';
            }
        }

        if ($errors === []) {
            sign_in_user((int) $pdo->lastInsertId(), $roleName, $fullName);
            header('Location: /pages/profiles.php', true, 303);
            exit;
        }
    }
}

$pageTitle = 'Create Account | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" style="max-width: 640px;" tabindex="-1">
    <h1 class="mb-4">Create a Family Account</h1>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="card card-body">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="full_name" class="form-label">Your name</label>
        <input id="full_name" name="full_name" class="form-control mb-3"
               maxlength="150" required value="<?= e($fullName) ?>">

        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" class="form-control mb-3"
               maxlength="255" required value="<?= e($email) ?>">

        <label for="role_name" class="form-label">Account type</label>
        <select id="role_name" name="role_name" class="form-select mb-3">
            <option value="Student" <?= $roleName === 'Student' ? 'selected' : '' ?>>
                Student
            </option>
            <option value="Parent" <?= $roleName === 'Parent' ? 'selected' : '' ?>>
                Parent or guardian
            </option>
        </select>

        <label for="password" class="form-label">Password</label>
        <input id="password" name="password" type="password"
               class="form-control mb-3" minlength="12" required
               autocomplete="new-password">

        <label for="password_confirmation" class="form-label">
            Confirm password
        </label>
        <input id="password_confirmation" name="password_confirmation"
               type="password" class="form-control mb-3" minlength="12"
               required autocomplete="new-password">

        <button class="btn btn-primary" type="submit">Create account</button>
        <p class="mt-3 mb-0">
            Already registered? <a href="/pages/login.php">Sign in</a>.
        </p>
    </form>
</main>

<?php require_once $projectRoot . '/includes/footer.php'; ?>
