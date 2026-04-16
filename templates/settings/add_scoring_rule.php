<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Add Scoring Rule</title>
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
        .form-card {
            background: #fff;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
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
        .msg-box {
            display: none;
        }
    </style>
</head>
<body>

<div class="container page-wrap">
    <div class="mb-3">
        <a href="index.php?action=scoringRules" class="btn btn-outline-primary btn-sm">← Back to Rules</a>
    </div>

    <div class="form-card">
        <div class="page-title">Add Scoring Rule</div>
        <div class="page-subtitle">Create a new <?php echo htmlspecialchars($rule['logic_type']); ?> rule.</div>

        <div id="responseMsg" class="alert msg-box"></div>

        <form id="addRuleForm">
            <input type="hidden" name="logic_type" value="<?php echo htmlspecialchars($rule['logic_type']); ?>">

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Logic Type</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($rule['logic_type']); ?>" readonly>
                </div>

                <div class="form-group col-md-6">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Range Start</label>
                    <input type="number" name="range_start" class="form-control" required>
                </div>

                <div class="form-group col-md-6">
                    <label>Range End</label>
                    <input type="number" name="range_end" class="form-control" required>
                </div>
            </div>

            <div class="form-group">
                <label>Score Value</label>
                <input type="number" step="0.01" min="0" name="score_value" class="form-control" required>
            </div>

            <div class="form-group">
                <label>Interpretation</label>
                <textarea name="interpretation" class="form-control" rows="4"></textarea>
            </div>

            <button type="submit" class="btn btn-success">Save Rule</button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(document).ready(function() {
    $('#addRuleForm').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            url: 'index.php?action=saveScoringRule',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                var $msg = $('#responseMsg');

                if (response.status === 'success') {
                    $msg
                        .removeClass('alert-danger')
                        .addClass('alert-success')
                        .html(response.message)
                        .show();

                    setTimeout(function() {
                        window.location.href = 'index.php?action=scoringRules';
                    }, 800);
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
                    .html('Something went wrong while saving the rule.')
                    .show();
            }
        });
    });
});
</script>

</body>
</html>