<?php
/**
 * Persists a firewall "trusted source" rule.
 *
 * This endpoint is intended to be called ONLY by code.php on the same
 * host (server-to-server over loopback) after a successful login. It is
 * protected three ways:
 *   1. the request must originate from the loopback interface,
 *   2. it must present the shared secret (FIREWALL_SHARED_SECRET),
 *   3. the IP address must be a syntactically valid IP.
 */

// 1. Loopback only -- reject anything coming from another host.
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if ($remote !== '127.0.0.1' && $remote !== '::1') {
  http_response_code(403);
  exit('Forbidden');
}

// 2. Shared-secret check.
$secret = getenv('FIREWALL_SHARED_SECRET');
$token  = $_GET['token'] ?? '';
if ($secret === false || $secret === '' || !hash_equals($secret, $token)) {
  http_response_code(403);
  exit('Forbidden');
}

// 3. Validate the IP before it ever reaches a shell.
$system_ip = $_GET['ip_address'] ?? '';
if (!filter_var($system_ip, FILTER_VALIDATE_IP)) {
  http_response_code(400);
  exit('Bad request');
}

// Escape the argument so it cannot be interpreted as a shell token.
$ip = escapeshellarg($system_ip);
shell_exec("sudo firewall-cmd --zone=trusted --add-source=$ip --permanent 2>&1");
shell_exec('sudo firewall-cmd --reload 2>&1');

// Do not reflect input or leak command output to the caller.
http_response_code(204);
