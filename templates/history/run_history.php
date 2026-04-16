<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Scoring Run History</title>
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

        .history-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .page-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .page-subtitle {
            color: #666;
            margin-bottom: 20px;
        }

        .top-actions {
            margin-bottom: 20px;
        }

        .table td,
        .table th {
            vertical-align: top;
        }

        .notes-cell,
        .error-cell {
            max-width: 260px;
            white-space: normal;
        }

        .status-badge-success {
            background: #28a745;
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .status-badge-failed {
            background: #dc3545;
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .status-badge-running {
            background: #ffc107;
            color: #222;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }
    </style>
</head>
<body>

<div class="container page-wrap">
    <div class="top-actions">
        <a href="index.php?action=dashboard" class="btn btn-outline-primary btn-sm">← Back to Dashboard</a>
    </div>

    <div class="history-card">
        <div class="page-title">Scoring Run History</div>
        <div class="page-subtitle">
            View scheduled and manual scoring runs logged by the system.
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover bg-white">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Run Date</th>
                        <th>Status</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Duration</th>
                        <th>Companies</th>
                        <th>Notes</th>
                        <th>Error Message</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($runs)) { ?>
                        <?php foreach ($runs as $index => $run) { ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo !empty($run['run_date']) ? date('d M Y, h:i A', strtotime($run['run_date'])) : '-'; ?></td>
                                <td>
                                    <?php if ($run['run_status'] === 'success') { ?>
                                        <span class="status-badge-success">Success</span>
                                    <?php } elseif ($run['run_status'] === 'failed') { ?>
                                        <span class="status-badge-failed">Failed</span>
                                    <?php } else { ?>
                                        <span class="status-badge-running">Running</span>
                                    <?php } ?>
                                </td>
                                <td><?php echo !empty($run['start_time']) ? date('d M Y, h:i A', strtotime($run['start_time'])) : '-'; ?></td>
                                <td><?php echo !empty($run['end_time']) ? date('d M Y, h:i A', strtotime($run['end_time'])) : '-'; ?></td>
                                <td><?php echo (int)$run['duration_seconds']; ?> sec</td>
                                <td><?php echo (int)$run['total_companies']; ?></td>
                                <td class="notes-cell"><?php echo htmlspecialchars($run['notes']); ?></td>
                                <td class="error-cell"><?php echo !empty($run['error_message']) ? htmlspecialchars($run['error_message']) : '-'; ?></td>
                                <td><?php echo !empty($run['created_at']) ? date('d M Y, h:i A', strtotime($run['created_at'])) : '-'; ?></td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="10" class="text-center">No scoring runs found.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>