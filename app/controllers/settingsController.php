<?php

class SettingsController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function scoringRules()
    {
        $rules = $this->getScoringRulesGrouped();
        include __DIR__ . '/../../templates/settings/scoring_rules.php';
    }

    public function editScoringRule()
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($id <= 0) {
            die('Invalid rule ID');
        }

        $rule = $this->getRuleById($id);

        if (empty($rule)) {
            die('Rule not found');
        }

        include __DIR__ . '/../../templates/settings/edit_scoring_rule.php';
    }

    public function addScoringRule()
    {
        $logic_type = isset($_GET['logic_type']) ? trim($_GET['logic_type']) : '';

        if (!in_array($logic_type, array('recency', 'exploration', 'engagement'))) {
            die('Invalid logic type');
        }

        $rule = array(
            'id' => 0,
            'logic_type' => $logic_type,
            'range_start' => '',
            'range_end' => '',
            'score_value' => '',
            'interpretation' => '',
            'status' => 'active',
            'is_default_row' => 0
        );

        include __DIR__ . '/../../templates/settings/add_scoring_rule.php';
    }

    public function saveScoringRule()
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid request method'
            ));
            exit;
        }

        $logic_type      = isset($_POST['logic_type']) ? trim($_POST['logic_type']) : '';
        $range_start_raw = isset($_POST['range_start']) ? trim($_POST['range_start']) : '';
        $range_end_raw   = isset($_POST['range_end']) ? trim($_POST['range_end']) : '';
        $score_value     = isset($_POST['score_value']) ? (float)$_POST['score_value'] : 0;
        $interpretation  = isset($_POST['interpretation']) ? trim($_POST['interpretation']) : '';
        $status          = isset($_POST['status']) ? trim($_POST['status']) : 'active';

        if (!in_array($logic_type, array('recency', 'exploration', 'engagement'))) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid logic type'
            ));
            exit;
        }

        if ($range_start_raw === '' || $range_end_raw === '') {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Range start and range end are required'
            ));
            exit;
        }

        $range_start = (int)$range_start_raw;
        $range_end   = (int)$range_end_raw;

        if ($range_start > $range_end) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Range start cannot be greater than range end'
            ));
            exit;
        }

        if ($score_value < 0) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Score value must be 0 or greater'
            ));
            exit;
        }

        if (!in_array($status, array('active', 'inactive'))) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid status'
            ));
            exit;
        }

        if ($this->hasRangeOverlap($logic_type, $range_start, $range_end, 0)) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Range overlaps with an existing rule of the same type'
            ));
            exit;
        }

        try {
            $sql = "INSERT INTO scoring_rules
                    (
                        logic_type,
                        range_start,
                        range_end,
                        score_value,
                        interpretation,
                        is_default_row,
                        status
                    )
                    VALUES
                    (
                        :logic_type,
                        :range_start,
                        :range_end,
                        :score_value,
                        :interpretation,
                        0,
                        :status
                    )";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array(
                ':logic_type' => $logic_type,
                ':range_start' => $range_start,
                ':range_end' => $range_end,
                ':score_value' => $score_value,
                ':interpretation' => $interpretation,
                ':status' => $status
            ));

            echo json_encode(array(
                'status' => 'success',
                'message' => 'Scoring rule added successfully'
            ));
            exit;

        } catch (Exception $e) {
            echo json_encode(array(
                'status' => 'error',
                'message' => $e->getMessage()
            ));
            exit;
        }
    }

    public function updateScoringRule()
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid request method'
            ));
            exit;
        }

        $id             = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $score_value    = isset($_POST['score_value']) ? (float)$_POST['score_value'] : 0;
        $interpretation = isset($_POST['interpretation']) ? trim($_POST['interpretation']) : '';
        $status         = isset($_POST['status']) ? trim($_POST['status']) : 'active';

        if ($id <= 0) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid rule ID'
            ));
            exit;
        }

        $existingRule = $this->getRuleById($id);

        if (empty($existingRule)) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Rule not found'
            ));
            exit;
        }

        if (!in_array($status, array('active', 'inactive'))) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid status'
            ));
            exit;
        }

        if ($score_value < 0) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Score value must be 0 or greater'
            ));
            exit;
        }

        $is_default_row = (int)$existingRule['is_default_row'];

        if ($is_default_row === 1) {
            $range_start = null;
            $range_end   = null;
        } else {
            $range_start_raw = isset($_POST['range_start']) ? trim($_POST['range_start']) : '';
            $range_end_raw   = isset($_POST['range_end']) ? trim($_POST['range_end']) : '';

            if ($range_start_raw === '' || $range_end_raw === '') {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'Range start and range end are required'
                ));
                exit;
            }

            $range_start = (int)$range_start_raw;
            $range_end   = (int)$range_end_raw;

            if ($range_start > $range_end) {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'Range start cannot be greater than range end'
                ));
                exit;
            }

            if ($this->hasRangeOverlap($existingRule['logic_type'], $range_start, $range_end, $id)) {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'Range overlaps with an existing rule of the same type'
                ));
                exit;
            }
        }

        try {
            $sql = "UPDATE scoring_rules
                    SET
                        range_start = :range_start,
                        range_end = :range_end,
                        score_value = :score_value,
                        interpretation = :interpretation,
                        status = :status,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':range_start', $range_start, $range_start === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':range_end', $range_end, $range_end === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':score_value', $score_value);
            $stmt->bindValue(':interpretation', $interpretation);
            $stmt->bindValue(':status', $status);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(array(
                'status' => 'success',
                'message' => 'Scoring rule updated successfully'
            ));
            exit;

        } catch (Exception $e) {
            echo json_encode(array(
                'status' => 'error',
                'message' => $e->getMessage()
            ));
            exit;
        }
    }

    public function deleteScoringRule()
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid request method'
            ));
            exit;
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        if ($id <= 0) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid rule ID'
            ));
            exit;
        }

        $rule = $this->getRuleById($id);

        if (empty($rule)) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Rule not found'
            ));
            exit;
        }

        if ((int)$rule['is_default_row'] === 1) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Default row cannot be deleted'
            ));
            exit;
        }

        try {
            $sql = "DELETE FROM scoring_rules WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array(':id' => $id));

            echo json_encode(array(
                'status' => 'success',
                'message' => 'Scoring rule deleted successfully'
            ));
            exit;

        } catch (Exception $e) {
            echo json_encode(array(
                'status' => 'error',
                'message' => $e->getMessage()
            ));
            exit;
        }
    }

    private function hasRangeOverlap($logic_type, $range_start, $range_end, $exclude_id = 0)
    {
        $sql = "SELECT id, range_start, range_end
                FROM scoring_rules
                WHERE logic_type = :logic_type
                  AND is_default_row = 0
                  AND id != :exclude_id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array(
            ':logic_type' => $logic_type,
            ':exclude_id' => $exclude_id
        ));

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $existing_start = (int)$row['range_start'];
            $existing_end   = (int)$row['range_end'];

            $is_overlap = ($range_start <= $existing_end && $range_end >= $existing_start);

            if ($is_overlap) {
                return true;
            }
        }

        return false;
    }

    private function getScoringRulesGrouped()
    {
        $sql = "SELECT *
                FROM scoring_rules
                ORDER BY logic_type ASC, is_default_row ASC, range_start ASC, id ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = array(
            'recency' => array(),
            'exploration' => array(),
            'engagement' => array()
        );

        foreach ($rows as $row) {
            $grouped[$row['logic_type']][] = $row;
        }

        return $grouped;
    }

    private function getRuleById($id)
    {
        $sql = "SELECT * FROM scoring_rules WHERE id = :id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array(':id' => $id));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}