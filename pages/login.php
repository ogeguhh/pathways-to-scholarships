<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Login Page
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

ensure_session();

$pdo = getDBConnection();

$pageTitle = 'Login | Pathways to Scholarships';

$error = '';
$email = '';

// Redirect users who are already authenticated.

$authenticatedUser = current_user();

if ($authenticatedUser) {

    enforce_password_change($authenticatedUser);

    header('Location: /');
    exit;
}

// Process submitted login credentials.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    // Verify CSRF protection.

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {

        $error = 'Invalid form submission. Please try again.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === '') {

        $error = 'Enter a valid email address and password.';

    } else {

        // Retrieve the account and its assigned role.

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
             WHERE u.email = ?
             LIMIT 1'
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify account status, role, and password.

        if (
            $user &&
            $user['account_status'] === 'active' &&
            $user['role_name'] !== 'Visitor' &&
            !empty($user['password_hash']) &&
            password_verify($password, $user['password_hash'])
        ) {

            login_user($user);

            // Record successful authentication.
            try {
                $auditStmt = $pdo->prepare(
                    'INSERT INTO audit_log
                        (user_id, action, entity_type, entity_id, details)
                     VALUES (?, ?, ?, ?, ?)'
                );

                $auditStmt->execute([
                    (int) $user['user_id'],
                    'LOGIN_SUCCESS',
                    'user',
                    (int) $user['user_id'],
                    json_encode([
                        'role' => $user['role_name']
                    ], JSON_THROW_ON_ERROR)
                ]);
            } catch (Throwable $auditError) {
                error_log('Unable to record successful login audit.');
            }


            if ($user['must_change_password']) {

                header('Location: /pages/change_password.php');

            } else {

                header('Location: /');

            }

            exit;

        } else {

            // Generic error prevents account enumeration.

            $error = 'Invalid email or password, or account unavailable.';
        }
    }
}

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5">

    <div class="row justify-content-center">

        <div class="col-xl-10">

            <div class="card overflow-hidden">

                <div class="row g-0">

                    <!-- Branded welcome panel -->

                    <div class="col-lg-5 d-none d-lg-flex">

                        <div class="d-flex flex-column
                                    justify-content-center
                                    w-100 p-5 text-white"
                             style="background: linear-gradient(
                                 145deg, #142d4e, #0c2039
                             );">

                            <img
                                src="/assets/images/favicon.svg"
                                alt=""
                                width="75"
                                height="75"
                                class="mb-4"
                            >

                            <div class="small fw-bold mb-3"
                                 style="color: #99f6e4;
                                        letter-spacing: 1.5px;">

                                PATHWAYS TO SCHOLARSHIPS

                            </div>

                            <h2 class="display-6 fw-bold
                                       text-white mb-3">

                                Your Future Starts Here.

                            </h2>

                            <p class="mb-5"
                               style="color: #dce6f3;">

                                Discover educational funding
                                opportunities and take the next
                                step toward your academic goals.

                            </p>

                            <!-- Account benefits -->

                            <div class="d-flex align-items-start
                                        gap-3 mb-4">

                                <i class="bi bi-person-check fs-4"
                                   style="color: #99f6e4;"
                                   aria-hidden="true"></i>

                                <div>

                                    <h3 class="h6 text-white mb-1">
                                        Personalized Matches
                                    </h3>

                                    <p class="small mb-0"
                                       style="color: #dce6f3;">

                                        Explore scholarships relevant
                                        to your student profile.

                                    </p>

                                </div>

                            </div>

                            <div class="d-flex align-items-start
                                        gap-3 mb-4">

                                <i class="bi bi-bookmark-check fs-4"
                                   style="color: #99f6e4;"
                                   aria-hidden="true"></i>

                                <div>

                                    <h3 class="h6 text-white mb-1">
                                        Saved Scholarships
                                    </h3>

                                    <p class="small mb-0"
                                       style="color: #dce6f3;">

                                        Keep track of opportunities
                                        you want to revisit.

                                    </p>

                                </div>

                            </div>

                            <div class="d-flex align-items-start gap-3">

                                <i class="bi bi-calendar-event fs-4"
                                   style="color: #99f6e4;"
                                   aria-hidden="true"></i>

                                <div>

                                    <h3 class="h6 text-white mb-1">
                                        Upcoming Deadlines
                                    </h3>

                                    <p class="small mb-0"
                                       style="color: #dce6f3;">

                                        Stay informed about important
                                        scholarship application dates.

                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- Login form -->

                    <div class="col-lg-7">

                        <div class="card-body p-4 p-md-5">

                            <!-- Project branding -->

                            <img
                                src="/assets/images/logo.svg"
                                alt="Pathways to Scholarships"
                                class="img-fluid mb-4"
                                style="max-width: 260px;"
                            >

                            <div class="stat-icon mb-3">

                                <i class="bi bi-person-circle fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h1 class="h2 mb-2">
                                Welcome Back
                            </h1>

                            <p class="text-muted mb-4">

                                Sign in to your Pathways to
                                Scholarships account.

                            </p>


                            <!-- Logout confirmation -->

                            <?php if (isset($_GET['logged_out'])): ?>

                                <div class="alert alert-success"
                                     role="status">

                                    <i class="bi bi-check-circle me-2"
                                       aria-hidden="true"></i>

                                    You have been logged out successfully.

                                </div>

                            <?php endif; ?>


                            <!-- Authentication error -->

                            <?php if ($error !== ''): ?>

                                <div class="alert alert-danger"
                                     role="alert">

                                    <i class="bi bi-exclamation-circle me-2"
                                       aria-hidden="true"></i>

                                    <?= e($error) ?>

                                </div>

                            <?php endif; ?>


                            <form method="POST"
                                  action="/pages/login.php">

                                <!-- CSRF token -->

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrf_token()) ?>"
                                >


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
                                            placeholder="you@example.com"
                                            required
                                        >

                                    </div>

                                </div>


                                <!-- Password -->

                                <div class="mb-4">

                                    <label for="password"
                                           class="form-label fw-semibold">

                                        Password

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
                                            id="password"
                                            name="password"
                                            autocomplete="current-password"
                                            placeholder="Enter your password"
                                            required
                                        >

                                    </div>

                                </div>


                                <!-- Submit login -->

                                <button
                                    type="submit"
                                    class="btn btn-success btn-lg w-100"
                                >

                                    <i class="bi bi-box-arrow-in-right me-2"
                                       aria-hidden="true"></i>

                                    Sign In

                                </button>

                            </form>


                            <!-- Registration -->

                            <div class="text-center mt-4">

                                <p class="text-muted mb-2">

                                    Don't have an account?

                                </p>

                                <a href="/pages/register.php"
                                   class="btn btn-outline-primary w-100">

                                    <i class="bi bi-person-plus me-2"
                                       aria-hidden="true"></i>

                                    Create an Account

                                </a>

                            </div>

                            <hr class="my-4">


                            <!-- Public access -->

                            <div class="text-center">

                                <p class="small text-muted mb-2">

                                    You can explore scholarships
                                    without creating an account.

                                </p>

                                <a href="/pages/scholarships.php"
                                   class="text-decoration-none fw-semibold">

                                    <i class="bi bi-search me-1"
                                       aria-hidden="true"></i>

                                    Continue as a Visitor

                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- Additional help -->

            <div class="text-center mt-4">

                <p class="small text-muted mb-0">

                    Need assistance?

                    <a href="/pages/faq.php">
                        View our FAQ
                    </a>

                    or

                    <a href="/pages/contact.php">
                        contact us
                    </a>.

                </p>

            </div>

        </div>

    </div>

</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>
