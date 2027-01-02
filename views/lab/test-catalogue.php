<?php
/* test-catalogue.php - tests, samples and normal ranges. The admin edits them. */
$page_title = "Test Catalogue";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Reference</p>
        <h1>Test Catalogue</h1>
        <p>Sample types, units and normal ranges used to flag results. The administrator keeps this list up to date.</p>
    </div>
</div>

<section class="stats stats--3" aria-label="Summary">
    <div class="stat">
        <span class="stat__icon"><?php echo icon("book"); ?></span>
        <span class="stat__label">Tests in Catalogue</span>
        <span class="stat__value"><?php echo count($tests); ?></span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--green"><?php echo icon("check-circle"); ?></span>
        <span class="stat__label">Active Tests</span>
        <span class="stat__value"><?php echo $active_count; ?></span>
        <span class="stat__note">Doctors can order these</span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--violet"><?php echo icon("folder"); ?></span>
        <span class="stat__label">Categories</span>
        <span class="stat__value"><?php echo count($categories); ?></span>
    </div>
</section>

<section class="panel">
    <div class="toolbar">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" placeholder="Test name, sample or unit" aria-label="Search tests" data-search="test-list">
        </div>
        <select aria-label="Category" data-filter="test-list" data-key="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c) { ?>
                <option><?php echo esc($c); ?></option>
            <?php } ?>
        </select>
        <select aria-label="Status" data-filter="test-list" data-key="status">
            <option value="">Any status</option>
            <option>Active</option>
            <option>Inactive</option>
        </select>
        <span class="toolbar__count" data-count="test-list"></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Code</th><th>Test</th><th>Category</th><th>Sample</th><th>Normal range</th><th class="text-right">Price</th><th>Last 30 days</th><th>Status</th></tr>
            </thead>
            <tbody id="test-list">
            <?php foreach ($tests as $t) { ?>
                <tr data-row data-category="<?php echo esc($t["category"]); ?>" data-status="<?php echo $t["status"]; ?>">
                    <td class="code">T-<?php echo str_pad($t["test_id"], 3, "0", STR_PAD_LEFT); ?></td>
                    <td class="cell-main"><?php echo esc($t["name"]); ?></td>
                    <td><?php echo esc($t["category"]); ?></td>
                    <td><?php echo esc($t["sample_type"]); ?></td>
                    <td class="nowrap"><?php echo (float) $t["normal_min"]; ?> - <?php echo (float) $t["normal_max"]; ?> <?php echo esc($t["unit"]); ?></td>
                    <td class="text-right nowrap"><?php echo money($t["price"]); ?></td>
                    <td><?php echo $t["done_30"]; ?> result(s)</td>
                    <td><?php echo badge($t["status"]); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . "/../partials/footer.php"; ?>
