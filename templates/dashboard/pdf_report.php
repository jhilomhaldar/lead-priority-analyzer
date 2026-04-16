<?php
function pdfFormatSeconds($seconds)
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
    <title>Lead Priority Report</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #222;
            margin: 20px;
        }

        .report-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .report-subtitle {
            font-size: 12px;
            color: #666;
            margin-bottom: 20px;
        }

        .meta-box {
            margin-bottom: 20px;
            padding: 10px 12px;
            border: 1px solid #ddd;
            background: #f8f8f8;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .summary-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }

        .summary-label {
            font-size: 11px;
            color: #666;
        }

        .summary-value {
            font-size: 18px;
            font-weight: bold;
            margin-top: 4px;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin: 18px 0 10px;
        }

        table.report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.report-table th,
        table.report-table td {
            border: 1px solid #cfcfcf;
            padding: 8px;
            vertical-align: top;
            word-wrap: break-word;
        }

        table.report-table th {
            background: #efefef;
            font-weight: bold;
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .small {
            font-size: 11px;
        }
    </style>
</head>
<body>

<div class="report-title">Lead Priority Report</div>
<div class="report-subtitle">
    Generated on <?php echo date('d M Y, h:i A'); ?>
</div>

<div class="meta-box">
    <strong>Filters Applied:</strong><br>
    Search:
    <?php echo $filters['search'] !== '' ? htmlspecialchars($filters['search']) : 'All'; ?>
    &nbsp; | &nbsp;
    Priority:
    <?php echo $filters['priority_label'] !== '' ? htmlspecialchars($filters['priority_label']) : 'All'; ?>
    &nbsp; | &nbsp;
    Min Score:
    <?php echo $filters['min_score'] !== '' ? htmlspecialchars($filters['min_score']) : 'None'; ?>
    &nbsp; | &nbsp;
    From Date:
    <?php echo $filters['from_date'] !== '' ? htmlspecialchars($filters['from_date']) : 'Not set'; ?>
    &nbsp; | &nbsp;
    To Date:
    <?php echo $filters['to_date'] !== '' ? htmlspecialchars($filters['to_date']) : 'Not set'; ?>
</div>

<table class="summary-table">
    <tr>
        <td>
            <div class="summary-label">Total Accounts</div>
            <div class="summary-value"><?php echo (int)$summary['total_accounts']; ?></div>
        </td>
        <td>
            <div class="summary-label">Hot</div>
            <div class="summary-value"><?php echo (int)$summary['hot_accounts']; ?></div>
        </td>
        <td>
            <div class="summary-label">Priority</div>
            <div class="summary-value"><?php echo (int)$summary['priority_accounts']; ?></div>
        </td>
        <td>
            <div class="summary-label">Engaged</div>
            <div class="summary-value"><?php echo (int)$summary['engaged_accounts']; ?></div>
        </td>
        <td>
            <div class="summary-label">Watchlist</div>
            <div class="summary-value"><?php echo (int)$summary['watchlist_accounts']; ?></div>
        </td>
    </tr>
</table>

<div class="section-title">Company Score Details</div>

<table class="report-table">
    <thead>
        <tr>
            <th style="width: 4%;">#</th>
            <th style="width: 16%;">Company</th>
            <th style="width: 7%;">Visits</th>
            <th style="width: 10%;">Time</th>
            <th style="width: 7%;">Recency</th>
            <th style="width: 7%;">Exploration</th>
            <th style="width: 7%;">Engagement</th>
            <th style="width: 7%;">Total</th>
            <th style="width: 10%;">Priority</th>
            <th style="width: 25%;">Explanation</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($companies)) { ?>
            <?php foreach ($companies as $index => $company) { ?>
                <tr>
                    <td class="text-center"><?php echo $index + 1; ?></td>
                    <td><?php echo htmlspecialchars($company['company_name']); ?></td>
                    <td class="text-center"><?php echo (int)$company['total_visits']; ?></td>
                    <td><?php echo pdfFormatSeconds($company['total_time_spent']); ?></td>
                    <td class="text-center"><?php echo (float)$company['recency_score']; ?></td>
                    <td class="text-center"><?php echo (float)$company['exploration_score']; ?></td>
                    <td class="text-center"><?php echo (float)$company['engagement_score']; ?></td>
                    <td class="text-center"><?php echo (float)$company['total_score']; ?></td>
                    <td><?php echo htmlspecialchars($company['priority_label']); ?></td>
                    <td class="small"><?php echo htmlspecialchars($company['explanation_text']); ?></td>
                </tr>
            <?php } ?>
        <?php } else { ?>
            <tr>
                <td colspan="10" class="text-center">No data found for the selected filters.</td>
            </tr>
        <?php } ?>
    </tbody>
</table>

</body>
</html>