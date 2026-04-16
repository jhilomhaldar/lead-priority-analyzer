<?php
function formatRuleRange($rule)
{
    if ((int)$rule['is_default_row'] === 1) {
        return 'Default / Overflow';
    }

    if ($rule['range_start'] !== null && $rule['range_end'] !== null) {
        return $rule['range_start'] . ' - ' . $rule['range_end'];
    }

    return '-';
}

function getStatusBadgeClass($status)
{
    return $status === 'active' ? 'success' : 'secondary';
}

function getLogicTitle($logicType)
{
    switch ($logicType) {
        case 'recency':
            return 'Recency Rules';
        case 'exploration':
            return 'Exploration Rules';
        case 'engagement':
            return 'Engagement Rules';
        default:
            return ucfirst($logicType);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Scoring Rules Settings</title>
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
        .settings-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        .page-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .page-subtitle {
            color: #666;
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .top-actions {
            margin-bottom: 20px;
        }
        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            gap: 10px;
            flex-wrap: wrap;
        }
        .msg-box {
            display: none;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="container page-wrap">
    <div class="top-actions">
        <a href="index.php?action=dashboard" class="btn btn-outline-primary btn-sm">← Back to Dashboard</a>
    </div>

    <div class="page-title">Scoring Rules Settings</div>
    <div class="page-subtitle">Manage recency, exploration and engagement scoring rules.</div>

    <div id="responseMsg" class="alert msg-box"></div>

    <?php foreach ($rules as $logicType => $logicRules) { ?>
        <div class="settings-card">
            <div class="section-head">
                <div class="section-title mb-0"><?php echo getLogicTitle($logicType); ?></div>
                <a href="index.php?action=addScoringRule&logic_type=<?php echo urlencode($logicType); ?>" class="btn btn-sm btn-success">
                    Add Rule
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover bg-white">
                    <thead class="thead-light">
                        <tr>
                            <th>ID</th>
                            <th>Range</th>
                            <th>Score</th>
                            <th>Interpretation</th>
                            <th>Default Row</th>
                            <th>Status</th>
                            <th>Updated</th>
                            <th style="width: 160px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logicRules)) { ?>
                            <?php foreach ($logicRules as $rule) { ?>
                                <tr id="rule_row_<?php echo (int)$rule['id']; ?>">
                                    <td><?php echo (int)$rule['id']; ?></td>
                                    <td><?php echo htmlspecialchars(formatRuleRange($rule)); ?></td>
                                    <td><?php echo (float)$rule['score_value']; ?></td>
                                    <td><?php echo htmlspecialchars($rule['interpretation']); ?></td>
                                    <td><?php echo (int)$rule['is_default_row'] === 1 ? 'Yes' : 'No'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo getStatusBadgeClass($rule['status']); ?>">
                                            <?php echo htmlspecialchars($rule['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo !empty($rule['updated_at']) ? date('d M Y, h:i A', strtotime($rule['updated_at'])) : '-'; ?>
                                    </td>
                                    <td>
                                        <a href="index.php?action=editScoringRule&id=<?php echo (int)$rule['id']; ?>" class="btn btn-sm btn-primary">
                                            Edit
                                        </a>

                                        <?php if ((int)$rule['is_default_row'] !== 1) { ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-danger btn-delete-rule"
                                                data-id="<?php echo (int)$rule['id']; ?>"
                                            >
                                                Delete
                                            </button>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="8" class="text-center">No rules found.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php } ?>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(document).ready(function() {
    $('.btn-delete-rule').on('click', function() {
        var ruleId = $(this).data('id');

        if (!confirm('Are you sure you want to delete this rule?')) {
            return false;
        }

        $.ajax({
            url: 'index.php?action=deleteScoringRule',
            type: 'POST',
            data: { id: ruleId },
            dataType: 'json',
            success: function(response) {
                var $msg = $('#responseMsg');

                if (response.status === 'success') {
                    $('#rule_row_' + ruleId).remove();

                    $msg
                        .removeClass('alert-danger')
                        .addClass('alert-success')
                        .html(response.message)
                        .show();
                } else {
                    $msg
                        .removeClass('alert-success')
                        .addClass('alert-danger')
                        .html(response.message)
                        .show();
                }
            },
            error: function() {
                $('#responseMsg')
                    .removeClass('alert-success')
                    .addClass('alert-danger')
                    .html('Something went wrong while deleting the rule.')
                    .show();
            }
        });
    });
});
</script>

</body>
</html>