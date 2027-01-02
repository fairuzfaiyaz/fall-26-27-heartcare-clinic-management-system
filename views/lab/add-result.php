<?php
/* add-result.php - the orders that wait for results, or the form of one order. */
$page_title = "Add Test Result";
require __DIR__ . "/../partials/header.php";
if ($order === null) { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Results</p>
            <h1>Add Test Results</h1>
            <p>Choose an order. Orders with a collected sample are listed first.</p>
        </div>
    </div>
    <section class="panel">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Order</th><th>Patient</th><th>Progress</th><th>Priority</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php if (count($waiting) === 0) { ?>
                    <tr class="empty-row"><td colspan="6">No orders are waiting for results.</td></tr>
                <?php }
                foreach ($waiting as $o) { ?>
                    <tr>
                        <td class="nowrap"><span class="cell-main code"><?php echo order_code($o["order_id"]); ?></span><span class="cell-sub"><?php echo fmt_datetime($o["created_at"]); ?></span></td>
                        <td><?php echo esc($o["patient"]); ?></td>
                        <td><?php echo $o["done"]; ?> of <?php echo $o["test_count"]; ?> results</td>
                        <td><?php echo badge($o["priority"]); ?></td>
                        <td><?php echo badge($o["status"]); ?></td>
                        <td><a class="button button--secondary button--small" href="index.php?page=lab-add-result&amp;order=<?php echo $o["order_id"]; ?>">Open</a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<?php } else { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow"><?php echo esc($order["priority"]); ?> priority &middot; <?php echo esc($order["status"]); ?></p>
            <h1>Results for <?php echo order_code($order_id); ?></h1>
            <p><?php echo esc($order["patient"]); ?> (<?php echo patient_code($order["patient_id"]); ?>), <?php echo age($order["date_of_birth"]); ?> years, <?php echo esc($order["gender"]); ?>. Ordered by <?php echo esc($order["doctor"]); ?>.</p>
        </div>
        <div class="page-head__actions">
            <a class="button button--light" href="index.php?page=lab-queue"><?php echo icon("arrow-left"); ?> Queue</a>
            <?php if ($order["status"] === "Completed") { ?>
                <a class="button button--light" href="index.php?page=lab-reports&amp;view=<?php echo $order_id; ?>"><?php echo icon("file"); ?> Report</a>
            <?php } ?>
        </div>
    </div>

    <?php if ($order["clinical_notes"]) { ?>
        <div class="alert alert--info"><?php echo icon("info"); ?><span>Doctor's note: <?php echo esc($order["clinical_notes"]); ?></span></div>
    <?php }
    if (isset($errors["form"])) { ?>
        <div class="alert alert--error"><?php echo icon("alert"); ?><span><?php echo esc($errors["form"]); ?></span></div>
    <?php } ?>

    <?php if ($order["status"] === "Pending") { ?>
        <section class="panel">
            <div class="panel__body">
                <div class="empty-state">
                    <?php echo icon("test-tube"); ?>
                    <p>The sample has not been collected yet. Collect it first, then enter the results.</p>
                    <form method="post" action="index.php?page=lab-add-result">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="collect">
                        <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                        <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Sample collected</button>
                    </form>
                </div>
            </div>
        </section>
    <?php } else { ?>
        <form method="post" action="index.php?page=lab-add-result" class="js-validate" novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
            <section class="panel">
                <div class="panel__head">
                    <div>
                        <h2>Tests</h2>
                        <p>Leave a box empty if that result is not ready. The flag is set from the normal range when you save.</p>
                    </div>
                </div>
                <div class="panel__body">
                    <div class="result-rows">
                        <?php foreach ($order["items"] as $item) {
                            $id = $item["item_id"];
                            $value = $values[$id] ?? "";
                            $prev = $item["previous"]; ?>
                            <div class="result-row">
                                <div class="result-row__test">
                                    <strong><?php echo esc($item["name"]); ?></strong>
                                    <small><?php echo esc($item["sample_type"]); ?> &middot; Normal <?php echo (float) $item["normal_min"]; ?> - <?php echo (float) $item["normal_max"]; ?> <?php echo esc($item["unit"]); ?></small>
                                    <small>
                                        <?php echo $prev ? "Last time: " . (float) $prev["result_value"] . " " . esc($item["unit"]) . " (" . esc($prev["result_flag"]) . ", " . fmt_date($prev["result_date"]) . ")" : "No earlier result"; ?>
                                    </small>
                                    <?php if ($item["result_value"] !== null) { ?>
                                        <small>Saved by <?php echo esc($item["technician"] ?? "-"); ?>, <?php echo fmt_datetime($item["result_date"]); ?></small>
                                    <?php } ?>
                                </div>
                                <div class="form-group">
                                    <label for="result-<?php echo $id; ?>">Result (<?php echo esc($item["unit"]); ?>)</label>
                                    <input type="number" step="any" min="0" max="99999" id="result-<?php echo $id; ?>" name="result[<?php echo $id; ?>]" data-rules="with:remarks-<?php echo $id; ?>"
                                           data-low="<?php echo (float) $item["normal_min"]; ?>" data-high="<?php echo (float) $item["normal_max"]; ?>"
                                           class="<?php echo invalid($errors, "result[$id]"); ?>" value="<?php echo esc($value); ?>">
                                    <?php echo field_error($errors, "result[$id]"); ?>
                                </div>
                                <div class="form-group">
                                    <label for="remarks-<?php echo $id; ?>">Remarks</label>
                                    <input type="text" maxlength="255" id="remarks-<?php echo $id; ?>" name="remarks[<?php echo $id; ?>]" placeholder="Optional" value="<?php echo esc($remarks[$id] ?? ""); ?>">
                                    <?php echo field_error($errors, "remarks[$id]"); ?>
                                </div>
                                <div class="flag-preview" data-flag-for="result-<?php echo $id; ?>">
                                    <?php echo $item["result_flag"] ? badge($item["result_flag"]) : '<span class="muted">No result</span>'; ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Results</button>
                    </div>
                </div>
            </section>
        </form>
    <?php }
}
$page_scripts = ["lab-result.js"];
require __DIR__ . "/../partials/footer.php"; ?>
