<?php
/* header.php - top of every signed-in page: <head>, sidebar, top bar and the
   one-time message. A view sets $page_title before it requires this file, and
   $active when another menu link than the current page should be highlighted. */
$role = $_SESSION["role"];
$user_name = $_SESSION["full_name"];
$active = $active ?? current_page();
$profile_page = array_key_last(get_menu($role));   // the last link of every menu
$flash = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc($page_title); ?> | HeartCare Clinic</title>
    <link rel="icon" href="images/heartcare-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="app role-<?php echo esc($role); ?>">
<div class="app-shell">

    <aside class="sidebar" id="sidebar">
        <a class="sidebar__brand" href="<?php echo esc(page_url(role_home($role))); ?>">
            <img src="images/heartcare-logo.png" alt="" width="36" height="36">
            <span>HeartCare</span>
        </a>

        <div class="sidebar__user">
            <span class="avatar"><?php echo esc(initials($user_name)); ?></span>
            <div>
                <strong><?php echo esc($user_name); ?></strong>
                <small><?php echo esc(role_label($role)); ?></small>
            </div>
        </div>

        <nav class="sidebar__nav" aria-label="Main menu">
            <?php
            $last_section = "";
            foreach (get_menu($role) as $page => $link) {
                if ($link[0] !== $last_section) {
                    echo '<p class="sidebar__section">' . esc($link[0]) . "</p>";
                    $last_section = $link[0];
                }
                $class = $page === $active ? "sidebar__link is-active" : "sidebar__link";
                echo '<a class="' . $class . '" href="' . esc(page_url($page)) . '">' . icon($link[2]) . "<span>" . esc($link[1]) . "</span></a>";
            }
            ?>
        </nav>

        <!-- A POST form, so that another website cannot sign the user out with a link -->
        <form class="sidebar__logout" method="post" action="index.php?page=logout">
            <?php echo csrf_field(); ?>
            <button type="submit" class="sidebar__link"><?php echo icon("logout"); ?><span>Sign Out</span></button>
        </form>
    </aside>
    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

    <div class="main">
        <header class="topbar">
            <button class="topbar__menu" type="button" id="sidebar-toggle" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
                <?php echo icon("menu"); ?>
            </button>
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <span><?php echo esc(role_label($role)); ?></span>
                <span class="breadcrumb__sep">/</span>
                <strong><?php echo esc($page_title); ?></strong>
            </nav>
            <div class="topbar__right">
                <span class="topbar__date"><?php echo icon("calendar"); ?><?php echo date("D, d M Y"); ?></span>
                <a class="avatar avatar--small" href="<?php echo esc(page_url($profile_page)); ?>" title="My profile"><?php echo esc(initials($user_name)); ?></a>
            </div>
        </header>

        <main class="content" id="content">
            <?php if ($flash) { ?>
                <div class="alert alert--<?php echo esc($flash["type"]); ?>" role="status" data-dismiss>
                    <?php echo icon($flash["type"] === "success" ? "check-circle" : "alert"); ?>
                    <span><?php echo esc($flash["message"]); ?></span>
                    <button type="button" class="alert__close" aria-label="Close message"><?php echo icon("x"); ?></button>
                </div>
            <?php } ?>
