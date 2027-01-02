<?php
/* dashboard.php - the home page of the laboratory. js/lab-dashboard.js refreshes the numbers. */
$page_title = "Dashboard";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Laboratory</p>
        <h1><?php echo greeting(); ?>, <?php echo esc($first_name); ?></h1>
        <p>Collect samples, enter results and release reports.</p>
    </div>
    <div class="page-head__actions">
        <a class="button button--light" href="index.php?page=lab-test-catalogue"><?php echo icon("book"); ?> Test Catalogue</a>
        <a class="button button--primary" href="index.php?page=lab-queue"><?php echo icon("list"); ?> Open Queue</a>
    </div>
</div>

<section class="stats" aria-label="Summary">
    <a class="stat" href="index.php?page=lab-queue&amp;status=Pending">
        <span class="stat__icon stat__icon--amber"><?php echo icon("test-tube"); ?></span>
        <span class="stat__label">Waiting for Sample</span>
        <span class="stat__value" data-lab-count="pending"><?php echo $counts["pending"]; ?></span>
        <span class="stat__note">Orders not collected yet</span>
    </a>
    <a class="stat" href="index.php?page=lab-queue&amp;status=Processing">
        <span class="stat__icon"><?php echo icon("flask"); ?></span>
        <span class="stat__label">Processing</span>
        <span class="stat__value" data-lab-count="processing"><?php echo $counts["processing"]; ?></span>
        <span class="stat__note">Results to enter</span>
    </a>
    <a class="stat" href="index.php?page=lab-queue&amp;priority=Urgent">
        <span class="stat__icon stat__icon--red"><?php echo icon("alert"); ?></span>
        <span class="stat__label">Urgent or Emergency</span>
        <span class="stat__value" data-lab-count="urgent"><?php echo $counts["urgent"]; ?></span>
        <span class="stat__note">Open orders to do first</span>
    </a>
    <a class="stat" href="index.php?page=lab-results">
        <span class="stat__icon stat__icon--green"><?php echo icon("check-circle"); ?></span>
        <span class="stat__label">Completed Today</span>
        <span class="stat__value" data-lab-count="done_today"><?php echo $counts["done_today"]; ?></span>
        <span class="stat__note"><?php echo $my_month; ?> results entered by you this month</span>
    </a>
</section>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2>Next in the Queue</h2>
            <p>Emergency and urgent orders come first.</p>
        </div>
        <a class="text-link" href="index.php?page=lab-queue">Full queue</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Patient</th><th>Tests</th><th>Priority</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (count($queue) === 0) { ?>
                <tr class="empty-row"><td colspan="6">The queue is empty.</td></tr>
            <?php }
            foreach ($queue as $o) { ?>
                <tr>
                    <td class="nowrap"><span class="cell-main code"><?php echo order_code($o["order_id"]); ?></span><span class="cell-sub"><?php echo fmt_datetime($o["created_at"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($o["patient"]); ?></span><span class="cell-sub"><?php echo esc($o["doctor"]); ?></span></td>
                    <td><?php echo esc($o["tests"]); ?></td>
                    <td><?php echo badge($o["priority"]); ?></td>
                    <td><?php echo badge($o["status"]); ?></td>
                    <td><a class="button button--secondary button--small" href="index.php?page=lab-add-result&amp;order=<?php echo $o["order_id"]; ?>">Open</a></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<div class="grid-main">
    <section class="panel">
        <div class="panel__head">
            <div><h2>My Latest Results</h2><p>The last five results you entered.</p></div>
            <a class="text-link" href="index.php?page=lab-results">Manage results</a>
        </div>
        <div class="panel__body">
            <?php if (count($recent) === 0) { ?>
                <p class="muted">You have not entered any results yet.</p>
            <?php } ?>
            <div class="item-list">
                <?php foreach ($recent as $r) { ?>
                    <div class="list-item">
                        <div class="list-item__body">
                            <strong><?php echo esc($r["name"]); ?>: <?php echo (float) $r["result_value"]; ?> <?php echo esc($r["unit"]); ?></strong>
                            <small><?php echo order_code($r["order_id"]); ?> &middot; <?php echo esc($r["patient"]); ?> &middot; <?php echo fmt_datetime($r["result_date"]); ?></small>
                        </div>
                        <?php echo badge($r["result_flag"]); ?>
                        <a class="button button--light button--small" href="index.php?page=lab-reports&amp;view=<?php echo $r["order_id"]; ?>">Report</a>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>

    <div>
        <section class="panel">
            <div class="panel__head"><div><h2>Results This Month</h2><p>All technicians, by flag.</p></div></div>
            <div class="panel__body">
                <div class="bars">
                    <?php foreach (["Normal" => "green", "Low" => "ink", "High" => "red"] as $flag => $color) { ?>
                        <div class="bars bars--<?php echo $color; ?>">
                            <div class="bar-row">
                                <span class="bar-row__label"><?php echo $flag; ?></span>
                                <span class="bar-row__track"><span class="bar-row__fill" data-width="<?php echo bar_width($flag_totals[$flag], $flag_max); ?>"></span></span>
                                <span class="bar-row__value"><?php echo $flag_totals[$flag]; ?></span>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head"><div><h2>Most Ordered Tests</h2><p>Last 30 days.</p></div></div>
            <div class="panel__body">
                <?php if (count($top_tests) === 0) { ?>
                    <p class="muted">No orders in the last 30 days.</p>
                <?php } ?>
                <div class="bars">
                    <?php foreach ($top_tests as $t) { ?>
                        <div class="bar-row">
                            <span class="bar-row__label"><?php echo esc($t["name"]); ?></span>
                            <span class="bar-row__track"><span class="bar-row__fill" data-width="<?php echo bar_width($t["total"], $top_max); ?>"></span></span>
                            <span class="bar-row__value"><?php echo $t["total"]; ?></span>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </section>
    </div>
</div>
<?php
$page_scripts = ["lab-dashboard.js"];
require __DIR__ . "/../partials/footer.php";
?>
