<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

include 'database.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../main_dashboard.php?error=" . urlencode('Invalid appointment ID') . "&section=appointments");
    exit();
}

$id = (int)$_GET['id'];

// Verify that the appointment belongs to the logged-in agent
$agentEmail = $conn->real_escape_string($_SESSION["user"]);
$agentSQL = "SELECT agent_ID FROM mcis_agent WHERE email='$agentEmail'";
$agentSQLResult = $conn->query($agentSQL);
$currentAgentID = '';
if ($agentSQLResult && $agentSQLResult->num_rows > 0) {
    $agentRow = $agentSQLResult->fetch_assoc();
    $currentAgentID = $agentRow['agent_ID'];
}

// Check if appointment belongs to current agent
$appointmentCheckSQL = "SELECT id FROM appointments WHERE id = $id AND agent_ID = '$currentAgentID'";
$appointmentCheckResult = $conn->query($appointmentCheckSQL);
if (!$appointmentCheckResult || $appointmentCheckResult->num_rows == 0) {
    header("Location: ../main_dashboard.php?error=" . urlencode('Unauthorized access to appointment record') . "&section=appointments");
    exit();
}

$sql = "DELETE FROM appointments WHERE id = $id";

if ($conn->query($sql) === TRUE) {
    header("Location: ../main_dashboard.php?message=" . urlencode('Appointment deleted successfully') . "&section=appointments");
    exit();
} else {
    header("Location: ../main_dashboard.php?error=" . urlencode('Error deleting appointment: ' . $conn->error) . "&section=appointments");
    exit();
}

$conn->close();
?>
