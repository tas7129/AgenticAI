<?php
require_once __DIR__ . '/config.php';

/* Returns a single shared mysqli connection. */
function db() {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);
        if ($conn->connect_error) {
            http_response_code(500);
            die('<div style="font-family:sans-serif;padding:2rem;color:#b00020">'
              . '<h3>Database connection failed</h3><p>Check the values in includes/config.php.</p></div>');
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

/* Escape output for HTML. */
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* Turn a comma separated column back into an array. */
function split_list($value) {
    return array_values(array_filter(array_map('trim', explode(',', (string) $value)), 'strlen'));
}
