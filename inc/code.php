<?php
session_start();
include 'dbconnect.php';

if (!isset($_POST['submit'])) {
  $_SESSION['status'] = "Invalid Credentials.";
  header('Location: ../access.php');
  exit;
}

// CSRF protection: the token must match the one issued to this session.
if (
  empty($_POST['csrf_token']) ||
  empty($_SESSION['csrf_token']) ||
  !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
  $_SESSION['status'] = "Invalid Credentials.";
  header('Location: ../access.php');
  exit;
}

$user     = $_POST['user'];
$password = $_POST['password'];

// Parameterised query -- no user input is ever concatenated into SQL.
$stmt = mysqli_prepare(
  $asterisk_conn,
  "SELECT user, pass, user_group FROM vicidial_users WHERE user = ? AND pass = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'ss', $user, $password);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row    = mysqli_fetch_assoc($result);

if (!$row) {
  $_SESSION['status'] = "Invalid Credentials.";
  header('Location: ../access.php');
  exit;
}

// --- Authentication succeeded ---
session_regenerate_id(true); // prevent session fixation
$_SESSION['auth'] = true;
$_SESSION['auth_user'] = [
  'user'       => $row['user'],
  'user_group' => $row['user_group'],
  // NB: the password hash/plaintext is deliberately NOT stored in the session.
];

$hostname  = gethostname();
$system_ip = $_SERVER['REMOTE_ADDR'];

// Only ever hand a validated IP address to the firewall.
if (filter_var($system_ip, FILTER_VALIDATE_IP)) {
  // Argument is escaped so it can never be interpreted as a shell token.
  exec('sudo firewall-cmd --zone=trusted --add-source=' . escapeshellarg($system_ip) . ' 2>&1', $exec_cmd, $value);

  // Ask the (loopback-only) connecter to persist the rule. A shared secret
  // authenticates this server-to-server call.
  $secret = getenv('FIREWALL_SHARED_SECRET');
  if ($secret !== false && $secret !== '') {
    $url = 'http://' . $hostname . ':81/connecter.php'
         . '?ip_address=' . urlencode($system_ip)
         . '&token=' . urlencode($secret);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch);
    curl_close($ch);
  }
}

// Authentication success is independent of the firewall command's exit code.
header("Location: https://$hostname/vicidial/welcome.php");
exit;
