<?php
/* HomeController.php - the public home page. */
require_once __DIR__ . "/../models/Clinic.php";

function show_home()
{
    $doctors = home_doctors();
    $departments = active_departments();

    // "Book" opens the booking page for a patient, and the login for everyone else
    $is_patient = is_signed_in() && $_SESSION["role"] === "patient";
    $book_page = $is_patient ? "patient-book-appointment" : "login";

    require __DIR__ . "/../views/public/home.php";
}
