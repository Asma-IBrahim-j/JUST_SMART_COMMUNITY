<?php
session_start();
include "../database/db_connection.php";

/** @var mysqli $conn */

// Require login
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];
$search = "";
$status = "all";
$allowed_statuses = ['all', 'lost', 'found'];

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// DELETE ITEM
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {

    $id = filter_input(INPUT_POST, 'delete', FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit("Invalid request.");
    }

    if (!$id || $id < 1) {
        http_response_code(400);
        exit("Invalid item ID.");
    }

    if ($role === 'admin') {
        $stmt = $conn->prepare("DELETE FROM lost_items WHERE id = ?");
        $stmt->bind_param("i", $id);
    } else {
        $stmt = $conn->prepare(
            "DELETE FROM lost_items WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param("ii", $id, $userId);
    }

    $stmt->execute();
    $stmt->close();

    header("Location: view.php");
    exit;
}

// TOGGLE ITEM STATUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['found'])) {

    $id = filter_input(INPUT_POST, 'found', FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit("Invalid request.");
    }

    if (!$id || $id < 1) {
        http_response_code(400);
        exit("Invalid item ID.");
    }

    if ($role === 'admin') {
        $stmt = $conn->prepare(
            "UPDATE lost_items
             SET status = CASE
                 WHEN status = 'found' THEN 'lost'
                 ELSE 'found'
             END
             WHERE id = ?"
        );
        $stmt->bind_param("i", $id);
    } else {
        $stmt = $conn->prepare(
            "UPDATE lost_items
             SET status = CASE
                 WHEN status = 'found' THEN 'lost'
                 ELSE 'found'
             END
             WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param("ii", $id, $userId);
    }

    $stmt->execute();
    $stmt->close();

    header("Location: view.php");
    exit;
}

// SEARCH + STATUS FILTER
$search = trim($_GET['search'] ?? '');
$status = strtolower(trim($_GET['status'] ?? 'all'));
if (!in_array($status, $allowed_statuses, true)) {
    $status = 'all';
}

$conditions = [];
$params = [];
$types = "";

if ($search !== '') {
    $keyword = "%" . $search . "%";
    $conditions[] = "(title LIKE ? OR description LIKE ? OR location LIKE ?)";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= "sss";
}

if ($status !== 'all') {
    $conditions[] = "status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql = "SELECT * FROM lost_items";
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lost & Found</title>

    <link rel="stylesheet" href="../assets/css/lostfound.css">
</head>

<body>

<div class="navbar">

    <a href="../<?php echo htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>/dashboard.php">
        Dashboard
    </a>

    <a href="../auth/logout.php">
        Logout
    </a>

</div>

<div class="container">

    <div class="top-bar">

        <h1>Lost & Found</h1>

        <a class="btn add-btn" href="add_lost_item.php">
            Add New Item
        </a>

    </div>

    <form class="search-form" method="GET">

        <input
            type="text"
            name="search"
            placeholder="Search item..."
            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
        >

        <select name="status">
            <option value="all" <?php echo ($status === 'all') ? 'selected' : ''; ?>>All</option>
            <option value="lost" <?php echo ($status === 'lost') ? 'selected' : ''; ?>>Lost</option>
            <option value="found" <?php echo ($status === 'found') ? 'selected' : ''; ?>>Found</option>
        </select>

        <button type="submit">Search</button>

    </form>

    <br>

    <div class="items-grid">

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

            <div class="item-card">

                <h3>
                    <?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?>
                </h3>

                <p>
                    <?php echo htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <small>
                    <?php echo htmlspecialchars($row['location'], ENT_QUOTES, 'UTF-8'); ?>
                </small>

                <br><br>

                <p>
                    <strong>Status:</strong>

                    <span class="status <?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo ucfirst(htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8')); ?>
                    </span>
                </p>

                <?php if ((int)$row['user_id'] === $userId || $role === 'admin'): ?>

                    <a class="btn btn-edit"
                       href="edit_item.php?id=<?php echo (int)$row['id']; ?>">
                        Edit
                    </a>

                    <form method="POST" style="display:inline;"
                          onsubmit="return confirm('Are you sure you want to delete this item?');">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                        <input type="hidden" name="delete"
                               value="<?php echo (int)$row['id']; ?>">

                        <button type="submit" class="btn btn-delete">
                            Delete
                        </button>

                    </form>

                    <form method="POST" style="display:inline;"
                          onsubmit="return confirm('<?php echo $row['status'] === 'found'
                              ? 'Are you sure you want to change the status back to Lost?'
                              : 'Are you sure this item has been Found?'; ?>');">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                        <input type="hidden" name="found"
                               value="<?php echo (int)$row['id']; ?>">

                        <button type="submit" class="btn btn-found">
                            <?php echo $row['status'] === 'found'
                                ? 'Mark as Lost'
                                : 'Mark as Found'; ?>
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-state">

            <h3>No Items Found</h3>

            <p>
                Try another search or add a new item.
            </p>

        </div>

    <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
if (isset($stmt)) {
    $stmt->close();
}
?>
