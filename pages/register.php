<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Registration Page
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

ensure_session();

$pdo = getDBConnection();

$pageTitle = 'Register | Pathways to Scholarships';

$errors = [];
$success = false;

$fullName = '';
$email = '';
$role = 'Student';

// Process registration submissions.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $role = (string) ($_POST['role'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    // Verify CSRF protection.

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    // Server-side validation.

    if ($fullName === '' || mb_strlen($fullName) > 150) {
        $errors[] = 'Enter a valid full name of up to 150 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }

    // Restrict public registration to Student and Parent roles.

    if (!in_array($role, ['Student', 'Parent'], true)) {
        $errors[] = 'Select either Student or Parent.';
    }

    // Enforce password requirements.

    if (
        strlen($password) < 8 ||
        strlen($password) > 72 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^a-zA-Z0-9]/', $password)
    ) {
        $errors[] = 'Password must contain 8–72 bytes, including uppercase, lowercase, a number, and a special character.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Check for duplicate accounts.

    if (empty($errors)) {

        $stmt = $pdo->prepare(
            'SELECT user_id FROM users WHERE email = ?'
        );

        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    // Create the account.

    if (empty($errors)) {

        $stmt = $pdo->prepare(
            'SELECT role_id FROM roles WHERE role_name = ?'
        );

        $stmt->execute([$role]);

        $roleId = $stmt->fetchColumn();

        if ($roleId === false) {

            $errors[] = 'The selected role is unavailable.';

        } else {

            // Store a secure password hash.

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (
                        role_id,
                        full_name,
                        email,
                        password_hash,
                        account_status,
                        must_change_password
                    )
                    VALUES (?, ?, ?, ?, 'active', 0)"
                );

                $stmt->execute([
                    $roleId,
                    $fullName,
                    $email,
                    $passwordHash
                ]);

                $success = true;

                $fullName = '';
                $email = '';
                $role = 'Student';

            } catch (PDOException $exception) {

                if (($exception->errorInfo[1] ?? null) === 1062) {

                    $errors[] =
                        'An account with this email already exists.';

                } else {

                    error_log($exception->getMessage());

                    $errors[] =
                        'Registration failed. Please try again.';
                }
            }
        }
    }
}

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5">

    <div class="row justify-content-center">

        <div class="col-xl-11">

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

                            <p class="display-6 fw-bold
                                      text-white mb-3">

                                Unlock Your Educational Future.

                            </p>

                            <p class="mb-5"
                               style="color: #dce6f3;">

                                Create an account to discover
                                scholarship opportunities and
                                plan your educational journey.

                            </p>


                            <!-- Student account benefits -->

                            <div class="d-flex align-items-start
                                        gap-3 mb-4">

                                <i class="bi bi-mortarboard fs-3"
                                   style="color: #99f6e4;"
                                   aria-hidden="true"></i>

                                <div>

                                    <p class="fw-semibold
                                              text-white mb-1">

                                        Student Accounts

                                    </p>

                                    <p class="small mb-0"
                                       style="color: #dce6f3;">

                                        Discover personalized
                                        scholarship opportunities
                                        based on your profile
                                        and academic interests.

                                    </p>

                                </div>

                            </div>


                            <!-- Parent account benefits -->

                            <div class="d-flex align-items-start
                                        gap-3 mb-4">

                                <i class="bi bi-people fs-3"
                                   style="color: #99f6e4;"
                                   aria-hidden="true"></i>

                                <div>

                                    <p class="fw-semibold
                                              text-white mb-1">

                                        Parent Accounts

                                    </p>

                                    <p class="small mb-0"
                                       style="color: #dce6f3;">

                                        Support your students by
                                        managing their profiles
                                        and exploring relevant
                                        scholarship opportunities.

                                    </p>

                                </div>

                            </div>


                            <!-- Saved scholarships -->

                            <div class="d-flex align-items-start
                                        gap-3 mb-4">

                                <i class="bi bi-bookmark-check fs-3"
                                   style="color: #99f6e4;"
                                   aria-hidden="true"></i>

                                <div>

                                    <p class="fw-semibold
                                              text-white mb-1">

                                        Save Opportunities

                                    </p>

                                    <p class="small mb-0"
                                       style="color: #dce6f3;">

                                        Bookmark scholarships and
                                        revisit opportunities
                                        that interest you.

                                    </p>

                                </div>

                            </div>


                            <!-- Deadline tracking -->

                            <div class="d-flex align-items-start
                                        gap-3">

                                <i class="bi bi-calendar-event fs-3"
                                   style="color: #99f6e4;"
                                   aria-hidden="true"></i>

                                <div>

                                    <p class="fw-semibold
                                              text-white mb-1">

                                        Stay Organized

                                    </p>

                                    <p class="small mb-0"
                                       style="color: #dce6f3;">

                                        Keep track of upcoming
                                        scholarship application
                                        deadlines.

                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- Registration panel -->

                    <div class="col-lg-7">

                        <div class="card-body p-4 p-md-5">

                            <img
                                src="/assets/images/logo.svg"
                                alt="Pathways to Scholarships"
                                class="img-fluid mb-4"
                                style="max-width: 260px;"
                            >


                            <?php if ($success): ?>

                                <!-- Successful registration -->

                                <div class="text-center py-5">

                                    <div class="stat-icon mx-auto mb-4"
                                         style="width: 75px;
                                                height: 75px;">

                                        <i class="bi bi-check-circle-fill
                                                  fs-1"
                                           aria-hidden="true"></i>

                                    </div>

                                    <h1 class="h2 mb-3">
                                        Account Created Successfully!
                                    </h1>

                                    <div class="alert alert-success"
                                         role="status">

                                        Your account has been
                                        created successfully.

                                    </div>

                                    <p class="text-muted mb-4">

                                        Welcome to Pathways to
                                        Scholarships. Sign in to
                                        begin exploring your
                                        scholarship opportunities.

                                    </p>

                                    <a href="/pages/login.php"
                                       class="btn btn-success btn-lg
                                              w-100 mb-3">

                                        <i class="bi bi-box-arrow-in-right
                                                  me-2"
                                           aria-hidden="true"></i>

                                        Continue to Login

                                    </a>

                                    <a href="/pages/scholarships.php"
                                       class="btn btn-outline-primary
                                              w-100">

                                        Explore Scholarships

                                    </a>

                                </div>


                            <?php else: ?>

                                <!-- Registration heading -->

                                <div class="stat-icon mb-3">

                                    <i class="bi bi-person-plus fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <h1 class="h2 mb-2">
                                    Create an Account
                                </h1>

                                <p class="text-muted mb-4">

                                    Register as a Student or Parent
                                    to access personalized
                                    scholarship features.

                                </p>


                                <!-- Validation errors -->

                                <?php if (!empty($errors)): ?>

                                    <div class="alert alert-danger"
                                         role="alert">

                                        <h2 class="h6 fw-bold">

                                            <i class="bi bi-exclamation-circle
                                                      me-2"
                                               aria-hidden="true"></i>

                                            Please correct the following:

                                        </h2>

                                        <ul class="mb-0">

                                            <?php foreach ($errors as $error): ?>

                                                <li><?= e($error) ?></li>

                                            <?php endforeach; ?>

                                        </ul>

                                    </div>

                                <?php endif; ?>


                                <p class="small text-muted mb-3">
                                    All fields are required.
                                </p>


                                <form method="POST"
                                      action="/pages/register.php"
                                      id="registrationForm">

                                    <!-- CSRF protection -->

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(csrf_token()) ?>"
                                    >


                                    <!-- Full name -->

                                    <div class="mb-3">

                                        <label for="full_name"
                                               class="form-label
                                                      fw-semibold">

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
                                                placeholder="Enter your full name"
                                                required
                                            >

                                        </div>

                                    </div>


                                    <!-- Email address -->

                                    <div class="mb-3">

                                        <label for="email"
                                               class="form-label
                                                      fw-semibold">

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


                                    <!-- Account type -->

                                    <div class="mb-4">

                                        <label for="role"
                                               class="form-label
                                                      fw-semibold">

                                            Account Type

                                        </label>

                                        <div class="input-group">

                                            <span class="input-group-text
                                                         bg-light">

                                                <i class="bi bi-people"
                                                   aria-hidden="true"></i>

                                            </span>

                                            <select
                                                class="form-select"
                                                id="role"
                                                name="role"
                                                aria-describedby="roleHelp"
                                                required
                                            >

                                                <option value="Student"
                                                    <?= $role === 'Student'
                                                        ? 'selected' : '' ?>>

                                                    Student

                                                </option>

                                                <option value="Parent"
                                                    <?= $role === 'Parent'
                                                        ? 'selected' : '' ?>>

                                                    Parent

                                                </option>

                                            </select>

                                        </div>

                                        <div id="roleHelp"
                                             class="form-text">

                                            Choose the account type
                                            that best describes you.

                                        </div>

                                    </div>


                                    <!-- Account type explanations -->

                                    <div class="row g-2 mb-4">

                                        <div class="col-sm-6">

                                            <div class="border rounded-3
                                                        p-3 h-100">

                                                <i class="bi bi-mortarboard
                                                          text-success fs-5"
                                                   aria-hidden="true"></i>

                                                <p class="fw-semibold
                                                          small mt-2 mb-1">

                                                    Student

                                                </p>

                                                <p class="small
                                                          text-muted mb-0">

                                                    Find scholarships
                                                    that match your
                                                    academic interests.

                                                </p>

                                            </div>

                                        </div>

                                        <div class="col-sm-6">

                                            <div class="border rounded-3
                                                        p-3 h-100">

                                                <i class="bi bi-people
                                                          text-success fs-5"
                                                   aria-hidden="true"></i>

                                                <p class="fw-semibold
                                                          small mt-2 mb-1">

                                                    Parent

                                                </p>

                                                <p class="small
                                                          text-muted mb-0">

                                                    Help your students
                                                    discover educational
                                                    funding opportunities.

                                                </p>

                                            </div>

                                        </div>

                                    </div>


                                    <!-- Password -->

                                    <div class="mb-3">

                                        <label for="password"
                                               class="form-label
                                                      fw-semibold">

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
                                                minlength="8"
                                                maxlength="72"
                                                autocomplete="new-password"
                                                placeholder="Create a strong password"
                                                aria-describedby="passwordHelp"
                                                required
                                            >

                                        </div>

                                    </div>


                                    <!-- Password requirements -->

                                    <div id="passwordHelp"
                                         class="bg-light border rounded-3
                                                p-3 mb-3">

                                        <p class="small fw-semibold mb-2">

                                            <i class="bi bi-shield-check me-1"
                                               aria-hidden="true"></i>

                                            Password Requirements

                                        </p>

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


                                    <!-- Confirm password -->

                                    <div class="mb-4">

                                        <label for="confirm_password"
                                               class="form-label
                                                      fw-semibold">

                                            Confirm Password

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
                                                placeholder="Re-enter your password"
                                                required
                                            >

                                        </div>

                                    </div>


                                    <!-- Registration button -->

                                    <button
                                        type="submit"
                                        class="btn btn-success
                                               btn-lg w-100"
                                    >

                                        <i class="bi bi-person-plus me-2"
                                           aria-hidden="true"></i>

                                        Create Account

                                    </button>

                                </form>


                                <!-- Existing account -->

                                <div class="text-center mt-4">

                                    <p class="text-muted mb-2">

                                        Already have an account?

                                    </p>

                                    <a href="/pages/login.php"
                                       class="btn btn-outline-primary
                                              w-100">

                                        <i class="bi bi-box-arrow-in-right
                                                  me-2"
                                           aria-hidden="true"></i>

                                        Sign In

                                    </a>

                                </div>

                                <hr class="my-4">


                                <!-- Public scholarship access -->

                                <div class="text-center">

                                    <p class="small text-muted mb-2">

                                        You can browse scholarships
                                        without creating an account.

                                    </p>

                                    <a href="/pages/scholarships.php"
                                       class="text-decoration-none
                                              fw-semibold">

                                        <i class="bi bi-search me-1"
                                           aria-hidden="true"></i>

                                        Continue as a Visitor

                                    </a>

                                </div>

                            <?php endif; ?>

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


<script>

// Client-side password validation.

(() => {

    'use strict';

    const password = document.getElementById('password');

    const confirmPassword = document.getElementById(
        'confirm_password'
    );

    const registrationForm = document.getElementById(
        'registrationForm'
    );

    // The registration form is hidden after successful submission.

    if (!password || !confirmPassword || !registrationForm) {
        return;
    }

    function validatePasswords() {

        const value = password.value;

        const byteLength = new TextEncoder()
            .encode(value).length;

        const strongPassword =
            byteLength >= 8 &&
            byteLength <= 72 &&
            /[A-Z]/.test(value) &&
            /[a-z]/.test(value) &&
            /[0-9]/.test(value) &&
            /[^a-zA-Z0-9]/.test(value);

        password.setCustomValidity(
            strongPassword
                ? ''
                : 'Please meet the password requirements.'
        );

        confirmPassword.setCustomValidity(
            password.value === confirmPassword.value
                ? ''
                : 'Passwords do not match.'
        );
    }

    password.addEventListener(
        'input',
        validatePasswords
    );

    confirmPassword.addEventListener(
        'input',
        validatePasswords
    );

    registrationForm.addEventListener(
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
