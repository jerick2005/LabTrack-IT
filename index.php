<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$currentUsername = $_SESSION['username'] ?? 'admin';

$errorMessage = '';
$flashMessage = '';

// Handle POST actions (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $studentName = trim($_POST['student_name'] ?? '');
        $studentId = trim($_POST['student_id'] ?? '');
        $equipmentName = trim($_POST['equipment_name'] ?? '');

        if ($studentName === '' || $studentId === '' || $equipmentName === '') {
            $errorMessage = 'All fields are required to log an equipment record.';
        } else {
            $stmt = $conn->prepare(
                'INSERT INTO equipment_logs (student_name, student_id, equipment_name, status) VALUES (?, ?, ?, ?)'
            );
            if ($stmt) {
                $defaultStatus = 'Borrowed';
                $stmt->bind_param('ssss', $studentName, $studentId, $equipmentName, $defaultStatus);
                if ($stmt->execute()) {
                    $stmt->close();
                    header('Location: index.php?msg=added');
                    exit;
                }
                $errorMessage = 'Failed to save record: ' . $stmt->error;
                $stmt->close();
            } else {
                $errorMessage = 'Database error: ' . $conn->error;
            }
        }
    } elseif ($action === 'return') {
        $recordId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($recordId && $recordId > 0) {
            $stmt = $conn->prepare(
                "UPDATE equipment_logs SET status = 'Returned' WHERE id = ? AND status = 'Borrowed'"
            );
            if ($stmt) {
                $stmt->bind_param('i', $recordId);
                $stmt->execute();
                $stmt->close();
                header('Location: index.php?msg=returned');
                exit;
            }
            $errorMessage = 'Database error: ' . $conn->error;
        }
    } elseif ($action === 'delete') {
        $recordId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($recordId && $recordId > 0) {
            $stmt = $conn->prepare('DELETE FROM equipment_logs WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $recordId);
                $stmt->execute();
                $stmt->close();
                header('Location: index.php?msg=deleted');
                exit;
            }
            $errorMessage = 'Database error: ' . $conn->error;
        }
    }
}

// Read flash message from redirect
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') {
        $flashMessage = 'New equipment log record added successfully.';
    } elseif ($_GET['msg'] === 'returned') {
        $flashMessage = 'Equipment status updated to Returned.';
    } elseif ($_GET['msg'] === 'deleted') {
        $flashMessage = 'Equipment log record deleted.';
    }
}

// Fetch all records ordered by newest first
$records = [];
$totalCount = 0;
$borrowedCount = 0;
$returnedCount = 0;

