<?php
/* prescription-doc.php - a printable prescription. Used by the doctor's and
   the patient's prescription pages. Needs $rx from load_prescription(). */
$doc_title = "Prescription";
$doc_number = prescription_code($rx["prescription_id"]);
$doc_date = fmt_date($rx["created_at"]);
?>
<article class="panel doc print-target">
    <?php require __DIR__ . "/doc-header.php"; ?>
    <div class="doc__parties">
        <div>
            <h3>Patient</h3>
            <p><strong><?php echo esc($rx["patient"]); ?></strong> (<?php echo patient_code($rx["patient_id"]); ?>)</p>
            <p><?php echo age($rx["date_of_birth"]); ?> years, <?php echo esc($rx["gender"]); ?><?php echo $rx["blood_group"] ? ", blood group " . esc($rx["blood_group"]) : ""; ?></p>
        </div>
        <div>
            <h3>Doctor</h3>
            <p><strong><?php echo esc($rx["doctor"]); ?></strong></p>
            <p><?php echo esc($rx["specialization"]); ?>, <?php echo esc($rx["department"]); ?></p>
            <p><?php echo esc($rx["qualification"]); ?> &middot; Reg. <?php echo esc($rx["license_no"]); ?></p>
        </div>
    </div>
    <div class="doc__section">
        <h3>Diagnosis</h3>
        <p><?php echo esc($rx["diagnosis"]); ?></p>
    </div>
    <div class="doc__section">
        <h3>Medicines</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th></tr></thead>
                <tbody>
                <?php foreach ($rx["items"] as $n => $item) { ?>
                    <tr>
                        <td><?php echo $n + 1; ?></td>
                        <td class="cell-main"><?php echo esc($item["medicine"]); ?></td>
                        <td><?php echo esc($item["dosage"]); ?></td>
                        <td><?php echo esc($item["frequency"]); ?></td>
                        <td><?php echo esc($item["duration"]); ?></td>
                        <td><?php echo esc($item["instructions"] ?: "-"); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($rx["advice"]) { ?>
        <div class="doc__section">
            <h3>Advice</h3>
            <p><?php echo nl2br(esc($rx["advice"])); ?></p>
        </div>
    <?php } ?>
    <div class="doc__footer">
        <div>
            <p><strong>Follow-up:</strong> <?php echo $rx["follow_up_date"] ? fmt_date($rx["follow_up_date"]) : "As needed"; ?></p>
            <p>Bring this prescription to your next visit.</p>
        </div>
        <div class="signature"><?php echo esc($rx["doctor"]); ?></div>
    </div>
</article>
