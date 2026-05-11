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

    // Ensure policy number is unique
    $policyCheck = $conn->real_escape_string($policy_number);
    $checkSql = "SELECT id FROM clients WHERE policy_number = '$policyCheck' LIMIT 1";
    $checkResult = $conn->query($checkSql);

    if ($checkResult && $checkResult->num_rows > 0) {
        header("Location: ../main_dashboard.php?error=" . urlencode('Policy number already registered') . "&section=clients");
        exit();
    }

    // Insert into database with agent_ID and agent_name
    $sql = "INSERT INTO clients (agent_ID, agent_name, full_name, contact_number, email_address, date_of_birth, occupation, location, policy_number, plan_name, premium_amount, payment_frequency, next_payment_date, renewal_date, last_contact_date, status, notes) VALUES ('$agentID', '$agentName', '$full_name', '$contact_number', '$email_address', '$date_of_birth', '$occupation', '$location', '$policy_number', '$plan_name', $premium_amount_sql, '$payment_frequency', '$next_payment_date', '$renewal_date', '$last_contact_date', '$status', '$notes')";

    if ($conn->query($sql) === TRUE) {
        // Success - redirect back to client management section
        header("Location: ../main_dashboard.php?message=Client added successfully&section=clients");
        exit();
    } else {
        // Error - redirect with error message
        header("Location: ../main_dashboard.php?error=" . urlencode('Error adding client: ' . $conn->error) . "&section=clients");
        exit();
    }
}

$conn->close();
?>
