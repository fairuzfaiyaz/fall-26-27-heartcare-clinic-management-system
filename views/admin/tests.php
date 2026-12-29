<?php
/* tests.php - laboratory test catalogue. */
$page_title = "Test Catalogue";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Clinic setup</p>
        <h1>Test Catalogue</h1>
        <p>Laboratory tests, their normal ranges and prices.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--primary" href="index.php?page=admin-tests&amp;add=1"><?php echo icon("plus"); ?> New Test</a>
    </div>
</div>

<?php if ($show_form) { ?>
    <section class="panel form-panel">
        <div class="panel__head">
            <div>
                <h2><?php echo $form["test_id"] ? "Edit Test" : "New Test"; ?></h2>
                <p>The normal range is used to flag results as Low, Normal or High.</p>
            </div>
        </div>
        <div class="panel__body">
            <form method="post" action="index.php?page=admin-tests" class="js-validate" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="test_id" value="<?php echo (int) $form["test_id"]; ?>">
                <div class="form-grid form-grid--3">
                    <div class="form-group">
                        <label for="name" class="required">Test Name</label>
                        <input type="text" id="name" name="name" required minlength="2" maxlength="100" class="<?php echo invalid($errors, "name"); ?>" value="<?php echo esc($form["name"]); ?>" placeholder="e.g. Troponin I">
                        <?php echo field_error($errors, "name"); ?>
                    </div>
                    <div class="form-group">
                        <label for="category" class="required">Category</label>
                        <input type="text" id="category" name="category" required maxlength="50" list="category-list" class="<?php echo invalid($errors, "category"); ?>" value="<?php echo esc($form["category"]); ?>">
                        <datalist id="category-list">
                            <?php foreach ($categories as $c) { ?><option value="<?php echo esc($c); ?>"><?php } ?>
                        </datalist>
                        <?php echo field_error($errors, "category"); ?>
                    </div>
                    <div class="form-group">
                        <label for="sample_type" class="required">Sample Type</label>
                        <input type="text" id="sample_type" name="sample_type" required maxlength="50" class="<?php echo invalid($errors, "sample_type"); ?>" value="<?php echo esc($form["sample_type"]); ?>" placeholder="Serum, Plasma, Whole blood">
                        <?php echo field_error($errors, "sample_type"); ?>
                    </div>
                    <div class="form-group">
                        <label for="unit" class="required">Unit</label>
                        <input type="text" id="unit" name="unit" required maxlength="20" class="<?php echo invalid($errors, "unit"); ?>" value="<?php echo esc($form["unit"]); ?>" placeholder="mg/dL">
                        <?php echo field_error($errors, "unit"); ?>
                    </div>
                    <div class="form-group">
                        <label for="normal_min" class="required">Normal Minimum</label>
                        <input type="number" id="normal_min" name="normal_min" required min="0" step="0.01" data-rules="lessthan:normal_max" class="<?php echo invalid($errors, "normal_min"); ?>" value="<?php echo esc($form["normal_min"]); ?>">
                        <?php echo field_error($errors, "normal_min"); ?>
                    </div>
                    <div class="form-group">
                        <label for="normal_max" class="required">Normal Maximum</label>
                        <input type="number" id="normal_max" name="normal_max" required min="0" step="0.01" class="<?php echo invalid($errors, "normal_max"); ?>" value="<?php echo esc($form["normal_max"]); ?>">
                        <?php echo field_error($errors, "normal_max"); ?>
                    </div>
                    <div class="form-group">
                        <label for="price" class="required">Price (<?php echo CURRENCY; ?>)</label>
                        <input type="number" id="price" name="price" required min="1" step="1" data-rules="positive" class="<?php echo invalid($errors, "price"); ?>" value="<?php echo esc($form["price"]); ?>">
                        <?php echo field_error($errors, "price"); ?>
                    </div>
                    <div class="form-group">
                        <label for="status" class="required">Status</label>
                        <select id="status" name="status">
                            <option value="Active"<?php echo selected($form["status"], "Active"); ?>>Active</option>
                            <option value="Inactive"<?php echo selected($form["status"], "Inactive"); ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <a class="button button--light" href="index.php?page=admin-tests">Cancel</a>
                    <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Test</button>
                </div>
            </form>
        </div>
    </section>
<?php } ?>

<section class="panel">
    <div class="toolbar">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" placeholder="Search tests" aria-label="Search tests" data-search="test-list">
        </div>
        <select data-filter="test-list" data-key="category" aria-label="Filter by category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c) { ?>
                <option value="<?php echo esc($c); ?>"><?php echo esc($c); ?></option>
            <?php } ?>
        </select>
        <select data-filter="test-list" data-key="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select>
        <span class="toolbar__count" data-count="test-list"></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Test</th><th>Category</th><th>Sample</th><th>Normal range</th><th>Price</th><th>Ordered</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody id="test-list">
            <?php foreach ($tests as $t) { ?>
                <tr data-row data-status="<?php echo esc($t["status"]); ?>" data-category="<?php echo esc($t["category"]); ?>">
                    <td><span class="cell-main"><?php echo esc($t["name"]); ?></span></td>
                    <td><?php echo esc($t["category"]); ?></td>
                    <td><?php echo esc($t["sample_type"]); ?></td>
                    <td class="nowrap"><?php echo (float) $t["normal_min"]; ?> - <?php echo (float) $t["normal_max"]; ?> <?php echo esc($t["unit"]); ?></td>
                    <td class="nowrap"><?php echo money($t["price"]); ?></td>
                    <td><?php echo $t["times_ordered"]; ?></td>
                    <td><?php echo badge($t["status"]); ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="button button--light button--small" href="index.php?page=admin-tests&amp;edit=<?php echo $t["test_id"]; ?>"><?php echo icon("edit"); ?> Edit</a>
                            <form method="post" action="index.php?page=admin-tests" data-confirm="<?php echo $t["status"] === "Active" ? "Deactivate" : "Activate"; ?> <?php echo esc($t["name"]); ?>?">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="test_id" value="<?php echo $t["test_id"]; ?>">
                                <button type="submit" class="button button--small <?php echo $t["status"] === "Active" ? "button--danger" : "button--light"; ?>"><?php echo $t["status"] === "Active" ? "Deactivate" : "Activate"; ?></button>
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
