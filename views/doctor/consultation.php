<?php
/* consultation.php - the waiting list, or the form of one visit. */
$page_title = "Consultation";
require __DIR__ . "/../partials/header.php";

if (!$appointment) { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Workspace</p>
            <h1>Patient Consultation</h1>
            <p>Pick a patient from today's queue to record the visit.</p>
        </div>
    </div>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Waiting to Be Seen</h2>
                <p>Pending and confirmed appointments for today and earlier days.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Patient</th><th>Age / Gender</th><th>Appointment</th><th>Reason</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php if (count($queue) === 0) { ?>
                    <tr class="empty-row"><td colspan="6">Nobody is waiting.</td></tr>
                <?php }
                foreach ($queue as $a) { ?>
                    <tr>
                        <td><span class="cell-main"><?php echo esc($a["full_name"]); ?></span><span class="cell-sub"><?php echo patient_code($a["patient_id"]); ?></span></td>
                        <td><?php echo age($a["date_of_birth"]); ?> / <?php echo esc($a["gender"]); ?></td>
                        <td class="nowrap"><span class="cell-main"><?php echo fmt_date($a["appointment_date"]); ?></span><span class="cell-sub"><?php echo fmt_time($a["start_time"]); ?></span></td>
                        <td><?php echo esc($a["reason"]); ?></td>
                        <td><?php echo badge($a["status"]); ?></td>
                        <td><a class="button button--primary button--small" href="index.php?page=doctor-consultation&amp;appointment=<?php echo $a["appointment_id"]; ?>">Start <?php echo icon("arrow-right"); ?></a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Recent Consultations</h2>
                <p>Open one to read or correct the notes.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Patient</th><th>Diagnosis</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r) { ?>
                    <tr>
                        <td class="nowrap"><?php echo fmt_date($r["appointment_date"]); ?></td>
                        <td><span class="cell-main"><?php echo esc($r["full_name"]); ?></span><span class="cell-sub"><?php echo patient_code($r["patient_id"]); ?></span></td>
                        <td><?php echo esc($r["diagnosis"]); ?></td>
                        <td><a class="button button--light button--small" href="index.php?page=doctor-consultation&amp;appointment=<?php echo $r["appointment_id"]; ?>">Open</a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<?php } else { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow"><?php echo appointment_code($appointment_id); ?> &middot; <?php echo fmt_date($appointment["appointment_date"]); ?>, <?php echo fmt_time($appointment["start_time"]); ?></p>
            <h1><?php echo esc($appointment["full_name"]); ?></h1>
            <p>Reason for visit: <?php echo esc($appointment["reason"] ?: "Not given"); ?></p>
        </div>
        <div class="page-head__actions">
            <a class="button button--light" href="index.php?page=doctor-consultation"><?php echo icon("arrow-left"); ?> Back to queue</a>
            <?php if ($done) { ?>
                <a class="button button--secondary" href="<?php echo $prescription_id ? "index.php?page=doctor-prescriptions&amp;view=" . $prescription_id : "index.php?page=doctor-prescriptions&amp;add=1&amp;appointment=" . $appointment_id; ?>">
                    <?php echo icon("pill"); ?> <?php echo $prescription_id ? "View Prescription" : "Write Prescription"; ?>
                </a>
                <a class="button button--secondary" href="<?php echo $order_id ? "index.php?page=doctor-lab-orders&amp;view=" . $order_id : "index.php?page=doctor-lab-orders&amp;add=1&amp;appointment=" . $appointment_id; ?>">
                    <?php echo icon("flask"); ?> <?php echo $order_id ? "View Lab Order" : "Order Lab Tests"; ?>
                </a>
            <?php } ?>
        </div>
    </div>

    <div class="grid-main">
        <section class="panel form-panel">
            <div class="panel__head">
                <div>
                    <h2><?php echo $done ? "Consultation Notes" : "Record Consultation"; ?></h2>
                    <p><?php echo $done ? "Saved. You can correct the notes and save again." : "Saving completes the appointment and creates the invoice."; ?></p>
                </div>
                <?php echo badge($appointment["status"]); ?>
            </div>
            <div class="panel__body">
                <?php if ($appointment["appointment_date"] > date("Y-m-d")) { ?>
                    <div class="empty-state">
                        <?php echo icon("calendar"); ?>
                        <p>This visit is on <?php echo fmt_date($appointment["appointment_date"]); ?>. You can record the consultation on that day.</p>
                    </div>
                <?php } else { ?>
                    <form method="post" action="index.php?page=doctor-consultation&amp;appointment=<?php echo $appointment_id; ?>" class="js-validate" novalidate>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="appointment_id" value="<?php echo $appointment_id; ?>">
                        <h3 class="label">Vital signs (optional)</h3>
                        <div class="form-grid form-grid--3">
                            <?php foreach ($vitals as $name => $info) { ?>
                                <div class="form-group">
                                    <label for="<?php echo $name; ?>"><?php echo esc($info[0]); ?> (<?php echo esc($info[3]); ?>)</label>
                                    <input type="number" id="<?php echo $name; ?>" name="<?php echo $name; ?>" step="<?php echo in_array($name, ["temperature", "weight", "blood_glucose"]) ? "0.1" : "1"; ?>"
                                           <?php echo $name === "bp_systolic" ? 'data-rules="with:bp_diastolic"' : ""; ?><?php echo $name === "bp_diastolic" ? 'data-rules="with:bp_systolic lessthan:bp_systolic"' : ""; ?>
                                           min="<?php echo $info[1]; ?>" max="<?php echo $info[2]; ?>" class="<?php echo invalid($errors, $name); ?>" value="<?php echo esc($form[$name]); ?>">
                                    <?php echo field_error($errors, $name); ?>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="form-grid mt-1">
                            <div class="form-group form-group--full">
                                <label for="symptoms" class="required">Symptoms / Complaint</label>
                                <textarea id="symptoms" name="symptoms" required minlength="3" maxlength="2000" class="<?php echo invalid($errors, "symptoms"); ?>"><?php echo esc($form["symptoms"]); ?></textarea>
                                <?php echo field_error($errors, "symptoms"); ?>
                            </div>
                            <div class="form-group form-group--full">
                                <label for="diagnosis" class="required">Diagnosis</label>
                                <input type="text" id="diagnosis" name="diagnosis" required minlength="3" maxlength="255" class="<?php echo invalid($errors, "diagnosis"); ?>" value="<?php echo esc($form["diagnosis"]); ?>">
                                <?php echo field_error($errors, "diagnosis"); ?>
                            </div>
                            <div class="form-group">
                                <label for="treatment">Treatment Plan</label>
                                <textarea id="treatment" name="treatment" maxlength="2000"><?php echo esc($form["treatment"]); ?></textarea>
                                <?php echo field_error($errors, "treatment"); ?>
                            </div>
                            <div class="form-group">
                                <label for="notes">Private Notes</label>
                                <textarea id="notes" name="notes" maxlength="2000"><?php echo esc($form["notes"]); ?></textarea>
                                <?php echo field_error($errors, "notes"); ?>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="button button--primary"><?php echo icon("check"); ?> <?php echo $done ? "Save Changes" : "Complete Consultation"; ?></button>
                        </div>
                    </form>
                <?php } ?>
            </div>
        </section>

        <div>
            <section class="panel">
                <div class="panel__head"><div><h2>Patient</h2></div></div>
                <div class="panel__body">
                    <div class="profile-head">
                        <span class="avatar avatar--large"><?php echo esc(initials($appointment["full_name"])); ?></span>
                        <div>
                            <h3><?php echo esc($appointment["full_name"]); ?></h3>
                            <p><?php echo patient_code($appointment["patient_id"]); ?></p>
                        </div>
                    </div>
                    <dl class="detail-list">
                        <dt>Age</dt><dd><?php echo age($appointment["date_of_birth"]); ?> years</dd>
                        <dt>Gender</dt><dd><?php echo esc($appointment["gender"]); ?></dd>
                        <dt>Blood group</dt><dd><?php echo esc($appointment["blood_group"] ?: "Unknown"); ?></dd>
                        <dt>Phone</dt><dd><?php echo esc($appointment["phone"]); ?></dd>
                        <dt>Emergency</dt><dd><?php echo esc($appointment["emergency_name"] ? $appointment["emergency_name"] . ", " . $appointment["emergency_phone"] : "Not given"); ?></dd>
                    </dl>
                    <p class="mt-1 mb-0"><a class="text-link" href="index.php?page=doctor-patient-timeline&amp;patient=<?php echo $appointment["patient_id"]; ?>">Full medical timeline <?php echo icon("arrow-right"); ?></a></p>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><div><h2>Previous Visits</h2></div></div>
                <div class="panel__body">
                    <?php if (count($history) === 0) { ?>
                        <p class="muted">This is the patient's first recorded visit.</p>
                    <?php } ?>
                    <div class="item-list">
                        <?php foreach ($history as $h) { ?>
                            <div class="list-item">
                                <div class="list-item__body">
                                    <strong><?php echo esc($h["diagnosis"]); ?></strong>
                                    <small><?php echo fmt_date($h["appointment_date"]); ?> &middot; <?php echo esc($h["doctor"]); ?></small>
                                    <?php if ($h["bp_systolic"]) { ?>
                                        <small>BP <?php echo $h["bp_systolic"]; ?>/<?php echo $h["bp_diastolic"]; ?> mmHg &middot; Pulse <?php echo $h["pulse"]; ?> bpm</small>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </section>
        </div>
    </div>
<?php } ?>
<?php require __DIR__ . "/../partials/footer.php"; ?>
