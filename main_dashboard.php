<?php
session_start();

date_default_timezone_set('Asia/Kuala_Lumpur');

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit();
}

include 'backend/database.php';

// Fetch agent information
$agentID = '';
$agentName = '';
$agentSql = "SELECT agent_ID, agent_name FROM mcis_agent WHERE email='" . $conn->real_escape_string($_SESSION["user"]) . "'";
$agentResult = $conn->query($agentSql);
if ($agentResult && $agentResult->num_rows > 0) {
    $agentRow = $agentResult->fetch_assoc();
    $agentID = $agentRow['agent_ID'];
    $agentName = $agentRow['agent_name'];
}

$appointmentFormData = [];
$openAppointmentModal = '';
if (isset($_SESSION['appointment_form'])) {
    $appointmentFormData = $_SESSION['appointment_form'];
    unset($_SESSION['appointment_form']);
}
if (isset($_SESSION['appointment_form_modal'])) {
    $openAppointmentModal = $_SESSION['appointment_form_modal'];
    unset($_SESSION['appointment_form_modal']);
}

$agentEmail = $conn->real_escape_string($_SESSION["user"]);
$agentSQL = "SELECT agent_ID FROM mcis_agent WHERE email='$agentEmail'";
$agentSQLResult = $conn->query($agentSQL);
$currentAgentID = '';
if ($agentSQLResult && $agentSQLResult->num_rows > 0) {
    $agentRow = $agentSQLResult->fetch_assoc();
    $currentAgentID = $agentRow['agent_ID'];
}

$sql = "SELECT id, agent_ID, agent_name, full_name, contact_number, email_address, date_of_birth, DATE_FORMAT(date_of_birth, '%d/%m/%Y') as formatted_date_of_birth, occupation, location, policy_number, plan_name, premium_amount, payment_frequency, next_payment_date, renewal_date, last_contact_date, status, notes FROM clients WHERE agent_ID='$currentAgentID'";
$result = $conn->query($sql);
$clients = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $clients[] = $row;
    }
}

$templateSql = "SELECT id, name, message FROM message_templates ORDER BY name";
$templateResult = $conn->query($templateSql);
$templates = [];
if ($templateResult) {
    while ($row = $templateResult->fetch_assoc()) {
        $templates[] = $row;
    }
}

$appointmentSql = "SELECT id, agent_ID, agent_name, person_name, appointment_type, appointment_date, appointment_time, location, status, notes FROM appointments WHERE agent_ID='$currentAgentID'";
$appointmentResult = $conn->query($appointmentSql);
$appointments = [];
if ($appointmentResult) {
    while ($row = $appointmentResult->fetch_assoc()) {
        $appointments[] = $row;
    }
}

$prospectSql = "SELECT id, agent_ID, agent_name, full_name, contact_number, email_address, lead_source, lead_category, interested_products_services, current_stage, next_followup_date, last_followup_date, notes FROM prospect_clients WHERE agent_ID='$currentAgentID'";
$prospectResult = $conn->query($prospectSql);
$prospects = [];
if ($prospectResult) {
    while ($row = $prospectResult->fetch_assoc()) {
        $prospects[] = $row;
    }
}

$todayBirthdays = [];
$currentDay = date('d');
$currentMonth = date('m');
foreach ($clients as $client) {
    if (!empty($client['date_of_birth'])) {
        $birthDay = date('d', strtotime($client['date_of_birth']));
        $birthMonth = date('m', strtotime($client['date_of_birth']));
        if ($birthDay == $currentDay && $birthMonth == $currentMonth) {
            $client['origin_date'] = $client['formatted_date_of_birth'];
            $todayBirthdays[] = $client;
        }
    }
}

$totalClientsSQL = "SELECT COUNT(*) as total FROM clients";
$totalClientsResult = $conn->query($totalClientsSQL);
$totalMCISClients = 0;
if ($totalClientsResult) {
    $row = $totalClientsResult->fetch_assoc();
    $totalMCISClients = $row['total'];
}

$totalProspectsUnderAgent = count($prospects);

$statusSQL = "SELECT status, COUNT(*) as count FROM clients WHERE agent_ID='$currentAgentID' GROUP BY status";
$statusResult = $conn->query($statusSQL);
$clientStatusBreakdown = [];
if ($statusResult) {
    while ($row = $statusResult->fetch_assoc()) {
        $clientStatusBreakdown[$row['status']] = $row['count'];
    }
}

$conn->close();

