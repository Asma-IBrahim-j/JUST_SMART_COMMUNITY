<?php
session_start();
include "../database/db_connection.php";
/** @var mysqli $conn */
if (isset($_POST['submit'])) {
    if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
        http_response_code(401);
        exit("Please log in before adding an item.");
    }

    $user_id = (int) $_SESSION['user_id'];
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');

    $stmt = $conn->prepare(
        "INSERT INTO lost_items (user_id, title, description, location)
         VALUES (?, ?, ?, ?)"
    );

    if (!$stmt) {
        exit("Could not prepare item insert: " . $conn->error);
    }

    $stmt->bind_param("isss", $user_id, $title, $description, $location);

    if ($stmt->execute()) {
        header("Location: view.php");
        exit;
    } else {
        exit("Could not add item: " . $stmt->error);
    }
}
?>

<!DOCTYPE html>
<html>

<head>

    <title>Add Lost Item</title>

    <link rel="stylesheet"
          href="../assets/css/lostfound.css">

</head>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const title = document.getElementById("title");
    const description = document.getElementById("description");
    const location = document.getElementById("location");

    title.focus();

    title.addEventListener("keydown", function(event) {
        if (event.key === "Enter") {
            event.preventDefault();
            description.focus();
        }
    });

    description.addEventListener("keydown", function(event) {
        if (event.key === "Enter" && !event.shiftKey) {
            event.preventDefault();
            location.focus();
        }
    });

    location.addEventListener("keydown", function(event) {
        if (event.key === "Enter") {
            event.preventDefault();
            document.querySelector('button[name="submit"]').focus();
        }
    });

});
</script>
<body>

<div class="navbar">

    <a href="../<?php echo $_SESSION['role']; ?>/dashboard.php">
        Dashboard
    </a>

    <a href="view.php">
        Lost & Found
    </a>

    <a href="../auth/logout.php">
        Logout
    </a>

</div>

<div class="container">

<div class="item-card">

    <h1>
        Add Lost Item
    </h1>

    <?php
   if(isset($success)){
    echo "<div class='alert alert-success'>
            $success
          </div>";
     }
    ?>

    <form method="POST">

        <label>Item Title</label>

       <input type="text"
        name="title"
        id="title"
        placeholder="Enter item title"
        required
       autofocus>

        <label>Description</label>

       <textarea name="description"
           id="description"
           rows="5"
           placeholder="Describe the item.."></textarea>

        <label>Location</label>

        <input type="text"
          name="location"
          id="location"
          placeholder="Where was it lost?">
        <button type="submit"
                name="submit">

            Add Item

        </button>

    </form>

</div>

</div>

</body>
</html>