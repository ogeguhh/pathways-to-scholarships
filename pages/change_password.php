<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Change Account Password
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

// Only authenticated users can change their passwords.

require_login();

$pdo = getDBConnection();

$user = current_user();

$userId = (int) $user['user_id'];

$mustChangePassword = (bool) $user['must_change_password'];

$error = '';

// Process password change submissions.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmation = $_POST['confirm_password'] ?? '';

    // Reject malformed submissions.

    if (
        !is_string($currentPassword) ||
        !is_string($newPassword) ||
        !is_string($confirmation)
    ) {
        http_response_code(400);
        exit('Invalid password information.');
    }

    // Validate CSRF protection.

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {

        http_response_code(403);
        exit('Invalid security token.');

    } elseif ($currentPassword === '') {

        $error = 'Enter your current password.';

    } elseif (
        strlen($newPassword) < 8 ||
        strlen($newPassword) > 72 ||
        str_contains($newPassword, "\0") ||
        !preg_match('/[A-Z]/', $newPassword) ||
        !preg_match('/[a-z]/', $newPassword) ||
        !preg_match('/[0-9]/', $newPassword) ||
        !preg_match('/[^a-zA-Z0-9]/', $newPassword)
    ) {

        $error = 'Your new password does not meet the strength requirements.';

    } elseif ($newPassword !== $confirmation) {

        $error = 'The new passwords do not match.';

    } else {

        try {

            $pdo->beginTransaction();

            // Lock the account during the password update.

            $stmt = $pdo->prepare(
                'SELECT
                    u.user_id,
                    u.full_name,
                    u.email,
                    u.password_hash,
                    u.account_status,
                    u.must_change_password,
                    r.role_name
                 FROM users u
                 JOIN roles r ON u.role_id = r.role_id
                 WHERE u.user_id = ?
                 FOR UPDATE'
            );

            $stmt->execute([$userId]);

            $account = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify account availability.

            if (
                !$account ||
                $account['account_status'] !== 'active' ||
                $account['role_name'] === 'Visitor'
            ) {
                throw new RuntimeException(
                    'Your account is unavailable.'
                );
            }

            // Verify the current password.

            if (
                empty($account['password_hash']) ||
                !password_verify(
                    $currentPassword,
                    $account['password_hash']
                )
            ) {
                throw new RuntimeException(
                    'Your current password is incorrect.'
                );
            }

            // Prevent reuse of the current password.

            if (password_verify(
                $newPassword,
                $account['password_hash']
            )) {
                throw new RuntimeException(
                    'Your new password must be different from your current password.'
                );
            }

            // Generate a secure password hash.

            $newPasswordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            // Update the password and clear the mandatory change flag.

            $stmt = $pdo->prepare(
                'UPDATE users
                 SET password_hash = ?,
                     must_change_password = 0
                 WHERE user_id = ?'
            );

            $stmt->execute([
                $newPasswordHash,
                $userId
            ]);

            // Record the operation without exposing credentials.

            $stmt = $pdo->prepare(
                'INSERT INTO audit_log
                    (
                        user_id,
                        action,
                        entity_type,
                        entity_id,
                        details
                    )
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $userId,
                'update',
                'user',
                $userId,
                json_encode([
                    'operation' => 'password_change',
                    'temporary_password_replaced' =>
                        (bool) $account['must_change_password']
                ], JSON_THROW_ON_ERROR)
            ]);

            $pdo->commit();

            // Refresh the authenticated session.

            $account['password_hash'] = $newPasswordHash;
            $account['must_change_password'] = 0;

            login_user($account);

            $_SESSION['profile_success'] =
                'Your password was changed successfully.';

            header('Location: /pages/profile.php');
            exit;

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception instanceof PDOException) {

                error_log($exception->getMessage());

                $error = 'Unable to change your password.';

            } elseif ($exception instanceof RuntimeException) {

                $error = $exception->getMessage();

            } else {

                error_log($exception->getMessage());

                $error = 'Unable to change your password.';
            }
        }
    }
}

