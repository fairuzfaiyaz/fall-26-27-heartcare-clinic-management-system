<?php
/* LabController.php - all pages of the lab technician (index.php?page=lab-...). */

function lab_page($page)
{
    require_role("labtech");

    switch ($page) {
        // One case for each page of this module goes here.
        default:
            if (!array_key_exists($page, get_menu("labtech"))) {
                show_error_page(404, "Page not found", "There is no page at this address.");
            }
            require __DIR__ . "/../views/shared/coming-soon.php";
    }
}
