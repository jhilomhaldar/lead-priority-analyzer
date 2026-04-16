<?php

class ScoringEngine
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function generateCompanyScores()
    {
        $run_id = $this->createReportRun('Manual/cron scoring run');

        try {
            $companies = $this->getCompanyActivitySummary();

            if (empty($companies)) {
                $this->finalizeReportRun($run_id, 'failed', 0, 'No activity data found');
                return array(
                    'status' => 'error',
                    'message' => 'No activity data found'
                );
            }

            $processed = 0;

            foreach ($companies as $company) {
                $company_name       = $company['company_name'];
                $total_visits       = (int)$company['total_visits'];
                $total_time_spent   = (int)$company['total_time_spent'];
                $last_activity_date = $company['last_activity_date'];

                $days_since_last_activity = $this->getDaysSinceLastActivity($last_activity_date);

                $recency_rule = $this->getMatchingRule('recency', $days_since_last_activity);
                $exploration_rule = $this->getMatchingRule('exploration', $total_visits);
                $engagement_rule = $this->getMatchingRule('engagement', $total_time_spent);

                $recency_score = $recency_rule ? (float)$recency_rule['score_value'] : 0;
                $exploration_score = $exploration_rule ? (float)$exploration_rule['score_value'] : 0;
                $engagement_score = $engagement_rule ? (float)$engagement_rule['score_value'] : 0;

                $total_score = $recency_score + $exploration_score + $engagement_score;
                $priority_label = $this->getPriorityLabel($total_score);

                $explanation_text = $this->buildExplanation(
                    $recency_rule,
                    $exploration_rule,
                    $engagement_rule,
                    $priority_label
                );

                $this->saveCompanyScore(array(
                    'company_name'       => $company_name,
                    'total_visits'       => $total_visits,
                    'total_time_spent'   => $total_time_spent,
                    'recency_score'      => $recency_score,
                    'exploration_score'  => $exploration_score,
                    'engagement_score'   => $engagement_score,
                    'total_score'        => $total_score,
                    'priority_label'     => $priority_label,
                    'explanation_text'   => $explanation_text,
                    'last_activity_date' => $last_activity_date
                ));

                $processed++;
            }

            $this->finalizeReportRun($run_id, 'success', $processed, '');

            return array(
                'status' => 'success',
                'message' => 'Scoring completed successfully',
                'processed_companies' => $processed
            );

        } catch (Exception $e) {
            $this->finalizeReportRun($run_id, 'failed', 0, $e->getMessage());

            return array(
                'status' => 'error',
                'message' => $e->getMessage()
            );
        }
    }

    private function getCompanyActivitySummary()
    {
        $sql = "SELECT 
                    company_name,
                    COUNT(*) AS total_visits,
                    COALESCE(SUM(time_spent), 0) AS total_time_spent,
                    MAX(activity_date) AS last_activity_date
                FROM activity_log
                GROUP BY company_name
                ORDER BY company_name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDaysSinceLastActivity($last_activity_date)
    {
        $last = new DateTime($last_activity_date);
        $now = new DateTime();

        $diff = $now->diff($last);

        return (int)$diff->days;
    }

    public  function getMatchingRule($logic_type, $value)
    {
        $sql = "SELECT *
                FROM scoring_rules
                WHERE logic_type = :logic_type
                  AND status = 'active'
                ORDER BY is_default_row ASC, range_start ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array(
            ':logic_type' => $logic_type
        ));

        $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $default_rule = null;

        foreach ($rules as $rule) {
            $range_start = $rule['range_start'];
            $range_end   = $rule['range_end'];
            $is_default  = (int)$rule['is_default_row'];

            if ($is_default === 1) {
                $default_rule = $rule;
                continue;
            }

            if ($range_start !== null && $range_end !== null) {
                if ($value >= $range_start && $value <= $range_end) {
                    return $rule;
                }
            }
        }

        return $default_rule;
    }

    public function getPriorityLabel($total_score)
    {
        if ($total_score >= 80) {
            return 'Hot';
        } elseif ($total_score >= 55) {
            return 'Priority';
        } elseif ($total_score >= 30) {
            return 'Engaged';
        }

        return 'Watchlist';
    }

    public function buildExplanation($recency_rule, $exploration_rule, $engagement_rule, $priority_label)
    {
        $parts = array();

        if (!empty($recency_rule['interpretation'])) {
            $parts[] = $recency_rule['interpretation'];
        }

        if (!empty($exploration_rule['interpretation'])) {
            $parts[] = $exploration_rule['interpretation'];
        }

        if (!empty($engagement_rule['interpretation'])) {
            $parts[] = $engagement_rule['interpretation'];
        }

        $parts[] = 'Account classified as ' . $priority_label;

        return implode('. ', $parts) . '.';
    }

    private function saveCompanyScore($data)
    {
        $sql = "INSERT INTO company_scores
                (
                    company_name,
                    total_visits,
                    total_time_spent,
                    recency_score,
                    exploration_score,
                    engagement_score,
                    total_score,
                    priority_label,
                    explanation_text,
                    last_activity_date
                )
                VALUES
                (
                    :company_name,
                    :total_visits,
                    :total_time_spent,
                    :recency_score,
                    :exploration_score,
                    :engagement_score,
                    :total_score,
                    :priority_label,
                    :explanation_text,
                    :last_activity_date
                )
                ON DUPLICATE KEY UPDATE
                    total_visits = VALUES(total_visits),
                    total_time_spent = VALUES(total_time_spent),
                    recency_score = VALUES(recency_score),
                    exploration_score = VALUES(exploration_score),
                    engagement_score = VALUES(engagement_score),
                    total_score = VALUES(total_score),
                    priority_label = VALUES(priority_label),
                    explanation_text = VALUES(explanation_text),
                    last_activity_date = VALUES(last_activity_date),
                    updated_at = CURRENT_TIMESTAMP";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array(
            ':company_name'       => $data['company_name'],
            ':total_visits'       => $data['total_visits'],
            ':total_time_spent'   => $data['total_time_spent'],
            ':recency_score'      => $data['recency_score'],
            ':exploration_score'  => $data['exploration_score'],
            ':engagement_score'   => $data['engagement_score'],
            ':total_score'        => $data['total_score'],
            ':priority_label'     => $data['priority_label'],
            ':explanation_text'   => $data['explanation_text'],
            ':last_activity_date' => $data['last_activity_date']
        ));
    }

    private function saveReportRun($processed_companies, $notes = 'Version 1 score generation run')
    {
        $sql = "INSERT INTO report_runs (run_date, total_companies, notes)
                VALUES (NOW(), :total_companies, :notes)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array(
            ':total_companies' => $processed_companies,
            ':notes' => $notes
        ));
    }

    public function generateCompanyScoresByDateRange($from_date = '', $to_date = '')
    {
        $notes = 'Scheduled scoring run';
        if ($from_date !== '' || $to_date !== '') {
            $notes .= ' | From: ' . ($from_date !== '' ? $from_date : 'N/A') . ' | To: ' . ($to_date !== '' ? $to_date : 'N/A');
        }

        $run_id = $this->createReportRun($notes);

        try {
            $companies = $this->getCompanyActivitySummaryByDateRange($from_date, $to_date);

            if (empty($companies)) {
                $this->finalizeReportRun($run_id, 'failed', 0, 'No activity data found for selected date range');
                return array(
                    'status' => 'error',
                    'message' => 'No activity data found for selected date range'
                );
            }

            $processed = 0;

            foreach ($companies as $company) {
                $company_name       = $company['company_name'];
                $total_visits       = (int)$company['total_visits'];
                $total_time_spent   = (int)$company['total_time_spent'];
                $last_activity_date = $company['last_activity_date'];

                $days_since_last_activity = $this->getDaysSinceLastActivity($last_activity_date);

                $recency_rule = $this->getMatchingRule('recency', $days_since_last_activity);
                $exploration_rule = $this->getMatchingRule('exploration', $total_visits);
                $engagement_rule = $this->getMatchingRule('engagement', $total_time_spent);

                $recency_score = $recency_rule ? (float)$recency_rule['score_value'] : 0;
                $exploration_score = $exploration_rule ? (float)$exploration_rule['score_value'] : 0;
                $engagement_score = $engagement_rule ? (float)$engagement_rule['score_value'] : 0;

                $total_score = $recency_score + $exploration_score + $engagement_score;
                $priority_label = $this->getPriorityLabel($total_score);

                $explanation_text = $this->buildExplanation(
                    $recency_rule,
                    $exploration_rule,
                    $engagement_rule,
                    $priority_label
                );

                $this->saveCompanyScore(array(
                    'company_name'       => $company_name,
                    'total_visits'       => $total_visits,
                    'total_time_spent'   => $total_time_spent,
                    'recency_score'      => $recency_score,
                    'exploration_score'  => $exploration_score,
                    'engagement_score'   => $engagement_score,
                    'total_score'        => $total_score,
                    'priority_label'     => $priority_label,
                    'explanation_text'   => $explanation_text,
                    'last_activity_date' => $last_activity_date
                ));

                $processed++;
            }

            $this->finalizeReportRun($run_id, 'success', $processed, '');

            return array(
                'status' => 'success',
                'message' => 'Scheduled scoring completed successfully',
                'processed_companies' => $processed
            );

        } catch (Exception $e) {
            $this->finalizeReportRun($run_id, 'failed', 0, $e->getMessage());

            return array(
                'status' => 'error',
                'message' => $e->getMessage()
            );
        }
    }
    private function getCompanyActivitySummaryByDateRange($from_date = '', $to_date = '')
    {
        $where = array();
        $params = array();

        if ($from_date !== '') {
            $where[] = "activity_date >= :from_date";
            $params[':from_date'] = $from_date . ' 00:00:00';
        }

        if ($to_date !== '') {
            $where[] = "activity_date <= :to_date";
            $params[':to_date'] = $to_date . ' 23:59:59';
        }

        $sql = "SELECT 
                    company_name,
                    COUNT(*) AS total_visits,
                    COALESCE(SUM(time_spent), 0) AS total_time_spent,
                    MAX(activity_date) AS last_activity_date
                FROM activity_log";

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " GROUP BY company_name
                ORDER BY company_name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    private function createReportRun($notes = '')
    {
        $sql = "INSERT INTO report_runs
                (
                    run_date,
                    run_status,
                    start_time,
                    end_time,
                    duration_seconds,
                    total_companies,
                    notes,
                    error_message,
                    created_at
                )
                VALUES
                (
                    NOW(),
                    'running',
                    NOW(),
                    NULL,
                    0,
                    0,
                    :notes,
                    NULL,
                    NOW()
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array(
            ':notes' => $notes
        ));

        return (int)$this->pdo->lastInsertId();
    }
    private function finalizeReportRun($run_id, $status, $processed_companies = 0, $error_message = '')
    {
        $sql = "UPDATE report_runs
                SET
                    run_status = :run_status,
                    end_time = NOW(),
                    duration_seconds = TIMESTAMPDIFF(SECOND, start_time, NOW()),
                    total_companies = :total_companies,
                    error_message = :error_message
                WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array(
            ':run_status' => $status,
            ':total_companies' => $processed_companies,
            ':error_message' => $error_message !== '' ? $error_message : null,
            ':id' => $run_id
        ));
    }
}