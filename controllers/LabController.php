<?php
/* ==========================================================================
   LabController.php - every address index.php?page=lab-...
   lab_page() checks the role once for all pages of the laboratory, then
   calls the function of the page. An order goes
   Pending -> (sample collected) -> Processing -> (all results) -> Completed
   ========================================================================== */
require_once __DIR__ . "/../models/LabOrder.php";
require_once __DIR__ . "/../models/LabQueue.php";
require_once __DIR__ . "/../models/LabResult.php";
require_once __DIR__ . "/../models/TechnicianProfile.php";
require_once __DIR__ . "/PasswordController.php";

function lab_page($page)
{
    require_role("labtech");
    $technician_id = my_technician_id();

    switch ($page) {
        case "lab-dashboard":
            lab_dashboard($technician_id);
            break;
        case "lab-queue":
            lab_queue();
            break;
        case "lab-add-result":
            lab_add_result($technician_id);
            break;
        case "lab-results":
            lab_results($technician_id);
            break;
        case "lab-test-catalogue":
            lab_test_catalogue();
            break;
        case "lab-reports":
            lab_reports();
            break;
        case "lab-profile":
            lab_profile($technician_id);
            break;
        default:
            show_error_page(404, "Page not found", "There is no page at this address.");
    }
}

// js/lab-dashboard.js asks for the four numbers again every 30 seconds.
function lab_dashboard($technician_id)
{
    $first_name = explode(" ", $_SESSION["full_name"])[0];
    $counts = lab_counts();
    $my_month = count_my_results_this_month($technician_id);
    $queue = array_slice(search_lab_orders("", "", ""), 0, 6);
    $recent = array_slice(search_results("", "", $technician_id), 0, 5);

    $flag_totals = count_results_by_flag(true);
    $flag_max = max($flag_totals);
    $top_tests = most_ordered_tests();
    $top_max = $top_tests[0]["total"] ?? 0;

    require __DIR__ . "/../views/lab/dashboard.php";
}

// js/lab-queue.js sends "Sample collected" to api/collect-sample.php.
// Without JavaScript the form arrives here.
function lab_queue()
{
    if (is_post() && post("action") === "collect") {
        $id = (int) post("order_id");
        if (collect_sample($id)) {
            set_flash("success", "Sample collected for " . order_code($id) . ". You can enter the results now.");
        } else {
            set_flash("error", order_code($id) . " is not waiting for a sample.");
        }
        redirect("lab-queue");
    }

    // A filter that is not in the list is ignored
    $q = get("q");
    $status = in_array(get("status"), ["Pending", "Processing", "Completed", "Cancelled", "all"]) ? get("status") : "";
    $priority = in_array(get("priority"), ["Normal", "Urgent", "Emergency"]) ? get("priority") : "";

    $orders = search_lab_orders($q, $status, $priority);
    $total = count($orders);
    $orders = paginate($orders, 15, $page_no, $pages);
    require __DIR__ . "/../views/lab/queue.php";
}

// Without ?order=5 the page lists the orders that wait for results.
function lab_add_result($technician_id)
{
    $errors = [];
    $order = null;
    $order_id = (int) (is_post() ? post("order_id") : get("order"));

    if ($order_id === 0) {
        $waiting = search_lab_orders("", "", "");
        require __DIR__ . "/../views/lab/add-result.php";
        return;
    }

    $order = load_lab_order($order_id);
    if ($order === null || $order["status"] === "Cancelled") {
        set_flash("error", "That order was not found or has been cancelled.");
        redirect("lab-queue");
    }

    if (is_post() && post("action") === "collect") {
        if (collect_sample($order_id)) {
            set_flash("success", "Sample collected. Enter the results below.");
        }
        redirect("lab-add-result", ["order" => $order_id]);
    }

    // What the boxes show: the saved results, or what was just typed
    $values = [];
    $remarks = [];
    foreach ($order["items"] as $i => $item) {
        $values[$item["item_id"]] = $item["result_value"] === null ? "" : (string) (float) $item["result_value"];
        $remarks[$item["item_id"]] = (string) $item["remarks"];
        $order["items"][$i]["previous"] = previous_result($order["patient_id"], $item["test_id"], $order_id);
    }

    if (is_post() && post("action") === "save") {
        if ($order["status"] === "Pending") {
            set_flash("error", "Mark the sample as collected before entering results.");
            redirect("lab-add-result", ["order" => $order_id]);
        }
        $values = post_list("result");
        $remarks = post_list("remarks");
        $errors = validate_results($order["items"], $values, $remarks);
        $changed = changed_results($order["items"], $values, $remarks);
        if (count($errors) === 0 && count($changed) === 0) {
            $errors["form"] = "Nothing to save: enter at least one new or changed result.";
        }

        if (count($errors) === 0) {
            $status = save_results($order_id, $changed, $technician_id);
            audit_log("Result Entry", "Saved " . count($changed) . " result(s) for " . order_code($order_id));
            if ($status === "Completed") {
                set_flash("success", order_code($order_id) . " is complete. The doctor and the patient can see the report now.");
                redirect("lab-reports", ["view" => $order_id]);
            }
            set_flash("success", count($changed) . " result(s) saved. The order stays in Processing until every test has a result.");
            redirect("lab-add-result", ["order" => $order_id]);
        }
    }
    require __DIR__ . "/../views/lab/add-result.php";
}

function lab_results($technician_id)
{
    $q = get("q");
    $flag = in_array(get("flag"), ["Low", "Normal", "High"]) ? get("flag") : "";
    $mine = get("mine") === "1";

    $results = search_results($q, $flag, $mine ? $technician_id : 0);
    $total = count($results);
    $results = paginate($results, 20, $page_no, $pages);
    $flag_counts = count_results_by_flag(false);
    require __DIR__ . "/../views/lab/results.php";
}

function lab_test_catalogue()
{
    $tests = lab_catalogue();
    $categories = array_unique(array_column($tests, "category"));
    $active_count = 0;
    foreach ($tests as $test) {
        if ($test["status"] === "Active") {
            $active_count++;
        }
    }
    require __DIR__ . "/../views/lab/test-catalogue.php";
}

// The list of finished reports, or ?view=5 for one printable report.
function lab_reports()
{
    $order = null;
    if (get("view") !== "") {
        $order = load_lab_order((int) get("view"));
        if ($order === null) {
            show_error_page(404, "Report not found", "There is no report with this number.");
        }
    }

    $q = get("q");
    $show_all = get("all") === "1";
    $reports = search_lab_reports($q, $show_all);
    $total = count($reports);
    $reports = paginate($reports, 15, $page_no, $pages);
    require __DIR__ . "/../views/lab/reports.php";
}

function lab_profile($technician_id)
{
    $form = find_technician_profile($technician_id);
    $errors = [];
    $password_errors = [];

    if (is_post() && post("action") === "password") {
        $password_errors = change_own_password("lab-profile");
    } elseif (is_post()) {
        foreach (["full_name", "email", "phone", "gender", "address"] as $name) {
            $form[$name] = post($name);
        }
        $errors = validate_technician_profile($form, current_user_id());
        if (count($errors) === 0) {
            update_technician_profile($form, $technician_id, current_user_id());
            $_SESSION["full_name"] = $form["full_name"];
            audit_log("Update", "Updated own technician profile");
            set_flash("success", "Your profile was saved.");
            redirect("lab-profile");
        }
    }
    require __DIR__ . "/../views/lab/profile.php";
}
