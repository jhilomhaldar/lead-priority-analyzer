<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <style>
        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        .login-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }

        .login-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .login-subtitle {
            color: #666;
            margin-bottom: 20px;
        }

        .msg-box {
            display: none;
        }
    </style>
</head>
<body>

<div class="container-fluid login-wrap">
    <div class="login-card">
        <div class="login-title">Admin Login</div>
        <div class="login-subtitle">Sign in to access the Lead Priority Analyzer dashboard.</div>

        <div id="loginMessage" class="alert msg-box"></div>

        <form id="adminLoginForm">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" placeholder="Enter email" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(document).ready(function() {
    $('#adminLoginForm').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            url: 'index.php?action=authenticate',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                var $msg = $('#loginMessage');

                if (response.status === 'success') {
                    $msg
                        .removeClass('alert-danger')
                        .addClass('alert-success')
                        .html(response.message)
                        .show();

                    window.location.href = response.redirect_url;
                } else {
                    $msg
                        .removeClass('alert-success')
                        .addClass('alert-danger')
                        .html(response.message)
                        .show();
                }
            },
            error: function() {
                $('#loginMessage')
                    .removeClass('alert-success')
                    .addClass('alert-danger')
                    .html('Something went wrong while logging in.')
                    .show();
            }
        });
    });
});
</script>

</body>
</html>