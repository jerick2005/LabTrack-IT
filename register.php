<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'db.php';

$errorMessage = '';
$fullName = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || $username === '' || $password === '' || $confirmPassword === '') {
        $errorMessage = 'Please fill in all fields.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errorMessage = 'Username must be between 3 and 50 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
        $errorMessage = 'Username may only contain letters, numbers, dots, underscores, or hyphens.';
    } elseif (strlen($password) < 6) {
        $errorMessage = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Passwords do not match.';
    } else {
        $checkStmt = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        if ($checkStmt) {
            $checkStmt->bind_param('s', $username);
            $checkStmt->execute();
            $checkStmt->store_result();

            if ($checkStmt->num_rows > 0) {
                $errorMessage = 'That username is already taken. Please choose another.';
                $checkStmt->close();
            } else {
                $checkStmt->close();
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $conn->prepare(
                    'INSERT INTO users (full_name, username, password_hash) VALUES (?, ?, ?)'
                );
                if ($insertStmt) {
                    $insertStmt->bind_param('sss', $fullName, $username, $passwordHash);
                    if ($insertStmt->execute()) {
                        $insertStmt->close();
                        $conn->close();
                        header('Location: login.php?registered=1');
                        exit;
                    }
                    $errorMessage = 'Registration failed: ' . $insertStmt->error;
                    $insertStmt->close();
                } else {
                    $errorMessage = 'Database error: ' . $conn->error;
                }
            }
        } else {
            $errorMessage = 'Database error: ' . $conn->error;
        }
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up &mdash; Student &amp; IT Lab Equipment Inventory Log</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        :root {
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --border-color: #e2e8f0;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --accent: #2563eb;
            --accent-hover: #1d4ed8;
            --green-bg: #dcfce7;
            --green-text: #166534;
            --green-border: #86efac;
            --shadow-md: 0 4px 12px rgba(15, 23, 42, 0.06);
            --radius: 10px;
        }

        body {
            margin: 0;
            padding: 1.5rem 1rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-primary);
            line-height: 1.5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 440px;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 1.25rem;
        }

        .auth-header h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .auth-header p {
            margin: 0.3rem 0 0.75rem;
            font-size: 0.88rem;
            color: var(--text-secondary);
        }

        .db-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.32rem 0.75rem;
            background-color: var(--green-bg);
            color: var(--green-text);
            border: 1px solid var(--green-border);
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .db-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background-color: #16a34a;
            display: inline-block;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            background-color: #f8fafc;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .card-body {
            padding: 1.5rem;
        }

        .alert-error {
            padding: 0.75rem 0.9rem;
            border-radius: 8px;
            margin-bottom: 1.1rem;
            font-size: 0.88rem;
            font-weight: 500;
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .form-stack {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .form-group label {
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .form-group input {
            width: 100%;
            padding: 0.62rem 0.78rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.92rem;
            color: var(--text-primary);
            background-color: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .btn-primary {
            width: 100%;
            padding: 0.68rem 1.1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.92rem;
            font-weight: 600;
            background-color: var(--accent);
            color: #ffffff;
            cursor: pointer;
            transition: background-color 0.15s ease;
            margin-top: 0.25rem;
        }

        .btn-primary:hover {
            background-color: var(--accent-hover);
        }

        .card-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border-color);
            background-color: #f8fafc;
            text-align: center;
            font-size: 0.86rem;
            color: var(--text-secondary);
        }

        .card-footer a {
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
        }

        .card-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-header">
            <h1>Student &amp; IT Lab Equipment Inventory Log</h1>
            <p>Create an account to manage laboratory equipment logs</p>
            <div class="db-badge" title="Active MySQL/MariaDB Connection">
                <span class="db-dot"></span>
                Database Connected: <?php echo e($dbname); ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Create Account</h2>
            </div>
            <div class="card-body">
                <?php if ($errorMessage !== ''): ?>
                    <div class="alert-error"><?php echo e($errorMessage); ?></div>
                <?php endif; ?>

                <form method="POST" action="register.php" class="form-stack">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            maxlength="100"
                            value="<?php echo e($fullName); ?>"
                            placeholder="e.g., Juan Dela Cruz"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            maxlength="50"
                            value="<?php echo e($username); ?>"
                            placeholder="e.g., jdelacruz"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="6"
                            placeholder="Minimum 6 characters"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="6"
                            placeholder="Re-enter your password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-primary">Sign Up</button>
                </form>
            </div>
            <div class="card-footer">
                Already have an account? <a href="login.php">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();

