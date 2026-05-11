<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

include 'database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $message = trim($_POST['message']);

    if (empty($name) || empty($message)) {
        header("Location: ../main_dashboard.php?section=notifications&error=All fields are required");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO message_templates (name, message) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $message);

    if ($stmt->execute()) {
        header("Location: ../main_dashboard.php?section=notifications&message=Template added successfully");
    } else {
        header("Location: ../main_dashboard.php?section=notifications&error=Failed to add template");
    }

    $stmt->close();
    $conn->close();
}
?>