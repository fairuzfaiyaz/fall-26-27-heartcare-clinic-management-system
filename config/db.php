<?php
/* ==========================================================================
   db.php - the MySQL connection and five short functions the models use.
   Every query is a prepared statement: the SQL has a ? for each value and
   the values are sent separately, so they can never become part of the SQL.
   $types has one letter per value: s text, i whole number, d decimal.
   ========================================================================== */

// Opens the connection the first time and returns the same one afterwards.
function db_connect()
{
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        mysqli_set_charset($conn, "utf8mb4");
        // PHP and MySQL must agree on what "today" is (Bangladesh, UTC+6)
        mysqli_query($conn, "SET time_zone = '+06:00'");
    }
    return $conn;
}

// Runs any statement and returns the statement.
function db_run($sql, $types = "", $params = [])
{
    $stmt = mysqli_prepare(db_connect(), $sql);
    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// SELECT many rows: a list of associative arrays.
function db_all($sql, $types = "", $params = [])
{
    $stmt = db_run($sql, $types, $params);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

// SELECT one row: an associative array, or null when nothing was found.
function db_one($sql, $types = "", $params = [])
{
    $rows = db_all($sql, $types, $params);
    return $rows[0] ?? null;
}

// SELECT one value, such as COUNT(*).
function db_value($sql, $types = "", $params = [])
{
    $row = db_one($sql, $types, $params);
    return $row === null ? null : array_values($row)[0];
}

// INSERT, UPDATE or DELETE: the new id after an INSERT, otherwise the
// number of changed rows.
function db_exec($sql, $types = "", $params = [])
{
    $stmt = db_run($sql, $types, $params);
    $id = mysqli_insert_id(db_connect());
    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $id > 0 ? $id : $changed;
}
