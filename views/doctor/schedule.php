<?php
/* schedule.php - working hours of the week. */
$page_title = "My Schedule";
require __DIR__ . "/../partials/header.php";
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Account</p>
        <h1>My Weekly Schedule</h1>
        <p>Patients can only book 30-minute slots inside these hours.</p>
    </div>
</div>

<section class="stats" aria-label="Summary">
    <div class="stat">
        <span class="stat__icon"><?php echo icon("calendar"); ?></span>
        <span class="stat__label">Working Days</span>
        <span class="stat__value"><?php echo 7 - count($days_off); ?></span>
        <span class="stat__note">Days off: <?php echo esc(implode(", ", $days_off) ?: "none"); ?></span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--violet"><?php echo icon("clock"); ?></span>
        <span class="stat__label">Weekly Hours</span>
        <span class="stat__value"><?php echo round($weekly_minutes / 60, 1); ?></span>
        <span class="stat__note">Breaks not counted</span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--green"><?php echo icon("check-circle"); ?></span>
        <span class="stat__label">Today (<?php echo $today_name; ?>)</span>
        <span class="stat__value"><?php echo $today["is_working"] ? $today["start_time"] . "-" . $today["end_time"] : "Off"; ?></span>
        <span class="stat__note"><?php echo $today_booked; ?> booked, <?php echo $today_free; ?> free slots left</span>
    </div>
    <div class="stat">
        <span class="stat__icon stat__icon--amber"><?php echo icon("users"); ?></span>
        <span class="stat__label">Slots per Week</span>
        <span class="stat__value"><?php echo floor($weekly_minutes / SLOT_MINUTES); ?></span>
        <span class="stat__note"><?php echo SLOT_MINUTES; ?> minutes each</span>
    </div>
</section>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2>Working Hours</h2>
            <p>Untick a day to take it off. The break is optional.</p>
        </div>
    </div>
    <form method="post" action="index.php?page=doctor-schedule" id="schedule-form" novalidate>
        <?php echo csrf_field(); ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Day</th><th>Working</th><th>Start</th><th>End</th><th>Break from</th><th>Break to</th></tr></thead>
                <tbody>
                <?php foreach ($week as $day => $w) { ?>
                    <tr data-day="<?php echo $day; ?>"<?php echo $day === $today_name ? ' class="is-selected"' : ""; ?>>
                        <td class="cell-main"><?php echo $day; ?><?php echo $day === $today_name ? ' <span class="cell-sub">Today</span>' : ""; ?><?php echo field_error($errors, $day); ?></td>
                        <td><input type="checkbox" name="working[<?php echo $day; ?>]" value="1" aria-label="Working on <?php echo $day; ?>"<?php echo checked($w["is_working"]); ?>></td>
                        <td><input type="time" name="start_time[<?php echo $day; ?>]" value="<?php echo esc($w["start_time"]); ?>" aria-label="<?php echo $day; ?> start" class="<?php echo invalid($errors, $day); ?>"></td>
                        <td><input type="time" name="end_time[<?php echo $day; ?>]" value="<?php echo esc($w["end_time"]); ?>" aria-label="<?php echo $day; ?> end" class="<?php echo invalid($errors, $day); ?>"></td>
                        <td><input type="time" name="break_start[<?php echo $day; ?>]" value="<?php echo esc($w["break_start"]); ?>" aria-label="<?php echo $day; ?> break start"></td>
                        <td><input type="time" name="break_end[<?php echo $day; ?>]" value="<?php echo esc($w["break_end"]); ?>" aria-label="<?php echo $day; ?> break end"></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="form-actions panel__body">
            <button type="submit" class="button button--primary"><?php echo icon("check"); ?> Save Schedule</button>
        </div>
    </form>
</section>
<?php
$page_scripts = ["doctor-schedule.js"];
require __DIR__ . "/../partials/footer.php";
?>