$pageTitle = 'Change Password | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">
                        Account &bull; Privacy &bull; Security
                    </div>

                    <h1 class="mb-3">
                        Change Password
                    </h1>

                    <p class="mb-0">
                        Protect your Pathways to Scholarships
                        account by maintaining a strong and
                        secure password.
                    </p>

                    <?php if (!$mustChangePassword): ?>

                        <a href="/pages/profile.php"
                           class="btn btn-outline-light mt-4">

                            <i class="bi bi-arrow-left me-2"
                               aria-hidden="true"></i>

                            Back to Profile

                        </a>

                    <?php endif; ?>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi bi-shield-lock"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <!-- Mandatory password change notice -->

        <?php if ($mustChangePassword): ?>

            <div class="alert alert-warning mb-4"
                 role="alert">

                <div class="d-flex align-items-start gap-3">

                    <i class="bi bi-exclamation-triangle-fill fs-3"
                       aria-hidden="true"></i>

                    <div>

                        <h2 class="h5 fw-bold mb-2">
                            Password Change Required
                        </h2>

                        <p class="mb-0">
                            You are currently using a temporary
                            password. You must create a new
                            password before continuing to
                            your account.
                        </p>

                    </div>

                </div>

            </div>

        <?php endif; ?>


        <div class="row g-4">

            <!-- Password change form -->

            <div class="col-lg-8">

                <section class="card"
                         aria-labelledby="password-form-heading">

                    <div class="card-body p-4 p-lg-5">

                        <div class="d-flex align-items-center
                                    gap-3 mb-4">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi bi-lock fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <h2 id="password-form-heading"
                                    class="h3 mb-1">

                                    Update Your Password

                                </h2>

                                <p class="text-muted mb-0">
                                    Enter your current password
                                    and choose a new one.
                                </p>

                            </div>

                        </div>

                        <hr class="mb-4">


                        <!-- Error messages -->

                        <?php if ($error !== ''): ?>

                            <div class="alert alert-danger"
                                 role="alert">

                                <i class="bi bi-exclamation-circle me-2"
                                   aria-hidden="true"></i>

                                <?= e($error) ?>

                            </div>

                        <?php endif; ?>


                        <p class="small text-muted mb-4">
                            All fields are required.
                        </p>


                        <form method="POST"
                              action="/pages/change_password.php"
                              id="changePasswordForm">

                            <!-- CSRF token -->

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrf_token()) ?>"
                            >


                            <!-- Current password -->

                            <div class="mb-4">

                                <label
                                    for="current_password"
                                    class="form-label fw-semibold"
                                >

                                    <?= $mustChangePassword
                                        ? 'Current Temporary Password'
                                        : 'Current Password' ?>

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text
                                                 bg-light">

                                        <i class="bi bi-lock"
                                           aria-hidden="true"></i>

                                    </span>

                                    <input
                                        type="password"
                                        class="form-control"
                                        id="current_password"
                                        name="current_password"
                                        autocomplete="current-password"
                                        placeholder="Enter your current password"
                                        required
                                    >

                                </div>

                            </div>


                            <!-- New password -->

                            <div class="mb-3">

                                <label
                                    for="new_password"
                                    class="form-label fw-semibold"
                                >

                                    New Password

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text
                                                 bg-light">

                                        <i class="bi bi-shield-lock"
                                           aria-hidden="true"></i>

                                    </span>

                                    <input
                                        type="password"
                                        class="form-control"
                                        id="new_password"
                                        name="new_password"
                                        minlength="8"
                                        maxlength="72"
                                        autocomplete="new-password"
                                        placeholder="Create a new password"
                                        aria-describedby="passwordHelp"
                                        required
                                    >

                                </div>

                            </div>


                            <!-- Password requirements -->

                            <div id="passwordHelp"
                                 class="bg-light border rounded-3
                                        p-3 mb-4">

                                <p class="small fw-semibold mb-2">

                                    <i class="bi bi-shield-check me-2"
                                       aria-hidden="true"></i>

                                    Password Requirements

                                </p>

                                <div class="row g-2">

                                    <div class="col-sm-6">

                                        <ul class="small text-muted
                                                   mb-0 ps-3">

                                            <li>
                                                At least 8 characters
                                            </li>

                                            <li>
                                                One uppercase letter
                                            </li>

                                            <li>
                                                One lowercase letter
                                            </li>

                                        </ul>

                                    </div>

                                    <div class="col-sm-6">

                                        <ul class="small text-muted
                                                   mb-0 ps-3">

                                            <li>
                                                One number
                                            </li>

                                            <li>
                                                One special character
                                            </li>

                                            <li>
                                                Maximum 72 bytes
                                            </li>

                                        </ul>

                                    </div>

                                </div>

                                <p class="small text-muted mt-2 mb-0">

                                    Your new password must be
                                    different from your current
                                    password.

                                </p>

                            </div>


                            <!-- Confirm password -->

                            <div class="mb-4">

                                <label
                                    for="confirm_password"
                                    class="form-label fw-semibold"
                                >

                                    Confirm New Password

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text
                                                 bg-light">

                                        <i class="bi bi-lock-fill"
                                           aria-hidden="true"></i>

                                    </span>

                                    <input
                                        type="password"
                                        class="form-control"
                                        id="confirm_password"
                                        name="confirm_password"
                                        autocomplete="new-password"
                                        placeholder="Re-enter your new password"
                                        required
                                    >

                                </div>

                            </div>


                            <!-- Form actions -->

                            <div class="d-flex flex-column
                                        flex-sm-row gap-3">

                                <button
                                    type="submit"
                                    class="btn btn-success btn-lg"
                                >

                                    <i class="bi bi-shield-check me-2"
                                       aria-hidden="true"></i>

                                    Change Password

                                </button>

                                <?php if (!$mustChangePassword): ?>

                                    <a href="/pages/profile.php"
                                       class="btn btn-outline-secondary
                                              btn-lg">

                                        Cancel

                                    </a>

                                <?php endif; ?>

                            </div>

                        </form>

                    </div>

                </section>

            </div>


            <!-- Account security sidebar -->

            <aside class="col-lg-4"
                   aria-label="Account security information">

                <!-- Account information -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-person-circle fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">
                            Your Account
                        </h2>

                        <p class="small text-muted mb-1">
                            Account Name
                        </p>

                        <p class="fw-semibold text-break mb-3">

                            <?= e($user['full_name']) ?>

                        </p>

                        <p class="small text-muted mb-1">
                            Email Address
                        </p>

                        <p class="fw-semibold text-break mb-3">

                            <?= e($user['email']) ?>

                        </p>

                        <p class="small text-muted mb-1">
                            Account Role
                        </p>

                        <span class="badge bg-primary">

                            <?= e($user['role_name']) ?>

                        </span>

                    </div>

                </div>


                <!-- Security recommendations -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-shield-check fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">
                            Password Security Tips
                        </h2>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-check-circle text-success"
                               aria-hidden="true"></i>

                            <p class="small text-muted mb-0">

                                Use a unique password that you
                                do not use on other websites.

                            </p>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-check-circle text-success"
                               aria-hidden="true"></i>

                            <p class="small text-muted mb-0">

                                Avoid easily guessed information,
                                such as names or birthdays.

                            </p>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-check-circle text-success"
                               aria-hidden="true"></i>

                            <p class="small text-muted mb-0">

                                Never share your account password
                                with another person.

                            </p>

                        </div>

                        <div class="d-flex align-items-start gap-3">

                            <i class="bi bi-check-circle text-success"
                               aria-hidden="true"></i>

                            <p class="small text-muted mb-0">

                                Consider using a trusted password
                                manager to generate and store
                                strong passwords.

                            </p>

                        </div>

                    </div>

                </div>


                <!-- Security information -->

                <div class="card">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-lock-fill fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">
                            Protecting Your Account
                        </h2>

                        <p class="small text-muted mb-0">

                            Passwords are stored using secure
                            password hashing rather than
                            plain text. Password changes are
                            recorded in the system audit log
                            without recording your password.

                        </p>

                    </div>

                </div>

            </aside>

        </div>

    </div>