$activeSection = 'dashboard';
if (isset($_GET['section']) && in_array($_GET['section'], ['dashboard', 'clients', 'appointments', 'notifications', 'prospects'])) {
    $activeSection = $_GET['section'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MCIS — Agent Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --purple-950: #1a0533;
            --purple-900: #2d0a5e;
            --purple-800: #4a1280;
            --purple-700: #6b21a8;
            --purple-600: #7c3aed;
            --purple-500: #8b5cf6;
            --purple-400: #a78bfa;
            --purple-300: #c4b5fd;
            --purple-200: #ddd6fe;
            --purple-100: #ede9fe;
            --purple-50: #f5f3ff;
            --white: #ffffff;
            --gray-50: #fafafa;
            --gray-100: #f4f4f5;
            --gray-200: #e4e4e7;
            --gray-300: #d4d4d8;
            --gray-500: #71717a;
            --gray-700: #3f3f46;
            --gray-900: #18181b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --sidebar-width: 260px;
            --radius: 12px;
            --radius-sm: 8px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow: 0 4px 16px rgba(109,33,168,0.08), 0 2px 6px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 40px rgba(109,33,168,0.14), 0 4px 12px rgba(0,0,0,0.08);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--purple-50);
            color: var(--gray-900);
            display: flex;
            min-height: 100vh;
        }

        /* ─── SIDEBAR ─── */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(175deg, var(--purple-900) 0%, var(--purple-800) 60%, var(--purple-700) 100%);
            color: white;
            position: fixed;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            z-index: 100;
        }

        .sidebar::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(167,139,250,0.18) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .sidebar-logo {
            padding: 28px 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-logo .brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            letter-spacing: -0.5px;
        }

        .sidebar-logo .brand span {
            color: var(--purple-300);
        }

        .sidebar-logo .tagline {
            font-size: 0.72rem;
            color: rgba(255,255,255,0.5);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-top: 3px;
        }

        .sidebar-nav {
            flex: 1;
            padding: 20px 16px;
            overflow-y: auto;
        }

        .nav-label {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.35);
            padding: 0 8px;
            margin: 16px 0 8px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: var(--radius-sm);
            color: rgba(255,255,255,0.7);
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            margin-bottom: 2px;
        }

        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .nav-item.active {
            background: rgba(255,255,255,0.15);
            color: white;
            box-shadow: inset 3px 0 0 var(--purple-300);
        }

        .nav-item .nav-icon {
            width: 18px;
            text-align: center;
            font-size: 1rem;
            opacity: 0.9;
        }

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .agent-card {
            background: rgba(255,255,255,0.08);
            border-radius: var(--radius-sm);
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .agent-avatar {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, var(--purple-400), var(--purple-600));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: white;
            flex-shrink: 0;
        }

        .agent-info { flex: 1; min-width: 0; }
        .agent-info .agent-name { font-size: 0.85rem; font-weight: 600; color: white; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .agent-info .agent-id { font-size: 0.72rem; color: rgba(255,255,255,0.45); }

        /* ─── MAIN CONTENT ─── */
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .topbar {
            background: white;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--gray-200);
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: var(--shadow-sm);
        }

        .page-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            color: var(--purple-900);
            font-weight: 700;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-logout {
            background: var(--purple-100);
            color: var(--purple-700);
            border: 1px solid var(--purple-200);
            padding: 8px 18px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-logout:hover {
            background: var(--purple-700);
            color: white;
            border-color: var(--purple-700);
        }

        .content-area {
            padding: 28px 32px;
            flex: 1;
        }

        /* ─── SECTIONS ─── */
        .section { display: none; }
        .section.active { display: block; }

        /* ─── FLASH MESSAGES ─── */
        .flash-msg {
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            font-weight: 500;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .flash-msg.success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .flash-msg.error   { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        /* ─── STAT CARDS ─── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 22px 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-100);
            position: relative;
            overflow: hidden;
            transition: box-shadow 0.2s;
        }

        .stat-card:hover { box-shadow: var(--shadow); }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--purple-500), var(--purple-400));
            border-radius: var(--radius) var(--radius) 0 0;
        }

        .stat-card.green::after  { background: linear-gradient(90deg, var(--success), #34d399); }
        .stat-card.amber::after  { background: linear-gradient(90deg, var(--warning), #fbbf24); }
        .stat-card.blue::after   { background: linear-gradient(90deg, var(--info), #60a5fa); }

        .stat-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            background: var(--purple-100);
            color: var(--purple-600);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            margin-bottom: 14px;
        }

        .stat-card.green .stat-icon { background: #d1fae5; color: var(--success); }
        .stat-card.amber .stat-icon { background: #fef3c7; color: var(--warning); }
        .stat-card.blue  .stat-icon { background: #dbeafe; color: var(--info); }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-900);
            line-height: 1;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 0.82rem;
            color: var(--gray-500);
            font-weight: 500;
        }

        /* ─── STATUS BREAKDOWN CARD ─── */
        .status-card {
            background: white;
            border-radius: var(--radius);
            padding: 22px 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-100);
        }

        .status-card h4 {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 14px;
        }

        .status-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--gray-100);
        }

        .status-row:last-child { border-bottom: none; }

        .status-badge {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 20px;
        }

        .status-badge.Active    { background: #d1fae5; color: #065f46; }
        .status-badge.Lapsed    { background: #fee2e2; color: #991b1b; }
        .status-badge.Pending   { background: #fef3c7; color: #92400e; }
        .status-badge.Claim     { background: #dbeafe; color: #1e40af; }
        .status-badge.Review    { background: var(--purple-100); color: var(--purple-700); }
        .status-badge.default   { background: var(--gray-100); color: var(--gray-700); }

        .status-count {
            font-weight: 700;
            color: var(--purple-700);
        }

        /* ─── TABLE CARD ─── */
        .table-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-100);
            overflow: hidden;
        }

        .table-header {
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--gray-100);
        }

        .table-header h3 {
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray-900);
        }

        .table-wrapper { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: var(--purple-50);
            color: var(--purple-800);
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 12px 16px;
            text-align: left;
            white-space: nowrap;
        }

        tbody td {
            padding: 14px 16px;
            font-size: 0.88rem;
            color: var(--gray-700);
            border-bottom: 1px solid var(--gray-100);
        }

        tbody tr:hover { background: var(--purple-50); }
        tbody tr:last-child td { border-bottom: none; }

        /* ─── BUTTONS ─── */
        .btn-primary {
            background: linear-gradient(135deg, var(--purple-700), var(--purple-600));
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.2s;
            box-shadow: 0 2px 8px rgba(109,33,168,0.25);
            text-decoration: none;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 16px rgba(109,33,168,0.35);
        }

        .btn { padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 5px; transition: all 0.15s; text-decoration: none; }
        .btn-view   { background: var(--purple-100); color: var(--purple-700); }
        .btn-view:hover   { background: var(--purple-200); }
        .btn-edit   { background: #fef3c7; color: #92400e; }
        .btn-edit:hover   { background: #fde68a; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-delete:hover { background: #fecaca; }
        .btn-whatsapp { background: #d1fae5; color: #065f46; }
        .btn-whatsapp:hover { background: #a7f3d0; }

        .btn-cancel {
            background: var(--gray-100);
            color: var(--gray-700);
            border: none;
            padding: 10px 22px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-cancel:hover { background: var(--gray-200); }

        .btn-submit {
            background: linear-gradient(135deg, var(--purple-700), var(--purple-600));
            color: white;
            border: none;
            padding: 10px 26px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 2px 8px rgba(109,33,168,0.2);
        }
        .btn-submit:hover { box-shadow: 0 4px 14px rgba(109,33,168,0.3); transform: translateY(-1px); }

        /* ─── MODALS ─── */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1000;
            background: rgba(15,5,35,0.55);
            backdrop-filter: blur(4px);
            overflow-y: auto;
            padding: 40px 16px;
        }

        .modal.show { display: flex; align-items: flex-start; justify-content: center; }

        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 32px;
            width: 100%;
            max-width: 780px;
            box-shadow: var(--shadow-lg);
            position: relative;
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--gray-100);
        }

        .modal-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            color: var(--purple-900);
        }

        .close-modal {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: var(--gray-100);
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray-500);
            transition: all 0.15s;
            flex-shrink: 0;
        }

        .close-modal:hover { background: var(--gray-200); color: var(--gray-900); }

        /* ─── FORMS ─── */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-grid.full { grid-template-columns: 1fr; }

        .form-group { display: flex; flex-direction: column; gap: 6px; }

        .form-group label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--gray-700);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 10px 13px;
            font-size: 0.9rem;
            font-family: 'DM Sans', sans-serif;
            color: var(--gray-900);
            background: white;
            transition: all 0.15s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--purple-500);
            box-shadow: 0 0 0 3px rgba(139,92,246,0.12);
        }

        .form-group input[readonly] {
            background: var(--gray-50);
            color: var(--gray-500);
            cursor: not-allowed;
        }

        .form-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding-top: 24px;
            border-top: 1px solid var(--gray-100);
            margin-top: 24px;
        }

        /* ─── VIEW GRID ─── */
        .view-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .view-field {
            background: var(--purple-50);
            border: 1px solid var(--purple-100);
            border-radius: var(--radius-sm);
            padding: 14px 16px;
        }

        .view-field.full { grid-column: span 2; }

        .view-field .vf-label {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--purple-600);
            margin-bottom: 4px;
        }

        .view-field .vf-value {
            font-size: 0.92rem;
            color: var(--gray-900);
            font-weight: 500;
        }

        /* ─── CALENDAR ─── */
        .calendar-wrap {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-100);
            overflow: hidden;
        }

        .calendar-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid var(--gray-100);
        }

        .calendar-nav h4 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            color: var(--purple-900);
        }

        .cal-nav-btn {
            background: var(--purple-100);
            color: var(--purple-700);
            border: none;
            width: 34px; height: 34px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.15s;
        }

        .cal-nav-btn:hover { background: var(--purple-700); color: white; }

        .calendar-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            background: var(--purple-50);
        }

        .calendar-weekdays div {
            padding: 10px;
            text-align: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--purple-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
        }

        .calendar-day {
            min-height: 110px;
            padding: 8px;
            border-right: 1px solid var(--gray-100);
            border-bottom: 1px solid var(--gray-100);
        }

        .calendar-day.not-current-month { background: var(--gray-50); }
        .calendar-day.not-current-month .cal-day-num { color: var(--gray-300); }

        .cal-day-num {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--gray-700);
            margin-bottom: 5px;
        }

        .cal-apt {
            font-size: 0.72rem;
            padding: 3px 7px;
            border-radius: 4px;
            margin-bottom: 3px;
            cursor: pointer;
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            border-left: 3px solid;
        }

        .cal-apt.pending   { background: #fef3c7; color: #92400e; border-left-color: var(--warning); }
        .cal-apt.confirmed { background: #d1fae5; color: #065f46; border-left-color: var(--success); }
        .cal-apt.completed { background: #dbeafe; color: #1e40af; border-left-color: var(--info); }
        .cal-apt.cancelled { background: #fee2e2; color: #991b1b; border-left-color: var(--danger); }

        /* ─── BIRTHDAY CARD ─── */
        .birthday-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: white;
            border: 1px solid var(--purple-100);
            border-left: 4px solid var(--purple-500);
            border-radius: var(--radius-sm);
            padding: 14px 18px;
            margin-bottom: 10px;
        }

        .birthday-info .name { font-weight: 600; color: var(--gray-900); }
        .birthday-info .meta { font-size: 0.82rem; color: var(--gray-500); margin-top: 2px; }

        /* ─── TEMPLATE ITEM ─── */
        .template-item {
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 14px 18px;
            margin-bottom: 10px;
        }

        .template-item .t-name { font-weight: 600; color: var(--purple-800); margin-bottom: 4px; }
        .template-item .t-preview { font-size: 0.84rem; color: var(--gray-500); }

        /* ─── MODAL ERROR ─── */
        .modal-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: var(--radius-sm);
            padding: 12px 16px;
            font-size: 0.88rem;
            margin-bottom: 20px;
        }

        /* ─── SECTION HEADER ─── */
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            color: var(--purple-900);
        }

        /* ─── EMPTY STATE ─── */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray-500);
            font-size: 0.9rem;
        }

        /* ─── TEMPLATE SELECT ─── */
        .template-select-wrap { margin-bottom: 20px; }
        .template-select-wrap label { font-size: 0.85rem; font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 7px; }
        .template-select-wrap select { width: 100%; max-width: 440px; padding: 10px 13px; border: 1.5px solid var(--gray-200); border-radius: 8px; font-family: 'DM Sans', sans-serif; font-size: 0.88rem; }
        .template-select-wrap select:focus { outline: none; border-color: var(--purple-500); }
    </style>
