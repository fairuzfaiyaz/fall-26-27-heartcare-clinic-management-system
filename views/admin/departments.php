<?php
/* departments.php - list and form of departments. */
$page_title = "Departments";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Clinic setup</p>
        <h1>Departments</h1>
        <p>Departments group the doctors that patients can book.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--primary" href="index.php?page=admin-departments&amp;add=1"><?php echo icon("plus"); ?> New Department</a>
    </div>
</div>

<?php if ($show_form) { ?>
    <section class="panel form-panel" id="department-form">
        <div class="panel__head">
            <div>
                <h2><?php echo $form["department_id"] ? "Edit Department" : "New Department"; ?></h2>
                <p>Fields marked * are required.</p>
            </div>
        </div>
        <div class="panel__body">
            <form method="post" action="index.php?page=admin-departments" class="js-validate" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="department_id" value="<?php echo (int) $form["department_id"]; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name" class="required">Department Name</label>
                        <input type="text" id="name" name="name" minlength="3" maxlength="80" required class="<?php echo invalid($errors, "name"); ?>"
                               value="<?php echo esc($form["name"]); ?>" placeholder="e.g. Cardiology">
                        <?php echo field_error($errors, "name"); ?>
                    </div>
                    <div class="form-group">
                        <label for="status" class="required">Status</label>
                        <select id="status" name="status" required>
                            <option value="Active"<?php echo selected($form["status"], "Active"); ?>>Active</option>
                            <option value="Inactive"<?php echo selected($form["status"], "Inactive"); ?>>Inactive</option>
                        </select>
                        <?php echo field_error($errors, "status"); ?>
                    </div>
                    <div class="form-group form-group--full">
                        <label for="description" class="required">Description</label>
                        <textarea id="description" name="description" minlength="10" maxlength="255" required class="<?php echo invalid($errors, "description"); ?>"
                                  placeholder="What this department does (10 to 255 characters)"><?php echo esc($form["description"]); ?></textarea>
                        <?php echo field_error($errors, "description"); ?>
                    </div>
                </div>
                <div class="form-actions">
                    <a class="button button--light" href="index.php?page=admin-departments">Cancel</a>
                    <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Department</button>
                </div>
            </form>
        </div>
    </section>
<?php } ?>

<section class="panel">
    <div class="toolbar">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" placeholder="Search departments" aria-label="Search departments" data-search="department-list">
        </div>
        <select data-filter="department-list" data-key="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select>
        <span class="toolbar__count" data-count="department-list"></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Department</th><th>Description</th><th>Doctors</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody id="department-list">
            <?php foreach ($departments as $dep) { ?>
                <tr data-row data-status="<?php echo esc($dep["status"]); ?>">
                    <td><span class="cell-main"><?php echo esc($dep["name"]); ?></span><span class="cell-sub">Since <?php echo fmt_date($dep["created_at"]); ?></span></td>
                    <td><?php echo esc($dep["description"]); ?></td>
                    <td><?php echo $dep["doctor_count"]; ?></td>
                    <td><?php echo badge($dep["status"]); ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="button button--light button--small" href="index.php?page=admin-departments&amp;edit=<?php echo $dep["department_id"]; ?>"><?php echo icon("edit"); ?> Edit</a>
                            <form method="post" action="index.php?page=admin-departments" data-confirm="<?php echo $dep["status"] === "Active" ? "Deactivate" : "Activate"; ?> <?php echo esc($dep["name"]); ?>?">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="department_id" value="<?php echo $dep["department_id"]; ?>">
                                <button type="submit" class="button button--small <?php echo $dep["status"] === "Active" ? "button--danger" : "button--light"; ?>">
                                    <?php echo $dep["status"] === "Active" ? "Deactivate" : "Activate"; ?>
                                </button>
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
