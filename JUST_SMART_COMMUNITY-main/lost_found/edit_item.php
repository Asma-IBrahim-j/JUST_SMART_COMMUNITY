<?php
session_start();
include "../database/db_connection.php";

/** @var mysqli $conn */

// تأكد أن المستخدم مسجل دخول
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit("Please log in to edit a lost item.");
}

// تحقق من رقم العنصر في الرابط
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(400);
    exit("Invalid item ID.");
}

$user_id = (int) $_SESSION['user_id'];

// جلب العنصر بشرط أن يكون مملوكًا للمستخدم الحالي
$select_stmt = $conn->prepare(
    "SELECT title, description, location 
     FROM lost_items
     WHERE id = ? AND user_id = ?"
);

if (!$select_stmt) {
    http_response_code(500);
    exit("Could not load the item.");
}

$select_stmt->bind_param("ii", $id, $user_id);
$select_stmt->execute();

$select_stmt->bind_result($item_title, $item_description, $item_location);

if (!$select_stmt->fetch()) {
    $select_stmt->close();
    http_response_code(403);
    exit("You are not allowed to edit this item.");
}

$select_stmt->close();

$error = "";

// معالجة طلب التعديل
if (isset($_POST['update'])) {
    $title = trim($_POST['title'] ?? "");
    $description = trim($_POST['description'] ?? "");
    $location = trim($_POST['location'] ?? "");

    // تحقق من العنوان على السيرفر أيضًا
    if ($title === "") {
        $error = "Item title is required.";
    } elseif (mb_strlen($title) > 150) {
        $error = "Item title must be 150 characters or fewer.";
    } else {
        // التعديل مشروط برقم العنصر وملكية المستخدم الحالي
        $update_stmt = $conn->prepare(
            "UPDATE lost_items
             SET title = ?, description = ?, location = ?
             WHERE id = ? AND user_id = ?"
        );

        if (!$update_stmt) {
            http_response_code(500);
            exit("Could not prepare the update.");
        }

        $update_stmt->bind_param(
            "sssii",
            $title,
            $description,
            $location,
            $id,
            $user_id
        );

       if ($update_stmt->execute() && $update_stmt->affected_rows === 1) { 
            $update_stmt->close();

            header("Location: view.php");
            exit;
        } else {
            $error = "Could not update the item. Please try again.";
            $update_stmt->close();
        }
    }

    // إبقاء القيم التي أدخلها المستخدم في النموذج إذا فشل التعديل
    $item_title = $title;
    $item_description = $description;
    $item_location = $location;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Item</title>

    <link rel="stylesheet" href="../assets/css/lostfound.css">
</head>

<body>

<div class="navbar">

    <a href="../<?php echo htmlspecialchars($_SESSION['role'] ?? '', ENT_QUOTES, 'UTF-8'); ?>/dashboard.php">
        Dashboard
    </a>

    <a href="view.php">
        Lost &amp; Found
    </a>

    <a href="../auth/logout.php">
        Logout
    </a>

</div>

<div class="container">

    <div class="item-card">

        <h1>Edit Lost Item</h1>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label for="title">Item Title</label>

            <input
                type="text"
                id="title"
                name="title"
                maxlength="150"
                value="<?php echo htmlspecialchars($item_title ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                required
            >

            <label for="description">Description</label>

            <textarea
                id="description"
                name="description"
                rows="5"
            ><?php echo htmlspecialchars($item_description ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

            <label for="location">Location</label>

            <input
                type="text"
                id="location"
                name="location"
                value="<?php echo htmlspecialchars($item_location ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            >

            <button type="submit" name="update">
                Update Item
            </button>

        </form>

    </div>

</div>

</body>
</html>