<?php
/* public-head.php - <head> of the pages without a sidebar. Uses $page_title and $body_class. */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="HeartCare Clinic - compassionate heart care, experienced doctors and easy appointments.">
    <title><?php echo esc($page_title); ?></title>
    <link rel="icon" href="images/heartcare-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/public.css">
</head>
<body class="public <?php echo esc($body_class ?? ""); ?>">
