<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Account Profile
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

// All registered roles can access their own profile.

require_login();

$pdo = getDBConnection();

$user = current_user();

$userId = (int) $user['user_id'];

$fullName = $user['full_name'];
$email = $user['email'];

$error = '';

$success = $_SESSION['profile_success'] ?? '';

unset($_SESSION['profile_success']);

// Process profile updates.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedName = $_POST['full_name'] ?? '';
    $submittedEmail = $_POST['email'] ?? '';

    // Reject malformed submissions.

    if (!is_string($submittedName) ||
        !is_string($submittedEmail)) {

        http_response_code(400);
        exit('Invalid profile information.');
    }

    $fullName = trim($submittedName);
    $email = strtolower(trim($submittedEmail));

    // Validate CSRF protection.

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {

        http_response_code(403);
        exit('Invalid security token.');

    } elseif ($fullName === '' || mb_strlen($fullName) > 150) {

        $error = 'Enter a valid full name.';

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 255
    ) {

        $error = 'Enter a valid email address.';

    } else {

        try {

            $pdo->beginTransaction();

            // Lock the authenticated user's record.

            $stmt = $pdo->prepare(
                'SELECT
                    full_name,
                    email,
                    account_status,
                    must_change_password
                 FROM users
                 WHERE user_id = ?
                 FOR UPDATE'
            );

            $stmt->execute([$userId]);

            $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verify account availability.

            if (
                !$existingUser ||
                $existingUser['account_status'] !== 'active'
            ) {
                throw new RuntimeException(
                    'Your account is unavailable.'
                );
            }

            // Enforce mandatory password changes.

            if ($existingUser['must_change_password']) {
                throw new RuntimeException(
                    'Change your temporary password before updating your profile.'
                );
            }

            // Prevent duplicate email addresses.

            $stmt = $pdo->prepare(
                'SELECT user_id
                 FROM users
                 WHERE email = ?
                   AND user_id <> ?'
            );

            $stmt->execute([
                $email,
                $userId
            ]);

            if ($stmt->fetchColumn() !== false) {
                throw new RuntimeException(
                    'An account with this email already exists.'
                );
            }

            // Update only the authenticated user's account.

            $stmt = $pdo->prepare(
                'UPDATE users
                 SET full_name = ?,
                     email = ?
                 WHERE user_id = ?'
            );

            $stmt->execute([
                $fullName,
                $email,
                $userId
            ]);

            // Record profile changes in the audit log.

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
                    'operation' => 'profile_update',
                    'before' => [
                        'full_name' => $existingUser['full_name'],
                        'email' => $existingUser['email']
                    ],
                    'after' => [
                        'full_name' => $fullName,
                        'email' => $email
                    ]
                ], JSON_THROW_ON_ERROR)
            ]);

            $pdo->commit();

            // Synchronize the authenticated session.

            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;

            $_SESSION['profile_success'] =
                'Your profile was updated successfully.';

            header('Location: /pages/profile.php');
            exit;

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception instanceof PDOException) {

                error_log($exception->getMessage());

                $error =
                    (int) ($exception->errorInfo[1] ?? 0) === 1062
                    ? 'An account with this email already exists.'
                    : 'Unable to update your profile.';

            } elseif ($exception instanceof RuntimeException) {

                $error = $exception->getMessage();

            } else {

                error_log($exception->getMessage());

                $error = 'Unable to update your profile.';
            }
        }
    }
}

// Prepare account display information.

$mustChangePassword = (bool) $user['must_change_password'];

$accountRole = (string) $user['role_name'];

$accountStatus = (string) $user['account_status'];

$statusClass = $accountStatus === 'active'
    ? 'bg-success'
    : 'bg-secondary';

$roleIcon = match ($accountRole) {
    'Student' => 'bi-mortarboard',
    'Parent' => 'bi-people',
    'Administrator' => 'bi-shield-check',
    'Super-admin' => 'bi-shield-lock',
    default => 'bi-person-circle'
};

