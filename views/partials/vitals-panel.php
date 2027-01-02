<?php
/* vitals-panel.php - the "Latest Vital Signs" card. The page sets $vitals
   with latest_vitals() (the newest consultation that has vital signs). */
?>
<section class="panel">
    <div class="panel__head">
        <div><h2>Latest Vital Signs</h2><p><?php echo $vitals ? "Recorded " . fmt_date($vitals["appointment_date"]) : "None recorded yet"; ?></p></div>
    </div>
    <?php if ($vitals) { ?>
        <div class="panel__body">
            <div class="vitals">
                <div class="vital"><?php echo icon("heart-pulse"); ?><div><small>Blood pressure</small><strong><?php echo $vitals["bp_systolic"]; ?>/<?php echo $vitals["bp_diastolic"]; ?></strong></div></div>
                <div class="vital"><?php echo icon("activity"); ?><div><small>Pulse</small><strong><?php echo $vitals["pulse"] ?: "-"; ?> bpm</strong></div></div>
                <div class="vital"><?php echo icon("thermometer"); ?><div><small>Temperature</small><strong><?php echo $vitals["temperature"] ? (float) $vitals["temperature"] . " °F" : "-"; ?></strong></div></div>
                <div class="vital"><?php echo icon("scale"); ?><div><small>Weight</small><strong><?php echo $vitals["weight"] ? (float) $vitals["weight"] . " kg" : "-"; ?></strong></div></div>
                <div class="vital"><?php echo icon("droplet"); ?><div><small>Glucose</small><strong><?php echo $vitals["blood_glucose"] ? (float) $vitals["blood_glucose"] : "-"; ?></strong></div></div>
            </div>
        </div>
    <?php } ?>
</section>
