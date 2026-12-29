<?php
/* PatientController.php - all pages of the patient (index.php?page=patient-...). */

function patient_page($page)
{
    require_role("patient");

    switch ($page) {
        // One case for each page of this module goes here.
        default:
            if (!array_key_exists($page, get_menu("patient"))) {
                show_error_page(404, "Page not found", "There is no page at this address.");
            }
            require __DIR__ . "/../views/shared/coming-soon.php";
    }
}
