<?php
require_once __DIR__ . '/config.php';

function hs_db(): mysqli {
	mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
	$db = new mysqli(HS_DB_HOST, HS_DB_USER, HS_DB_PASS);
	$db->set_charset('utf8mb4');
	$db->query("CREATE DATABASE IF NOT EXISTS `" . HS_DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
	$db->select_db(HS_DB_NAME);
	return $db;
} 