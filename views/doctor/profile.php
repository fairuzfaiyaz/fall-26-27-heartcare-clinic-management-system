<?php
/* profile.php - the own details of the doctor. */
$page_title = "My Profile";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Account</p>
        <h1>My Profile</h1>
        <p>Patients see your name, specialization and biography when they book.</p>
    </div>
</div>

<div class="grid-main">
    <section class="panel">
        <div class="panel__head"><div><h2>Personal and Professional Details</h2><p>Fields marked * are required.</p></div></div>
        <div class="panel__body">
            <form method="post" action="index.php?page=doctor-profile" class="js-validate" novalidate>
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
                    <div class="form-group">
                        <label for="specialization" class="required">Specialization</label>
                        <input type="text" id="specialization" name="specialization" required minlength="3" maxlength="100" class="<?php echo invalid($errors, "specialization"); ?>" value="<?php echo esc($form["specialization"]); ?>">
                        <?php echo field_error($errors, "specialization"); ?>
                    </div>
                    <div class="form-group">
                        <label for="experience_years" class="required">Experience (years)</label>
                        <input type="number" id="experience_years" name="experience_years" required min="0" max="60" class="<?php echo invalid($errors, "experience_years"); ?>" value="<?php echo esc($form["experience_years"]); ?>">
                        <?php echo field_error($errors, "experience_years"); ?>
                    </div>
                    <div class="form-group form-group--full">
                        <label for="qualification">Qualification</label>
                        <input type="text" id="qualification" name="qualification" maxlength="150" value="<?php echo esc($form["qualification"]); ?>">
                        <?php echo field_error($errors, "qualification"); ?>
                    </div>
                    <div class="form-group form-group--full">
                        <label for="bio">Biography</label>
                        <textarea id="bio" name="bio" maxlength="1000" class="<?php echo invalid($errors, "bio"); ?>"><?php echo esc($form["bio"]); ?></textarea>
                        <?php echo field_error($errors, "bio"); ?>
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
                        <p><?php echo esc($form["specialization"]); ?></p>
                    </div>
                </div>
                <dl class="detail-list">
                    <dt>Department</dt><dd><?php echo esc($form["department"]); ?></dd>
                    <dt>Licence</dt><dd class="code"><?php echo esc($form["license_no"]); ?></dd>
                    <dt>Consultation fee</dt><dd><?php echo money($form["consultation_fee"]); ?></dd>
                    <dt>Completed visits</dt><dd><?php echo $form["visits"]; ?></dd>
                    <dt>Patients treated</dt><dd><?php echo $form["patients"]; ?></dd>
                    <dt>Member since</dt><dd><?php echo fmt_date($form["created_at"]); ?></dd>
                </dl>
                <p class="field-hint mt-1 mb-0">Department, licence and fee are changed by the administrator.</p>
            </div>
        </section>
        <?php require __DIR__ . "/../partials/password-panel.php"; ?>
    </div>
</div>
<?php require __DIR__ . "/../partials/footer.php"; ?>
