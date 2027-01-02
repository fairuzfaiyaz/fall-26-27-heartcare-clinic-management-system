<?php
/* patient-timeline.php - the patients of the doctor, or the history of one. */
$page_title = "Patient Timeline";
require __DIR__ . "/../partials/header.php";

if (!$patient) { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow">Workspace</p>
            <h1>Patient Timeline</h1>
            <p>Choose one of your patients to see their complete history.</p>
        </div>
    </div>
    <section class="panel">
        <div class="toolbar">
            <div class="search-box">
                <?php echo icon("search"); ?>
                <input type="search" placeholder="Search by name, ID or phone" aria-label="Search patients" data-search="patient-list" autofocus>
            </div>
            <span class="toolbar__count" data-count="patient-list"></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Patient</th><th>Age / Gender</th><th>Phone</th><th>Visits with you</th><th>Last visit</th><th></th></tr></thead>
                <tbody id="patient-list">
                <?php foreach ($patients as $p) { ?>
                    <tr data-row>
                        <td><span class="cell-main"><?php echo esc($p["full_name"]); ?></span><span class="cell-sub"><?php echo patient_code($p["patient_id"]); ?></span></td>
                        <td><?php echo age($p["date_of_birth"]); ?> / <?php echo esc($p["gender"]); ?></td>
                        <td><?php echo esc($p["phone"]); ?></td>
                        <td><?php echo $p["visits"]; ?></td>
                        <td class="nowrap"><?php echo fmt_date($p["last_visit"]); ?></td>
                        <td><a class="button button--secondary button--small" href="index.php?page=doctor-patient-timeline&amp;patient=<?php echo $p["patient_id"]; ?>">Open <?php echo icon("arrow-right"); ?></a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<?php } else { ?>
    <div class="page-head">
        <div>
            <p class="eyebrow"><?php echo patient_code($patient_id); ?></p>
            <h1><?php echo esc($patient["full_name"]); ?></h1>
            <p>Complete medical history, newest first.</p>
        </div>
        <div class="page-head__actions">
            <a class="button button--light" href="index.php?page=doctor-patient-timeline"><?php echo icon("arrow-left"); ?> All patients</a>
            <button type="button" class="button button--primary" data-print><?php echo icon("printer"); ?> Print History</button>
        </div>
    </div>

    <div class="grid-main">
        <section class="panel">
            <div class="panel__head">
                <div><h2>History</h2><p><?php echo count($events); ?> events</p></div>
                <div class="tabs" role="group" aria-label="Filter by type">
                    <?php foreach (["" => "All", "Consultation" => "Consultations", "Prescription" => "Prescriptions", "Lab Result" => "Lab", "Home Reading" => "Home readings"] as $value => $label) { ?>
                        <button type="button" class="tab<?php echo $value === "" ? " is-active" : ""; ?>" data-tab="timeline" data-key="type" data-value="<?php echo $value; ?>"><?php echo $label; ?></button>
                    <?php } ?>
                </div>
            </div>
            <div class="panel__body">
                <?php if (count($events) === 0) { ?>
                    <div class="empty-state"><?php echo icon("activity"); ?><p>No records yet.</p></div>
                <?php } ?>
                <?php require __DIR__ . "/../partials/timeline.php"; ?>
            </div>
        </section>

        <div>
            <section class="panel">
                <div class="panel__head"><div><h2>Profile</h2></div></div>
                <div class="panel__body">
                    <div class="profile-head">
                        <span class="avatar avatar--large"><?php echo esc(initials($patient["full_name"])); ?></span>
                        <div>
                            <h3><?php echo esc($patient["full_name"]); ?></h3>
                            <p><?php echo age($patient["date_of_birth"]); ?> years, <?php echo esc($patient["gender"]); ?></p>
                        </div>
                    </div>
                    <dl class="detail-list">
                        <dt>Blood group</dt><dd><?php echo esc($patient["blood_group"] ?: "Unknown"); ?></dd>
                        <dt>Phone</dt><dd><?php echo esc($patient["phone"]); ?></dd>
                        <dt>Email</dt><dd><?php echo esc($patient["email"]); ?></dd>
                        <dt>Address</dt><dd><?php echo esc($patient["address"] ?: "-"); ?></dd>
                        <dt>First visit</dt><dd><?php echo fmt_date($patient["first_visit"]); ?></dd>
                        <dt>Emergency</dt><dd><?php echo esc($patient["emergency_name"] ? $patient["emergency_name"] . ", " . $patient["emergency_phone"] : "-"); ?></dd>
                    </dl>
                </div>
            </section>

            <?php require __DIR__ . "/../partials/vitals-panel.php"; ?>
        </div>
    </div>
<?php } ?>
<?php require __DIR__ . "/../partials/footer.php"; ?>
