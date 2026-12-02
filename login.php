<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'db.php';

$errorMessage = '';
$flashMessage = '';
$username = '';

if (isset($_GET['registered'])) {
    $flashMessage = 'Account created successfully! You can now sign in.';
} elseif (isset($_GET['logged_out'])) {
    $flashMessage = 'You have been logged out successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errorMessage = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, full_name, username, password_hash FROM users WHERE username = ? LIMIT 1'
        );
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $conn->close();
                header('Location: index.php');
                exit;
            } else {
                $errorMessage = 'Invalid username or password.';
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
    <title>Sign In &mdash; Student &amp; IT Lab Equipment Inventory Log</title>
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
            max-width: 420px;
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

        .alert {
            padding: 0.75rem 0.9rem;
            border-radius: 8px;
            margin-bottom: 1.1rem;
            font-size: 0.88rem;
            font-weight: 500;
        }

        .alert-success {
            background-color: var(--green-bg);
            color: var(--green-text);
            border: 1px solid var(--green-border);
        }

        .alert-error {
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
            <p>Sign in to access the equipment inventory dashboard</p>
            <div class="db-badge" title="Active MySQL/MariaDB Connection">
                <span class="db-dot"></span>
                Database Connected: <?php echo e($dbname); ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Sign In</h2>
            </div>
            <div class="card-body">
                <?php if ($flashMessage !== ''): ?>
                    <div class="alert alert-success"><?php echo e($flashMessage); ?></div>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="alert alert-error"><?php echo e($errorMessage); ?></div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="form-stack">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            maxlength="50"
                            value="<?php echo e($username); ?>"
                            placeholder="Enter your username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-primary">Sign In</button>
                </form>
            </div>
            <div class="card-footer">
                Don't have an account? <a href="register.php">Sign Up</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();

