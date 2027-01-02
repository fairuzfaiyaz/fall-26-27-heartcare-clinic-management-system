<?php
/* results.php - every entered result, the newest first. */
$page_title = "Manage Results";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Results</p>
        <h1>Manage Test Results</h1>
        <p>Check entered results and correct a value when needed. Corrections are kept in the audit log.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--primary" href="index.php?page=lab-add-result"><?php echo icon("plus"); ?> Add Results</a>
    </div>
</div>

<section class="stats stats--3" aria-label="Results by flag">
    <?php foreach (["Normal" => ["check-circle", "green"], "High" => ["alert", "red"], "Low" => ["activity", "amber"]] as $name => $look) { ?>
        <a class="stat" href="index.php?page=lab-results&amp;flag=<?php echo $name; ?>">
            <span class="stat__icon stat__icon--<?php echo $look[1]; ?>"><?php echo icon($look[0]); ?></span>
            <span class="stat__label"><?php echo $name; ?> results</span>
            <span class="stat__value"><?php echo $flag_counts[$name]; ?></span>
        </a>
    <?php } ?>
</section>

<section class="panel">
    <form method="get" action="index.php" class="toolbar">
        <input type="hidden" name="page" value="lab-results">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" name="q" value="<?php echo esc($q); ?>" placeholder="Patient, test, LAB or patient ID" aria-label="Search results">
        </div>
        <select name="flag" aria-label="Flag" data-autosubmit>
            <option value="">Any flag</option>
            <?php foreach (["Normal", "High", "Low"] as $f) { ?>
                <option<?php echo selected($flag, $f); ?>><?php echo $f; ?></option>
            <?php } ?>
        </select>
        <label class="check-row"><input type="checkbox" name="mine" value="1" data-autosubmit<?php echo checked($mine); ?>> Only mine</label>
        <button type="submit" class="button button--light button--small">Search</button>
        <?php if ($q !== "" || $flag !== "" || $mine) { ?>
            <a class="text-link" href="index.php?page=lab-results">Clear</a>
        <?php } ?>
        <span class="toolbar__count"><?php echo $total; ?> result(s)</span>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Order</th><th>Patient</th><th>Test</th><th>Result</th><th>Normal range</th><th>Flag</th><th>Entered by</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($total === 0) { ?>
                <tr class="empty-row"><td colspan="8">No results match these filters.</td></tr>
            <?php }
            foreach ($results as $r) { ?>
                <tr>
                    <td class="nowrap"><span class="cell-main code"><?php echo order_code($r["order_id"]); ?></span><span class="cell-sub"><?php echo fmt_datetime($r["result_date"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($r["patient"]); ?></span><span class="cell-sub"><?php echo patient_code($r["patient_id"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($r["name"]); ?></span><?php if ($r["remarks"]) { ?><span class="cell-sub"><?php echo esc($r["remarks"]); ?></span><?php } ?></td>
                    <td class="nowrap"><strong><?php echo (float) $r["result_value"]; ?></strong> <?php echo esc($r["unit"]); ?></td>
                    <td class="nowrap"><?php echo (float) $r["normal_min"]; ?> - <?php echo (float) $r["normal_max"]; ?></td>
                    <td><?php echo badge($r["result_flag"]); ?></td>
                    <td><?php echo esc($r["technician"] ?? "-"); ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="button button--light button--small" href="index.php?page=lab-add-result&amp;order=<?php echo $r["order_id"]; ?>#result-<?php echo $r["item_id"]; ?>"><?php echo icon("edit"); ?> Correct</a>
                            <a class="button button--light button--small" href="index.php?page=lab-reports&amp;view=<?php echo $r["order_id"]; ?>" aria-label="Report"><?php echo icon("file"); ?></a>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/../partials/pagination.php"; ?>
</section>
<?php require __DIR__ . "/../partials/footer.php"; ?>
