<?php
/* reports.php - monthly report. */
$page_title = "Monthly Reports";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Operations</p>
        <h1>Monthly Report</h1>
        <p>Clinic activity and revenue for <?php echo esc($label); ?>.</p>
    </div>
    <div class="page-head__actions">
        <form method="get" action="index.php" class="row-actions">
            <input type="hidden" name="page" value="admin-reports">
            <input type="month" name="month" value="<?php echo esc($month); ?>" max="<?php echo date("Y-m"); ?>" aria-label="Report month" data-autosubmit>
            <noscript><button type="submit" class="button button--secondary button--small">Show</button></noscript>
        </form>
        <button type="button" class="button button--primary" data-print><?php echo icon("printer"); ?> Print / Save PDF</button>
    </div>
</div>

<div class="print-only">
    <h2>HeartCare Clinic - Monthly Report, <?php echo esc($label); ?></h2>
    <p>Generated on <?php echo date("d M Y, h:i A"); ?></p>
</div>

<?php if (!$has_data) { ?>
    <section class="panel">
        <div class="empty-state">
            <?php echo icon("chart"); ?>
            <p>No appointments, payments or registrations were recorded in <?php echo esc($label); ?>.</p>
        </div>
    </section>
<?php } else { ?>
    <section class="stats" aria-label="Totals">
        <div class="stat">
            <span class="stat__icon"><?php echo icon("calendar"); ?></span>
            <span class="stat__label">Appointments</span>
            <span class="stat__value"><?php echo $appointments; ?></span>
            <span class="stat__note"><?php echo $completed; ?> completed, <?php echo $cancelled; ?> cancelled</span>
        </div>
        <div class="stat">
            <span class="stat__icon stat__icon--green"><?php echo icon("stethoscope"); ?></span>
            <span class="stat__label">Completed Consultations</span>
            <span class="stat__value"><?php echo $completed; ?></span>
            <span class="stat__note"><?php echo $lab_orders; ?> lab orders placed</span>
        </div>
        <div class="stat">
            <span class="stat__icon stat__icon--violet"><?php echo icon("users"); ?></span>
            <span class="stat__label">New Patients</span>
            <span class="stat__value"><?php echo $new_patients; ?></span>
            <span class="stat__note">Registered this month</span>
        </div>
        <div class="stat">
            <span class="stat__icon stat__icon--amber"><?php echo icon("wallet"); ?></span>
            <span class="stat__label">Revenue Collected</span>
            <span class="stat__value"><?php echo money($revenue); ?></span>
            <span class="stat__note"><?php echo money($outstanding); ?> invoiced but unpaid</span>
        </div>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Five Busiest Doctors</h2>
                    <p>Appointments booked this month (cancelled excluded).</p>
                </div>
            </div>
            <div class="panel__body">
                <?php if (count($busiest) === 0) { ?>
                    <p class="muted">No appointments this month.</p>
                <?php } ?>
                <div class="bars">
                    <?php foreach ($busiest as $row) { ?>
                        <div class="bar-row">
                            <span class="bar-row__label" title="<?php echo esc($row["department"]); ?>"><?php echo esc($row["full_name"]); ?></span>
                            <span class="bar-row__track"><span class="bar-row__fill" data-width="<?php echo bar_width($row["total"], $max_busy); ?>"></span></span>
                            <span class="bar-row__value"><?php echo $row["total"]; ?></span>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Revenue by Doctor</h2>
                    <p>Consultation fees paid this month.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Doctor</th><th>Paid invoices</th><th class="text-right">Amount</th></tr></thead>
                    <tbody>
                    <?php if (count($by_doctor) === 0) { ?>
                        <tr class="empty-row"><td colspan="3">No consultation payments this month.</td></tr>
                    <?php }
                    foreach ($by_doctor as $row) { ?>
                        <tr>
                            <td><?php echo esc($row["full_name"]); ?></td>
                            <td><?php echo $row["invoices"]; ?></td>
                            <td class="text-right"><?php echo money($row["total"]); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Laboratory Tests</h2>
                <p>Most ordered tests. <?php echo $abnormal_rate; ?>% of the <?php echo $total_results; ?> results this month were outside the normal range.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Test</th><th>Ordered</th><th>Results entered</th><th>Low or High</th><th>Abnormal rate</th></tr></thead>
                <tbody>
                <?php if (count($tests) === 0) { ?>
                    <tr class="empty-row"><td colspan="5">No lab tests were ordered this month.</td></tr>
                <?php }
                foreach ($tests as $row) { ?>
                    <tr>
                        <td class="cell-main"><?php echo esc($row["name"]); ?></td>
                        <td><?php echo $row["ordered"]; ?></td>
                        <td><?php echo $row["with_result"]; ?></td>
                        <td><?php echo $row["abnormal"]; ?></td>
                        <td><?php echo $row["with_result"] > 0 ? round($row["abnormal"] / $row["with_result"] * 100) . "%" : "-"; ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<?php } ?>
<?php require __DIR__ . "/../partials/footer.php"; ?>
