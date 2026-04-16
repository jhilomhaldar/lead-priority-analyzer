<?php

class DashboardController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function index()
    {
        $filters = $this->getFiltersFromRequest();
        $companies = $this->getCompanyScores($filters);
        $summary = $this->getDashboardSummary($filters);
        $chartData = $this->getDashboardChartData($filters);

        include __DIR__ . '/../../templates/dashboard/index.php';
    }

    public function exportCsv()
    {
        $filters = $this->getFiltersFromRequest();
        $companies = $this->getCompanyScores($filters);

        $filename = 'lead_priority_dashboard_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');
        echo "\xEF\xBB\xBF";

        fputcsv($output, array(
            'Company Name',
            'Total Visits',
            'Total Time Spent (Seconds)',
            'Recency Score',
            'Exploration Score',
            'Engagement Score',
            'Total Score',
            'Priority Label',
            'Last Activity Date',
            'Explanation'
        ));

        foreach ($companies as $company) {
            fputcsv($output, array(
                $company['company_name'],
                $company['total_visits'],
                $company['total_time_spent'],
                $company['recency_score'],
                $company['exploration_score'],
                $company['engagement_score'],
                $company['total_score'],
                $company['priority_label'],
                $company['last_activity_date'],
                $company['explanation_text']
            ));
        }

        fclose($output);
        exit;
    }

    private function getFiltersFromRequest()
    {
        return array(
            'search' => isset($_GET['search']) ? trim($_GET['search']) : '',
            'priority_label' => isset($_GET['priority_label']) ? trim($_GET['priority_label']) : '',
            'min_score' => isset($_GET['min_score']) ? trim($_GET['min_score']) : '',
            'from_date' => isset($_GET['from_date']) ? trim($_GET['from_date']) : '',
            'to_date' => isset($_GET['to_date']) ? trim($_GET['to_date']) : '',
            'sort_by' => isset($_GET['sort_by']) ? trim($_GET['sort_by']) : 'total_score',
            'sort_order' => isset($_GET['sort_order']) ? trim($_GET['sort_order']) : 'DESC'
        );
    }

    private function buildFilterWhere($filters = array())
    {
        $where = array();
        $params = array();

        if (!empty($filters['search'])) {
            $where[] = "company_name LIKE :search";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['priority_label'])) {
            $where[] = "priority_label = :priority_label";
            $params[':priority_label'] = $filters['priority_label'];
        }

        if ($filters['min_score'] !== '' && is_numeric($filters['min_score'])) {
            $where[] = "total_score >= :min_score";
            $params[':min_score'] = (float)$filters['min_score'];
        }

        return array(
            'where' => $where,
            'params' => $params
        );
    }

    private function getCompanyScores($filters = array())
    {
        $where = array();
        $params = array();

        // 🔹 Date filter
        if (!empty($filters['from_date'])) {
            $where[] = "activity_date >= :from_date";
            $params[':from_date'] = $filters['from_date'] . " 00:00:00";
        }

        if (!empty($filters['to_date'])) {
            $where[] = "activity_date <= :to_date";
            $params[':to_date'] = $filters['to_date'] . " 23:59:59";
        }

        // 🔹 Search filter
        if (!empty($filters['search'])) {
            $where[] = "company_name LIKE :search";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql = "SELECT
                    company_name,
                    COUNT(*) AS total_visits,
                    COALESCE(SUM(time_spent),0) AS total_time_spent,
                    MAX(activity_date) AS last_activity_date
                FROM activity_log";

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " GROUP BY company_name";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 🔥 Now apply scoring dynamically
        require_once __DIR__ . '/../classes/ScoringEngine.php';
        $engine = new ScoringEngine($this->pdo);

        $final = array();

        foreach ($rows as $row) {

            $days = $engine->getDaysSinceLastActivity($row['last_activity_date']);

            $recency_rule = $engine->getMatchingRule('recency', $days);
            $exploration_rule = $engine->getMatchingRule('exploration', $row['total_visits']);
            $engagement_rule = $engine->getMatchingRule('engagement', $row['total_time_spent']);

            $recency = $recency_rule['score_value'];
            $exploration = $exploration_rule['score_value'];
            $engagement = $engagement_rule['score_value'];

            $total = $recency + $exploration + $engagement;

            $label = $engine->getPriorityLabel($total);

            $row['recency_score'] = $recency;
            $row['exploration_score'] = $exploration;
            $row['engagement_score'] = $engagement;
            $row['total_score'] = $total;
            $row['priority_label'] = $label;
            $row['explanation_text'] = $engine->buildExplanation(
                $recency_rule,
                $exploration_rule,
                $engagement_rule,
                $label
            );


            $final[] = $row;
        }

        // 🔹 Apply priority filter
        if (!empty($filters['priority_label'])) {
            $final = array_filter($final, function($r) use ($filters) {
                return $r['priority_label'] === $filters['priority_label'];
            });
        }

        // 🔹 Apply min score
        if ($filters['min_score'] !== '') {
            $final = array_filter($final, function($r) use ($filters) {
                return $r['total_score'] >= $filters['min_score'];
            });
        }

        // 🔹 Sort
        usort($final, function($a, $b) use ($filters) {
            $field = $filters['sort_by'];
            $order = strtoupper($filters['sort_order']) === 'ASC' ? 1 : -1;

            return ($a[$field] <=> $b[$field]) * $order;
        });

        return array_values($final);
    }

    private function getDashboardSummary($filters = array())
    {
        $filterData = $this->buildFilterWhere($filters);
        $where = $filterData['where'];
        $params = $filterData['params'];

        $sql = "SELECT
                    COUNT(*) AS total_accounts,
                    SUM(CASE WHEN priority_label = 'Hot' THEN 1 ELSE 0 END) AS hot_accounts,
                    SUM(CASE WHEN priority_label = 'Priority' THEN 1 ELSE 0 END) AS priority_accounts,
                    SUM(CASE WHEN priority_label = 'Engaged' THEN 1 ELSE 0 END) AS engaged_accounts,
                    SUM(CASE WHEN priority_label = 'Watchlist' THEN 1 ELSE 0 END) AS watchlist_accounts
                FROM company_scores";

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $row = array(
                'total_accounts' => 0,
                'hot_accounts' => 0,
                'priority_accounts' => 0,
                'engaged_accounts' => 0,
                'watchlist_accounts' => 0
            );
        }

        return $row;
    }

    private function getDashboardChartData($filters = array())
    {
        return array(
            'priority_distribution' => $this->getPriorityDistribution($filters),
            'top_scores' => $this->getTopCompaniesByScore($filters),
            'top_visits' => $this->getTopCompaniesByVisits($filters)
        );
    }

    private function getPriorityDistribution($filters = array())
    {
        $filterData = $this->buildFilterWhere($filters);
        $where = $filterData['where'];
        $params = $filterData['params'];

        $sql = "SELECT priority_label, COUNT(*) AS total
                FROM company_scores";

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " GROUP BY priority_label ORDER BY priority_label ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $labels = array();
        $values = array();

        foreach ($rows as $row) {
            $labels[] = $row['priority_label'];
            $values[] = (int)$row['total'];
        }

        return array(
            'labels' => $labels,
            'values' => $values
        );
    }

    private function getTopCompaniesByScore($filters = array())
    {
        $filterData = $this->buildFilterWhere($filters);
        $where = $filterData['where'];
        $params = $filterData['params'];

        $sql = "SELECT company_name, total_score
                FROM company_scores";

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY total_score DESC, company_name ASC LIMIT 5";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $labels = array();
        $values = array();

        foreach ($rows as $row) {
            $labels[] = $row['company_name'];
            $values[] = (float)$row['total_score'];
        }

        return array(
            'labels' => $labels,
            'values' => $values
        );
    }

    private function getTopCompaniesByVisits($filters = array())
    {
        $filterData = $this->buildFilterWhere($filters);
        $where = $filterData['where'];
        $params = $filterData['params'];

        $sql = "SELECT company_name, total_visits
                FROM company_scores";

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY total_visits DESC, company_name ASC LIMIT 5";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $labels = array();
        $values = array();

        foreach ($rows as $row) {
            $labels[] = $row['company_name'];
            $values[] = (int)$row['total_visits'];
        }

        return array(
            'labels' => $labels,
            'values' => $values
        );
    }
    public function exportPdf()
    {
        $filters = $this->getFiltersFromRequest();
        $companies = $this->getCompanyScores($filters);
        $summary = $this->getDashboardSummaryFromRows($companies);

        ob_start();
        include __DIR__ . '/../../templates/dashboard/pdf_report.php';
        $html = ob_get_clean();

        require_once __DIR__ . '/../../vendor/autoload.php';

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'lead_priority_report_' . date('Ymd_His') . '.pdf';
        $dompdf->stream($filename, array('Attachment' => true));
        exit;
    }

    private function getDashboardSummaryFromRows($companies = array())
    {
        $summary = array(
            'total_accounts' => 0,
            'hot_accounts' => 0,
            'priority_accounts' => 0,
            'engaged_accounts' => 0,
            'watchlist_accounts' => 0
        );

        $summary['total_accounts'] = count($companies);

        foreach ($companies as $company) {
            if ($company['priority_label'] === 'Hot') {
                $summary['hot_accounts']++;
            } elseif ($company['priority_label'] === 'Priority') {
                $summary['priority_accounts']++;
            } elseif ($company['priority_label'] === 'Engaged') {
                $summary['engaged_accounts']++;
            } elseif ($company['priority_label'] === 'Watchlist') {
                $summary['watchlist_accounts']++;
            }
        }

        return $summary;
    }
}