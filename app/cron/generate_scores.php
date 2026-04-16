<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../classes/ScoringEngine.php';

date_default_timezone_set('Asia/Kolkata');

$from_date = isset($argv[1]) ? trim($argv[1]) : '';
$to_date   = isset($argv[2]) ? trim($argv[2]) : '';

try {
    $engine = new ScoringEngine($pdo);

    if ($from_date !== '' || $to_date !== '') {
        $result = $engine->generateCompanyScoresByDateRange($from_date, $to_date);
    } else {
        $result = $engine->generateCompanyScores();
    }

    echo '[' . date('Y-m-d H:i:s') . '] ';
    echo strtoupper($result['status']) . ': ' . $result['message'];

    if (isset($result['processed_companies'])) {
        echo ' | Processed Companies: ' . $result['processed_companies'];
    }

    echo PHP_EOL;

} catch (Exception $e) {
    echo '[' . date('Y-m-d H:i:s') . '] ERROR: ' . $e->getMessage() . PHP_EOL;
}