</main>


<script>

// Client-side password validation.

(() => {

    'use strict';

    const newPassword = document.getElementById(
        'new_password'
    );

    const confirmation = document.getElementById(
        'confirm_password'
    );

    const form = document.getElementById(
        'changePasswordForm'
    );

    if (!newPassword || !confirmation || !form) {
        return;
    }

    function validatePasswords() {

        const value = newPassword.value;

        const byteLength = new TextEncoder()
            .encode(value).length;

        const valid =
            byteLength >= 8 &&
            byteLength <= 72 &&
            !value.includes('\0') &&
            /[A-Z]/.test(value) &&
            /[a-z]/.test(value) &&
            /[0-9]/.test(value) &&
            /[^a-zA-Z0-9]/.test(value);

        newPassword.setCustomValidity(
            valid
                ? ''
                : 'Password does not meet the strength requirements.'
        );

        confirmation.setCustomValidity(
            value === confirmation.value
                ? ''
                : 'Passwords do not match.'
        );
    }

    newPassword.addEventListener(
        'input',
        validatePasswords
    );

    confirmation.addEventListener(
        'input',
        validatePasswords
    );

    form.addEventListener(
        'submit',
        function (event) {

            validatePasswords();

            if (!this.checkValidity()) {

                event.preventDefault();

                this.reportValidity();

            }
        }
    );

})();

</script>

<?php
require_once $projectRoot . '/includes/footer.php';
?>
