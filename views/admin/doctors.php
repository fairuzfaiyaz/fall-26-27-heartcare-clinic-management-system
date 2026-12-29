<?php
/* doctors.php - doctor accounts. js/admin-doctors.js fills the table. */
$page_title = "Doctors";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Clinic setup</p>
        <h1>Doctors</h1>
        <p>Create doctor accounts, change fees and departments, or deactivate an account.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--primary" href="index.php?page=admin-doctors&amp;add=1"><?php echo icon("plus"); ?> Add Doctor</a>
    </div>
</div>

<?php if ($show_form) { ?>
    <section class="panel form-panel">
        <div class="panel__head">
            <div>
                <h2><?php echo $form["doctor_id"] ? "Edit Doctor" : "New Doctor Account"; ?></h2>
                <p><?php echo $form["doctor_id"] ? "Leave the password empty to keep the current one." : "The doctor signs in with this email and password."; ?></p>
            </div>
        </div>
        <div class="panel__body">
            <form method="post" action="index.php?page=admin-doctors" class="js-validate" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="doctor_id" value="<?php echo (int) $form["doctor_id"]; ?>">
                <div class="form-grid form-grid--3">
                    <div class="form-group">
                        <label for="full_name" class="required">Full Name</label>
                        <input type="text" id="full_name" name="full_name" required data-rules="name" maxlength="100" class="<?php echo invalid($errors, "full_name"); ?>"
                               value="<?php echo esc($form["full_name"]); ?>" placeholder="Dr. Firstname Lastname">
                        <?php echo field_error($errors, "full_name"); ?>
                    </div>
                    <div class="form-group">
                        <label for="email" class="required">Email</label>
                        <input type="email" id="email" name="email" required maxlength="150" class="<?php echo invalid($errors, "email"); ?>" value="<?php echo esc($form["email"]); ?>">
                        <?php echo field_error($errors, "email"); ?>
                    </div>
                    <div class="form-group">
                        <label for="phone" class="required">Phone</label>
                        <input type="tel" id="phone" name="phone" required data-rules="phone" maxlength="11" class="<?php echo invalid($errors, "phone"); ?>" value="<?php echo esc($form["phone"]); ?>" placeholder="01712345678">
                        <?php echo field_error($errors, "phone"); ?>
                    </div>
                    <div class="form-group">
                        <label for="department_id" class="required">Department</label>
                        <select id="department_id" name="department_id" required class="<?php echo invalid($errors, "department_id"); ?>">
                            <option value="">Select department</option>
                            <?php foreach ($departments as $dep) { ?>
                                <option value="<?php echo $dep["department_id"]; ?>"<?php echo selected($form["department_id"], $dep["department_id"]); ?>>
                                    <?php echo esc($dep["name"]) . ($dep["status"] === "Inactive" ? " (inactive)" : ""); ?>
                                </option>
                            <?php } ?>
                        </select>
                        <?php echo field_error($errors, "department_id"); ?>
                    </div>
                    <div class="form-group">
                        <label for="license_no" class="required">Licence Number</label>
                        <input type="text" id="license_no" name="license_no" required minlength="5" maxlength="30" class="<?php echo invalid($errors, "license_no"); ?>" value="<?php echo esc($form["license_no"]); ?>" placeholder="BMDC-A-12345">
                        <?php echo field_error($errors, "license_no"); ?>
                    </div>
                    <div class="form-group">
                        <label for="specialization" class="required">Specialization</label>
                        <input type="text" id="specialization" name="specialization" required minlength="3" maxlength="100" class="<?php echo invalid($errors, "specialization"); ?>" value="<?php echo esc($form["specialization"]); ?>" placeholder="Consultant Cardiologist">
                        <?php echo field_error($errors, "specialization"); ?>
                    </div>
                    <div class="form-group">
                        <label for="qualification">Qualification</label>
                        <input type="text" id="qualification" name="qualification" maxlength="150" value="<?php echo esc($form["qualification"]); ?>" placeholder="MBBS, FCPS">
                        <?php echo field_error($errors, "qualification"); ?>
                    </div>
                    <div class="form-group">
                        <label for="experience_years" class="required">Experience (years)</label>
                        <input type="number" id="experience_years" name="experience_years" required min="0" max="60" step="1" class="<?php echo invalid($errors, "experience_years"); ?>" value="<?php echo esc($form["experience_years"]); ?>">
                        <?php echo field_error($errors, "experience_years"); ?>
                    </div>
                    <div class="form-group">
                        <label for="consultation_fee" class="required">Consultation Fee (<?php echo CURRENCY; ?>)</label>
                        <input type="number" id="consultation_fee" name="consultation_fee" required min="100" max="50000" step="50" class="<?php echo invalid($errors, "consultation_fee"); ?>" value="<?php echo esc($form["consultation_fee"] === "" ? "" : (float) $form["consultation_fee"]); ?>">
                        <?php echo field_error($errors, "consultation_fee"); ?>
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
                        <label for="password" class="<?php echo $form["doctor_id"] ? "" : "required"; ?>"><?php echo $form["doctor_id"] ? "New Password" : "Temporary Password"; ?></label>
                        <?php echo password_input("password", "password", $errors, 'data-rules="password" autocomplete="new-password"' . ($form["doctor_id"] ? "" : " required")); ?>
                        <?php echo field_error($errors, "password"); ?>
                    </div>
                    <div class="form-group">
                        <label for="status" class="required">Account Status</label>
                        <select id="status" name="status">
                            <option value="Active"<?php echo selected($form["status"], "Active"); ?>>Active</option>
                            <option value="Inactive"<?php echo selected($form["status"], "Inactive"); ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <a class="button button--light" href="index.php?page=admin-doctors">Cancel</a>
                    <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Doctor</button>
                </div>
            </form>
        </div>
    </section>
<?php } ?>

<section class="panel" id="doctor-panel" data-token="<?php echo esc(csrf_token()); ?>">
    <div class="toolbar">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" placeholder="Search name, email, licence" aria-label="Search doctors" id="doctor-search">
        </div>
        <select id="doctor-department" aria-label="Filter by department">
            <option value="">All departments</option>
            <?php foreach ($departments as $dep) { ?>
                <option value="<?php echo $dep["department_id"]; ?>"><?php echo esc($dep["name"]); ?></option>
            <?php } ?>
        </select>
        <select id="doctor-status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select>
        <span class="toolbar__count" id="doctor-count"></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Doctor</th><th>Contact</th><th>Department</th><th>Licence</th><th>Fee</th><th>Visits</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody id="doctor-list">
            </tbody>
        </table>
    </div>
</section>
<?php
$page_scripts = ["admin-doctors.js"];
require __DIR__ . "/../partials/footer.php";
?>
