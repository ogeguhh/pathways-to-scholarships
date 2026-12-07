
<?php
// Pathways to Scholarships
// Iteration 10 - Professional shared footer.
?>

<footer class="site-footer mt-5">

    <div class="container">

        <div class="row g-4">

            <!-- Branding and mission -->

            <div class="col-lg-5 col-md-12">

                <div class="d-flex align-items-center gap-2 mb-3">

                    <img
                        src="/assets/images/favicon.svg"
                        alt=""
                        width="52"
                        height="52"
                    >

                    <div>

                        <div class="fw-bold fs-5 text-white">
                            Pathways to Scholarships
                        </div>

                        <div class="small"
                             style="color: #99f6e4;">
                            Discover opportunities. Build your future.
                        </div>

                    </div>

                </div>

                <p class="mb-3">
                    Helping middle school and high school students
                    discover scholarship opportunities, explore
                    educational funding, and pursue their
                    academic goals.
                </p>

                <div class="small">

                    <i class="bi bi-mortarboard me-2"
                       aria-hidden="true"></i>

                    Supporting students and families nationwide.

                </div>

            </div>

            <!-- Explore links -->

            <div class="col-lg-3 col-md-6">

                <h2 class="h6 fw-bold mb-3">
                    Explore
                </h2>

                <ul class="list-unstyled mb-0">

                    <li class="mb-2">

                        <a href="/">
                            Home
                        </a>

                    </li>

                    <li class="mb-2">

                        <a href="/pages/scholarships.php">
                            Find Scholarships
                        </a>

                    </li>

                    <li class="mb-2">

                        <a href="/pages/scholarship_facts.php">
                            Scholarship Facts
                        </a>

                    </li>

                </ul>

            </div>

            <!-- Resources and support -->

            <div class="col-lg-4 col-md-6">

                <h2 class="h6 fw-bold mb-3">
                    Resources &amp; Support
                </h2>

                <ul class="list-unstyled mb-0">

                    <li class="mb-2">

                        <a href="/pages/about.php">
                            About Us
                        </a>

                    </li>

                    <li class="mb-2">

                        <a href="/pages/faq.php">
                            Frequently Asked Questions
                        </a>

                    </li>

                    <li class="mb-2">

                        <a href="/pages/contact.php">
                            Contact Us
                        </a>

                    </li>

                </ul>

            </div>

        </div>

        <!-- Footer bottom -->

        <div class="footer-bottom">

            <div class="row align-items-center g-3">

                <div class="col-md-7">

                    <p class="mb-0">

                        &copy; <?= date('Y') ?>
                        Pathways to Scholarships.
                        All rights reserved.

                    </p>

                </div>

                <div class="col-md-5 text-md-end">

                    <p class="mb-0">

                        <i class="bi bi-mortarboard me-1"
                           aria-hidden="true"></i>

                        Education. Access. Opportunity.

                    </p>

                </div>

            </div>

        </div>

    </div>

</footer>

<!-- Bootstrap JavaScript enables navigation and dropdowns. -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>
</html>
