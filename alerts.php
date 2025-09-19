<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
	$db = hs_db();
	if ($method === 'GET') {
		$district = $_GET['district'] ?? null;
		$state = $_GET['state'] ?? null;
		$where = '1=1';
		$params = [];
		$types = '';
		if ($district) { $where .= ' AND district = ?'; $params[] = $district; $types .= 's'; }
		if ($state) { $where .= ' AND state = ?'; $params[] = $state; $types .= 's'; }
		$stmt = $db->prepare("SELECT * FROM hs_alerts WHERE $where ORDER BY id DESC LIMIT 200");
		if ($types) $stmt->bind_param($types, ...$params);
		$stmt->execute();
		$res = $stmt->get_result();
		$data = [];
		while ($row = $res->fetch_assoc()) { $data[] = $row; }
		hs_json(['ok' => true, 'alerts' => $data]);
	}

	if ($method === 'POST') {
		$body = hs_read_json();
		$severity = $body['severity'] ?? 'info';
		$description = trim($body['description'] ?? '');
		$district = $body['district'] ?? null;
		$state = $body['state'] ?? null;
		$for_disease = $body['for_disease'] ?? 'water-borne';
		$rule_id = $body['rule_id'] ?? null;
		if ($description === '') hs_json(['error' => 'description required'], 400);
		$stmt = $db->prepare('INSERT INTO hs_alerts (severity, description, district, state, for_disease, rule_id) VALUES (?,?,?,?,?,?)');
		$stmt->bind_param('ssssss', $severity, $description, $district, $state, $for_disease, $rule_id);
		$stmt->execute();
		hs_json(['ok' => true, 'alert_id' => $db->insert_id]);
	}

	hs_json(['error' => 'Method not allowed'], 405);
} catch (Throwable $e) {
	hs_json(['error' => $e->getMessage()], 500);
} 