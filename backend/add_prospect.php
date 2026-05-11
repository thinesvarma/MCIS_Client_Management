<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

include 'database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get agent information
    $agentID = '';
    $agentName = '';
    $agentSql = "SELECT agent_ID, agent_name FROM mcis_agent WHERE email='" . $conn->real_escape_string($_SESSION["user"]) . "'";
    $agentResult = $conn->query($agentSql);
    if ($agentResult && $agentResult->num_rows > 0) {
        $agentRow = $agentResult->fetch_assoc();
        $agentID = $agentRow['agent_ID'];
        $agentName = $agentRow['agent_name'];
    }

    // Get form data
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

    // Insert into database with agent_ID and agent_name
    $sql = "INSERT INTO prospect_clients (agent_ID, agent_name, full_name, contact_number, email_address, lead_source, lead_category, interested_products_services, current_stage, next_followup_date, last_followup_date, notes) 
            VALUES ('$agentID', '$agentName', '$name', '$contact_number', '$email_address', '$lead_source', '$lead_category', '$interested_products', '$current_stage', $next_followup_date, $last_followup_date, '$notes')";

    if ($conn->query($sql) === TRUE) {
        header("Location: ../main_dashboard.php?message=Prospect added successfully&section=prospects");
        exit();
    } else {
        header("Location: ../main_dashboard.php?error=" . urlencode('Error adding prospect: ' . $conn->error) . "&section=prospects");
        exit();
    }
}

$conn->close();
?>
