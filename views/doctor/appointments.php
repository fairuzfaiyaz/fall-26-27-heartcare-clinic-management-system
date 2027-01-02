<?php
/* appointments.php - all visits of the doctor. js/doctor-appointments.js confirms one without a reload. */
$page_title = "Appointments";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Workspace</p>
        <h1>My Appointments</h1>
        <p>Upcoming visits first, then your past appointments.</p>
    </div>
</div>

<section class="panel" id="appointment-panel">
    <div class="toolbar">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" placeholder="Patient name, ID or phone" aria-label="Search appointments" data-search="appointment-list">
        </div>
        <div class="tabs" role="group" aria-label="Filter by status">
            <?php foreach (["" => "All", "Pending" => "Pending", "Confirmed" => "Confirmed", "Completed" => "Completed", "Cancelled" => "Cancelled"] as $value => $label) { ?>
                <button type="button" class="tab<?php echo $value === $start_tab ? " is-active" : ""; ?>" data-tab="appointment-list" data-key="status" data-value="<?php echo $value; ?>"><?php echo $label; ?></button>
            <?php } ?>
        </div>
        <span class="toolbar__count" data-count="appointment-list"></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Date and time</th><th>Patient</th><th>Age / Gender</th><th>Reason</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody id="appointment-list">
            <?php if (count($appointments) === 0) { ?>
                <tr class="empty-row"><td colspan="6">You have no appointments yet.</td></tr>
            <?php }
            foreach ($appointments as $a) {
                $is_today = $a["appointment_date"] === date("Y-m-d"); ?>
                <tr data-row data-status="<?php echo esc($a["status"]); ?>">
                    <td class="nowrap">
                        <span class="cell-main"><?php echo $is_today ? "Today" : fmt_date($a["appointment_date"]); ?></span>
                        <span class="cell-sub"><?php echo fmt_time($a["start_time"]); ?> &middot; <?php echo appointment_code($a["appointment_id"]); ?></span>
                    </td>
                    <td><span class="cell-main"><?php echo esc($a["full_name"]); ?></span><span class="cell-sub"><?php echo patient_code($a["patient_id"]); ?> &middot; <?php echo esc($a["phone"]); ?></span></td>
                    <td><?php echo age($a["date_of_birth"]); ?> / <?php echo esc($a["gender"]); ?></td>
                    <td><?php echo esc($a["reason"]); ?></td>
                    <td data-status-cell><?php echo badge($a["status"]); ?></td>
                    <td>
                        <div class="row-actions">
                            <?php if ($a["status"] === "Pending") { ?>
                                <form method="post" action="index.php?page=doctor-appointments" class="js-confirm-visit">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="confirm">
                                    <input type="hidden" name="appointment_id" value="<?php echo $a["appointment_id"]; ?>">
                                    <button type="submit" class="button button--secondary button--small"><?php echo icon("check"); ?> Confirm</button>
                                </form>
                            <?php }
                            if (in_array($a["status"], ["Pending", "Confirmed"]) && $a["appointment_date"] <= date("Y-m-d")) { ?>
                                <a class="button button--primary button--small" href="index.php?page=doctor-consultation&amp;appointment=<?php echo $a["appointment_id"]; ?>">Consult</a>
                            <?php }
                            if (in_array($a["status"], ["Pending", "Confirmed"])) { ?>
                                <form method="post" action="index.php?page=doctor-appointments" data-confirm="Cancel the appointment with <?php echo esc($a["full_name"]); ?>?">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="appointment_id" value="<?php echo $a["appointment_id"]; ?>">
                                    <button type="submit" class="button button--danger button--small">Cancel</button>
                                </form>
                            <?php }
                            if ($a["status"] === "Completed") { ?>
                                <a class="button button--light button--small" href="index.php?page=doctor-consultation&amp;appointment=<?php echo $a["appointment_id"]; ?>"><?php echo icon("eye"); ?> Notes</a>
                                <a class="button button--light button--small" href="index.php?page=doctor-patient-timeline&amp;patient=<?php echo $a["patient_id"]; ?>">Timeline</a>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$page_scripts = ["doctor-appointments.js"];
require __DIR__ . "/../partials/footer.php";
?>
