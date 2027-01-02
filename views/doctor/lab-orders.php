<?php
/* lab-orders.php - the list, the order form or one report ($mode). */
$page_title = "Lab Orders";
require __DIR__ . "/../partials/header.php";

if ($mode === "view") { ?>
    <div class="page-head no-print">
        <div>
            <p class="eyebrow">Lab order</p>
            <h1><?php echo order_code($order["order_id"]); ?></h1>
            <p><?php echo esc($order["patient"]); ?> &middot; <?php echo badge($order["status"]); ?></p>
        </div>
        <div class="page-head__actions">
            <a class="button button--light" href="index.php?page=doctor-lab-orders"><?php echo icon("arrow-left"); ?> All orders</a>
            <a class="button button--light" href="index.php?page=doctor-patient-timeline&amp;patient=<?php echo $order["patient_id"]; ?>"><?php echo icon("activity"); ?> Timeline</a>
            <button type="button" class="button button--primary" data-print><?php echo icon("printer"); ?> Print</button>
        </div>
    </div>
    <?php require __DIR__ . "/../partials/lab-report-doc.php"; ?>

<?php } elseif ($mode === "form") { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Lab orders</p>
            <h1>Order Laboratory Tests</h1>
            <p>The order goes straight to the lab queue, and the patient receives an invoice.</p>
        </div>
    </div>
    <form method="post" action="index.php?page=doctor-lab-orders&amp;add=1" class="js-validate grid-main" id="order-form" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create">
        <section class="panel form-panel">
            <div class="panel__body">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="appointment_id" class="required">Patient / Appointment</label>
                        <select id="appointment_id" name="appointment_id" required class="<?php echo invalid($errors, "appointment_id"); ?>">
                            <option value="">Select an appointment</option>
                            <?php foreach ($appointments as $a) { ?>
                                <option value="<?php echo $a["appointment_id"]; ?>"<?php echo selected($form["appointment_id"], $a["appointment_id"]); ?>>
                                    <?php echo esc($a["full_name"] . " (" . patient_code($a["patient_id"]) . ") - " . fmt_date($a["appointment_date"])); ?>
                                </option>
                            <?php } ?>
                        </select>
                        <?php echo field_error($errors, "appointment_id"); ?>
                    </div>
                    <div class="form-group">
                        <label for="priority" class="required">Priority</label>
                        <select id="priority" name="priority" required>
                            <?php foreach (["Normal", "Urgent", "Emergency"] as $p) { ?>
                                <option value="<?php echo $p; ?>"<?php echo selected($form["priority"], $p); ?>><?php echo $p; ?></option>
                            <?php } ?>
                        </select>
                        <?php echo field_error($errors, "priority"); ?>
                    </div>
                    <div class="form-group form-group--full">
                        <label for="clinical_notes">Note for the Lab</label>
                        <input type="text" id="clinical_notes" name="clinical_notes" maxlength="255" class="<?php echo invalid($errors, "clinical_notes"); ?>"
                               value="<?php echo esc($form["clinical_notes"]); ?>" placeholder="e.g. Fasting sample, suspected myocardial injury">
                        <?php echo field_error($errors, "clinical_notes"); ?>
                    </div>
                </div>
                <h3 class="label mt-1">Tests</h3>
                <?php echo field_error($errors, "tests"); ?>
                <div class="test-options mt-1">
                    <?php foreach ($tests as $t) { ?>
                        <label class="test-option">
                            <input type="checkbox" name="tests[]" value="<?php echo $t["test_id"]; ?>" data-price="<?php echo (float) $t["price"]; ?>" data-name="<?php echo esc($t["name"]); ?>"<?php echo checked(in_array($t["test_id"], $form["tests"])); ?>>
                            <span><?php echo esc($t["name"]); ?><small><?php echo esc($t["category"]); ?> &middot; <?php echo esc($t["sample_type"]); ?> &middot; <?php echo money($t["price"]); ?></small></span>
                        </label>
                    <?php } ?>
                </div>
            </div>
        </section>
        <aside class="panel">
            <div class="panel__head"><div><h2>Order Summary</h2><p>Updates as you tick tests.</p></div></div>
            <div class="panel__body">
                <div class="summary-box">
                    <div id="order-summary" class="item-list"><p class="muted">No tests selected.</p></div>
                    <div class="summary-total"><span>Total</span><span id="order-total"><?php echo CURRENCY; ?>0</span></div>
                </div>
                <div class="form-actions">
                    <a class="button button--light" href="index.php?page=doctor-lab-orders">Cancel</a>
                    <button type="submit" class="button button--primary"><?php echo icon("flask"); ?> Send to Lab</button>
                </div>
            </div>
        </aside>
    </form>

<?php } else { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Workspace</p>
            <h1>Lab Orders</h1>
            <p>Tests you ordered, their progress in the lab, and the results.</p>
        </div>
        <div class="page-head__actions">
            <a class="button button--primary" href="index.php?page=doctor-lab-orders&amp;add=1"><?php echo icon("plus"); ?> New Order</a>
        </div>
    </div>
    <section class="panel">
        <div class="toolbar">
            <div class="search-box">
                <?php echo icon("search"); ?>
                <input type="search" placeholder="Patient, ID or test" aria-label="Search orders" data-search="order-list">
            </div>
            <div class="tabs" role="group" aria-label="Filter by status">
                <?php foreach (["" => "All", "Pending" => "Pending", "Processing" => "Processing", "Completed" => "Completed", "Cancelled" => "Cancelled"] as $value => $label) { ?>
                    <button type="button" class="tab<?php echo $value === "" ? " is-active" : ""; ?>" data-tab="order-list" data-key="status" data-value="<?php echo $value; ?>"><?php echo $label; ?></button>
                <?php } ?>
            </div>
            <span class="toolbar__count" data-count="order-list"></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Order</th><th>Patient</th><th>Tests</th><th>Priority</th><th>Results</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody id="order-list">
                <?php if (count($orders) === 0) { ?>
                    <tr class="empty-row"><td colspan="7">You have not ordered any tests yet.</td></tr>
                <?php }
                foreach ($orders as $o) { ?>
                    <tr data-row data-status="<?php echo esc($o["status"]); ?>">
                        <td><span class="cell-main code"><?php echo order_code($o["order_id"]); ?></span><span class="cell-sub"><?php echo fmt_date($o["created_at"]); ?></span></td>
                        <td><span class="cell-main"><?php echo esc($o["full_name"]); ?></span><span class="cell-sub"><?php echo patient_code($o["patient_id"]); ?></span></td>
                        <td><?php echo esc($o["tests"]); ?></td>
                        <td><?php echo badge($o["priority"]); ?></td>
                        <td class="nowrap"><?php echo $o["done"]; ?> / <?php echo $o["total"]; ?><?php echo $o["abnormal"] > 0 ? ' <span class="badge badge--high">' . $o["abnormal"] . " abnormal</span>" : ""; ?></td>
                        <td><?php echo badge($o["status"]); ?></td>
                        <td>
                            <div class="row-actions">
                                <a class="button button--light button--small" href="index.php?page=doctor-lab-orders&amp;view=<?php echo $o["order_id"]; ?>"><?php echo icon("eye"); ?> View</a>
                                <?php if ($o["status"] === "Pending") { ?>
                                    <form method="post" action="index.php?page=doctor-lab-orders" data-confirm="Cancel <?php echo order_code($o["order_id"]); ?>?">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?php echo $o["order_id"]; ?>">
                                        <button type="submit" class="button button--danger button--small">Cancel</button>
                                    </form>
                                <?php } ?>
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
$page_scripts = ["doctor-lab-order.js"];
require __DIR__ . "/../partials/footer.php";
?>
