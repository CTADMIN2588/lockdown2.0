<?php
/**
 * Database connection.
 *
 * Credentials are read from environment variables so they are never
 * committed to the repository. Set these in the web server / PHP-FPM
 * environment (e.g. Apache SetEnv, an .env loaded outside the web root,
 * or the systemd unit):
 *
 *   DB_HOST  (default: localhost)
 *   DB_NAME  (default: asterisk)
 *   DB_USER  (no default - required)
 *   DB_PASS  (no default - required)
 *
 * Use a dedicated, low-privilege MySQL account restricted to SELECT on
 * vicidial_users -- do NOT use the MySQL root account.
 */

$server   = getenv('DB_HOST') ?: 'localhost';
$database = getenv('DB_NAME') ?: 'asterisk';
$user     = getenv('DB_USER');
$password = getenv('DB_PASS');

if ($user === false || $password === false) {
  error_log('dbconnect: DB_USER / DB_PASS environment variables are not set');
  http_response_code(500);
  die('Server configuration error.');
}

$asterisk_conn = mysqli_connect($server, $user, $password, $database);

if (!$asterisk_conn) {
  // Log the real reason server-side; never leak it to the client.
  error_log('dbconnect: ' . mysqli_connect_error());
  http_response_code(500);
  die('Service temporarily unavailable.');
}
