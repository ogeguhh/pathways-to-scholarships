<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Contact Page
 *
 * Validates contact messages and saves them to MySQL.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/db.php';

$pageTitle = 'Contact | Pathways to Scholarships';

$name = '';
$email = '';
$subject = '';
$message = '';
$errors = [];
$success = false;

// Handle contact form submissions.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    // CSRF protection.

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please try again.';
    }

    // Server-side validation.

    if ($name === '' || mb_strlen($name) > 150) {
        $errors[] = 'Name is required and must be 150 characters or fewer.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }

    if ($subject === '' || mb_strlen($subject) > 255) {
        $errors[] = 'Subject is required and must be 255 characters or fewer.';
    }

    if ($message === '' || mb_strlen($message) > 5000) {
        $errors[] = 'Message is required and must be 5000 characters or fewer.';
    }

    // Save the message only after validation passes.

    if (empty($errors)) {

        try {

            $pdo = getDBConnection();

            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages
                 (user_id, sender_name, sender_email, subject, message)
                 VALUES (NULL, :name, :email, :subject, :message)'
            );

            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':subject' => $subject,
                ':message' => $message,
            ]);

            $success = true;

            // Clear the form after successful submission.

            $name = '';
            $email = '';
            $subject = '';
            $message = '';

        } catch (Throwable $e) {

            error_log('Contact form error: ' . $e->getMessage());

            $errors[] =
                'Your message could not be saved. Please try again.';
        }
    }
}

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
                        Connect &bull; Support &bull; Feedback
                    </div>

                    <h1 class="mb-3">
                        Contact Us
                    </h1>

                    <p class="mb-4">
                        Have a question, suggestion, or concern about
                        Pathways to Scholarships? Use our contact form
                        to share your feedback or request assistance.
                    </p>

                    <a href="/pages/faq.php"
                       class="btn btn-outline-light btn-lg">

                        <i class="bi bi-question-circle me-2"
                           aria-hidden="true"></i>

                        View Frequently Asked Questions

                    </a>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi bi-envelope-paper"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <div class="row g-4">

            <!-- Contact form -->

            <div class="col-lg-8">

                <section class="card"
                         aria-labelledby="contact-form-heading">

                    <div class="card-body p-4 p-lg-5">

                        <div class="d-flex align-items-center
                                    gap-3 mb-3">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi bi-chat-dots fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <h2 id="contact-form-heading"
                                    class="h3 mb-1">

                                    Send Us a Message

                                </h2>

                                <p class="text-muted mb-0">
                                    Complete the form below.
                                </p>

                            </div>

                        </div>

                        <hr class="mb-4">

                        <!-- Successful submission -->

                        <?php if ($success): ?>

                            <div class="alert alert-success"
                                 role="status">

                                <div class="d-flex
                                            align-items-start gap-3">

                                    <i class="bi bi-check-circle-fill fs-4"
                                       aria-hidden="true"></i>

                                    <div>

                                        <h3 class="h6 fw-bold mb-1">
                                            Message Submitted Successfully
                                        </h3>

                                        <p class="mb-0">
                                            Thank you for contacting
                                            Pathways to Scholarships.
                                            Your message has been received.
                                        </p>

                                    </div>

                                </div>

                            </div>

                        <?php endif; ?>


                        <!-- Validation errors -->

                        <?php if (!empty($errors)): ?>

                            <div class="alert alert-danger"
                                 role="alert">

                                <h3 class="h6 fw-bold">

                                    <i class="bi bi-exclamation-circle me-2"
                                       aria-hidden="true"></i>

                                    Please correct the following:

                                </h3>

                                <ul class="mb-0">

                                    <?php foreach ($errors as $error): ?>

                                        <li><?= e($error) ?></li>

                                    <?php endforeach; ?>

                                </ul>

                            </div>

                        <?php endif; ?>


                        <p class="small text-muted mb-4">
                            All fields are required.
                        </p>


                        <form method="POST"
                              action="/pages/contact.php">

                            <!-- CSRF protection -->

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrf_token()) ?>"
                            >


                            <div class="row g-3">

                                <!-- Name -->

                                <div class="col-md-6">

                                    <label for="name"
                                           class="form-label fw-semibold">

                                        Your Name

                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="name"
                                        name="name"
                                        maxlength="150"
                                        autocomplete="name"
                                        placeholder="Enter your full name"
                                        value="<?= e($name) ?>"
                                        required
                                    >

                                </div>


                                <!-- Email -->

                                <div class="col-md-6">

                                    <label for="email"
                                           class="form-label fw-semibold">

                                        Email Address

                                    </label>

                                    <input
                                        type="email"
                                        class="form-control"
                                        id="email"
                                        name="email"
                                        maxlength="255"
                                        autocomplete="email"
                                        placeholder="you@example.com"
                                        value="<?= e($email) ?>"
                                        required
                                    >

                                </div>


                                <!-- Subject -->

                                <div class="col-12">

                                    <label for="subject"
                                           class="form-label fw-semibold">

                                        Subject

                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="subject"
                                        name="subject"
                                        maxlength="255"
                                        placeholder="What is your message about?"
                                        value="<?= e($subject) ?>"
                                        required
                                    >

                                </div>


                                <!-- Message -->

                                <div class="col-12">

                                    <label for="message"
                                           class="form-label fw-semibold">

                                        Your Message

                                    </label>

                                    <textarea
                                        class="form-control"
                                        id="message"
                                        name="message"
                                        rows="7"
                                        maxlength="5000"
                                        placeholder="Please describe your question, suggestion, or concern..."
                                        aria-describedby="message-help"
                                        required
                                    ><?= e($message) ?></textarea>

                                    <div id="message-help"
                                         class="form-text">

                                        Maximum 5,000 characters.
                                        Please do not include passwords
                                        or sensitive personal information.

                                    </div>

                                </div>

                            </div>


                            <!-- Form submission -->

                            <div class="d-flex flex-column
                                        flex-sm-row
                                        align-items-sm-center
                                        gap-3 mt-4">

                                <button type="submit"
                                        class="btn btn-success btn-lg">

                                    <i class="bi bi-send me-2"
                                       aria-hidden="true"></i>

                                    Send Message

                                </button>

                                <span class="small text-muted">

                                    Your message will be submitted
                                    to the project system.

                                </span>

                            </div>

                        </form>

                    </div>

                </section>

            </div>


            <!-- Support sidebar -->

            <aside class="col-lg-4"
                   aria-label="Contact information and support">


                <!-- How we can help -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-headset fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">
                            How Can We Help?
                        </h2>

                        <p class="text-muted small">
                            Use the contact form for questions
                            and feedback related to our platform.
                        </p>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-search text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">
                                    Scholarship Information
                                </h3>

                                <p class="small text-muted mb-0">
                                    Questions about scholarship
                                    records or search results.
                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-person-circle text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">
                                    Account Assistance
                                </h3>

                                <p class="small text-muted mb-0">
                                    Questions about student and
                                    parent account features.
                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-exclamation-circle text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">
                                    Report an Issue
                                </h3>

                                <p class="small text-muted mb-0">
                                    Report incorrect information,
                                    broken links, or technical problems.
                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start gap-3">

                            <i class="bi bi-lightbulb text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">
                                    Suggestions and Feedback
                                </h3>

                                <p class="small text-muted mb-0">
                                    Share ideas for improving
                                    the scholarship platform.
                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- Helpful resources -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-book fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">
                            Helpful Resources
                        </h2>

                        <p class="small text-muted">
                            You may find answers to your questions
                            in these resources.
                        </p>

                        <div class="d-grid gap-2">

                            <a href="/pages/faq.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-question-circle me-2"
                                   aria-hidden="true"></i>

                                Frequently Asked Questions

                            </a>

                            <a href="/pages/about.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-info-circle me-2"
                                   aria-hidden="true"></i>

                                About Our Project

                            </a>

                            <a href="/pages/scholarships.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-search me-2"
                                   aria-hidden="true"></i>

                                Find Scholarships

                            </a>

                            <a href="/pages/scholarship_facts.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-bar-chart me-2"
                                   aria-hidden="true"></i>

                                Scholarship Facts

                            </a>

                        </div>

                    </div>

                </div>


                <!-- Important reminder -->

                <div class="card">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-shield-check fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">
                            Important Reminder
                        </h2>

                        <p class="small text-muted mb-0">
                            Pathways to Scholarships does not
                            directly award scholarships or
                            process scholarship applications.
                            For application-specific questions,
                            contact the official scholarship
                            provider.
                        </p>

                    </div>

                </div>

            </aside>

        </div>

    </div>

</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>
