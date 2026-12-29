<?php
/* ==========================================================================
   format.php - small functions the views use to print values.
   ========================================================================== */
const CURRENCY = "৳";   // Bangladeshi taka sign

// Escape a value before printing it into HTML (Week 9).
function esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Print the error message for one field (empty when there is none).
function field_error($errors, $name)
{
    return '<small class="field-error" id="err-' . esc($name) . '">' . esc($errors[$name] ?? "") . "</small>";
}

// Adds the red border class to a field that has an error.
function invalid($errors, $name)
{
    return isset($errors[$name]) ? " is-invalid" : "";
}

// A password box with a show/hide button (the button is handled by app.js).
function password_input($id, $name, $errors, $attributes = "")
{
    return '<div class="password-wrap">'
        . '<input type="password" id="' . esc($id) . '" name="' . esc($name) . '" class="' . invalid($errors, $name) . '" ' . $attributes . '>'
        . '<button type="button" class="password-toggle" data-target="' . esc($id) . '" aria-label="Show password" aria-pressed="false">'
        . '<span class="eye-open">' . icon("eye") . '</span><span class="eye-closed is-hidden">' . icon("eye-off") . '</span>'
        . '</button></div>';
}

function selected($a, $b)
{
    return (string) $a === (string) $b ? " selected" : "";
}

function checked($condition)
{
    return $condition ? " checked" : "";
}

function money($amount)
{
    return CURRENCY . number_format((float) $amount, 0);
}

function fmt_date($date)
{
    return $date ? date("d M Y", strtotime($date)) : "-";
}

function fmt_time($time)
{
    return $time ? date("h:i A", strtotime($time)) : "-";
}

function fmt_datetime($datetime)
{
    return $datetime ? date("d M Y, h:i A", strtotime($datetime)) : "-";
}

// Readable numbers for records. The database only stores the number.
function patient_code($id)
{
    return "HC-P-" . str_pad($id, 5, "0", STR_PAD_LEFT);
}

function appointment_code($id)
{
    return "APT-" . str_pad($id, 5, "0", STR_PAD_LEFT);
}

function order_code($id)
{
    return "LAB-" . str_pad($id, 5, "0", STR_PAD_LEFT);
}

function invoice_code($id)
{
    return "INV-" . str_pad($id, 5, "0", STR_PAD_LEFT);
}

function prescription_code($id)
{
    return "RX-" . str_pad($id, 5, "0", STR_PAD_LEFT);
}

function initials($name)
{
    $name = preg_replace("/^Dr\.?\s+/i", "", trim($name));
    $parts = preg_split("/\s+/", $name);
    $letters = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $letters .= strtoupper(substr(end($parts), 0, 1));
    }
    return $letters;
}

function age($date_of_birth)
{
    if (!$date_of_birth) {
        return "-";
    }
    return (new DateTime($date_of_birth))->diff(new DateTime("today"))->y;
}

// A coloured label for any status word, such as Pending or Paid.
function badge($text)
{
    $class = strtolower(str_replace(" ", "-", $text));
    return '<span class="badge badge--' . esc($class) . '">' . esc($text) . "</span>";
}

// Greeting that follows the clock.
function greeting()
{
    $hour = (int) date("G");
    if ($hour < 12) {
        return "Good morning";
    }
    if ($hour < 17) {
        return "Good afternoon";
    }
    return "Good evening";
}

// Width of a bar in a bar chart, as a percentage of the largest value.
function bar_width($value, $max)
{
    if ($max <= 0 || $value <= 0) {
        return 0;
    }
    return max(2, round($value / $max * 100));
}

// Cut a long list into pages of $per_page rows. Returns the rows of the
// page in ?p=N and sets $page_no and $pages for views/partials/pagination.php.
function paginate($rows, $per_page, &$page_no, &$pages)
{
    $pages = max(1, (int) ceil(count($rows) / $per_page));
    $page_no = min($pages, max(1, (int) get("p")));
    return array_slice($rows, ($page_no - 1) * $per_page, $per_page);
}
