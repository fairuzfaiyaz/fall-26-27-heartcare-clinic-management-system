<?php
/* login.php - sign-in form for all roles. Uses $email, $remember, $errors, $form_error, $flash. */
$page_title = "Sign In | HeartCare Clinic";
$body_class = "auth-page";
require __DIR__ . "/../partials/public-head.php";
?>
<header class="auth-header">
    <a class="site-logo" href="index.php">
        <img class="site-logo__image" src="images/heartcare-logo.png" alt="" width="44" height="44">
        <span class="site-logo__text">HeartCare</span>
    </a>
    <a class="text-link" href="index.php"><?php echo icon("arrow-left"); ?> Back to Home</a>
</header>

<main class="auth-main">
    <div class="auth-aside">
        <img src="images/heartcare-hero.jpg" alt="Cardiologist speaking with a patient">
        <div class="auth-aside__caption">
            <h2>One record for every visit</h2>
            <p>Appointments, prescriptions, lab results and invoices stay connected.</p>
        </div>
    </div>

    <section class="auth-card" aria-labelledby="login-title">
        <div class="auth-card__heading">
            <div class="auth-card__icon"><?php echo icon("heart"); ?></div>
            <p class="eyebrow">Welcome back</p>
            <h1 id="login-title">Sign in to HeartCare</h1>
            <p>Access your account and manage your healthcare journey.</p>
        </div>

        <?php if ($flash) { ?>
            <div class="alert alert--<?php echo esc($flash["type"]); ?>"><?php echo icon("info"); ?><span><?php echo esc($flash["message"]); ?></span></div>
        <?php } ?>
        <?php if ($form_error !== "") { ?>
            <div class="alert alert--error" role="alert"><?php echo icon("alert"); ?><span><?php echo esc($form_error); ?></span></div>
        <?php } ?>

        <form class="auth-form js-validate" method="post" action="index.php?page=login" novalidate>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="email" class="required">Email Address</label>
                <input type="email" id="email" name="email" class="<?php echo invalid($errors, "email"); ?>"
                       value="<?php echo esc($email); ?>" placeholder="you@example.com" autocomplete="email" maxlength="150" required>
                <?php echo field_error($errors, "email"); ?>
            </div>

            <div class="form-group">
                <div class="auth-form__row">
                    <label for="password" class="required">Password</label>
                    <button type="button" class="link-button" data-toggle="forgot-box">Forgot password?</button>
                </div>
                <?php echo password_input("password", "password", $errors, 'placeholder="Enter your password" autocomplete="current-password" required data-caps="caps-warning"'); ?>
                <?php echo field_error($errors, "password"); ?>
                <small id="caps-warning" class="caps-warning is-hidden">Caps Lock is on</small>
            </div>

            <div id="forgot-box" class="forgot-box is-hidden">
                <p>Password resets are handled by the clinic. Ask the front desk or email
                    <strong>admin@heartcare.com</strong>, and the administrator will set a temporary password for you.</p>
            </div>

            <label class="check-row">
                <input type="checkbox" name="remember_me" value="1"<?php echo checked($remember); ?>>
                <span>Remember my email on this computer</span>
            </label>

            <button type="submit" class="button button--primary button--block">
                Sign In <?php echo icon("arrow-right"); ?>
            </button>
        </form>

        <p class="auth-switch">New patient? <a class="text-link" href="index.php?page=register">Create an account</a></p>

        <?php if (SHOW_DEMO_ACCOUNTS) { ?>
        <div class="demo-box">
            <h2>Demo accounts</h2>
            <p>Click Use to fill the form. These accounts are for testing only.</p>
            <?php
            $demo = [
                ["Administrator", "admin@heartcare.com", "Admin123!"],
                ["Doctor", "doctor@heartcare.com", "Doctor123!"],
                ["Patient", "patient@heartcare.com", "Patient123!"],
                ["Lab Technician", "labtech@heartcare.com", "Labtech123!"],
                ["Inactive doctor", "islam@heartcare.com", "Islam123!"],
            ];
            foreach ($demo as $account) { ?>
                <div class="demo-row">
                    <div><strong><?php echo esc($account[0]); ?></strong><span><?php echo esc($account[1]); ?></span></div>
                    <button type="button" class="button button--light button--small" data-demo-email="<?php echo esc($account[1]); ?>"
                            data-demo-password="<?php echo esc($account[2]); ?>">Use</button>
                </div>
            <?php } ?>
        </div>
        <?php } ?>
    </section>
</main>

<script src="js/app.js"></script>
<script src="js/login.js"></script>
</body>
</html>
