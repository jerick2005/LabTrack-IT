<?php
// Database configuration
$host = 'localhost';
$user = 'pit_user';
$pass = 'CHANGE_ME';
$dbname = 'pit_db';

// Disable default mysqli exception throwing for consistent error handling across PHP 7 & 8
mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    $errorMsg = htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8');
    $dbLabel = htmlspecialchars($dbname, ENT_QUOTES, 'UTF-8');
    $hostLabel = htmlspecialchars($host, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Error</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 1rem;
        }
        .error-card {
            background: #ffffff;
            border: 1px solid #fecaca;
            border-left: 5px solid #dc2626;
            border-radius: 8px;
            padding: 1.5rem 2rem;
            max-width: 540px;
            width: 100%;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        }
        .error-card h1 {
            margin: 0 0 0.5rem;
            font-size: 1.25rem;
            color: #b91c1c;
        }
        .error-card p {
            margin: 0.4rem 0;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .error-detail {
            margin-top: 1rem;
            padding: 0.75rem;
            background: #fef2f2;
            border-radius: 6px;
            font-family: Consolas, Monaco, "Courier New", monospace;
            font-size: 0.85rem;
            color: #991b1b;
            word-break: break-word;
        }
    </style>
</head>
<body>
    <div class="error-card">
        <h1>Database Connection Failed</h1>
        <p>Unable to connect to database <strong>{$dbLabel}</strong> on host <strong>{$hostLabel}</strong>.</p>
        <p>Please verify that MariaDB/MySQL is running and check the credentials in <code>db.php</code>.</p>
        <div class="error-detail">Error: {$errorMsg}</div>
    </div>
</body>
</html>
HTML;
    exit;
}

$conn->set_charset('utf8mb4');