$result = $conn->query(
    'SELECT id, student_name, student_id, equipment_name, status, date_logged FROM equipment_logs ORDER BY date_logged DESC, id DESC'
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
        $totalCount++;
        if ($row['status'] === 'Borrowed') {
            $borrowedCount++;
        } else {
            $returnedCount++;
        }
    }
    $result->free();
} else {
    $errorMessage = 'Failed to fetch equipment logs. Ensure database.sql has been imported. (' . $conn->error . ')';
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
    <title>Student &amp; IT Lab Equipment Inventory Log</title>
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
            --orange-bg: #ffedd5;
            --orange-text: #9a3412;
            --orange-border: #fdba74;
            --red: #dc2626;
            --red-hover: #b91c1c;
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.06);
            --shadow-md: 0 4px 12px rgba(15, 23, 42, 0.06);
            --radius: 10px;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-primary);
            line-height: 1.5;
        }

        .container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 1.5rem 1.25rem 3rem;
        }

        /* Header */
        .topbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--border-color);
        }

        .title-group h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .title-group p {
            margin: 0.2rem 0 0;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .topbar-right {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.6rem;
        }

        .db-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.85rem;
            background-color: var(--green-bg);
            color: var(--green-text);
            border: 1px solid var(--green-border);
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.85rem;
            background-color: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .btn-logout {
            background-color: #ffffff;
            color: var(--text-secondary);
            border: 1px solid #cbd5e1;
        }

        .btn-logout:hover {
            background-color: #f1f5f9;
            color: var(--text-primary);
            border-color: #94a3b8;
        }

        .db-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #16a34a;
            display: inline-block;
        }

        /* Alerts */
        .alert {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.25rem;
            font-size: 0.9rem;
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            padding: 1rem 1.25rem;
            box-shadow: var(--shadow-sm);
        }

        .stat-label {
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
        }

        .stat-value {
            margin-top: 0.35rem;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .stat-value.orange {
            color: #c2410c;
        }

        .stat-value.green {
            color: #15803d;
        }

        /* Cards */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .card-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            background-color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .card-body {
            padding: 1.25rem;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr) auto;
            gap: 1rem;
            align-items: end;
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
            padding: 0.6rem 0.75rem;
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

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.6rem 1.1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease, opacity 0.15s ease;
            white-space: nowrap;
        }

        .btn-primary {
            background-color: var(--accent);
            color: #ffffff;
        }

        .btn-primary:hover {
            background-color: var(--accent-hover);
        }

        .btn-sm {
            padding: 0.38rem 0.7rem;
            font-size: 0.8rem;
        }

        .btn-return {
            background-color: #16a34a;
            color: #ffffff;
        }

        .btn-return:hover {
            background-color: #15803d;
        }

        .btn-delete {
            background-color: #ffffff;
            color: var(--red);
            border: 1px solid #fecaca;
        }

        .btn-delete:hover {
            background-color: var(--red);
            color: #ffffff;
            border-color: var(--red);
        }

        /* Table */
        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        thead th {
            text-align: left;
            padding: 0.8rem 1rem;
            background-color: #f8fafc;
            color: var(--text-secondary);
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }

        tbody td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background-color: #f8fafc;
        }

        .id-cell {
            font-weight: 600;
            color: var(--text-muted);
        }

        .equipment-cell {
            font-weight: 600;
            color: var(--text-primary);
        }

        .date-cell {
            color: var(--text-secondary);
            font-size: 0.84rem;
            white-space: nowrap;
        }

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 0.24rem 0.65rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .status-borrowed {
            background-color: var(--orange-bg);
            color: var(--orange-text);
            border: 1px solid var(--orange-border);
        }

        .status-returned {
            background-color: var(--green-bg);
            color: var(--green-text);
            border: 1px solid var(--green-border);
        }

        /* Actions */
        .actions-cell {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-wrap: nowrap;
        }

        .inline-form {
            display: inline;
            margin: 0;
        }

        .empty-state {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .footer-note {
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 1rem;
        }

        /* Responsive */
        @media (max-width: 860px) {
            .form-grid {
                grid-template-columns: 1fr 1fr;
            }
            .form-grid .btn-primary {
                grid-column: span 2;
            }
        }

        @media (max-width: 600px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-grid .btn-primary {
                grid-column: span 1;
            }
            .topbar {
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="topbar">
            <div class="title-group">
                <h1>Student &amp; IT Lab Equipment Inventory Log</h1>
                <p>Track borrowed and returned laboratory tools and hardware</p>
            </div>
            <div class="topbar-right">
                <div class="db-badge" title="Active MySQL/MariaDB Connection">
                    <span class="db-dot"></span>
                    Database Connected: <?php echo e($dbname); ?>
                </div>
                <div class="user-badge" title="Signed-in Account">
                    Logged in as <?php echo e($currentUsername); ?>
                </div>
                <a href="logout.php" class="btn btn-sm btn-logout">Logout</a>
            </div>
        </header>

        <?php if ($flashMessage !== ''): ?>
            <div class="alert alert-success"><?php echo e($flashMessage); ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-error"><?php echo e($errorMessage); ?></div>
        <?php endif; ?>

        <section class="stats-grid" aria-label="Inventory Summary">
            <div class="stat-card">
                <div class="stat-label">Total Logged Items</div>
                <div class="stat-value"><?php echo $totalCount; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Currently Borrowed</div>
                <div class="stat-value orange"><?php echo $borrowedCount; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Returned</div>
                <div class="stat-value green"><?php echo $returnedCount; ?></div>
            </div>
        </section>

        <section class="card" aria-labelledby="add-record-heading">
            <div class="card-header">
                <h2 id="add-record-heading">Log Borrowed Equipment</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="index.php" class="form-grid">
                    <input type="hidden" name="action" value="create">

                    <div class="form-group">
                        <label for="student_name">Student Name</label>
                        <input
                            type="text"
                            id="student_name"
                            name="student_name"
                            maxlength="100"
                            placeholder="e.g., Juan Dela Cruz"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="student_id">Student ID / Section</label>
                        <input
                            type="text"
                            id="student_id"
                            name="student_id"
                            maxlength="50"
                            placeholder="e.g., 2024-00123 / BSIT-3A"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="equipment_name">Equipment Name</label>
                        <input
                            type="text"
                            id="equipment_name"
                            name="equipment_name"
                            maxlength="100"
                            list="equipment-suggestions"
                            placeholder="e.g., Crimping Tool, LAN Tester, Projector, Router"
                            required
                        >
                        <datalist id="equipment-suggestions">
                            <option value="Crimping Tool">
                            <option value="LAN Tester">
                            <option value="Projector">
                            <option value="Router">
                            <option value="Network Switch">
                            <option value="HDMI Cable">
                        </datalist>
                    </div>

                    <button type="submit" class="btn btn-primary">+ Log Equipment</button>
                </form>
            </div>
        </section>

        <section class="card" aria-labelledby="inventory-table-heading">
            <div class="card-header">
                <h2 id="inventory-table-heading">Equipment Inventory Log</h2>
                <span style="font-size: 0.82rem; color: var(--text-muted);">Ordered by newest first</span>
            </div>
            <div class="table-wrapper">
                <?php if (count($records) === 0): ?>
                    <div class="empty-state">
                        No equipment records found. Use the form above to log an item.
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Student Name</th>
                                <th>Student ID / Section</th>
                                <th>Equipment</th>
                                <th>Status</th>
                                <th>Date Logged</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $row): ?>
                                <tr>
                                    <td class="id-cell">#<?php echo (int) $row['id']; ?></td>
                                    <td><?php echo e($row['student_name']); ?></td>
                                    <td><?php echo e($row['student_id']); ?></td>
                                    <td class="equipment-cell"><?php echo e($row['equipment_name']); ?></td>
                                    <td>
                                        <?php if ($row['status'] === 'Borrowed'): ?>
                                            <span class="status-badge status-borrowed">Borrowed</span>
                                        <?php else: ?>
                                            <span class="status-badge status-returned">Returned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="date-cell"><?php echo e($row['date_logged']); ?></td>
                                    <td>
                                        <div class="actions-cell">
                                            <?php if ($row['status'] === 'Borrowed'): ?>
                                                <form method="POST" action="index.php" class="inline-form">
                                                    <input type="hidden" name="action" value="return">
                                                    <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-return">Mark Returned</button>
                                                </form>
                                            <?php endif; ?>

                                            <form
                                                method="POST"
                                                action="index.php"
                                                class="inline-form"
                                                onsubmit="return confirm('Are you sure you want to delete record #<?php echo (int) $row['id']; ?>?');"
                                            >
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-delete">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>

        <p class="footer-note">IT Lab Equipment Inventory Log &mdash; Core PHP &amp; MariaDB/MySQL</p>
    </div>
</body>
</html>
<?php
$conn->close();

