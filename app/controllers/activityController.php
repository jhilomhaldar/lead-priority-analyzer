<?php

require_once __DIR__ . '/../../config/database.php';

class ActivityController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function logActivity()
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid request method'
            ]);
            exit;
        }

        $visitor_id   = isset($_POST['visitor_id']) ? trim($_POST['visitor_id']) : '';
        $company_name = isset($_POST['company_name']) ? trim($_POST['company_name']) : '';
        $visitor_name = isset($_POST['visitor_name']) ? trim($_POST['visitor_name']) : '';
        $email        = isset($_POST['email']) ? trim($_POST['email']) : '';
        $event_type   = isset($_POST['event_type']) ? trim($_POST['event_type']) : '';
        $page_url     = isset($_POST['page_url']) ? trim($_POST['page_url']) : '';
        $page_title   = isset($_POST['page_title']) ? trim($_POST['page_title']) : '';
        $ref_id       = isset($_POST['ref_id']) ? (int) $_POST['ref_id'] : null;
        $time_spent   = isset($_POST['time_spent']) ? (int) $_POST['time_spent'] : 0;
        $event_value  = isset($_POST['event_value']) ? trim($_POST['event_value']) : '';
        $activity_date = isset($_POST['activity_date']) ? trim($_POST['activity_date']) : date('Y-m-d H:i:s');

        $allowed_events = array('page_visit', 'file_download', 'form_submission', 'video_view');

        if ($visitor_id === '' || $company_name === '' || $event_type === '') {
            echo json_encode([
                'status' => 'error',
                'message' => 'visitor_id, company_name and event_type are required'
            ]);
            exit;
        }

        if (!in_array($event_type, $allowed_events)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid event type'
            ]);
            exit;
        }

        try {
            $sql = "INSERT INTO activity_log
                    (
                        visitor_id,
                        company_name,
                        visitor_name,
                        email,
                        event_type,
                        page_url,
                        page_title,
                        ref_id,
                        time_spent,
                        event_value,
                        activity_date
                    )
                    VALUES
                    (
                        :visitor_id,
                        :company_name,
                        :visitor_name,
                        :email,
                        :event_type,
                        :page_url,
                        :page_title,
                        :ref_id,
                        :time_spent,
                        :event_value,
                        :activity_date
                    )";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array(
                ':visitor_id'   => $visitor_id,
                ':company_name' => $company_name,
                ':visitor_name' => $visitor_name,
                ':email'        => $email,
                ':event_type'   => $event_type,
                ':page_url'     => $page_url,
                ':page_title'   => $page_title,
                ':ref_id'       => $ref_id,
                ':time_spent'   => $time_spent,
                ':event_value'  => $event_value,
                ':activity_date'=> $activity_date
            ));

            echo json_encode([
                'status' => 'success',
                'message' => 'Activity logged successfully'
            ]);
            exit;

        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }
}