</head>
<body>

<!-- ═══ SIDEBAR ═══ -->
<div class="sidebar">
    <div class="sidebar-logo">
        <div class="brand">MCIS<span>Pro</span></div>
        <div class="tagline">Insurance Agent Portal</div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Main</div>
        <a href="#" class="nav-item <?= $activeSection==='dashboard'?'active':'' ?>" onclick="showSection('dashboard', this)">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="#" class="nav-item <?= $activeSection==='clients'?'active':'' ?>" onclick="showSection('clients', this)">
            <span class="nav-icon">👥</span> Clients
        </a>
        <a href="#" class="nav-item <?= $activeSection==='prospects'?'active':'' ?>" onclick="showSection('prospects', this)">
            <span class="nav-icon">🎯</span> Prospects
        </a>
        <a href="#" class="nav-item <?= $activeSection==='appointments'?'active':'' ?>" onclick="showSection('appointments', this)">
            <span class="nav-icon">📅</span> Appointments
        </a>
        <a href="#" class="nav-item <?= $activeSection==='notifications'?'active':'' ?>" onclick="showSection('notifications', this)">
            <span class="nav-icon">🔔</span> Notifications
        </a>
        <div class="nav-label">System</div>
        <a href="#" class="nav-item">
            <span class="nav-icon">⚙️</span> Settings
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="agent-card">
            <div class="agent-avatar"><?= strtoupper(substr($agentName ?: $_SESSION["user"], 0, 1)) ?></div>
            <div class="agent-info">
                <div class="agent-name"><?= htmlspecialchars($agentName ?: $_SESSION["user"]) ?></div>
                <div class="agent-id">ID: <?= htmlspecialchars($agentID) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- ═══ MAIN ═══ -->
