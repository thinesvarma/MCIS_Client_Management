<?php
session_start();

// DATABASE CONNECTION
$conn = new mysqli("localhost", "root", "", "mcis_db");

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $agent_ID = $_POST["agent_ID"];

    // CHECK USER
    $sql = "SELECT * FROM mcis_agent WHERE email='$email' AND agent_ID='$agent_ID'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $_SESSION["user"] = $email;
        header("Location: main_dashboard.php"); // next page
        exit();
    } else {
        $message = "Invalid email or Agent ID!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>

<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: "Segoe UI", sans-serif;
}

body {
  min-height: 100vh;
  background: linear-gradient(135deg, #1e3a8a, #7c3aed, #0f172a);
  display: flex;
  align-items: center;
  justify-content: center;
}

.container {
  width: 900px;
  display: flex;
  border-radius: 20px;
  overflow: hidden;
  backdrop-filter: blur(15px);
  background: rgba(255,255,255,0.1);
}

.left {
  flex: 1;
  padding: 60px;
  color: white;
  background: linear-gradient(160deg, rgba(37,99,235,0.8), rgba(124,58,237,0.8));
}

.left h1 {
  font-size: 42px;
  margin-bottom: 20px;
}

.left p {
  font-size: 18px;
}

.right {
  flex: 1;
  background: white;
  padding: 50px;
}

h2 {
  margin-bottom: 10px;
}

.subtitle {
  margin-bottom: 30px;
  color: gray;
}

input {
  width: 100%;
  padding: 12px;
  margin-bottom: 20px;
  border-radius: 10px;
  border: 1px solid #ccc;
}

button {
  width: 100%;
  padding: 14px;
  background: linear-gradient(135deg, #2563eb, #7c3aed);
  border: none;
  color: white;
  border-radius: 10px;
  font-size: 16px;
  cursor: pointer;
}

button:hover {
  opacity: 0.9;
}

.msg {
  margin-top: 15px;
  color: red;
  text-align: center;
}
</style>
</head>

<body>

<div class="container">

  <div class="left">
    <h1>Welcome Back</h1>
    <p>Login to access your system dashboard securely.</p>
  </div>

  <div class="right">
    <h2>Login</h2>
    <p class="subtitle">Enter your details</p>

    <form method="POST">
      <input type="email" name="email" placeholder="Email" required>
      <input type="text" name="agent_ID" placeholder="Agent ID" required>
      <button type="submit">Login</button>
    </form>

    <div class="msg"><?php echo $message; ?></div>
  </div>

</div>

</body>
</html>