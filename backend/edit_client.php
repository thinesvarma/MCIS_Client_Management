<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: ../login.php");
    exit();
}

include 'database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        header("Location: ../main_dashboard.php?error=" . urlencode('Invalid client ID') . "&section=clients");
        exit();
    }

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

    $full_name = $conn->real_escape_string($_POST['full_name']);
    $contact_number = $conn->real_escape_string($_POST['contact_number']);
    $email_address = $conn->real_escape_string($_POST['email_address']);
    $date_of_birth = !empty($_POST['date_of_birth']) ? $conn->real_escape_string($_POST['date_of_birth']) : NULL;
    $occupation = $conn->real_escape_string($_POST['occupation']);
    $location = $conn->real_escape_string($_POST['location']);
    $policy_number = $conn->real_escape_string($_POST['policy_number']);
    $plan_name = $conn->real_escape_string($_POST['plan_name']);
    $premium_amount = !empty($_POST['premium_amount']) ? (float)$_POST['premium_amount'] : NULL;
    $premium_amount_sql = $premium_amount !== NULL ? $premium_amount : 'NULL';
    $payment_frequency = $conn->real_escape_string($_POST['payment_frequency']);
    $next_payment_date = !empty($_POST['next_payment_date']) ? $conn->real_escape_string($_POST['next_payment_date']) : NULL;
    $renewal_date = !empty($_POST['renewal_date']) ? $conn->real_escape_string($_POST['renewal_date']) : NULL;
    $last_contact_date = !empty($_POST['last_contact_date']) ? $conn->real_escape_string($_POST['last_contact_date']) : NULL;
    $status = !empty($_POST['status']) ? $conn->real_escape_string($_POST['status']) : 'Pending';
    $notes = $conn->real_escape_string($_POST['notes']);

    // Ensure policy number is unique for other records
    $checkSql = "SELECT id FROM clients WHERE policy_number = '$policy_number' AND id <> $id LIMIT 1";
    $checkResult = $conn->query($checkSql);
    if ($checkResult && $checkResult->num_rows > 0) {
        header("Location: ../main_dashboard.php?error=" . urlencode('Policy number already registered by another client') . "&section=clients");
        exit();
    }

    $sql = "UPDATE clients SET 
        full_name = '$full_name',
        contact_number = '$contact_number',
        email_address = '$email_address',
        date_of_birth = ".($date_of_birth !== NULL ? "'$date_of_birth'" : 'NULL').",
        occupation = '$occupation',
        location = '$location',
        policy_number = '$policy_number',
        plan_name = '$plan_name',
        premium_amount = $premium_amount_sql,
        payment_frequency = '$payment_frequency',
        next_payment_date = ".($next_payment_date !== NULL ? "'$next_payment_date'" : 'NULL').",
        renewal_date = ".($renewal_date !== NULL ? "'$renewal_date'" : 'NULL').",
        last_contact_date = ".($last_contact_date !== NULL ? "'$last_contact_date'" : 'NULL').",
        status = '$status',
        notes = '$notes'
        WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        header("Location: ../main_dashboard.php?message=" . urlencode('Client updated successfully') . "&section=clients");
        exit();
    } else {
        header("Location: ../main_dashboard.php?error=" . urlencode('Error updating client: ' . $conn->error) . "&section=clients");
        exit();
    }
}

$conn->close();
?>