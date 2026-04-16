<?php

require_once __DIR__ . '/../classes/ScoringEngine.php';

class ScoringController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function generateScores()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $engine = new ScoringEngine($this->pdo);
            $result = $engine->generateCompanyScores();

            echo json_encode($result);
            exit;
        } catch (Exception $e) {
            echo json_encode(array(
                'status' => 'error',
                'message' => $e->getMessage()
            ));
            exit;
        }
    }

    public function runScoringNow()
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid request method'
            ));
            exit;
        }

        $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
        $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : '';

        if ($from_date !== '' && $to_date !== '' && strtotime($from_date) > strtotime($to_date)) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'From Date cannot be greater than To Date'
            ));
            exit;
        }

        try {
            $engine = new ScoringEngine($this->pdo);

            if ($from_date !== '' || $to_date !== '') {
                $result = $engine->generateCompanyScoresByDateRange($from_date, $to_date);
            } else {
                $result = $engine->generateCompanyScores();
            }

            echo json_encode($result);
            exit;
        } catch (Exception $e) {
            echo json_encode(array(
                'status' => 'error',
                'message' => $e->getMessage()
            ));
            exit;
        }
    }
}