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

    $person_name = $conn->real_escape_string($_POST['person_name']);
    $appointment_type = $conn->real_escape_string($_POST['appointment_type']);
    $appointment_date = $conn->real_escape_string($_POST['start_date']);
    $appointment_time = $conn->real_escape_string($_POST['start_time']);
    $validate_datetime = $appointment_date . ' ' . $appointment_time . ':00';
    $location = $conn->real_escape_string($_POST['location']);
    $status = !empty($_POST['status']) ? $conn->real_escape_string($_POST['status']) : 'Pending';
    $notes = !empty($_POST['notes']) ? $conn->real_escape_string($_POST['notes']) : '';

    // Validate date/time
    $startTime = strtotime($validate_datetime);
    
    if ($startTime === false) {
        $_SESSION['appointment_form'] = [
            'person_name' => $_POST['person_name'],
            'appointment_type' => $_POST['appointment_type'],
            'start_date' => $_POST['start_date'],
            'start_time' => $_POST['start_time'],
            'location' => $_POST['location'],
            'status' => $_POST['status'],
            'notes' => $_POST['notes'] ?? ''
        ];
        $_SESSION['appointment_form_modal'] = 'add';
        header("Location: ../main_dashboard.php?error=" . urlencode('Invalid start date/time.') . "&section=appointments");
        exit();
    }

    // Check for duplicate appointment start time for the same agent
    $checkSql = "SELECT id FROM appointments 
                 WHERE agent_ID='$agentID' AND appointment_date = '$appointment_date' AND appointment_time = '$appointment_time'
                 LIMIT 1";
    $checkResult = $conn->query($checkSql);
    
    if ($checkResult && $checkResult->num_rows > 0) {
        $_SESSION['appointment_form'] = [
            'person_name' => $_POST['person_name'],
            'appointment_type' => $_POST['appointment_type'],
            'start_date' => $_POST['start_date'],
            'start_time' => $_POST['start_time'],
            'location' => $_POST['location'],
            'status' => $_POST['status'],
            'notes' => $_POST['notes'] ?? ''
        ];
        $_SESSION['appointment_form_modal'] = 'add';
        header("Location: ../main_dashboard.php?error=" . urlencode('Appointment time conflicts with existing appointment') . "&section=appointments");
        exit();
    }

    $sql = "INSERT INTO appointments (agent_ID, agent_name, person_name, appointment_type, appointment_date, appointment_time, location, status, notes) 
            VALUES ('$agentID', '$agentName', '$person_name', '$appointment_type', '$appointment_date', '$appointment_time', '$location', '$status', '$notes')";

    if ($conn->query($sql) === TRUE) {
        unset($_SESSION['appointment_form'], $_SESSION['appointment_form_modal']);
        header("Location: ../main_dashboard.php?message=" . urlencode('Appointment added successfully') . "&section=appointments");
        exit();
    } else {
        $_SESSION['appointment_form'] = [
            'person_name' => $_POST['person_name'],
            'appointment_type' => $_POST['appointment_type'],
            'start_date' => $_POST['start_date'],
            'start_time' => $_POST['start_time'],
            'location' => $_POST['location'],
            'status' => $_POST['status'],
            'notes' => $_POST['notes'] ?? ''
        ];
        $_SESSION['appointment_form_modal'] = 'add';
        header("Location: ../main_dashboard.php?error=" . urlencode('Error adding appointment: ' . $conn->error) . "&section=appointments");
        exit();
    }
}

$conn->close();
?>