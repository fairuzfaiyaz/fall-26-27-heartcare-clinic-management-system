<?php
/* audit-log.php - who did what, and when. */
$page_title = "Audit Log";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Operations</p>
        <h1>Audit Log</h1>
        <p>Sign-ins, bookings, results, payments and every change made by staff.</p>
    </div>
</div>

<section class="panel">
    <form class="toolbar js-validate" method="get" action="index.php" novalidate>
            <input type="hidden" name="page" value="admin-audit-log">
        <div class="search-box">
            <?php echo icon("search"); ?>
            <input type="search" name="user" value="<?php echo esc($user); ?>" placeholder="User name or email" aria-label="User">
        </div>
        <select name="action" aria-label="Action">
            <option value="">All actions</option>
            <?php foreach ($actions as $row) { ?>
                <option value="<?php echo esc($row["action"]); ?>"<?php echo selected($action, $row["action"]); ?>><?php echo esc($row["action"]); ?></option>
            <?php } ?>
        </select>
        <label class="visually-hidden" for="from">From</label>
        <input type="date" id="from" name="from" data-rules="notafter:to" value="<?php echo esc($from); ?>" class="<?php echo invalid($errors, "from"); ?>" title="From">
        <label class="visually-hidden" for="to">To</label>
        <input type="date" id="to" name="to" value="<?php echo esc($to); ?>" class="<?php echo invalid($errors, "to"); ?>" title="To">
        <button type="submit" class="button button--secondary button--small">Filter</button>
        <a class="button button--light button--small" href="index.php?page=admin-audit-log">Reset</a>
        <span class="toolbar__count"><?php echo $total; ?> entries</span>
        <?php echo field_error($errors, "from") . field_error($errors, "to"); ?>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th></tr></thead>
            <tbody>
            <?php if ($total === 0) { ?>
                <tr class="empty-row"><td colspan="4">No log entries match these filters.</td></tr>
            <?php }
            foreach ($logs as $log) { ?>
                <tr>
                    <td class="nowrap"><span class="cell-main"><?php echo fmt_date($log["created_at"]); ?></span><span class="cell-sub"><?php echo fmt_time($log["created_at"]); ?></span></td>
                    <td><span class="cell-main"><?php echo esc($log["full_name"] ?? "Visitor"); ?></span><span class="cell-sub"><?php echo esc(role_label($log["role"]) ?: "Public page"); ?></span></td>
                    <td><?php echo badge($log["action"]); ?></td>
                    <td><?php echo esc($log["details"]); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . "/../partials/pagination.php"; ?>
</section>
<?php require __DIR__ . "/../partials/footer.php"; ?>
