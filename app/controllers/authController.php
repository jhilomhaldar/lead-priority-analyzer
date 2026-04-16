<?php

class AuthController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function login()
    {
        if (isAdminLoggedIn()) {
            header('Location: index.php?action=dashboard');
            exit;
        }

        include __DIR__ . '/../../templates/auth/login.php';
    }

    public function authenticate()
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Invalid request method'
            ));
            exit;
        }

        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? (string)$_POST['password'] : '';

        if ($email === '' || $password === '') {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Email and password are required'
            ));
            exit;
        }

        try {
            $sql = "SELECT id, full_name, email, password_hash, status
                    FROM admin_users
                    WHERE email = :email
                    LIMIT 1";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array(':email' => $email));
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (empty($user)) {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'Invalid email or password'
                ));
                exit;
            }

            if ($user['status'] !== 'active') {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'Your account is inactive'
                ));
                exit;
            }

           if (md5($password) !== $user['password_hash']) {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => 'Invalid email or password'
                ));
                exit;
            }

            $_SESSION['admin_user_id'] = (int)$user['id'];
            $_SESSION['admin_full_name'] = $user['full_name'];
            $_SESSION['admin_email'] = $user['email'];

            $update_sql = "UPDATE admin_users
                           SET last_login_at = NOW()
                           WHERE id = :id";
            $update_stmt = $this->pdo->prepare($update_sql);
            $update_stmt->execute(array(':id' => $user['id']));

            echo json_encode(array(
                'status' => 'success',
                'message' => 'Login successful',
                'redirect_url' => 'index.php?action=dashboard'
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

    public function logout()
    {
        adminLogout();
        header('Location: index.php?action=login');
        exit;
    }
}