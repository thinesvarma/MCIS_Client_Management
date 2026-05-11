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
        header("Location: ../main_dashboard.php?error=" . urlencode('Invalid appointment ID') . "&section=appointments");
        exit();
    }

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
            'id' => $id,
            'person_name' => $_POST['person_name'],
            'appointment_type' => $_POST['appointment_type'],
            'start_date' => $_POST['start_date'],
            'start_time' => $_POST['start_time'],
            'location' => $_POST['location'],
            'status' => $_POST['status'],
            'notes' => $_POST['notes'] ?? ''
        ];
        $_SESSION['appointment_form_modal'] = 'edit';
        header("Location: ../main_dashboard.php?error=" . urlencode('Invalid start date/time.') . "&section=appointments");
        exit();
    }

    // Check for overlapping appointments, excluding current one and only for same agent
    $checkSql = "SELECT id FROM appointments 
                 WHERE agent_ID='$currentAgentID' AND appointment_date = '$appointment_date' AND appointment_time = '$appointment_time' 
                 AND id <> $id
                 LIMIT 1";
    $checkResult = $conn->query($checkSql);
    
    if ($checkResult && $checkResult->num_rows > 0) {
        $_SESSION['appointment_form'] = [
            'id' => $id,
            'person_name' => $_POST['person_name'],
            'appointment_type' => $_POST['appointment_type'],
            'start_date' => $_POST['start_date'],
            'start_time' => $_POST['start_time'],
            'location' => $_POST['location'],
            'status' => $_POST['status'],
            'notes' => $_POST['notes'] ?? ''
        ];
        $_SESSION['appointment_form_modal'] = 'edit';
        header("Location: ../main_dashboard.php?error=" . urlencode('Appointment time conflicts with existing appointment') . "&section=appointments");
        exit();
    }

    $sql = "UPDATE appointments SET 
        person_name = '$person_name',
        appointment_type = '$appointment_type',
        appointment_date = '$appointment_date',
        appointment_time = '$appointment_time',
        location = '$location',
        status = '$status',
        notes = '$notes'
        WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        unset($_SESSION['appointment_form'], $_SESSION['appointment_form_modal']);
        header("Location: ../main_dashboard.php?message=" . urlencode('Appointment updated successfully') . "&section=appointments");
        exit();
    } else {
        $_SESSION['appointment_form'] = [
            'id' => $id,
            'person_name' => $_POST['person_name'],
            'appointment_type' => $_POST['appointment_type'],
            'start_date' => $_POST['start_date'],
            'start_time' => $_POST['start_time'],
            'location' => $_POST['location'],
            'status' => $_POST['status'],
            'notes' => $_POST['notes'] ?? ''
        ];
        $_SESSION['appointment_form_modal'] = 'edit';
        header("Location: ../main_dashboard.php?error=" . urlencode('Error updating appointment: ' . $conn->error) . "&section=appointments");
        exit();
    }
}

$conn->close();
?>