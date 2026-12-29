<?php
/* DoctorController.php - all pages of the doctor (index.php?page=doctor-...). */

function doctor_page($page)
{
    require_role("doctor");

    switch ($page) {
        // One case for each page of this module goes here.
        default:
            if (!array_key_exists($page, get_menu("doctor"))) {
                show_error_page(404, "Page not found", "There is no page at this address.");
            }
            require __DIR__ . "/../views/shared/coming-soon.php";
    }
}
