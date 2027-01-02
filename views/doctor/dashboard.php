<?php
/* dashboard.php - the day of the doctor at a glance. */
$page_title = "Dashboard";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?php echo esc($doctor["department"]); ?></p>
        <h1><?php echo greeting(); ?>, Dr. <?php echo esc($first_name); ?></h1>
        <p>Here is your schedule and patient activity for today.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--light" href="index.php?page=doctor-schedule"><?php echo icon("clock"); ?> My Schedule</a>
        <a class="button button--primary" href="index.php?page=doctor-consultation"><?php echo icon("stethoscope"); ?> Start Consultation</a>
    </div>
</div>

<section class="stats" aria-label="Summary">
    <div class="stat">
        <span class="stat__icon"><?php echo icon("calendar"); ?></span>
        <span class="stat__label">Today's Appointments</span>
        <span class="stat__value"><?php echo $today_total; ?></span>
        <span class="stat__note"><?php echo $today_left; ?> still to see</span>
        <a class="text-link" href="index.php?page=doctor-appointments">Appointment queue <?php echo icon("arrow-right"); ?></a>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--amber"><?php echo icon("clock"); ?></span>
        <span class="stat__label">Waiting for Confirmation</span>
        <span class="stat__value"><?php echo $pending; ?></span>
        <span class="stat__note">Pending bookings from today on</span>
        <a class="text-link" href="index.php?page=doctor-appointments&amp;status=Pending">Review <?php echo icon("arrow-right"); ?></a>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--green"><?php echo icon("check-circle"); ?></span>
        <span class="stat__label">Completed This Month</span>
        <span class="stat__value"><?php echo $completed_month; ?></span>
        <span class="stat__note">Consultations recorded</span>
        <a class="text-link" href="index.php?page=doctor-consultation">Consultations <?php echo icon("arrow-right"); ?></a>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--violet"><?php echo icon("pill"); ?></span>
        <span class="stat__label">Prescriptions This Month</span>
        <span class="stat__value"><?php echo $rx_month; ?></span>
        <span class="stat__note">Issued by you</span>
        <a class="text-link" href="index.php?page=doctor-prescriptions">Prescriptions <?php echo icon("arrow-right"); ?></a>
    </div>
</section>

<div class="grid-main">
    <section class="panel">
        <div class="panel__head">
            <div>
                <p class="eyebrow">Your schedule</p>
                <h2>Today's Appointments</h2>
            </div>
            <a class="text-link" href="index.php?page=doctor-appointments">View all</a>
        </div>
        <div class="panel__body">
            <?php if (count($today) === 0) { ?>
                <div class="empty-state"><?php echo icon("calendar"); ?><p>No appointments today.</p></div>
            <?php } ?>
            <div class="item-list">
                <?php foreach ($today as $a) { ?>
                    <div class="list-item">
                        <div class="date-tile date-tile--time"><span><?php echo date("A", strtotime($a["start_time"])); ?></span><strong><?php echo date("g:i", strtotime($a["start_time"])); ?></strong></div>
                        <div class="list-item__body">
                            <strong><?php echo esc($a["full_name"]); ?></strong>
                            <small><?php echo patient_code($a["patient_id"]); ?> &middot; <?php echo esc($a["reason"]); ?></small>
                            <small><?php echo fmt_time($a["start_time"]); ?> - <?php echo fmt_time($a["end_time"]); ?></small>
                        </div>
                        <?php echo badge($a["status"]); ?>
                        <?php if ($a["status"] !== "Completed") { ?>
                            <a class="button button--secondary button--small" href="index.php?page=doctor-consultation&amp;appointment=<?php echo $a["appointment_id"]; ?>">Consult</a>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>

    <div>
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Lab Results Received</h2>
                    <p>Your orders completed in the last 7 days.</p>
                </div>
            </div>
            <div class="panel__body">
                <?php if (count($results) === 0) { ?>
                    <p class="muted">No new results.</p>
                <?php } ?>
                <div class="item-list">
                    <?php foreach ($results as $r) { ?>
                        <div class="list-item">
                            <div class="list-item__body">
                                <strong><?php echo esc($r["full_name"]); ?></strong>
                                <small><?php echo order_code($r["order_id"]); ?> &middot; <?php echo $r["tests"]; ?> test(s) &middot; <?php echo fmt_date($r["completed_at"]); ?></small>
                            </div>
                            <?php echo $r["abnormal"] > 0 ? badge("High") : badge("Normal"); ?>
                            <a class="button button--light button--small" href="index.php?page=doctor-lab-orders&amp;view=<?php echo $r["order_id"]; ?>">View</a>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Upcoming Patients</h2>
                    <p>Next bookings after today.</p>
                </div>
            </div>
            <div class="panel__body">
                <?php if (count($upcoming) === 0) { ?>
                    <p class="muted">No upcoming bookings.</p>
                <?php } ?>
                <div class="item-list">
                    <?php foreach ($upcoming as $a) { ?>
                        <div class="list-item">
                            <div class="date-tile"><span><?php echo date("M", strtotime($a["appointment_date"])); ?></span><strong><?php echo date("d", strtotime($a["appointment_date"])); ?></strong></div>
                            <div class="list-item__body">
                                <strong><?php echo esc($a["full_name"]); ?></strong>
                                <small><?php echo fmt_time($a["start_time"]); ?> &middot; <?php echo esc($a["reason"]); ?></small>
                            </div>
                            <?php echo badge($a["status"]); ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </section>
    </div>
</div>
<?php require __DIR__ . "/../partials/footer.php"; ?>
