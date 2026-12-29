<?php
/* technicians.php - lab technician accounts. */
$page_title = "Lab Technicians";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Clinic setup</p>
        <h1>Lab Technicians</h1>
        <p>Accounts for the staff who process lab orders and enter results.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--primary" href="index.php?page=admin-technicians&amp;add=1"><?php echo icon("plus"); ?> Add Technician</a>
    </div>
</div>

<?php if ($show_form) { ?>
    <section class="panel form-panel">
        <div class="panel__head">
            <div>
                <h2><?php echo $form["technician_id"] ? "Edit Lab Technician" : "New Lab Technician"; ?></h2>
                <p><?php echo $form["technician_id"] ? "Leave the password empty to keep the current one." : "The technician signs in with this email and password."; ?></p>
            </div>
        </div>
        <div class="panel__body">
            <form method="post" action="index.php?page=admin-technicians" class="js-validate" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="technician_id" value="<?php echo (int) $form["technician_id"]; ?>">
                <div class="form-grid form-grid--3">
                    <div class="form-group">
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
                        <input type="tel" id="phone" name="phone" required data-rules="phone" maxlength="11" class="<?php echo invalid($errors, "phone"); ?>" value="<?php echo esc($form["phone"]); ?>" placeholder="01712345678">
                        <?php echo field_error($errors, "phone"); ?>
                    </div>
                    <div class="form-group">
                        <label for="qualification">Qualification</label>
                        <input type="text" id="qualification" name="qualification" maxlength="150" value="<?php echo esc($form["qualification"]); ?>" placeholder="B.Sc. in Medical Technology">
                        <?php echo field_error($errors, "qualification"); ?>
                    </div>
                    <div class="form-group">
                        <label for="shift" class="required">Shift</label>
                        <select id="shift" name="shift" required>
                            <?php foreach (["Morning", "Evening", "Night"] as $s) { ?>
                                <option value="<?php echo $s; ?>"<?php echo selected($form["shift"], $s); ?>><?php echo $s; ?></option>
                            <?php } ?>
                        </select>
                        <?php echo field_error($errors, "shift"); ?>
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
                        <label for="password" class="<?php echo $form["technician_id"] ? "" : "required"; ?>"><?php echo $form["technician_id"] ? "New Password" : "Temporary Password"; ?></label>
                        <?php echo password_input("password", "password", $errors, 'data-rules="password" autocomplete="new-password"' . ($form["technician_id"] ? "" : " required")); ?>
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
                    <a class="button button--light" href="index.php?page=admin-technicians">Cancel</a>
                    <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Technician</button>
                </div>
            </form>
        </div>
    </section>
<?php } ?>

<section class="panel">
    <div class="toolbar">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" placeholder="Search name, email, phone" aria-label="Search technicians" data-search="technician-list">
        </div>
        <select data-filter="technician-list" data-key="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select>
        <span class="toolbar__count" data-count="technician-list"></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Technician</th><th>Contact</th><th>Shift</th><th>Results entered</th><th>Last sign-in</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody id="technician-list">
            <?php foreach ($technicians as $tech) { ?>
                <tr data-row data-status="<?php echo esc($tech["status"]); ?>">
                    <td><span class="cell-main"><?php echo esc($tech["full_name"]); ?></span><span class="cell-sub"><?php echo esc($tech["qualification"] ?: "-"); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($tech["email"]); ?></span><span class="cell-sub"><?php echo esc($tech["phone"]); ?></span></td>
                    <td><?php echo esc($tech["shift"]); ?></td>
                    <td><?php echo $tech["results"]; ?></td>
                    <td class="nowrap"><?php echo fmt_datetime($tech["last_login"]); ?></td>
                    <td><?php echo badge($tech["status"]); ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="button button--light button--small" href="index.php?page=admin-technicians&amp;edit=<?php echo $tech["technician_id"]; ?>"><?php echo icon("edit"); ?> Edit</a>
                            <form method="post" action="index.php?page=admin-technicians" data-confirm="<?php echo $tech["status"] === "Active" ? "Deactivate" : "Activate"; ?> <?php echo esc($tech["full_name"]); ?>?">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="technician_id" value="<?php echo $tech["technician_id"]; ?>">
                                <button type="submit" class="button button--small <?php echo $tech["status"] === "Active" ? "button--danger" : "button--light"; ?>"><?php echo $tech["status"] === "Active" ? "Deactivate" : "Activate"; ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . "/../partials/footer.php"; ?>
