<?php
/* profile.php - the own details of the technician. */
$page_title = "My Profile";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Account</p>
        <h1>My Profile</h1>
        <p>Your name appears on the lab reports you complete.</p>
    </div>
</div>

<div class="grid-main">
    <section class="panel">
        <div class="panel__head"><div><h2>Personal Details</h2><p>Fields marked * are required.</p></div></div>
        <div class="panel__body">
            <form method="post" action="index.php?page=lab-profile" class="js-validate" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="details">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name" class="required">Full Name</label>
                        <input type="text" id="full_name" name="full_name" required data-rules="name" maxlength="100" class="<?php echo invalid($errors, "full_name"); ?>" value="<?php echo esc($form["full_name"]); ?>">
                        <?php echo field_error($errors, "full_name"); ?>
                    </div>
                    <div class="form-group">
                        <label for="gender" class="required">Gender</label>
                        <select id="gender" name="gender" required class="<?php echo invalid($errors, "gender"); ?>">
                            <option value="">Select</option>
                            <?php foreach (["Male", "Female", "Other"] as $g) { ?>
                                <option value="<?php echo $g; ?>"<?php echo selected($form["gender"], $g); ?>><?php echo $g; ?></option>
                            <?php } ?>
                        </select>
                        <?php echo field_error($errors, "gender"); ?>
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
                    <div class="form-group form-group--full">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address" maxlength="255" class="<?php echo invalid($errors, "address"); ?>" value="<?php echo esc($form["address"]); ?>">
                        <?php echo field_error($errors, "address"); ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Profile</button>
                </div>
            </form>
        </div>
    </section>

    <div>
        <section class="panel">
            <div class="panel__body">
                <div class="profile-head">
                    <span class="avatar avatar--large"><?php echo esc(initials($form["full_name"])); ?></span>
                    <div>
                        <h3><?php echo esc($form["full_name"]); ?></h3>
                        <p>Lab Technician</p>
                    </div>
                </div>
                <dl class="detail-list">
                    <dt>Qualification</dt><dd><?php echo esc($form["qualification"] ?: "-"); ?></dd>
                    <dt>Shift</dt><dd><?php echo esc($form["shift"]); ?></dd>
                    <dt>Results entered</dt><dd><?php echo $form["results"]; ?></dd>
                    <dt>Member since</dt><dd><?php echo fmt_date($form["created_at"]); ?></dd>
                    <dt>Last sign-in</dt><dd><?php echo $form["last_login"] ? fmt_datetime($form["last_login"]) : "-"; ?></dd>
                </dl>
                <p class="field-hint mt-1 mb-0">Qualification and shift are changed by the administrator.</p>
            </div>
        </section>
        <?php require __DIR__ . "/../partials/password-panel.php"; ?>
    </div>
</div>
<?php require __DIR__ . "/../partials/footer.php"; ?>
