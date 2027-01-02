<?php
/* reports.php - the finished reports, or one printable report ($order). */
$page_title = "Lab Reports";
require __DIR__ . "/../partials/header.php";
if ($order) { ?>
    <div class="page-head no-print">
        <div>
            <p class="eyebrow">Lab report</p>
            <h1><?php echo order_code($order["order_id"]); ?></h1>
            <p><?php echo esc($order["patient"]); ?>, ordered by <?php echo esc($order["doctor"]); ?>.</p>
        </div>
        <div class="page-head__actions">
            <a class="button button--light" href="index.php?page=lab-reports"><?php echo icon("arrow-left"); ?> All reports</a>
            <?php if ($order["status"] !== "Pending") { ?>
                <a class="button button--light" href="index.php?page=lab-add-result&amp;order=<?php echo $order["order_id"]; ?>"><?php echo icon("edit"); ?> Correct results</a>
            <?php } ?>
            <button type="button" class="button button--primary" data-print><?php echo icon("printer"); ?> Print</button>
        </div>
    </div>
    <?php require __DIR__ . "/../partials/lab-report-doc.php";
} else { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Reports</p>
            <h1>Lab Reports</h1>
            <p>Find a patient's reports to view or print them.</p>
        </div>
    </div>

    <section class="panel">
        <form method="get" action="index.php" class="toolbar">
            <input type="hidden" name="page" value="lab-reports">
            <div class="search-box">
                <?php echo icon("search"); ?>
                <input type="search" name="q" value="<?php echo esc($q); ?>" placeholder="Patient name, phone, patient or LAB ID" aria-label="Search reports">
            </div>
            <label class="check-row"><input type="checkbox" name="all" value="1" data-autosubmit<?php echo checked($show_all); ?>> Include orders in progress</label>
            <button type="submit" class="button button--light button--small">Search</button>
            <?php if ($q !== "" || $show_all) { ?>
                <a class="text-link" href="index.php?page=lab-reports">Clear</a>
            <?php } ?>
            <span class="toolbar__count"><?php echo $total; ?> report(s)</span>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Report</th><th>Patient</th><th>Tests</th><th>Ordered by</th><th>Result</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($total === 0) { ?>
                    <tr class="empty-row"><td colspan="6">No reports found.</td></tr>
                <?php }
                foreach ($reports as $r) { ?>
                    <tr>
                        <td class="nowrap">
                            <span class="cell-main code"><?php echo order_code($r["order_id"]); ?></span>
                            <span class="cell-sub"><?php echo $r["completed_at"] ? "Completed " . fmt_date($r["completed_at"]) : "Ordered " . fmt_date($r["created_at"]); ?></span>
                        </td>
                        <td><span class="cell-main"><?php echo esc($r["patient"]); ?></span><span class="cell-sub"><?php echo patient_code($r["patient_id"]); ?></span></td>
                        <td><?php echo esc($r["tests"]); ?></td>
                        <td><?php echo esc($r["doctor"]); ?></td>
                        <td>
                            <?php if ($r["status"] === "Completed") {
                                echo $r["abnormal"] > 0 ? badge("Needs review") : badge("Normal");
                            } else {
                                echo badge($r["status"]);
                            } ?>
                        </td>
                        <td><a class="button button--light button--small" href="index.php?page=lab-reports&amp;view=<?php echo $r["order_id"]; ?>"><?php echo icon("eye"); ?> View</a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . "/../partials/pagination.php"; ?>
    </section>
<?php }
require __DIR__ . "/../partials/footer.php"; ?>
