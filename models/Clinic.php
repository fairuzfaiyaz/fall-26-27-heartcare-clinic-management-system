<?php
/* Clinic.php - what the public home page shows about the clinic. */

function home_doctors()
{
    return db_all(
        "SELECT d.doctor_id, u.full_name, d.specialization, d.photo, d.consultation_fee, dep.name AS department
         FROM doctors d
         JOIN users u ON u.user_id = d.user_id
         JOIN departments dep ON dep.department_id = d.department_id
         WHERE u.status = 'Active' AND dep.status = 'Active'
         ORDER BY d.photo IS NULL, d.experience_years DESC
         LIMIT 6"
    );
}

function active_departments()
{
    return db_all("SELECT department_id, name FROM departments WHERE status = 'Active' ORDER BY name");
}
