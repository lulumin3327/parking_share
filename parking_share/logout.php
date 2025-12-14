<?php
// logout.php
session_start();

// 1. 清除所有的 Session 變數
$_SESSION = array();

// 2. 如果 Session 使用 Cookie 來儲存，也要將 Cookie 銷毀
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. 徹底銷毀 Session
session_destroy();

// 4. 重定向回首頁 (或登入頁面)
header("Location: index.php");
exit;
?>