<?php
/* profile.php - the own account of the admin. */
$page_title = "My Account";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Account</p>
        <h1>My Account</h1>
        <p>Signed in since <?php echo fmt_datetime($form["last_login"]); ?>. Account created <?php echo fmt_date($form["created_at"]); ?>.</p>
    </div>
</div>

<div class="grid-main">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Account Details</h2>
                <p>Used to sign in and shown in the audit log.</p>
            </div>
        </div>
        <div class="panel__body">
            <form method="post" action="index.php?page=admin-profile" class="js-validate" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="details">
                <div class="form-grid">
                    <div class="form-group form-group--full">
                        <label for="full_name" class="required">Full Name</label>
                        <input type="text" id="full_name" name="full_name" required data-rules="name" maxlength="100" class="<?php echo invalid($errors, "full_name"); ?>" value="<?php echo esc($form["full_name"]); ?>">
                        <?php echo field_error($errors, "full_name"); ?>
                    </div>
                    <div class="form-group">
                        <label for="email" class="required">Email</label>
                        <input type="email" id="email" name="email" required maxlength="150" class="<?php echo invalid($errors, "email"); ?>" value="<?php echo esc($form["email"]); ?>">
                        <?php echo field_error($errors, "email"); ?>
                    </div>
                    <div class="form-group">
                        <label for="phone" class="required">Phone</label>
                        <input type="tel" id="phone" name="phone" required data-rules="phone" maxlength="11" class="<?php echo invalid($errors, "phone"); ?>" value="<?php echo esc($form["phone"]); ?>">
                        <?php echo field_error($errors, "phone"); ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Details</button>
                </div>
            </form>
        </div>
    </section>
    <div>
        <?php require __DIR__ . "/../partials/password-panel.php"; ?>
    </div>
</div>
<?php require __DIR__ . "/../partials/footer.php"; ?>
