<?php
function getPriorityBadgeClass($label)
{
    switch ($label) {
        case 'Hot':
            return 'danger';
        case 'Priority':
            return 'warning';
        case 'Engaged':
            return 'info';
        default:
            return 'secondary';
    }
}

function formatSecondsToReadable($seconds)
{
    $seconds = (int)$seconds;

    if ($seconds < 60) {
        return $seconds . ' sec';
    }

    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;

    if ($minutes < 60) {
        return $minutes . ' min ' . $remainingSeconds . ' sec';
    }

    $hours = floor($minutes / 60);
    $remainingMinutes = $minutes % 60;

    return $hours . ' hr ' . $remainingMinutes . ' min';
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lead Priority Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <style>
        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        .page-wrap {
            padding: 30px 0;
        }

        .dashboard-card,
        .filter-card,
        .mini-stat,
        .chart-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .dashboard-card,
        .filter-card,
        .chart-card {
            margin-bottom: 20px;
        }

        .dashboard-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .dashboard-subtitle {
            color: #666;
            margin-bottom: 20px;
        }

        .table thead th {
            vertical-align: middle;
            white-space: nowrap;
        }

        .table td {
            vertical-align: top;
        }

        .score-box {
            font-weight: bold;
        }

        .company-name {
            font-weight: 600;
        }

        .explanation-box {
            min-width: 280px;
            white-space: normal;
        }

        .stat-row {
            margin-bottom: 20px;
        }

        .mini-stat {
            height: 100%;
        }

        .mini-stat-label {
            font-size: 13px;
            color: #777;
            margin-bottom: 5px;
        }

        .mini-stat-value {
            font-size: 24px;
            font-weight: bold;
        }

        .top-actions {
            margin-bottom: 15px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .chart-wrap {
            position: relative;
            height: 320px;
        }
    </style>
</head>
<body>

<div class="container-fluid page-wrap">
    <div class="container">

        <div class="top-actions">
            <a href="index.php?action=scoringRules" class="btn btn-outline-dark btn-sm">Manage Scoring Rules</a>
            <a href="index.php?action=generateScores" class="btn btn-primary btn-sm">Regenerate Scores</a>
            <button type="button" class="btn btn-warning btn-sm" id="runScoringNowBtn">Run Scoring Now</button>
            <a href="index.php?action=runHistory" class="btn btn-outline-info btn-sm">Run History</a>
            <a
                href="index.php?action=exportDashboardCsv&search=<?php echo urlencode($filters['search']); ?>&priority_label=<?php echo urlencode($filters['priority_label']); ?>&min_score=<?php echo urlencode($filters['min_score']); ?>&sort_by=<?php echo urlencode($filters['sort_by']); ?>&sort_order=<?php echo urlencode($filters['sort_order']); ?>&from_date=<?php echo urlencode($filters['from_date']); ?>
&to_date=<?php echo urlencode($filters['to_date']); ?>"
                class="btn btn-success btn-sm"
            >
                Export CSV
            </a>
            <a
                href="index.php?action=exportDashboardPdf&search=<?php echo urlencode($filters['search']); ?>&priority_label=<?php echo urlencode($filters['priority_label']); ?>&min_score=<?php echo urlencode($filters['min_score']); ?>&from_date=<?php echo urlencode($filters['from_date']); ?>&to_date=<?php echo urlencode($filters['to_date']); ?>&sort_by=<?php echo urlencode($filters['sort_by']); ?>&sort_order=<?php echo urlencode($filters['sort_order']); ?>"
                class="btn btn-danger btn-sm"
            >
                Export PDF
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearDrillDownAndShowAll()">Clear Drill-Down</button>
              <a href="index.php?action=logout" class="btn btn-outline-danger btn-sm">Logout</a>
            <div id="runScoringMessage" class="alert" style="display:none;"></div>
        </div>

        <div class="filter-card">
            <form method="get" action="index.php" id="dashboardFilterForm">
                <input type="hidden" name="action" value="dashboard">


                <div class="form-group col-md-2">
                    <label>From Date</label>
                    <input type="date" name="from_date" class="form-control"
                        value="<?php echo htmlspecialchars($filters['from_date']); ?>">
                </div>

                <div class="form-group col-md-2">
                    <label>To Date</label>
                    <input type="date" name="to_date" class="form-control"
                        value="<?php echo htmlspecialchars($filters['to_date']); ?>">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label>Search Company</label>
                        <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($filters['search']); ?>" placeholder="Enter company name">
                    </div>

                    <div class="form-group col-md-2">
                        <label>Priority</label>
                        <select name="priority_label" id="filter_priority_label" class="form-control">
                            <option value="">All</option>
                            <option value="Hot" <?php echo $filters['priority_label'] === 'Hot' ? 'selected' : ''; ?>>Hot</option>
                            <option value="Priority" <?php echo $filters['priority_label'] === 'Priority' ? 'selected' : ''; ?>>Priority</option>
                            <option value="Engaged" <?php echo $filters['priority_label'] === 'Engaged' ? 'selected' : ''; ?>>Engaged</option>
                            <option value="Watchlist" <?php echo $filters['priority_label'] === 'Watchlist' ? 'selected' : ''; ?>>Watchlist</option>
                        </select>
                    </div>

                    <div class="form-group col-md-2">
                        <label>Min Score</label>
                        <input type="number" step="0.01" min="0" name="min_score" id="filter_min_score" class="form-control" value="<?php echo htmlspecialchars($filters['min_score']); ?>" placeholder="e.g. 50">
                    </div>

                    <div class="form-group col-md-2">
                        <label>Sort By</label>
                        <select name="sort_by" class="form-control">
                            <option value="total_score" <?php echo $filters['sort_by'] === 'total_score' ? 'selected' : ''; ?>>Total Score</option>
                            <option value="total_visits" <?php echo $filters['sort_by'] === 'total_visits' ? 'selected' : ''; ?>>Total Visits</option>
                            <option value="last_activity_date" <?php echo $filters['sort_by'] === 'last_activity_date' ? 'selected' : ''; ?>>Last Activity</option>
                            <option value="company_name" <?php echo $filters['sort_by'] === 'company_name' ? 'selected' : ''; ?>>Company Name</option>
                        </select>
                    </div>

                    <div class="form-group col-md-2">
                        <label>Sort Order</label>
                        <select name="sort_order" class="form-control">
                            <option value="DESC" <?php echo strtoupper($filters['sort_order']) === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                            <option value="ASC" <?php echo strtoupper($filters['sort_order']) === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                        </select>
                    </div>

                    <div class="form-group col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block">Apply</button>
                    </div>
                </div>

                <div>
                    <a href="index.php?action=dashboard" class="btn btn-outline-secondary btn-sm">Reset Filters</a>
                </div>
            </form>
        </div>

        <div class="row stat-row">
            <div class="col-md-3 mb-3">
                <div class="mini-stat">
                    <div class="mini-stat-label">Total Accounts</div>
                    <div class="mini-stat-value"><?php echo (int)$summary['total_accounts']; ?></div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="mini-stat">
                    <div class="mini-stat-label">Hot Accounts</div>
                    <div class="mini-stat-value"><?php echo (int)$summary['hot_accounts']; ?></div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="mini-stat">
                    <div class="mini-stat-label">Priority Accounts</div>
                    <div class="mini-stat-value"><?php echo (int)$summary['priority_accounts']; ?></div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="mini-stat">
                    <div class="mini-stat-label">Engaged Accounts</div>
                    <div class="mini-stat-value"><?php echo (int)$summary['engaged_accounts']; ?></div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="chart-card">
                    <div class="chart-title">Priority Distribution</div>
                    <div class="chart-wrap">
                        <canvas id="priorityChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="chart-card">
                    <div class="chart-title">Top Companies by Score</div>
                    <div class="chart-wrap">
                        <canvas id="scoreChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="chart-card">
                    <div class="chart-title">Top Companies by Visits</div>
                    <div class="chart-wrap">
                        <canvas id="visitsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-card">
            <div class="dashboard-title">Lead Priority Dashboard</div>
            <div class="dashboard-subtitle">
                Rule-based company scoring using activity, recency, exploration and engagement.
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover bg-white">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Company</th>
                            <th>Total Visits</th>
                            <th>Total Time</th>
                            <th>Recency</th>
                            <th>Exploration</th>
                            <th>Engagement</th>
                            <th>Total Score</th>
                            <th>Priority</th>
                            <th>Last Activity</th>
                            <th>Explanation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($companies)) { ?>
                            <?php foreach ($companies as $index => $company) { ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><div class="company-name"><?php echo htmlspecialchars($company['company_name']); ?></div></td>
                                    <td><?php echo (int)$company['total_visits']; ?></td>
                                    <td><?php echo formatSecondsToReadable($company['total_time_spent']); ?></td>
                                    <td class="score-box"><?php echo (float)$company['recency_score']; ?></td>
                                    <td class="score-box"><?php echo (float)$company['exploration_score']; ?></td>
                                    <td class="score-box"><?php echo (float)$company['engagement_score']; ?></td>
                                    <td class="score-box"><?php echo (float)$company['total_score']; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo getPriorityBadgeClass($company['priority_label']); ?>">
                                            <?php echo htmlspecialchars($company['priority_label']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo !empty($company['last_activity_date']) ? date('d M Y, h:i A', strtotime($company['last_activity_date'])) : '-'; ?></td>
                                    <td class="explanation-box"><?php echo htmlspecialchars($company['explanation_text']); ?></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="11" class="text-center">No scored companies found.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
var priorityLabels = <?php echo json_encode($chartData['priority_distribution']['labels']); ?>;
var priorityValues = <?php echo json_encode($chartData['priority_distribution']['values']); ?>;

var scoreLabels = <?php echo json_encode($chartData['top_scores']['labels']); ?>;
var scoreValues = <?php echo json_encode($chartData['top_scores']['values']); ?>;

var visitLabels = <?php echo json_encode($chartData['top_visits']['labels']); ?>;
var visitValues = <?php echo json_encode($chartData['top_visits']['values']); ?>;

if (document.getElementById('priorityChart')) {
    priorityChartInstance = new Chart(document.getElementById('priorityChart'), {
        type: 'pie',
        data: {
            labels: priorityLabels,
            datasets: [{
                data: priorityValues
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            onClick: function(evt, elements) {
                if (elements.length > 0) {
                    var index = elements[0].index;
                    var clickedLabel = priorityLabels[index];
                    drillDownByPriority(clickedLabel);
                }
            }
        }
    });
}

if (document.getElementById('scoreChart')) {
    scoreChartInstance = new Chart(document.getElementById('scoreChart'), {
        type: 'bar',
        data: {
            labels: scoreLabels,
            datasets: [{
                label: 'Total Score',
                data: scoreValues
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            onClick: function(evt, elements) {
                if (elements.length > 0) {
                    var index = elements[0].index;
                    var clickedCompany = scoreLabels[index];
                    drillDownByCompany(clickedCompany);
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

if (document.getElementById('visitsChart')) {
    visitsChartInstance = new Chart(document.getElementById('visitsChart'), {
        type: 'bar',
        data: {
            labels: visitLabels,
            datasets: [{
                label: 'Total Visits',
                data: visitValues
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            onClick: function(evt, elements) {
                if (elements.length > 0) {
                    var index = elements[0].index;
                    var clickedCompany = visitLabels[index];
                    drillDownByCompany(clickedCompany);
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}
function submitDashboardFilters() {
    document.getElementById('dashboardFilterForm').submit();
}

function drillDownByPriority(priorityLabel) {
    document.getElementById('filter_priority_label').value = priorityLabel;
    submitDashboardFilters();
}

function drillDownByCompany(companyName) {
    document.getElementById('filter_search').value = companyName;
    submitDashboardFilters();
}

function clearDrillDownAndShowAll() {
    document.getElementById('filter_search').value = '';
    document.getElementById('filter_priority_label').value = '';
    document.getElementById('filter_min_score').value = '';
    submitDashboardFilters();
}

document.getElementById('runScoringNowBtn').addEventListener('click', function() {
    var fromDate = document.querySelector('input[name="from_date"]') ? document.querySelector('input[name="from_date"]').value : '';
    var toDate = document.querySelector('input[name="to_date"]') ? document.querySelector('input[name="to_date"]').value : '';

    var formData = new FormData();
    formData.append('from_date', fromDate);
    formData.append('to_date', toDate);

    var messageBox = document.getElementById('runScoringMessage');
    messageBox.className = 'alert alert-info';
    messageBox.innerHTML = 'Running scoring...';
    messageBox.style.display = 'block';

    fetch('index.php?action=runScoringNow', {
        method: 'POST',
        body: formData
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.status === 'success') {
            messageBox.className = 'alert alert-success';
            messageBox.innerHTML = data.message + (data.processed_companies ? ' | Processed Companies: ' + data.processed_companies : '');

            setTimeout(function() {
                document.getElementById('dashboardFilterForm').submit();
            }, 1000);
        } else {
            messageBox.className = 'alert alert-danger';
            messageBox.innerHTML = data.message;
        }
    })
    .catch(function() {
        messageBox.className = 'alert alert-danger';
        messageBox.innerHTML = 'Something went wrong while running scoring.';
    });
});
</script>

</body>
</html>