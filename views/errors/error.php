<?php
/* error.php - used by show_error_page(). Uses $status, $heading and $text. */
$page_title = $heading . " | HeartCare Clinic";
$body_class = "auth-page";
require __DIR__ . "/../partials/public-head.php";
$back = is_signed_in() ? role_home($_SESSION["role"]) : "home";
?>
<header class="auth-header">
    <a class="site-logo" href="index.php">
        <img class="site-logo__image" src="images/heartcare-logo.png" alt="" width="44" height="44">
        <span class="site-logo__text">HeartCare</span>
    </a>
</header>
<main class="error-page">
    <div>
        <p class="error-page__code"><?php echo esc($status); ?></p>
        <h1><?php echo esc($heading); ?></h1>
        <p class="muted"><?php echo esc($text); ?></p>
        <a class="button button--primary" href="<?php echo esc(page_url($back)); ?>"><?php echo icon("arrow-left"); ?> Go back</a>
    </div>
</main>
</body>
</html>
