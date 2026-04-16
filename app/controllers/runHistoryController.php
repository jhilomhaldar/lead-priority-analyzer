<?php

class RunHistoryController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function index()
    {
        $runs = $this->getRunHistory();
        include __DIR__ . '/../../templates/history/run_history.php';
    }

    private function getRunHistory()
    {
        $sql = "SELECT
                    id,
                    run_date,
                    run_status,
                    start_time,
                    end_time,
                    duration_seconds,
                    total_companies,
                    notes,
                    error_message,
                    created_at
                FROM report_runs
                ORDER BY run_date DESC, id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}