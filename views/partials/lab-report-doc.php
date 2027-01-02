<?php
/* lab-report-doc.php - a printable laboratory report. Used by the doctor,
   the patient and the lab. Needs $order from load_lab_order(). */
$doc_title = "Laboratory Report";
$doc_number = order_code($order["order_id"]);
$doc_date = "Ordered " . fmt_date($order["created_at"]);
?>
<article class="panel doc print-target">
    <?php require __DIR__ . "/doc-header.php"; ?>
    <div class="doc__parties">
        <div>
            <h3>Patient</h3>
            <p><strong><?php echo esc($order["patient"]); ?></strong> (<?php echo patient_code($order["patient_id"]); ?>)</p>
            <p><?php echo age($order["date_of_birth"]); ?> years, <?php echo esc($order["gender"]); ?></p>
        </div>
        <div>
            <h3>Requested by</h3>
            <p><strong><?php echo esc($order["doctor"]); ?></strong>, <?php echo esc($order["department"]); ?></p>
            <p>Priority: <?php echo esc($order["priority"]); ?> &middot; Status: <?php echo esc($order["status"]); ?></p>
            <?php if ($order["clinical_notes"]) { ?><p>Note: <?php echo esc($order["clinical_notes"]); ?></p><?php } ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Test</th><th>Sample</th><th>Result</th><th>Normal range</th><th>Flag</th><th>Remarks</th></tr></thead>
            <tbody>
            <?php foreach ($order["items"] as $item) { ?>
                <tr>
                    <td class="cell-main"><?php echo esc($item["name"]); ?></td>
                    <td><?php echo esc($item["sample_type"]); ?><span class="cell-sub"><?php echo $item["sample_date"] ? "Collected " . fmt_date($item["sample_date"]) : "Not collected yet"; ?></span></td>
                    <td class="nowrap"><?php echo $item["result_value"] === null ? '<span class="muted">Waiting</span>' : "<strong>" . (float) $item["result_value"] . "</strong> " . esc($item["unit"]); ?></td>
                    <td class="nowrap"><?php echo (float) $item["normal_min"]; ?> - <?php echo (float) $item["normal_max"]; ?> <?php echo esc($item["unit"]); ?></td>
                    <td><?php echo $item["result_flag"] ? badge($item["result_flag"]) : badge("Pending"); ?></td>
                    <td><?php echo esc($item["remarks"] ?: "-"); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <div class="doc__footer">
        <div>
            <?php $tech = array_filter(array_column($order["items"], "technician")); ?>
            <p><strong>Tested by:</strong> <?php echo $tech ? esc(implode(", ", array_unique($tech))) : "-"; ?></p>
            <p><?php echo $order["completed_at"] ? "Report completed " . fmt_datetime($order["completed_at"]) : "Some results are still pending."; ?></p>
        </div>
        <div class="signature">Laboratory In-charge</div>
    </div>
</article>
