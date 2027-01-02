<?php
/* timeline.php - prints a list of history events (see patient_history()).
   The page sets $events, and $record_links to turn titles into links,
   for example ["Prescription" => page_url("doctor-prescriptions") . "&view="]. */
$record_links = $record_links ?? [];
?>
<ol class="timeline" id="timeline">
    <?php foreach ($events as $event) {
        $link = ($event["id"] && isset($record_links[$event["type"]])) ? $record_links[$event["type"]] . $event["id"] : ""; ?>
        <li class="timeline__item" data-row data-type="<?php echo esc($event["type"]); ?>">
            <span class="timeline__dot<?php echo $event["color"] ? " timeline__dot--" . $event["color"] : ""; ?>"><?php echo icon($event["icon"]); ?></span>
            <div class="timeline__card">
                <header>
                    <h3><?php echo $link ? '<a href="' . esc($link) . '">' . esc($event["title"]) . "</a>" : esc($event["title"]); ?></h3>
                    <span class="timeline__meta"><?php echo esc($event["type"]); ?> &middot; <?php echo fmt_date($event["date"]); ?></span>
                </header>
                <?php if ($event["text"] !== "") { ?><p><?php echo esc($event["text"]); ?></p><?php } ?>
                <p class="timeline__meta"><?php echo esc($event["meta"]); ?></p>
            </div>
        </li>
    <?php } ?>
</ol>
