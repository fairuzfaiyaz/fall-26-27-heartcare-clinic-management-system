<?php
/* dashboard.php - clinic overview. */
$page_title = "Dashboard";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Clinic overview</p>
        <h1>Administrator Dashboard</h1>
        <p>Clinic activity, revenue and staff at a glance.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--light" href="index.php?page=admin-reports"><?php echo icon("chart"); ?> Monthly Report</a>
        <a class="button button--primary" href="index.php?page=admin-doctors&amp;add=1"><?php echo icon("plus"); ?> Add Doctor</a>
    </div>
</div>

<section class="stats" aria-label="Summary">
    <div class="stat">
        <span class="stat__icon"><?php echo icon("users"); ?></span>
        <span class="stat__label">Registered Patients</span>
        <span class="stat__value"><?php echo number_format($patient_count); ?></span>
        <span class="stat__note">+<?php echo $new_patients; ?> this month</span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--green"><?php echo icon("stethoscope"); ?></span>
        <span class="stat__label">Active Doctors</span>
        <span class="stat__value"><?php echo $doctor_count; ?></span>
        <span class="stat__note">Across <?php echo $department_count; ?> active departments</span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--red"><?php echo icon("calendar"); ?></span>
        <span class="stat__label">Today's Appointments</span>
        <span class="stat__value"><?php echo $today_count; ?></span>
        <span class="stat__note"><?php echo $today_pending; ?> still pending</span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--amber"><?php echo icon("wallet"); ?></span>
        <span class="stat__label">Revenue This Month</span>
        <span class="stat__value"><?php echo money($month_revenue); ?></span>
        <span class="stat__note"><?php echo money($unpaid_total); ?> still unpaid</span>
    </div>
</section>

<div class="grid-2">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Appointments per Month</h2>
                <p>Booked visits in the last six months (cancelled excluded).</p>
            </div>
        </div>
        <div class="panel__body">
            <div class="bars">
                <?php $max = max($appointments_by_month) ?: 1;
                foreach ($appointments_by_month as $ym => $total) { ?>
                    <div class="bar-row">
                        <span class="bar-row__label"><?php echo esc($months[$ym]); ?></span>
                        <span class="bar-row__track"><span class="bar-row__fill" data-width="<?php echo bar_width($total, $max); ?>"></span></span>
                        <span class="bar-row__value"><?php echo $total; ?></span>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Appointments by Department</h2>
                <p>Which departments receive the most visits.</p>
            </div>
        </div>
        <div class="panel__body">
            <div class="bars bars--red">
                <?php foreach ($by_department as $row) { ?>
                    <div class="bar-row">
                        <span class="bar-row__label" title="<?php echo esc($row["name"]); ?>"><?php echo esc($row["name"]); ?></span>
                        <span class="bar-row__track"><span class="bar-row__fill" data-width="<?php echo bar_width($row["total"], $max_department); ?>"></span></span>
                        <span class="bar-row__value"><?php echo $row["total"]; ?></span>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>
</div>

<div class="grid-2">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Monthly Revenue</h2>
                <p>Collected from paid invoices.</p>
            </div>
        </div>
        <div class="panel__body">
            <div class="bars bars--ink">
                <?php $max = max($revenue_by_month) ?: 1;
                foreach ($revenue_by_month as $ym => $total) { ?>
                    <div class="bar-row">
                        <span class="bar-row__label"><?php echo esc($months[$ym]); ?></span>
                        <span class="bar-row__track"><span class="bar-row__fill" data-width="<?php echo bar_width($total, $max); ?>"></span></span>
                        <span class="bar-row__value"><?php echo money($total); ?></span>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Quick Actions</h2>
                <p>Jump to common management tasks.</p>
            </div>
        </div>
        <div class="panel__body">
            <div class="quick-actions">
                <a class="quick-action" href="index.php?page=admin-departments"><?php echo icon("building"); ?> Departments</a>
                <a class="quick-action" href="index.php?page=admin-doctors"><?php echo icon("stethoscope"); ?> Doctors</a>
                <a class="quick-action" href="index.php?page=admin-technicians"><?php echo icon("flask"); ?> Lab Technicians</a>
                <a class="quick-action" href="index.php?page=admin-tests"><?php echo icon("test-tube"); ?> Test Catalogue</a>
                <a class="quick-action" href="index.php?page=admin-appointments"><?php echo icon("calendar"); ?> Appointments</a>
                <a class="quick-action" href="index.php?page=admin-audit-log"><?php echo icon("history"); ?> Audit Log</a>
            </div>
        </div>
    </section>
</div>

<div class="grid-main">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Today's Appointments</h2>
                <p><?php echo date("l, d F Y"); ?></p>
            </div>
            <a class="text-link" href="index.php?page=admin-appointments&amp;date=<?php echo date("Y-m-d"); ?>">Manage <?php echo icon("arrow-right"); ?></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Time</th><th>Patient</th><th>Doctor</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php if (count($today) === 0) { ?>
                    <tr class="empty-row"><td colspan="4">No appointments today.</td></tr>
                <?php }
                foreach ($today as $row) { ?>
                    <tr>
                        <td class="nowrap"><?php echo fmt_time($row["start_time"]); ?></td>
                        <td><span class="cell-main"><?php echo esc($row["patient"]); ?></span><span class="cell-sub"><?php echo patient_code($row["patient_id"]); ?></span></td>
                        <td><span class="cell-main"><?php echo esc($row["doctor"]); ?></span><span class="cell-sub"><?php echo esc($row["department"]); ?></span></td>
                        <td><?php echo badge($row["status"]); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Recent Activity</h2>
                <p>Latest entries from the audit log.</p>
            </div>
            <a class="text-link" href="index.php?page=admin-audit-log">View all</a>
        </div>
        <div class="panel__body">
            <div class="item-list">
                <?php foreach ($activity as $row) { ?>
                    <div class="list-item">
                        <div class="list-item__body">
                            <strong><?php echo esc($row["details"]); ?></strong>
                            <small><?php echo esc($row["full_name"] ?? "System"); ?> &middot; <?php echo fmt_datetime($row["created_at"]); ?></small>
                        </div>
                        <?php echo badge($row["action"]); ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . "/../partials/footer.php"; ?>
