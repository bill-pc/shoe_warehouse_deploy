<?php

require_once __DIR__ . '/../models/UserModel.php';

class AuthController
{

    public function handleLogin()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $user_id = trim($_POST['user_id'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (empty($user_id) || !is_numeric($user_id)) {
                return "Mã nhân viên (ID) phải là định dạng số!";
            }

            $userModel = new UserModel();
            $user = $userModel->findById($user_id);

            if (!$user) {
                return "Mã nhân viên (ID) không tồn tại!";
            }

            // Kiểm tra trạng thái hoạt động của tài khoản (status = false)
            $isActive = ($user['status'] === 't' || $user['status'] === true || $user['status'] == 1);
            if (!$isActive) {
                return "Tài khoản của bạn đã bị tạm ngưng hoạt động!";
            }

            if (password_verify($password, $user['password_hash'])) {


                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                error_log('session_check=login_saved method=' . ($_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN')
                    . ' status=' . session_status()
                    . ' module=' . session_module_name()
                    . ' redis_url=' . (appEnv('SESSION_REDIS_URL', '') !== '' ? 'present' : 'absent')
                    . ' user_key=' . (isset($_SESSION['user_id']) ? 'present' : 'absent')
                    . ' role_key=' . (isset($_SESSION['role']) ? 'present' : 'absent'));

                header("Location: index.php?page=dashboard");
                exit;
            } else {
                return "Sai mật khẩu!";
            }
        }
    }
}