<div class="main-content">
    <div class="topbar">
        <div class="page-title" id="pageTitle">Dashboard</div>
        <div class="topbar-right">
            <a href="logout.php" class="btn-logout">Sign Out</a>
        </div>
    </div>

    <div class="content-area">
        <!-- Flash messages -->
        <?php if (isset($_GET['message'])): ?>
            <div id="flashMsg" class="flash-msg success">✓ <?= htmlspecialchars($_GET['message']) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div id="flashMsg" class="flash-msg error">✗ <?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <!-- ─── DASHBOARD ─── -->
        <div id="dashboard" class="section <?= $activeSection==='dashboard'?'active':'' ?>">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">🏢</div>
                    <div class="stat-value"><?= $totalMCISClients ?></div>
                    <div class="stat-label">Overall MCIS Clients</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?= count($clients) ?></div>
                    <div class="stat-label">My Clients</div>
                </div>
                <div class="stat-card amber">
                    <div class="stat-icon">🎯</div>
                    <div class="stat-value"><?= $totalProspectsUnderAgent ?></div>
                    <div class="stat-label">My Prospects</div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon">📅</div>
                    <div class="stat-value"><?= count($appointments) ?></div>
                    <div class="stat-label">Appointments</div>
                </div>
            </div>

            <div class="status-card">
                <h4>Client Status Breakdown</h4>
                <?php if (empty($clientStatusBreakdown)): ?>
                    <p class="empty-state">No clients yet.</p>
                <?php else: ?>
                    <?php foreach ($clientStatusBreakdown as $status => $count): ?>
                    <div class="status-row">
                        <span class="status-badge <?= htmlspecialchars($status) ?>"><?= htmlspecialchars($status) ?></span>
                        <span class="status-count"><?= $count ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ─── CLIENTS ─── -->
        <div id="clients" class="section <?= $activeSection==='clients'?'active':'' ?>">
            <div class="table-card">
                <div class="table-header">
                    <h3>Client List</h3>
                    <button class="btn-primary" onclick="openAddClientModal()">＋ Add Client</button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Policy Number</th>
                                <th>Plan</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clients)): ?>
                            <tr><td colspan="5" class="empty-state">No clients found.</td></tr>
                            <?php else: ?>
                            <?php foreach ($clients as $c): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($c['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($c['policy_number']) ?></td>
                                <td><?= htmlspecialchars($c['plan_name']) ?></td>
                                <td><span class="status-badge <?= htmlspecialchars($c['status']) ?>"><?= htmlspecialchars($c['status']) ?></span></td>
                                <td>
                                    <button class="btn btn-view" onclick='openViewClientModal(<?= json_encode($c, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>View</button>
                                    <button class="btn btn-edit" onclick='openEditClientModal(<?= json_encode($c, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>Edit</button>
                                    <button class="btn btn-delete" onclick="confirmDeleteClient(<?= (int)$c['id'] ?>, '<?= addslashes(htmlspecialchars($c['full_name'], ENT_QUOTES)) ?>')">Delete</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ─── PROSPECTS ─── -->
        <div id="prospects" class="section <?= $activeSection==='prospects'?'active':'' ?>">
            <div class="table-card">
                <div class="table-header">
                    <h3>Prospect List</h3>
                    <button class="btn-primary" onclick="openAddProspectModal()">＋ Add Prospect</button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Lead Source</th>
                                <th>Category</th>
                                <th>Stage</th>
                                <th>Next Follow-up</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($prospects)): ?>
                            <tr><td colspan="6" class="empty-state">No prospects found.</td></tr>
                            <?php else: ?>
                            <?php foreach ($prospects as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($p['lead_source']) ?></td>
                                <td><span class="status-badge <?= htmlspecialchars($p['lead_category']) ?>"><?= htmlspecialchars($p['lead_category']) ?></span></td>
                                <td><?= htmlspecialchars($p['current_stage']) ?></td>
                                <td><?= htmlspecialchars($p['next_followup_date']) ?></td>
                                <td>
                                    <button class="btn btn-view" onclick='openViewProspectModal(<?= json_encode($p, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>View</button>
                                    <button class="btn btn-edit" onclick='openEditProspectModal(<?= json_encode($p, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>Edit</button>
                                    <button class="btn btn-delete" onclick="confirmDeleteProspect(<?= (int)$p['id'] ?>, '<?= addslashes(htmlspecialchars($p['full_name'], ENT_QUOTES)) ?>')">Delete</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ─── APPOINTMENTS ─── -->
        <div id="appointments" class="section <?= $activeSection==='appointments'?'active':'' ?>">
            <div class="section-header">
                <span class="section-title">Appointment Calendar</span>
                <button class="btn-primary" onclick="openAddAppointmentModal()">＋ Add Appointment</button>
            </div>
            <div class="calendar-wrap">
                <div class="calendar-nav">
                    <button class="cal-nav-btn" id="prevMonth">&#8249;</button>
                    <h4 id="calendarTitle"></h4>
                    <button class="cal-nav-btn" id="nextMonth">&#8250;</button>
                </div>
                <div class="calendar-weekdays">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div id="calendarGrid" class="calendar-grid"></div>
            </div>
        </div>

        <!-- ─── NOTIFICATIONS ─── -->
        <div id="notifications" class="section <?= $activeSection==='notifications'?'active':'' ?>">
            <div class="section-header">
                <span class="section-title">Today's Birthdays 🎂</span>
            </div>

            <?php if (!empty($templates)): ?>
            <div class="template-select-wrap">
                <label for="birthdayTemplateSelect">WhatsApp message template:</label>
                <select id="birthdayTemplateSelect">
                    <option value="">Use default birthday greeting</option>
                    <?php foreach ($templates as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if (empty($todayBirthdays)): ?>
                <p class="empty-state" style="text-align:left; color:var(--gray-500); margin-bottom:28px;">No client birthdays today.</p>
            <?php else: ?>
                <?php foreach ($todayBirthdays as $client): ?>
                <div class="birthday-item">
                    <div class="birthday-info">
                        <div class="name"><?= htmlspecialchars($client['full_name']) ?></div>
                        <div class="meta">📞 <?= htmlspecialchars($client['contact_number']) ?> · ✉️ <?= htmlspecialchars($client['email_address']) ?></div>
                    </div>
                    <button class="btn btn-whatsapp" onclick="sendWhatsApp(<?= htmlspecialchars(json_encode($client)) ?>)">WhatsApp</button>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="section-header" style="margin-top: 32px;">
                <span class="section-title">Message Templates</span>
                <button class="btn-primary" onclick="openAddTemplateModal()">＋ Add Template</button>
            </div>

            <?php if (empty($templates)): ?>
                <p class="empty-state" style="text-align:left;">No templates yet.</p>
            <?php else: ?>
                <?php foreach ($templates as $t): ?>
                <div class="template-item">
                    <div class="t-name"><?= htmlspecialchars($t['name']) ?></div>
                    <div class="t-preview"><?= htmlspecialchars(substr($t['message'], 0, 120)) ?>…</div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div><!-- /content-area -->
</div><!-- /main-content -->

<!-- ══════════════════════════════════════════
     MODALS
══════════════════════════════════════════ -->

<!-- ADD CLIENT -->
<div id="addClientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add New Client</h2>
            <button class="close-modal" onclick="closeModal('addClientModal')">×</button>
        </div>
        <form method="POST" action="backend/add_client.php">
            <div class="form-grid">
                <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" required></div>
                <div class="form-group"><label>Contact Number *</label><input type="tel" name="contact_number" required></div>
                <div class="form-group"><label>Email Address *</label><input type="email" name="email_address" required></div>
                <div class="form-group"><label>Date of Birth</label><input type="date" name="date_of_birth"></div>
                <div class="form-group"><label>Occupation</label><input type="text" name="occupation"></div>
                <div class="form-group"><label>Location</label><input type="text" name="location"></div>
                <div class="form-group"><label>Policy Number *</label><input type="text" name="policy_number" required></div>
                <div class="form-group"><label>Plan Name</label><input type="text" name="plan_name"></div>
                <div class="form-group"><label>Premium Amount (RM)</label><input type="number" name="premium_amount" step="0.01"></div>
                <div class="form-group"><label>Payment Frequency</label>
                    <select name="payment_frequency">
                        <option value="">Select…</option>
                        <option>Monthly</option><option>Quarterly</option><option>Semi-Annual</option><option>Annual</option>
                    </select>
                </div>
                <div class="form-group"><label>Next Payment Date</label><input type="date" name="next_payment_date"></div>
                <div class="form-group"><label>Renewal Date</label><input type="date" name="renewal_date"></div>
                <div class="form-group"><label>Last Contact Date</label><input type="date" name="last_contact_date"></div>
                <div class="form-group"><label>Status</label>
                    <select name="status">
                        <option value="">Select…</option>
                        <option>Active</option><option>Lapsed</option><option>Pending</option><option>Claim</option><option>Review</option>
                    </select>
                </div>
            </div>
            <div class="form-grid full" style="margin-top:18px;">
                <div class="form-group"><label>Notes / Remarks</label><textarea name="notes" rows="3"></textarea></div>
            </div>
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('addClientModal')">Cancel</button>
                <button type="submit" class="btn-submit">Add Client</button>
            </div>
        </form>
    </div>
</div>

<!-- VIEW CLIENT -->
<div id="viewClientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Client Details</h2>
            <button class="close-modal" onclick="closeModal('viewClientModal')">×</button>
        </div>
        <div class="view-grid">
            <div class="view-field"><div class="vf-label">Full Name</div><div class="vf-value" id="v_full_name"></div></div>
            <div class="view-field"><div class="vf-label">Contact Number</div><div class="vf-value" id="v_contact_number"></div></div>
            <div class="view-field"><div class="vf-label">Email</div><div class="vf-value" id="v_email_address"></div></div>
            <div class="view-field"><div class="vf-label">Date of Birth</div><div class="vf-value" id="v_date_of_birth"></div></div>
            <div class="view-field"><div class="vf-label">Occupation</div><div class="vf-value" id="v_occupation"></div></div>
            <div class="view-field"><div class="vf-label">Location</div><div class="vf-value" id="v_location"></div></div>
            <div class="view-field"><div class="vf-label">Policy Number</div><div class="vf-value" id="v_policy_number"></div></div>
            <div class="view-field"><div class="vf-label">Plan Name</div><div class="vf-value" id="v_plan_name"></div></div>
            <div class="view-field"><div class="vf-label">Premium Amount</div><div class="vf-value" id="v_premium_amount"></div></div>
            <div class="view-field"><div class="vf-label">Payment Frequency</div><div class="vf-value" id="v_payment_frequency"></div></div>
            <div class="view-field"><div class="vf-label">Next Payment Date</div><div class="vf-value" id="v_next_payment_date"></div></div>
            <div class="view-field"><div class="vf-label">Renewal Date</div><div class="vf-value" id="v_renewal_date"></div></div>
            <div class="view-field"><div class="vf-label">Last Contact</div><div class="vf-value" id="v_last_contact_date"></div></div>
            <div class="view-field"><div class="vf-label">Status</div><div class="vf-value" id="v_status"></div></div>
            <div class="view-field full"><div class="vf-label">Notes</div><div class="vf-value" id="v_notes"></div></div>
        </div>
    </div>
</div>

<!-- EDIT CLIENT -->
<div id="editClientModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Client</h2>
            <button class="close-modal" onclick="closeModal('editClientModal')">×</button>
        </div>
        <form method="POST" action="backend/edit_client.php">
            <input type="hidden" id="ec_id" name="id">
            <div class="form-grid">
                <div class="form-group"><label>Full Name *</label><input type="text" id="ec_full_name" name="full_name" required></div>
                <div class="form-group"><label>Contact Number *</label><input type="tel" id="ec_contact_number" name="contact_number" required></div>
                <div class="form-group"><label>Email Address *</label><input type="email" id="ec_email_address" name="email_address" required></div>
                <div class="form-group"><label>Date of Birth</label><input type="date" id="ec_date_of_birth" name="date_of_birth"></div>
                <div class="form-group"><label>Occupation</label><input type="text" id="ec_occupation" name="occupation"></div>
                <div class="form-group"><label>Location</label><input type="text" id="ec_location" name="location"></div>
                <div class="form-group"><label>Policy Number *</label><input type="text" id="ec_policy_number" name="policy_number" required readonly></div>
                <div class="form-group"><label>Plan Name</label><input type="text" id="ec_plan_name" name="plan_name"></div>
                <div class="form-group"><label>Premium Amount (RM)</label><input type="number" id="ec_premium_amount" name="premium_amount" step="0.01"></div>
                <div class="form-group"><label>Payment Frequency</label>
                    <select id="ec_payment_frequency" name="payment_frequency">
                        <option value="">Select…</option>
                        <option>Monthly</option><option>Quarterly</option><option>Semi-Annual</option><option>Annual</option>
                    </select>
                </div>
                <div class="form-group"><label>Next Payment Date</label><input type="date" id="ec_next_payment_date" name="next_payment_date"></div>
                <div class="form-group"><label>Renewal Date</label><input type="date" id="ec_renewal_date" name="renewal_date"></div>
                <div class="form-group"><label>Last Contact Date</label><input type="date" id="ec_last_contact_date" name="last_contact_date"></div>
                <div class="form-group"><label>Status</label>
                    <select id="ec_status" name="status">
                        <option value="">Select…</option>
                        <option>Active</option><option>Lapsed</option><option>Pending</option><option>Claim</option><option>Review</option>
                    </select>
                </div>
            </div>
            <div class="form-grid full" style="margin-top:18px;">
                <div class="form-group"><label>Notes</label><textarea id="ec_notes" name="notes" rows="3"></textarea></div>
            </div>
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('editClientModal')">Cancel</button>
                <button type="submit" class="btn-submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ADD APPOINTMENT -->
<div id="addAppointmentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Appointment</h2>
            <button class="close-modal" onclick="closeModal('addAppointmentModal')">×</button>
        </div>
        <form method="POST" action="backend/add_appointment.php">
            <?php if (!empty($_GET['error']) && $openAppointmentModal==='add'): ?>
                <div class="modal-error"><?= htmlspecialchars($_GET['error']) ?></div>
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group"><label>Person Name *</label><input type="text" name="person_name" required value="<?= htmlspecialchars($appointmentFormData['person_name'] ?? '') ?>"></div>
                <div class="form-group"><label>Appointment Type *</label>
                    <select name="appointment_type" required>
                        <option value="">Select Type</option>
                        <?php foreach (['Review','Presentation','Closing','Follow-up','Meeting','Consultation'] as $t): ?>
                        <option <?= isset($appointmentFormData['appointment_type']) && $appointmentFormData['appointment_type']===$t?'selected':'' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Start Date *</label><input type="date" name="start_date" required value="<?= htmlspecialchars($appointmentFormData['start_date'] ?? '') ?>"></div>
                <div class="form-group"><label>Start Time *</label><input type="time" name="start_time" required value="<?= htmlspecialchars($appointmentFormData['start_time'] ?? '') ?>"></div>
                <div class="form-group"><label>Location / Meeting Link *</label><input type="text" name="location" required placeholder="e.g., Office, Zoom link" value="<?= htmlspecialchars($appointmentFormData['location'] ?? '') ?>"></div>
                <div class="form-group"><label>Status</label>
                    <select name="status">
                        <?php foreach (['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
                        <option <?= isset($appointmentFormData['status']) && $appointmentFormData['status']===$s?'selected':'' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-grid full" style="margin-top:18px;">
                <div class="form-group"><label>Notes</label><textarea name="notes" rows="3"><?= htmlspecialchars($appointmentFormData['notes'] ?? '') ?></textarea></div>
            </div>
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('addAppointmentModal')">Cancel</button>
                <button type="submit" class="btn-submit">Add Appointment</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT APPOINTMENT -->
<div id="editAppointmentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Appointment</h2>
            <button class="close-modal" onclick="closeModal('editAppointmentModal')">×</button>
        </div>
        <form method="POST" action="backend/edit_appointment.php">
            <input type="hidden" id="ea_id" name="id">
            <div class="form-grid">
                <div class="form-group"><label>Person Name *</label><input type="text" id="ea_person_name" name="person_name" required></div>
                <div class="form-group"><label>Appointment Type *</label>
                    <select id="ea_appointment_type" name="appointment_type" required>
                        <option value="">Select Type</option>
                        <?php foreach (['Review','Presentation','Closing','Follow-up','Meeting','Consultation'] as $t): ?>
                        <option><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Start Date *</label><input type="date" id="ea_start_date" name="start_date" required></div>
                <div class="form-group"><label>Start Time *</label><input type="time" id="ea_start_time" name="start_time" required></div>
                <div class="form-group"><label>Location / Meeting Link *</label><input type="text" id="ea_location" name="location" required></div>
                <div class="form-group"><label>Status</label>
                    <select id="ea_status" name="status">
                        <?php foreach (['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-grid full" style="margin-top:18px;">
                <div class="form-group"><label>Notes</label><textarea id="ea_notes" name="notes" rows="3"></textarea></div>
            </div>
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('editAppointmentModal')">Cancel</button>
                <button type="submit" class="btn-submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ADD PROSPECT -->
<div id="addProspectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add New Prospect</h2>
            <button class="close-modal" onclick="closeModal('addProspectModal')">×</button>
        </div>
        <form method="POST" action="backend/add_prospect.php">
            <div class="form-grid">
                <div class="form-group"><label>Name *</label><input type="text" name="name" required></div>
                <div class="form-group"><label>Contact Number *</label><input type="tel" name="contact_number" required></div>
                <div class="form-group"><label>Email Address</label><input type="email" name="email_address"></div>
                <div class="form-group"><label>Lead Source *</label>
                    <select name="lead_source" required>
                        <option value="">Select…</option>
                        <?php foreach (['Instagram','LinkedIn','Referral','Event','Cold Call','Email','Website','Other'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Lead Category *</label>
                    <select name="lead_category" required>
                        <option value="">Select…</option>
                        <option>Cold</option><option>Warm</option><option>Hot</option>
                    </select>
                </div>
                <div class="form-group"><label>Interested Products</label><input type="text" name="interested_products" placeholder="e.g., Term Life, Investment Plan"></div>
                <div class="form-group"><label>Current Stage *</label>
                    <select name="current_stage" required>
                        <option value="">Select…</option>
                        <?php foreach (['New Lead','Contacted','Appointment Set','Presented','Closing','Not Interested'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Next Follow-up Date</label><input type="date" name="next_followup_date"></div>
                <div class="form-group"><label>Last Follow-up Date</label><input type="date" name="last_followup_date"></div>
            </div>
            <div class="form-grid full" style="margin-top:18px;">
                <div class="form-group"><label>Notes</label><textarea name="notes" rows="3"></textarea></div>
            </div>
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('addProspectModal')">Cancel</button>
                <button type="submit" class="btn-submit">Add Prospect</button>
            </div>
        </form>
    </div>
</div>

<!-- VIEW PROSPECT -->
<div id="viewProspectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Prospect Details</h2>
            <button class="close-modal" onclick="closeModal('viewProspectModal')">×</button>
        </div>
        <div class="view-grid">
            <div class="view-field"><div class="vf-label">Name</div><div class="vf-value" id="vp_name"></div></div>
            <div class="view-field"><div class="vf-label">Contact</div><div class="vf-value" id="vp_contact_number"></div></div>
            <div class="view-field"><div class="vf-label">Email</div><div class="vf-value" id="vp_email_address"></div></div>
            <div class="view-field"><div class="vf-label">Lead Source</div><div class="vf-value" id="vp_lead_source"></div></div>
            <div class="view-field"><div class="vf-label">Category</div><div class="vf-value" id="vp_lead_category"></div></div>
            <div class="view-field"><div class="vf-label">Interested Products</div><div class="vf-value" id="vp_interested_products"></div></div>
            <div class="view-field"><div class="vf-label">Current Stage</div><div class="vf-value" id="vp_current_stage"></div></div>
            <div class="view-field"><div class="vf-label">Next Follow-up</div><div class="vf-value" id="vp_next_followup_date"></div></div>
            <div class="view-field"><div class="vf-label">Last Follow-up</div><div class="vf-value" id="vp_last_followup_date"></div></div>
            <div class="view-field full"><div class="vf-label">Notes</div><div class="vf-value" id="vp_notes"></div></div>
        </div>
    </div>
</div>

<!-- EDIT PROSPECT -->
<div id="editProspectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Prospect</h2>
            <button class="close-modal" onclick="closeModal('editProspectModal')">×</button>
        </div>
        <form method="POST" action="backend/edit_prospect.php">
            <input type="hidden" id="ep_id" name="id">
            <div class="form-grid">
                <div class="form-group"><label>Name *</label><input type="text" id="ep_name" name="name" required></div>
                <div class="form-group"><label>Contact Number *</label><input type="tel" id="ep_contact_number" name="contact_number" required></div>
                <div class="form-group"><label>Email Address</label><input type="email" id="ep_email_address" name="email_address"></div>
                <div class="form-group"><label>Lead Source *</label>
                    <select id="ep_lead_source" name="lead_source" required>
                        <option value="">Select…</option>
                        <?php foreach (['Instagram','LinkedIn','Referral','Event','Cold Call','Email','Website','Other'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Lead Category *</label>
                    <select id="ep_lead_category" name="lead_category" required>
                        <option value="">Select…</option>
                        <option>Cold</option><option>Warm</option><option>Hot</option>
                    </select>
                </div>
                <div class="form-group"><label>Interested Products</label><input type="text" id="ep_interested_products" name="interested_products"></div>
                <div class="form-group"><label>Current Stage *</label>
                    <select id="ep_current_stage" name="current_stage" required>
                        <option value="">Select…</option>
                        <?php foreach (['New Lead','Contacted','Appointment Set','Presented','Closing','Not Interested'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Next Follow-up Date</label><input type="date" id="ep_next_followup_date" name="next_followup_date"></div>
                <div class="form-group"><label>Last Follow-up Date</label><input type="date" id="ep_last_followup_date" name="last_followup_date"></div>
            </div>
            <div class="form-grid full" style="margin-top:18px;">
                <div class="form-group"><label>Notes</label><textarea id="ep_notes" name="notes" rows="3"></textarea></div>
            </div>
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('editProspectModal')">Cancel</button>
                <button type="submit" class="btn-submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ADD TEMPLATE -->
<div id="addTemplateModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Message Template</h2>
            <button class="close-modal" onclick="closeModal('addTemplateModal')">×</button>
        </div>
        <form method="POST" action="backend/add_template.php">
            <div class="form-grid full">
                <div class="form-group"><label>Template Name *</label><input type="text" name="name" required placeholder="e.g., Birthday Greeting"></div>
                <div class="form-group"><label>Message * <small style="color:var(--gray-500); font-weight:400;">(Use {name}, {origin_date}, {date_of_birth})</small></label>
                    <textarea name="message" rows="6" required placeholder="Dear {name}, wishing you a wonderful birthday!"></textarea>
                </div>
            </div>
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('addTemplateModal')">Cancel</button>
                <button type="submit" class="btn-submit">Add Template</button>
            </div>
        </form>
    </div>
</div>

<script>
const appointments = <?= json_encode($appointments) ?>;
const templates    = <?= json_encode($templates) ?>;
let currentDate = new Date();

const pageTitles = {
    dashboard: 'Dashboard',
    clients: 'Client Management',
    prospects: 'Prospect Management',
    appointments: 'Appointment Scheduling',
    notifications: 'Notifications'
};

function showSection(id, el) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (el) el.classList.add('active');
    document.getElementById('pageTitle').textContent = pageTitles[id] || id;
    if (id === 'appointments') renderCalendar();
    event && event.preventDefault();
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
}

function openModal(id) {
    document.getElementById(id).classList.add('show');
}

// Close on backdrop click
document.querySelectorAll('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('show'); });
});

function openAddClientModal()     { openModal('addClientModal'); }
function openAddAppointmentModal(){ openModal('addAppointmentModal'); }
function openAddProspectModal()   { openModal('addProspectModal'); }
function openAddTemplateModal()   { openModal('addTemplateModal'); }

function openViewClientModal(c) {
    document.getElementById('v_full_name').textContent       = c.full_name || '—';
    document.getElementById('v_contact_number').textContent  = c.contact_number || '—';
    document.getElementById('v_email_address').textContent   = c.email_address || '—';
    document.getElementById('v_date_of_birth').textContent   = c.formatted_date_of_birth || '—';
    document.getElementById('v_occupation').textContent      = c.occupation || '—';
    document.getElementById('v_location').textContent        = c.location || '—';
    document.getElementById('v_policy_number').textContent   = c.policy_number || '—';
    document.getElementById('v_plan_name').textContent       = c.plan_name || '—';
    document.getElementById('v_premium_amount').textContent  = c.premium_amount ? 'RM ' + parseFloat(c.premium_amount).toFixed(2) : '—';
    document.getElementById('v_payment_frequency').textContent = c.payment_frequency || '—';
    document.getElementById('v_next_payment_date').textContent = c.next_payment_date || '—';
    document.getElementById('v_renewal_date').textContent    = c.renewal_date || '—';
    document.getElementById('v_last_contact_date').textContent = c.last_contact_date || '—';
    document.getElementById('v_status').textContent          = c.status || '—';
    document.getElementById('v_notes').textContent           = c.notes || '—';
    openModal('viewClientModal');
}

function openEditClientModal(c) {
    document.getElementById('ec_id').value               = c.id || '';
    document.getElementById('ec_full_name').value        = c.full_name || '';
    document.getElementById('ec_contact_number').value   = c.contact_number || '';
    document.getElementById('ec_email_address').value    = c.email_address || '';
    document.getElementById('ec_date_of_birth').value    = c.date_of_birth || '';
    document.getElementById('ec_occupation').value       = c.occupation || '';
    document.getElementById('ec_location').value         = c.location || '';
    document.getElementById('ec_policy_number').value    = c.policy_number || '';
    document.getElementById('ec_plan_name').value        = c.plan_name || '';
    document.getElementById('ec_premium_amount').value   = c.premium_amount || '';
    document.getElementById('ec_payment_frequency').value = c.payment_frequency || '';
    document.getElementById('ec_next_payment_date').value = c.next_payment_date || '';
    document.getElementById('ec_renewal_date').value     = c.renewal_date || '';
    document.getElementById('ec_last_contact_date').value = c.last_contact_date || '';
    document.getElementById('ec_status').value           = c.status || '';
    document.getElementById('ec_notes').value            = c.notes || '';
    openModal('editClientModal');
}

function openEditAppointmentModal(apt) {
    document.getElementById('ea_id').value               = apt.id || '';
    document.getElementById('ea_person_name').value      = apt.person_name || '';
    document.getElementById('ea_appointment_type').value = apt.appointment_type || '';
    document.getElementById('ea_start_date').value      = apt.appointment_date || apt.start_date || '';
    document.getElementById('ea_start_time').value      = apt.appointment_time || apt.start_time || '';
    document.getElementById('ea_location').value         = apt.location || '';
    document.getElementById('ea_status').value           = apt.status || '';
    document.getElementById('ea_notes').value            = apt.notes || '';
    openModal('editAppointmentModal');
}

function openViewProspectModal(p) {
    document.getElementById('vp_name').textContent                = p.full_name || '—';
    document.getElementById('vp_contact_number').textContent      = p.contact_number || '—';
    document.getElementById('vp_email_address').textContent       = p.email_address || '—';
    document.getElementById('vp_lead_source').textContent         = p.lead_source || '—';
    document.getElementById('vp_lead_category').textContent       = p.lead_category || '—';
    document.getElementById('vp_interested_products').textContent = p.interested_products_services || p.interested_products || '—';
    document.getElementById('vp_current_stage').textContent       = p.current_stage || '—';
    document.getElementById('vp_next_followup_date').textContent  = p.next_followup_date || '—';
    document.getElementById('vp_last_followup_date').textContent  = p.last_followup_date || '—';
    document.getElementById('vp_notes').textContent               = p.notes || '—';
    openModal('viewProspectModal');
}

function openEditProspectModal(p) {
    document.getElementById('ep_id').value                  = p.id || '';
    document.getElementById('ep_name').value                = p.full_name || '';
    document.getElementById('ep_contact_number').value      = p.contact_number || '';
    document.getElementById('ep_email_address').value       = p.email_address || '';
    document.getElementById('ep_lead_source').value         = p.lead_source || '';
    document.getElementById('ep_lead_category').value       = p.lead_category || '';
    document.getElementById('ep_interested_products').value = p.interested_products_services || p.interested_products || '';
    document.getElementById('ep_current_stage').value       = p.current_stage || '';
    document.getElementById('ep_next_followup_date').value  = p.next_followup_date || '';
    document.getElementById('ep_last_followup_date').value  = p.last_followup_date || '';
    document.getElementById('ep_notes').value               = p.notes || '';
    openModal('editProspectModal');
}

function confirmDeleteClient(id, name) {
    if (confirm('Delete "' + name + '"? This cannot be undone.'))
        window.location.href = 'backend/delete_client.php?id=' + id;
}

function confirmDeleteProspect(id, name) {
    if (confirm('Delete "' + name + '"? This cannot be undone.'))
        window.location.href = 'backend/delete_prospect.php?id=' + id;
}

function sendWhatsApp(client) {
    const phone = (client.contact_number || '').replace(/\D/g, '');
    if (!phone) { alert('No valid phone number.'); return; }
    let message = 'Happy Birthday ' + (client.full_name || '') + '! Wishing you a wonderful day! 🎂';
    const selId = document.getElementById('birthdayTemplateSelect')?.value;
    if (selId) {
        const tpl = templates.find(t => String(t.id) === selId);
        if (tpl) message = tpl.message
            .replace(/{name}/g, client.full_name || '')
            .replace(/{origin_date}/g, client.origin_date || client.date_of_birth || '')
            .replace(/{date_of_birth}/g, client.date_of_birth || '')
            .replace(/{dob}/g, client.date_of_birth || '');
    }
    window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(message), '_blank');
}

// ── CALENDAR ──
function renderCalendar() {
    const yr = currentDate.getFullYear(), mo = currentDate.getMonth();
    const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    document.getElementById('calendarTitle').textContent = months[mo] + ' ' + yr;

    const first = new Date(yr, mo, 1);
    const last  = new Date(yr, mo + 1, 0);
    const start = new Date(first); start.setDate(start.getDate() - first.getDay());
    const end   = new Date(last);  end.setDate(end.getDate() + (6 - last.getDay()));

    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '';
    let d = new Date(start);
    while (d <= end) {
        const cell = document.createElement('div');
        cell.className = 'calendar-day ' + (d.getMonth() !== mo ? 'not-current-month' : 'current-month');
        const num = document.createElement('div');
        num.className = 'cal-day-num';
        num.textContent = d.getDate();
        cell.appendChild(num);
        const ds = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        appointments
            .filter(a => a.appointment_date === ds)
            .forEach(a => {
                const el = document.createElement('div');
                el.className = 'cal-apt ' + (a.status || '').toLowerCase();
                el.textContent = a.person_name + ' · ' + a.appointment_type + (a.appointment_time ? ' @ ' + a.appointment_time : '');
                el.onclick = () => openEditAppointmentModal(a);
                cell.appendChild(el);
            });
        grid.appendChild(cell);
        d.setDate(d.getDate() + 1);
    }
}

document.getElementById('prevMonth').addEventListener('click', () => { currentDate.setMonth(currentDate.getMonth() - 1); renderCalendar(); });
document.getElementById('nextMonth').addEventListener('click', () => { currentDate.setMonth(currentDate.getMonth() + 1); renderCalendar(); });

document.addEventListener('DOMContentLoaded', () => {
    const flash = document.getElementById('flashMsg');
    if (flash) setTimeout(() => flash.style.display = 'none', 5000);
    if (document.getElementById('appointments').classList.contains('active')) renderCalendar();

    <?php if ($openAppointmentModal === 'add'): ?>
        openAddAppointmentModal();
    <?php elseif ($openAppointmentModal === 'edit'): ?>
        openEditAppointmentModal(<?= json_encode($appointmentFormData, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>);
    <?php endif; ?>
});
</script>
</body>
</html>