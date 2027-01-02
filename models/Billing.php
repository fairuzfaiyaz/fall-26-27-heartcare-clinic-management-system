<?php
/* Billing.php - makes the invoices. Nobody types an invoice: one is created
   when a consultation is completed and one for each lab order. */

// $items is a list of [description, amount]. Call it inside a transaction.
function create_invoice($patient_id, $appointment_id, $lab_order_id, $items)
{
    $invoice_id = db_exec(
        "INSERT INTO invoices (patient_id, appointment_id, lab_order_id, issue_date, due_date, status)
         VALUES (?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Unpaid')",
        "iii",
        [$patient_id, $appointment_id, $lab_order_id]
    );
    foreach ($items as $item) {
        db_exec("INSERT INTO invoice_items (invoice_id, description, amount) VALUES (?, ?, ?)", "isd", [$invoice_id, $item[0], $item[1]]);
    }
    return $invoice_id;
}
