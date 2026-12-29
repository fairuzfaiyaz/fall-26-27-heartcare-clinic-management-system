<?php
/* appointments.php - every appointment, with the correction form. */
$page_title = "Appointments";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Operations</p>
        <h1>Clinic Appointments</h1>
        <p>Search, correct or cancel any appointment. Cancelled appointments stay in the history.</p>
    </div>
</div>

<section class="stats" aria-label="Appointments by status">
    <?php
    $icons = ["Pending" => ["clock", "amber"], "Confirmed" => ["calendar", ""], "Completed" => ["check-circle", "green"], "Cancelled" => ["x", "red"]];
    foreach ($icons as $name => $look) { ?>
        <a class="stat" href="index.php?page=admin-appointments&amp;status=<?php echo $name; ?>">
            <span class="stat__icon stat__icon--<?php echo $look[1]; ?>"><?php echo icon($look[0]); ?></span>
            <span class="stat__label"><?php echo $name; ?></span>
            <span class="stat__value"><?php echo $by_status[$name] ?? 0; ?></span>
        </a>
    <?php } ?>
</section>

<?php if ($editing) { ?>
    <section class="panel form-panel">
        <div class="panel__head">
            <div>
                <h2>Correct <?php echo appointment_code($editing["appointment_id"]); ?></h2>
                <p>Patient: <?php echo esc($editing["patient"]); ?>. Change the doctor or date to see their free times.</p>
            </div>
        </div>
        <div class="panel__body">
            <?php if (!$can_edit) { ?>
                <div class="alert alert--info"><?php echo icon("info"); ?><span>This visit is completed or cancelled and can no longer be changed.</span></div>
            <?php } else { ?>
                <form method="post" action="index.php?page=admin-appointments" class="js-validate" id="correct-form" novalidate>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="appointment_id" id="appointment_id" value="<?php echo $editing["appointment_id"]; ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="doctor_id" class="required">Doctor</label>
                            <select id="doctor_id" name="doctor_id" required class="<?php echo invalid($errors, "doctor_id"); ?>">
                                <?php foreach ($doctors as $d) {
                                    if ($d["status"] !== "Active" && $d["doctor_id"] != $editing["doctor_id"]) {
                                        continue;
                                    } ?>
                                    <option value="<?php echo $d["doctor_id"]; ?>"<?php echo selected($editing["doctor_id"], $d["doctor_id"]); ?>><?php echo esc($d["full_name"] . " - " . $d["department"]); ?></option>
                                <?php } ?>
                            </select>
                            <?php echo field_error($errors, "doctor_id"); ?>
                        </div>
                        <div class="form-group">
                            <label for="appointment_date" class="required">Date</label>
                            <input type="date" id="appointment_date" name="appointment_date" min="<?php echo date("Y-m-d"); ?>" required data-rules="future"
                                   class="<?php echo invalid($errors, "appointment_date"); ?>" value="<?php echo esc($editing["appointment_date"]); ?>">
                            <?php echo field_error($errors, "appointment_date"); ?>
                        </div>
                        <div class="form-group">
                            <label for="start_time" class="required">Time</label>
                            <select id="start_time" name="start_time" required class="<?php echo invalid($errors, "start_time"); ?>">
                                <?php if (count($slots) === 0) { ?>
                                    <option value="">No free time on this date</option>
                                <?php }
                                foreach ($slots as $slot) { ?>
                                    <option value="<?php echo $slot; ?>"<?php echo selected(substr($editing["start_time"], 0, 5), $slot); ?>><?php echo fmt_time($slot); ?></option>
                                <?php } ?>
                            </select>
                            <?php echo field_error($errors, "start_time"); ?>
                        </div>
                        <div class="form-group">
                            <label for="status" class="required">Status</label>
                            <select id="status" name="status">
                                <?php foreach (["Pending", "Confirmed", "Cancelled"] as $s) { ?>
                                    <option value="<?php echo $s; ?>"<?php echo selected($editing["status"], $s); ?>><?php echo $s; ?></option>
                                <?php } ?>
                            </select>
                            <?php echo field_error($errors, "status"); ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <a class="button button--light" href="index.php?page=admin-appointments">Close</a>
                        <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Changes</button>
                    </div>
                </form>
            <?php } ?>
        </div>
    </section>
<?php } ?>

<section class="panel">
    <form class="toolbar" method="get" action="index.php">
            <input type="hidden" name="page" value="admin-appointments">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" name="q" value="<?php echo esc($q); ?>" placeholder="Patient name, phone or ID" aria-label="Search">
        </div>
        <input type="date" name="date" value="<?php echo esc($date); ?>" aria-label="Date">
        <select name="doctor" aria-label="Doctor">
            <option value="">All doctors</option>
            <?php foreach ($doctors as $d) { ?>
                <option value="<?php echo $d["doctor_id"]; ?>"<?php echo selected($doctor, $d["doctor_id"]); ?>><?php echo esc($d["full_name"]); ?></option>
            <?php } ?>
        </select>
        <select name="status" aria-label="Status">
            <option value="">All statuses</option>
            <?php foreach (["Pending", "Confirmed", "Completed", "Cancelled"] as $s) { ?>
                <option value="<?php echo $s; ?>"<?php echo selected($status, $s); ?>><?php echo $s; ?></option>
            <?php } ?>
        </select>
        <button type="submit" class="button button--secondary button--small">Filter</button>
        <a class="button button--light button--small" href="index.php?page=admin-appointments">Reset</a>
        <span class="toolbar__count"><?php echo $total; ?> found</span>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>No.</th><th>Date and time</th><th>Patient</th><th>Doctor</th><th>Reason</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($total === 0) { ?>
                <tr class="empty-row"><td colspan="7">No appointments match these filters.</td></tr>
            <?php }
            foreach ($appointments as $a) { ?>
                <tr<?php echo $editing && $editing["appointment_id"] == $a["appointment_id"] ? ' class="is-selected"' : ""; ?>>
                    <td class="code"><?php echo appointment_code($a["appointment_id"]); ?></td>
                    <td class="nowrap"><span class="cell-main"><?php echo fmt_date($a["appointment_date"]); ?></span><span class="cell-sub"><?php echo fmt_time($a["start_time"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($a["patient"]); ?></span><span class="cell-sub"><?php echo patient_code($a["patient_id"]); ?> &middot; <?php echo esc($a["phone"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($a["doctor"]); ?></span><span class="cell-sub"><?php echo esc($a["department"]); ?></span></td>
                    <td><?php echo esc($a["reason"]); ?></td>
                    <td><?php echo badge($a["status"]); ?></td>
                    <td>
                        <?php if (in_array($a["status"], ["Pending", "Confirmed"])) { ?>
                            <div class="row-actions">
                                <a class="button button--light button--small" href="index.php?page=admin-appointments&amp;edit=<?php echo $a["appointment_id"]; ?>"><?php echo icon("edit"); ?> Correct</a>
                                <form method="post" action="index.php?page=admin-appointments" data-confirm="Cancel <?php echo appointment_code($a["appointment_id"]); ?>?">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="appointment_id" value="<?php echo $a["appointment_id"]; ?>">
                                    <button type="submit" class="button button--danger button--small">Cancel</button>
                                </form>
                            </div>
                        <?php } else { ?>
                            <span class="muted">-</span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/../partials/pagination.php"; ?>
</section>
<?php
$page_scripts = ["admin-appointments.js"];
require __DIR__ . "/../partials/footer.php";
?>
