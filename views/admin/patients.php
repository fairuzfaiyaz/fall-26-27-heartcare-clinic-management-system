<?php
/* patients.php - registered patients. */
$page_title = "Patients";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Clinic setup</p>
        <h1>Patients</h1>
        <p>Everyone who registered through the patient portal.</p>
    </div>
</div>

<?php if ($reset_patient) { ?>
    <section class="panel form-panel">
        <div class="panel__head">
            <div>
                <h2>Set a Temporary Password</h2>
                <p>For <?php echo esc($reset_patient["full_name"]); ?> (<?php echo esc($reset_patient["email"]); ?>)</p>
            </div>
        </div>
        <div class="panel__body">
            <form method="post" action="index.php?page=admin-patients" class="js-validate" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="reset">
                <input type="hidden" name="patient_id" value="<?php echo $reset_patient["patient_id"]; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="password" class="required">Temporary Password</label>
                        <?php echo password_input("password", "password", $errors, 'required data-rules="password" autocomplete="new-password"'); ?>
                        <?php echo field_error($errors, "password"); ?>
                    </div>
                </div>
                <div class="form-actions">
                    <a class="button button--light" href="index.php?page=admin-patients">Cancel</a>
                    <button type="submit" class="button button--primary"><?php echo icon("lock"); ?> Set Password</button>
                </div>
            </form>
        </div>
    </section>
<?php } ?>

<section class="panel">
    <div class="toolbar">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" placeholder="Search name, ID, email, phone" aria-label="Search patients" data-search="patient-list">
        </div>
        <select data-filter="patient-list" data-key="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select>
        <span class="toolbar__count" data-count="patient-list"></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Patient</th><th>Contact</th><th>Age / Gender</th><th>Blood</th><th>Registered</th><th>Visits</th><th>Unpaid</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody id="patient-list">
            <?php foreach ($patients as $p) { ?>
                <tr data-row data-status="<?php echo esc($p["status"]); ?>">
                    <td><span class="cell-main"><?php echo esc($p["full_name"]); ?></span><span class="cell-sub code"><?php echo patient_code($p["patient_id"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($p["email"]); ?></span><span class="cell-sub"><?php echo esc($p["phone"]); ?></span></td>
                    <td><?php echo age($p["date_of_birth"]); ?> / <?php echo esc($p["gender"]); ?></td>
                    <td><?php echo esc($p["blood_group"] ?: "-"); ?></td>
                    <td class="nowrap"><?php echo fmt_date($p["created_at"]); ?></td>
                    <td><?php echo $p["visits"]; ?></td>
                    <td class="nowrap"><?php echo money($p["balance"]); ?></td>
                    <td><?php echo badge($p["status"]); ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="button button--light button--small" href="index.php?page=admin-patients&amp;reset=<?php echo $p["patient_id"]; ?>"><?php echo icon("lock"); ?> Password</a>
                            <form method="post" action="index.php?page=admin-patients" data-confirm="<?php echo $p["status"] === "Active" ? "Deactivate" : "Activate"; ?> <?php echo esc($p["full_name"]); ?>?">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="patient_id" value="<?php echo $p["patient_id"]; ?>">
                                <button type="submit" class="button button--small <?php echo $p["status"] === "Active" ? "button--danger" : "button--light"; ?>"><?php echo $p["status"] === "Active" ? "Deactivate" : "Activate"; ?></button>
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
