<?php
/* prescriptions.php - the list, the form or one printable prescription ($mode). */
$page_title = "Prescriptions";
require __DIR__ . "/../partials/header.php";

if ($mode === "view") { ?>
    <div class="page-head no-print">
        <div>
            <p class="eyebrow">Prescription</p>
            <h1><?php echo prescription_code($rx["prescription_id"]); ?></h1>
            <p>For <?php echo esc($rx["patient"]); ?>, issued <?php echo fmt_date($rx["created_at"]); ?>.</p>
        </div>
        <div class="page-head__actions">
            <a class="button button--light" href="index.php?page=doctor-prescriptions"><?php echo icon("arrow-left"); ?> All prescriptions</a>
            <a class="button button--light" href="index.php?page=doctor-prescriptions&amp;edit=<?php echo $rx["prescription_id"]; ?>"><?php echo icon("edit"); ?> Edit</a>
            <button type="button" class="button button--primary" data-print><?php echo icon("printer"); ?> Print</button>
        </div>
    </div>
    <?php require __DIR__ . "/../partials/prescription-doc.php"; ?>

<?php } elseif ($mode === "form") { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Prescriptions</p>
            <h1><?php echo $form["prescription_id"] ? "Edit " . prescription_code($form["prescription_id"]) : "New Prescription"; ?></h1>
            <p>Choose the appointment, then add one line per medicine.</p>
        </div>
    </div>
    <section class="panel form-panel">
        <div class="panel__body">
            <form method="post" action="index.php?page=doctor-prescriptions" class="js-validate" id="prescription-form" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="prescription_id" value="<?php echo (int) $form["prescription_id"]; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="appointment_id" class="required">Patient / Appointment</label>
                        <?php if ($form["prescription_id"]) { ?>
                            <input type="text" id="appointment_id" value="<?php echo esc($rx["patient"] . " - " . appointment_code($form["appointment_id"])); ?>" readonly>
                        <?php } else { ?>
                            <select id="appointment_id" name="appointment_id" required class="<?php echo invalid($errors, "appointment_id"); ?>">
                                <option value="">Select an appointment</option>
                                <?php foreach ($appointments as $a) { ?>
                                    <option value="<?php echo $a["appointment_id"]; ?>"<?php echo selected($form["appointment_id"], $a["appointment_id"]); ?>>
                                        <?php echo esc($a["full_name"] . " (" . patient_code($a["patient_id"]) . ") - " . fmt_date($a["appointment_date"])); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        <?php } ?>
                        <?php echo field_error($errors, "appointment_id"); ?>
                    </div>
                    <div class="form-group">
                        <label for="follow_up_date">Follow-up Date</label>
                        <input type="date" id="follow_up_date" name="follow_up_date" min="<?php echo date("Y-m-d", strtotime("+1 day")); ?>" 
                               class="<?php echo invalid($errors, "follow_up_date"); ?>" value="<?php echo esc($form["follow_up_date"]); ?>">
                        <?php echo field_error($errors, "follow_up_date"); ?>
                    </div>
                    <div class="form-group form-group--full">
                        <label for="diagnosis" class="required">Diagnosis</label>
                        <input type="text" id="diagnosis" name="diagnosis" required minlength="3" maxlength="255" class="<?php echo invalid($errors, "diagnosis"); ?>" value="<?php echo esc($form["diagnosis"]); ?>">
                        <?php echo field_error($errors, "diagnosis"); ?>
                    </div>
                </div>

                <h3 class="label mt-1">Medicines</h3>
                <?php echo field_error($errors, "medicine"); ?>
                <div class="medicine-rows" id="medicine-rows">
                    <?php foreach ($lines as $line) { ?>
                        <div class="medicine-row">
                            <div class="form-group"><label>Medicine</label><input type="text" name="medicine[]" maxlength="100" list="medicine-list" autocomplete="off" value="<?php echo esc($line["medicine"]); ?>" placeholder="Amlodipine 5 mg"></div>
                            <div class="form-group"><label>Dosage</label><input type="text" name="dosage[]" maxlength="50" value="<?php echo esc($line["dosage"]); ?>" placeholder="1 tablet"></div>
                            <div class="form-group"><label>Frequency</label><input type="text" name="frequency[]" maxlength="50" value="<?php echo esc($line["frequency"]); ?>" placeholder="Once daily"></div>
                            <div class="form-group"><label>Duration</label><input type="text" name="duration[]" maxlength="50" value="<?php echo esc($line["duration"]); ?>" placeholder="30 days"></div>
                            <div class="form-group"><label>Instructions</label><input type="text" name="instructions[]" maxlength="255" value="<?php echo esc($line["instructions"]); ?>" placeholder="After food"></div>
                            <button type="button" class="button button--danger button--small" data-remove-row aria-label="Remove this medicine"><?php echo icon("trash"); ?></button>
                        </div>
                    <?php } ?>
                </div>
                <datalist id="medicine-list"></datalist>
                <button type="button" class="button button--light button--small mt-1" id="add-medicine"><?php echo icon("plus"); ?> Add Medicine</button>

                <div class="form-group mt-1">
                    <label for="advice">Advice and Follow-up Instructions</label>
                    <textarea id="advice" name="advice" maxlength="2000" placeholder="Diet, exercise, warning signs"><?php echo esc($form["advice"]); ?></textarea>
                    <?php echo field_error($errors, "advice"); ?>
                </div>
                <div class="form-actions">
                    <a class="button button--light" href="index.php?page=doctor-prescriptions">Cancel</a>
                    <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Prescription</button>
                </div>
            </form>
        </div>
    </section>

<?php } else { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Workspace</p>
            <h1>Prescriptions</h1>
            <p>Every prescription you have issued.</p>
        </div>
        <div class="page-head__actions">
            <a class="button button--primary" href="index.php?page=doctor-prescriptions&amp;add=1"><?php echo icon("plus"); ?> New Prescription</a>
        </div>
    </div>
    <section class="panel">
        <div class="toolbar">
            <div class="search-box">
                <?php echo icon("search"); ?>
                <input type="search" placeholder="Patient, ID or diagnosis" aria-label="Search prescriptions" data-search="rx-list">
            </div>
            <span class="toolbar__count" data-count="rx-list"></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No.</th><th>Date</th><th>Patient</th><th>Diagnosis</th><th>Medicines</th><th>Follow-up</th><th>Actions</th></tr></thead>
                <tbody id="rx-list">
                <?php if (count($prescriptions) === 0) { ?>
                    <tr class="empty-row"><td colspan="7">You have not written any prescriptions yet.</td></tr>
                <?php }
                foreach ($prescriptions as $p) { ?>
                    <tr data-row>
                        <td class="code"><?php echo prescription_code($p["prescription_id"]); ?></td>
                        <td class="nowrap"><?php echo fmt_date($p["created_at"]); ?></td>
                        <td><span class="cell-main"><?php echo esc($p["full_name"]); ?></span><span class="cell-sub"><?php echo patient_code($p["patient_id"]); ?></span></td>
                        <td><?php echo esc($p["diagnosis"]); ?></td>
                        <td><?php echo $p["medicines"]; ?></td>
                        <td class="nowrap"><?php echo $p["follow_up_date"] ? fmt_date($p["follow_up_date"]) : "-"; ?></td>
                        <td>
                            <div class="row-actions">
                                <a class="button button--light button--small" href="index.php?page=doctor-prescriptions&amp;view=<?php echo $p["prescription_id"]; ?>"><?php echo icon("eye"); ?> View</a>
                                <a class="button button--light button--small" href="index.php?page=doctor-prescriptions&amp;edit=<?php echo $p["prescription_id"]; ?>"><?php echo icon("edit"); ?></a>
                                <form method="post" action="index.php?page=doctor-prescriptions" data-confirm="Delete prescription <?php echo prescription_code($p["prescription_id"]); ?>?">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="prescription_id" value="<?php echo $p["prescription_id"]; ?>">
                                    <button type="submit" class="button button--danger button--small" aria-label="Delete"><?php echo icon("trash"); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<?php } ?>
<?php
$page_scripts = ["doctor-prescription.js"];
require __DIR__ . "/../partials/footer.php";
?>
