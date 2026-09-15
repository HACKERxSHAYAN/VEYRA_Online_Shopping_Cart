<?php
require_once __DIR__ . '/config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: login.php');
    exit();
}

verify_csrf();

$login_input = isset($_POST['login_input']) ? trim($_POST['login_input']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$login_type = isset($_POST['login_type']) ? $_POST['login_type'] : 'customer';

if ($login_type != 'admin' && $login_type != 'employee' && $login_type != 'customer') {
    $login_type = 'customer';
}

if ($login_input == '' || $password == '') {
    header('Location: login.php?error=Please+fill+in+all+fields.');
    exit();
}

if ($login_type == 'employee') {
    $stmt = mysqli_prepare($conn, 'SELECT id, name, username, password FROM employees WHERE username=? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $login_input);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $employee = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        $valid = false;
        if ($employee) {
            if (password_verify($password, $employee['password'])) {
                $valid = true;
            } elseif ($password == $employee['password']) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update = mysqli_prepare($conn, 'UPDATE employees SET password=? WHERE id=?');
                if ($update) {
                    mysqli_stmt_bind_param($update, 'si', $new_hash, $employee['id']);
                    mysqli_stmt_execute($update);
                    mysqli_stmt_close($update);
                    $valid = true;
                }
            }
        }

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$employee['id'];
            $_SESSION['employee_id'] = (int)$employee['id']; // Multi-tab isolation fix
            $_SESSION['username'] = $employee['username'];
            $_SESSION['role'] = 'employee';
            $_SESSION['is_employee'] = true;
            audit_log($conn, 'login', 'employee', $employee['id'], 'Employee login successful.');
            session_write_close();
            header('Location: employee/employee_dashboard.php');
            exit();
        }
    }
} else {
    $allowed_role = 'customer';
    if ($login_type == 'admin') {
        $allowed_role = 'admin';
    }

    $stmt = mysqli_prepare($conn, 'SELECT id, name, email, password, role FROM users WHERE email=? AND role=? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $login_input, $allowed_role);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        $valid = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $valid = true;
            } elseif ($password == $user['password']) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update = mysqli_prepare($conn, 'UPDATE users SET password=? WHERE id=?');
                if ($update) {
                    mysqli_stmt_bind_param($update, 'si', $new_hash, $user['id']);
                    mysqli_stmt_execute($update);
                    mysqli_stmt_close($update);
                    $valid = true;
                }
            }
        }

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            
            // Multi-tab isolation fix
            if ($user['role'] == 'admin') {
                $_SESSION['admin_id'] = (int)$user['id'];
            } else {
                $_SESSION['customer_id'] = (int)$user['id'];
            }
            
            $_SESSION['username'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['is_employee'] = false;
            audit_log($conn, 'login', $user['role'], $user['id'], 'User login successful.');

            session_write_close();
            if ($user['role'] == 'admin') {
                header('Location: admin/admin_dashboard.php');
            } else {
                header('Location: customer/customer_dashboard.php');
            }
            exit();
        }
    }
}

header('Location: login.php?error=Invalid+credentials.+Please+try+again.');
exit();
?>