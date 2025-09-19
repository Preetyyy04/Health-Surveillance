<?php
require_once __DIR__ . '/config.php';

function hs_session_start(): void {
	if (session_status() === PHP_SESSION_ACTIVE) return;
	session_set_cookie_params([
		'lifetime' => HS_SESSION_LIFETIME,
		'path' => '/',
		'domain' => '',
		'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
		'httponly' => true,
		'samesite' => 'Lax',
	]);
	session_name(HS_SESSION_NAME);
	session_start();
}

function hs_json($data = null, int $status = 200): void {
	http_response_code($status);
	header('Content-Type: application/json');
	echo json_encode($data ?? ['ok' => true]);
	exit;
}

function hs_read_json(): array {
	$raw = file_get_contents('php://input');
	$parsed = json_decode($raw ?: '[]', true);
	return is_array($parsed) ? $parsed : [];
}

function hs_require_method(string $m): void {
	if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($m)) {
		hs_json(['error' => 'Method not allowed'], 405);
	}
}

function hs_require_auth(): array {
	hs_session_start();
	if (!isset($_SESSION['hs_user'])) hs_json(['error' => 'Unauthorized'], 401);
	return $_SESSION['hs_user'];
} 