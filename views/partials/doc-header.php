<?php
/* doc-header.php - clinic letterhead at the top of every printable document
   (prescription, lab report, invoice). Set $doc_title, $doc_number and
   $doc_date first. */
?>
<header class="doc__head">
    <div class="doc__brand">
        <img src="images/heartcare-logo.png" alt="" width="48" height="48">
        <div>
            <strong>HeartCare Clinic</strong>
            <small>House 24, Road 7, Dhanmondi, Dhaka 1205 &middot; +880 1711-000001</small>
        </div>
    </div>
    <div class="doc__meta">
        <p><strong><?php echo esc($doc_title); ?></strong></p>
        <p class="code"><?php echo esc($doc_number); ?></p>
        <p><?php echo esc($doc_date); ?></p>
    </div>
</header>
