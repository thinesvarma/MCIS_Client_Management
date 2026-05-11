<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

include 'database.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../main_dashboard.php?error=" . urlencode('Invalid client ID') . "&section=clients");
    exit();
}

$id = (int)$_GET['id'];

// Verify that the client belongs to the logged-in agent
$agentEmail = $conn->real_escape_string($_SESSION["user"]);
$agentSQL = "SELECT agent_ID FROM mcis_agent WHERE email='$agentEmail'";
$agentSQLResult = $conn->query($agentSQL);
$currentAgentID = '';
if ($agentSQLResult && $agentSQLResult->num_rows > 0) {
    $agentRow = $agentSQLResult->fetch_assoc();
    $currentAgentID = $agentRow['agent_ID'];
}

// Check if client belongs to current agent
$clientCheckSQL = "SELECT id FROM clients WHERE id = $id AND agent_ID = '$currentAgentID'";
$clientCheckResult = $conn->query($clientCheckSQL);
if (!$clientCheckResult || $clientCheckResult->num_rows == 0) {
    header("Location: ../main_dashboard.php?error=" . urlencode('Unauthorized access to client record') . "&section=clients");
    exit();
}

$sql = "DELETE FROM clients WHERE id = $id";

if ($conn->query($sql) === TRUE) {
    header("Location: ../main_dashboard.php?message=" . urlencode('Client deleted successfully') . "&section=clients");
    exit();
} else {
    header("Location: ../main_dashboard.php?error=" . urlencode('Error deleting client: ' . $conn->error) . "&section=clients");
    exit();
}

$conn->close();
?>