<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

include 'database.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Verify that the prospect belongs to the logged-in agent
    $agentEmail = $conn->real_escape_string($_SESSION["user"]);
    $agentSQL = "SELECT agent_ID FROM mcis_agent WHERE email='$agentEmail'";
    $agentSQLResult = $conn->query($agentSQL);
    $currentAgentID = '';
    if ($agentSQLResult && $agentSQLResult->num_rows > 0) {
        $agentRow = $agentSQLResult->fetch_assoc();
        $currentAgentID = $agentRow['agent_ID'];
    }

    // Check if prospect belongs to current agent
    $prospectCheckSQL = "SELECT id FROM prospect_clients WHERE id = $id AND agent_ID = '$currentAgentID'";
    $prospectCheckResult = $conn->query($prospectCheckSQL);
    if (!$prospectCheckResult || $prospectCheckResult->num_rows == 0) {
        header("Location: ../main_dashboard.php?error=" . urlencode('Unauthorized access to prospect record') . "&section=prospects");
        exit();
    }
    
    $sql = "DELETE FROM prospect_clients WHERE id=$id";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: ../main_dashboard.php?message=Prospect deleted successfully&section=prospects");
        exit();
    } else {
        header("Location: ../main_dashboard.php?error=" . urlencode('Error deleting prospect: ' . $conn->error) . "&section=prospects");
        exit();
    }
}

$conn->close();
?>
