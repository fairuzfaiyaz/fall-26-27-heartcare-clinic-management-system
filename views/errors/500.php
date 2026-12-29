<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Something went wrong | HeartCare Clinic</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/public.css">
</head>
<body class="public auth-page">
<!-- Plain page without menus: after an error we cannot rely on the database. -->
<main class="error-page">
    <div>
        <p class="error-page__code">500</p>
        <h1>Something went wrong</h1>
        <p class="muted">Is MySQL running in XAMPP, and was database/heartcare_db.sql imported?</p>
        <p class="muted"><?php echo esc($details); ?></p>
        <a class="button button--primary" href="index.php">Try again</a>
    </div>
</main>
</body>
</html>
