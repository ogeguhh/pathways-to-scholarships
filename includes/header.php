
<?php
// Pathways to Scholarships
// Shared HTML header used by every page.
// Iteration 10 - Professional branding and styling.

require_once __DIR__ . '/security.php';

// Initialize authentication before sending HTML.
ensure_session();

current_user();

// Use the supplied page title or default website title.
$pageTitle = $pageTitle ?? 'Pathways to Scholarships';
?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Discover scholarship opportunities, explore educational funding, and find scholarships that match your academic goals."
    >

    <meta name="theme-color" content="#142d4e">

    <meta
        name="application-name"
        content="Pathways to Scholarships"
    >

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Website favicon -->
    <link
        rel="icon"
        type="image/svg+xml"
        href="/assets/images/favicon.svg"
    >

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <!-- Shared custom website styling -->
    <link
        rel="stylesheet"
        href="/assets/css/style.css"
    >

</head>
<body>