$pageTitle = 'My Profile | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Account hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">
                        Account &bull; Personal Information &bull; Security
                    </div>

                    <h1 class="mb-3">
                        My Profile
                    </h1>

                    <p class="mb-3">

                        Welcome, <?= e($user['full_name']) ?>.
                        View and manage your Pathways to
                        Scholarships account information.

                    </p>

                    <div class="d-flex flex-wrap gap-2">

                        <span class="badge bg-light text-dark
                                     rounded-pill px-3 py-2">

                            <i class="bi <?= e($roleIcon) ?> me-1"
                               aria-hidden="true"></i>

                            <?= e($accountRole) ?>

                        </span>

                        <span class="badge <?= e($statusClass) ?>
                                     rounded-pill px-3 py-2">

                            <?= e(ucfirst($accountStatus)) ?>

                        </span>

                    </div>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi bi-person-circle"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <!-- Success message -->

        <?php if ($success !== ''): ?>

            <div class="alert alert-success mb-4"
                 role="status">

                <i class="bi bi-check-circle-fill me-2"
                   aria-hidden="true"></i>

                <?= e($success) ?>

            </div>

        <?php endif; ?>


        <!-- Error message -->

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger mb-4"
                 role="alert">

                <i class="bi bi-exclamation-circle me-2"
                   aria-hidden="true"></i>

                <?= e($error) ?>

            </div>

        <?php endif; ?>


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

                        <p class="mb-3">

                            You must replace your temporary
                            password before updating your
                            account information.

                        </p>

                        <a href="/pages/change_password.php"
                           class="btn btn-dark">

                            Change Password

                        </a>

                    </div>

                </div>

            </div>

        <?php endif; ?>


        <div class="row g-4">

            <!-- Main profile content -->

            <div class="col-lg-8">


                <!-- Personal information -->

                <section class="card mb-4"
                         aria-labelledby="personal-information-heading">

                    <div class="card-body p-4 p-lg-5">

                        <div class="d-flex align-items-center
                                    gap-3 mb-4">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi bi-person-vcard fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <h2 id="personal-information-heading"
                                    class="h3 mb-1">

                                    Personal Information

                                </h2>

                                <p class="text-muted mb-0">

                                    Manage your name and
                                    account email address.

                                </p>

                            </div>

                        </div>

                        <hr class="mb-4">


                        <form method="POST"
                              action="/pages/profile.php">

                            <!-- CSRF protection -->

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrf_token()) ?>"
                            >


                            <!-- Full name -->

                            <div class="mb-4">

                                <label for="full_name"
                                       class="form-label fw-semibold">

                                    Full Name

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text
                                                 bg-light">

                                        <i class="bi bi-person"
                                           aria-hidden="true"></i>

                                    </span>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="full_name"
                                        name="full_name"
                                        value="<?= e($fullName) ?>"
                                        maxlength="150"
                                        autocomplete="name"
                                        required
                                        <?= $mustChangePassword
                                            ? 'readonly' : '' ?>
                                    >

                                </div>

                            </div>


                            <!-- Email address -->

                            <div class="mb-4">

                                <label for="email"
                                       class="form-label fw-semibold">

                                    Email Address

                                </label>

                                <div class="input-group">

                                    <span class="input-group-text
                                                 bg-light">

                                        <i class="bi bi-envelope"
                                           aria-hidden="true"></i>

                                    </span>

                                    <input
                                        type="email"
                                        class="form-control"
                                        id="email"
                                        name="email"
                                        value="<?= e($email) ?>"
                                        maxlength="255"
                                        autocomplete="email"
                                        aria-describedby="emailHelp"
                                        required
                                        <?= $mustChangePassword
                                            ? 'readonly' : '' ?>
                                    >

                                </div>

                                <div id="emailHelp"
                                     class="form-text">

                                    This email address is used
                                    to sign in to your account.

                                </div>

                            </div>


                            <!-- Read-only account permissions -->

                            <div class="row g-3 mb-4">

                                <div class="col-md-6">

                                    <label for="account_role"
                                           class="form-label
                                                  fw-semibold">

                                        Account Role

                                    </label>

                                    <input
                                        type="text"
                                        class="form-control bg-light"
                                        id="account_role"
                                        value="<?= e($accountRole) ?>"
                                        readonly
                                    >

                                </div>

                                <div class="col-md-6">

                                    <label for="account_status"
                                           class="form-label
                                                  fw-semibold">

                                        Account Status

                                    </label>

                                    <input
                                        type="text"
                                        class="form-control bg-light"
                                        id="account_status"
                                        value="<?= e(ucfirst($accountStatus)) ?>"
                                        readonly
                                    >

                                </div>

                            </div>


                            <!-- Account permission notice -->

                            <div class="bg-light border rounded-3
                                        p-3 mb-4">

                                <div class="d-flex align-items-start
                                            gap-2">

                                    <i class="bi bi-info-circle
                                              text-primary"
                                       aria-hidden="true"></i>

                                    <p class="small text-muted mb-0">

                                        Your account role and status
                                        are managed by authorized
                                        administrators and cannot
                                        be changed from this page.

                                    </p>

                                </div>

                            </div>


                            <!-- Form actions -->

                            <div class="d-flex flex-column
                                        flex-sm-row gap-3">

                                <button
                                    type="submit"
                                    class="btn btn-success btn-lg"
                                    <?= $mustChangePassword
                                        ? 'disabled' : '' ?>
                                >

                                    <i class="bi bi-check-circle me-2"
                                       aria-hidden="true"></i>

                                    Save Changes

                                </button>

                                <?php if (!$mustChangePassword): ?>

                                    <a href="/pages/profile.php"
                                       class="btn btn-outline-secondary
                                              btn-lg">

                                        Reset Changes

                                    </a>

                                <?php endif; ?>

                            </div>

                        </form>

                    </div>

                </section>


                <!-- Account security -->

                <section class="card"
                         aria-labelledby="account-security-heading">

                    <div class="card-body p-4 p-lg-5">

                        <div class="d-flex align-items-center
                                    gap-3 mb-4">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi bi-shield-lock fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <h2 id="account-security-heading"
                                    class="h3 mb-1">

                                    Account Security

                                </h2>

                                <p class="text-muted mb-0">

                                    Manage your password and
                                    protect your account.

                                </p>

                            </div>

                        </div>

                        <hr class="mb-4">

                        <div class="d-flex flex-column
                                    flex-md-row
                                    align-items-md-center
                                    justify-content-between
                                    gap-3">

                            <div>

                                <h3 class="h5 mb-2">
                                    Password
                                </h3>

                                <p class="text-muted mb-0">

                                    Keep your account secure
                                    by using a strong and
                                    unique password.

                                </p>

                            </div>

                            <a href="/pages/change_password.php"
                               class="btn btn-outline-primary
                                      flex-shrink-0">

                                <i class="bi bi-key me-2"
                                   aria-hidden="true"></i>

                                Change Password

                            </a>

                        </div>

                    </div>

                </section>

            </div>


            <!-- Account overview sidebar -->

            <aside class="col-lg-4"
                   aria-label="Account overview and assistance">


                <!-- Account summary -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="text-center mb-4">

                            <div class="stat-icon mx-auto mb-3"
                                 style="width: 80px;
                                        height: 80px;">

                                <i class="bi <?= e($roleIcon) ?> fs-1"
                                   aria-hidden="true"></i>

                            </div>

                            <h2 class="h5 text-break mb-2">

                                <?= e($user['full_name']) ?>

                            </h2>

                            <span class="badge bg-primary
                                         rounded-pill px-3 py-2">

                                <?= e($accountRole) ?>

                            </span>

                        </div>

                        <hr>

                        <h3 class="h6 mb-3">
                            Account Overview
                        </h3>

                        <dl class="mb-0">

                            <dt class="small text-muted fw-normal">

                                Email Address

                            </dt>

                            <dd class="fw-semibold text-break mb-3">

                                <?= e($user['email']) ?>

                            </dd>


                            <dt class="small text-muted fw-normal">

                                Account Type

                            </dt>

                            <dd class="fw-semibold mb-3">

                                <?= e($accountRole) ?>

                            </dd>


                            <dt class="small text-muted fw-normal">

                                Account Status

                            </dt>

                            <dd class="mb-0">

                                <span class="badge
                                             <?= e($statusClass) ?>">

                                    <?= e(ucfirst($accountStatus)) ?>

                                </span>

                            </dd>

                        </dl>

                    </div>

                </div>


                <!-- Account protection -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-shield-check fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">
                            Account Protection
                        </h2>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-check-circle text-success"
                               aria-hidden="true"></i>

                            <div>

                                <p class="small fw-semibold mb-1">

                                    Password Protection

                                </p>

                                <p class="small text-muted mb-0">

                                    Your password is stored
                                    as a secure hash.

                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-check-circle text-success"
                               aria-hidden="true"></i>

                            <div>

                                <p class="small fw-semibold mb-1">

                                    Account Permissions

                                </p>

                                <p class="small text-muted mb-0">

                                    Access is controlled by
                                    your assigned account role.

                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start gap-3">

                            <i class="bi bi-check-circle text-success"
                               aria-hidden="true"></i>

                            <div>

                                <p class="small fw-semibold mb-1">

                                    Activity Logging

                                </p>

                                <p class="small text-muted mb-0">

                                    Profile updates and password
                                    changes are recorded in
                                    the system audit log.

                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- Account assistance -->

                <?php if (!$mustChangePassword): ?>

                    <div class="card">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-headset fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h2 class="h5">
                                Need Assistance?
                            </h2>

                            <p class="small text-muted">

                                Find answers to common questions
                                or contact us for assistance
                                with your account.

                            </p>

                            <div class="d-grid gap-2">

                                <a href="/pages/faq.php"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-question-circle me-2"
                                       aria-hidden="true"></i>

                                    View FAQ

                                </a>

                                <a href="/pages/contact.php"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-envelope me-2"
                                       aria-hidden="true"></i>

                                    Contact Us

                                </a>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

            </aside>

        </div>

    </div>

</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>
