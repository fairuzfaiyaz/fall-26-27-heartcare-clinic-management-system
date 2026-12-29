<?php
/* register.php - registration form for new patients. Uses $form, $terms and $errors. */
$page_title = "Create Account | HeartCare Clinic";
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
        <img src="images/service-heart-checkup.jpg" alt="Doctor checking a patient's heart">
        <div class="auth-aside__caption">
            <h2>Your heart care, in one place</h2>
            <p>Book appointments, track readings and see your reports online.</p>
        </div>
    </div>

    <section class="auth-card auth-card--wide" aria-labelledby="register-title">
        <div class="auth-card__heading">
            <div class="auth-card__icon"><?php echo icon("user"); ?></div>
            <p class="eyebrow">Patient registration</p>
            <h1 id="register-title">Create your account</h1>
            <p>It takes a minute. Staff accounts are created by the clinic administrator.</p>
        </div>

        <form class="auth-form js-validate" method="post" action="index.php?page=register" novalidate>
            <?php echo csrf_field(); ?>
            <div class="form-grid">
                <div class="form-group form-group--full">
                    <label for="full_name" class="required">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="<?php echo invalid($errors, "full_name"); ?>"
                           value="<?php echo esc($form["full_name"]); ?>" placeholder="e.g. Sadia Islam" maxlength="100" required data-rules="name" autocomplete="name">
                    <?php echo field_error($errors, "full_name"); ?>
                </div>
                <div class="form-group">
                    <label for="email" class="required">Email Address</label>
                    <input type="email" id="email" name="email" class="<?php echo invalid($errors, "email"); ?>"
                           value="<?php echo esc($form["email"]); ?>" placeholder="you@example.com" maxlength="150" required autocomplete="email">
                    <?php echo field_error($errors, "email"); ?>
                </div>
                <div class="form-group">
                    <label for="phone" class="required">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="<?php echo invalid($errors, "phone"); ?>"
                           value="<?php echo esc($form["phone"]); ?>" placeholder="01712345678" maxlength="11" required data-rules="phone" autocomplete="tel">
                    <?php echo field_error($errors, "phone"); ?>
                </div>
                <div class="form-group">
                    <label for="date_of_birth" class="required">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" class="<?php echo invalid($errors, "date_of_birth"); ?>"
                           value="<?php echo esc($form["date_of_birth"]); ?>" max="<?php echo date("Y-m-d"); ?>" required data-rules="past">
                    <?php echo field_error($errors, "date_of_birth"); ?>
                </div>
                <div class="form-group">
                    <label for="gender" class="required">Gender</label>
                    <select id="gender" name="gender" class="<?php echo invalid($errors, "gender"); ?>" required>
                        <option value="">Select gender</option>
                        <?php foreach (["Male", "Female", "Other"] as $g) { ?>
                            <option value="<?php echo $g; ?>"<?php echo selected($form["gender"], $g); ?>><?php echo $g; ?></option>
                        <?php } ?>
                    </select>
                    <?php echo field_error($errors, "gender"); ?>
                </div>
                <div class="form-group">
                    <label for="password" class="required">Password</label>
                    <?php echo password_input("password", "password", $errors, 'placeholder="At least 8 characters" required data-rules="password" autocomplete="new-password" data-caps="caps-warning"'); ?>
                    <?php echo field_error($errors, "password"); ?>
                    <small id="caps-warning" class="caps-warning is-hidden">Caps Lock is on</small>
                </div>
                <div class="form-group">
                    <label for="confirm_password" class="required">Confirm Password</label>
                    <?php echo password_input("confirm_password", "confirm_password", $errors, 'placeholder="Type it again" required data-rules="match:password" autocomplete="new-password"'); ?>
                    <?php echo field_error($errors, "confirm_password"); ?>
                </div>
                <div class="form-group form-group--full">
                    <label class="check-row">
                        <input type="checkbox" id="terms" name="terms" value="1" required<?php echo checked($terms); ?>>
                        <span>I agree to the clinic's terms of service and privacy policy.</span>
                    </label>
                    <?php echo field_error($errors, "terms"); ?>
                </div>
            </div>

            <button type="submit" id="register-button" class="button button--primary button--block">
                Create Account <?php echo icon("arrow-right"); ?>
            </button>
        </form>

        <p class="auth-switch">Already have an account? <a class="text-link" href="index.php?page=login">Sign in</a></p>
    </section>
</main>

<script src="js/app.js"></script>
<script src="js/register.js"></script>
</body>
</html>
