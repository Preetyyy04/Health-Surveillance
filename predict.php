<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

hs_require_method('GET');

try {
	$db = hs_db();
	$district = $_GET['district'] ?? null;
	$state = $_GET['state'] ?? null;
	$sinceDays = max(1, (int)($_GET['days'] ?? 14));

	$where = 'observed_at >= DATE_SUB(NOW(), INTERVAL ? DAY)';
	$params = [$sinceDays];
	$types = 'i';
	if ($district) { $where .= ' AND district = ?'; $params[] = $district; $types .= 's'; }
	if ($state) { $where .= ' AND state = ?'; $params[] = $state; $types .= 's'; }

	$stmt = $db->prepare("SELECT district, state, COUNT(*) as total,
		SUM(JSON_CONTAINS(symptoms, '""diarrhea""')) as diarrhea_cases,
		SUM(JSON_CONTAINS(symptoms, '""vomiting""')) as vomiting_cases,
		SUM(JSON_CONTAINS(symptoms, '""fever""')) as fever_cases
		FROM hs_reports WHERE $where GROUP BY district, state ORDER BY total DESC");
	$stmt->bind_param($types, ...$params);
	$stmt->execute();
	$res = $stmt->get_result();
	$rows = [];
	while ($r = $res->fetch_assoc()) { $rows[] = $r; }

	$alerts = [];
	foreach ($rows as $r) {
		$score = 0;
		$score += (int)$r['diarrhea_cases'] * 2;
		$score += (int)$r['vomiting_cases'] * 2;
		$score += (int)$r['fever_cases'];
		// Water indicators from separate query
		$wq = $db->prepare("SELECT AVG(JSON_EXTRACT(water_quality, '$.turbidity')) turbidity, AVG(JSON_EXTRACT(water_quality, '$.ph')) ph FROM hs_reports WHERE district = ? AND observed_at >= DATE_SUB(NOW(), INTERVAL ? DAY)");
		$wq->bind_param('si', $r['district'], $sinceDays);
		$wq->execute();
		$wqa = $wq->get_result()->fetch_assoc();
		$turbidity = (float)($wqa['turbidity'] ?? 0);
		$ph = (float)($wqa['ph'] ?? 7);
		if ($turbidity > 5) $score += 3;
		if ($ph < 6.5 || $ph > 8.5) $score += 2;

		$severity = 'info';
		if ($score >= 12) $severity = 'outbreak';
		else if ($score >= 8) $severity = 'warning';
		else if ($score >= 4) $severity = 'watch';

		$alerts[] = [
			'district' => $r['district'],
			'state' => $r['state'],
			'severity' => $severity,
			'score' => $score,
			'metrics' => [
				'total' => (int)$r['total'],
				'diarrhea' => (int)$r['diarrhea_cases'],
				'vomiting' => (int)$r['vomiting_cases'],
				'fever' => (int)$r['fever_cases'],
				'turbidity' => $turbidity,
				'ph' => $ph,
			]
		];
	}

	hs_json(['ok' => true, 'alerts' => $alerts]);
} catch (Throwable $e) {
	hs_json(['error' => $e->getMessage()], 500);
} 