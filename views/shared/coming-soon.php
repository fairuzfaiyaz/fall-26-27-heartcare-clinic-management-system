<?php
/* coming-soon.php - stands in for a page until its module is merged. */
$page_title = "In progress";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head"><h1>This page is not merged yet</h1></div>
<p class="muted">You are signed in as <?php echo esc($_SESSION["full_name"]); ?>. The page "<?php echo esc(current_page()); ?>" comes with its module.</p>
<?php require __DIR__ . "/../partials/footer.php"; ?>
