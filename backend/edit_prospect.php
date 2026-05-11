<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

include 'database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = (int)$_POST['id'];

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

    $name = $conn->real_escape_string($_POST['name']);
    $contact_number = $conn->real_escape_string($_POST['contact_number']);
    $email_address = $conn->real_escape_string($_POST['email_address']);
    $lead_source = $conn->real_escape_string($_POST['lead_source']);
    $lead_category = $conn->real_escape_string($_POST['lead_category']);
    $interested_products = $conn->real_escape_string($_POST['interested_products']);
    $current_stage = $conn->real_escape_string($_POST['current_stage']);
    $next_followup_date = !empty($_POST['next_followup_date']) ? "'" . $conn->real_escape_string($_POST['next_followup_date']) . "'" : "NULL";
    $last_followup_date = !empty($_POST['last_followup_date']) ? "'" . $conn->real_escape_string($_POST['last_followup_date']) . "'" : "NULL";
    $notes = $conn->real_escape_string($_POST['notes']);

    $sql = "UPDATE prospect_clients 
            SET full_name='$name', contact_number='$contact_number', email_address='$email_address', 
                lead_source='$lead_source', lead_category='$lead_category', interested_products_services='$interested_products',
                current_stage='$current_stage', next_followup_date=$next_followup_date, last_followup_date=$last_followup_date, notes='$notes'
            WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        header("Location: ../main_dashboard.php?message=Prospect updated successfully&section=prospects");
        exit();
    } else {
        header("Location: ../main_dashboard.php?error=" . urlencode('Error updating prospect: ' . $conn->error) . "&section=prospects");
        exit();
    }
}

$conn->close();
?>
