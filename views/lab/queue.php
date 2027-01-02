<?php
/* queue.php - every order, the most urgent first. js/lab-queue.js collects a sample without a reload. */
$page_title = "Lab Queue";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Laboratory</p>
        <h1>Lab Queue</h1>
        <p>Collect the sample, then enter the results. Emergency and urgent orders are listed first.</p>
    </div>
</div>

<section class="panel">
    <form method="get" action="index.php" class="toolbar">
        <input type="hidden" name="page" value="lab-queue">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" name="q" value="<?php echo esc($q); ?>" placeholder="Patient name, LAB or patient ID" aria-label="Search orders">
        </div>
        <select name="status" aria-label="Status" data-autosubmit>
            <option value="">Open orders</option>
            <?php foreach (["Pending" => "Waiting for sample", "Processing" => "Processing", "Completed" => "Completed", "Cancelled" => "Cancelled", "all" => "All orders"] as $value => $label) { ?>
                <option value="<?php echo $value; ?>"<?php echo selected($status, $value); ?>><?php echo $label; ?></option>
            <?php } ?>
        </select>
        <select name="priority" aria-label="Priority" data-autosubmit>
            <option value="">Any priority</option>
            <?php foreach (["Emergency", "Urgent", "Normal"] as $p) { ?>
                <option<?php echo selected($priority, $p); ?>><?php echo $p; ?></option>
            <?php } ?>
        </select>
        <button type="submit" class="button button--light button--small">Search</button>
        <?php if ($q !== "" || $status !== "" || $priority !== "") { ?>
            <a class="text-link" href="index.php?page=lab-queue">Clear</a>
        <?php } ?>
        <span class="toolbar__count"><?php echo $total; ?> order(s)</span>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Order</th><th>Patient</th><th>Tests</th><th>Doctor</th><th>Priority</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($total === 0) { ?>
                <tr class="empty-row"><td colspan="7">No orders match these filters.</td></tr>
            <?php }
            foreach ($orders as $o) { ?>
                <tr>
                    <td class="nowrap"><span class="cell-main code"><?php echo order_code($o["order_id"]); ?></span><span class="cell-sub"><?php echo fmt_datetime($o["created_at"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($o["patient"]); ?></span><span class="cell-sub"><?php echo patient_code($o["patient_id"]); ?></span></td>
                    <td>
                        <span class="cell-main"><?php echo esc($o["tests"]); ?></span>
                        <span class="cell-sub"><?php echo $o["done"]; ?> of <?php echo $o["test_count"]; ?> results<?php echo $o["clinical_notes"] ? " &middot; " . esc($o["clinical_notes"]) : ""; ?></span>
                    </td>
                    <td><?php echo esc($o["doctor"]); ?></td>
                    <td><?php echo badge($o["priority"]); ?></td>
                    <td data-status-cell><?php echo badge($o["status"]); ?></td>
                    <td>
                        <div class="row-actions">
                            <?php if ($o["status"] === "Pending") { ?>
                                <form method="post" action="index.php?page=lab-queue" class="js-collect">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="collect">
                                    <input type="hidden" name="order_id" value="<?php echo $o["order_id"]; ?>">
                                    <button type="submit" class="button button--secondary button--small"><?php echo icon("test-tube"); ?> Sample collected</button>
                                </form>
                            <?php } elseif ($o["status"] === "Processing") { ?>
                                <a class="button button--primary button--small" href="index.php?page=lab-add-result&amp;order=<?php echo $o["order_id"]; ?>"><?php echo icon("edit"); ?> Enter results</a>
                            <?php } elseif ($o["status"] === "Completed") { ?>
                                <a class="button button--light button--small" href="index.php?page=lab-reports&amp;view=<?php echo $o["order_id"]; ?>"><?php echo icon("file"); ?> Report</a>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/../partials/pagination.php"; ?>
</section>
<?php
$page_scripts = ["lab-queue.js"];
require __DIR__ . "/../partials/footer.php";
?>
