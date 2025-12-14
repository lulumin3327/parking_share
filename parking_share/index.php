<?php
// index.php
session_start();
// (db_config.php 這裡不需要連線，所以不用 include)

// 身份判斷，用於決定顯示哪個功能區塊
$is_logged_in = isset($_SESSION['user_id']);
$user_type = $is_logged_in ? $_SESSION['user_type'] : null;
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>停車位共享平台</title>
    <link rel="stylesheet" href="style.css"> 
</head>
<body>
    <div class="container">
        <h1>🚗 歡迎來到共享停車位平台</h1>
        
        <?php if ($is_logged_in): ?>
            <h2>您好，<?php echo htmlspecialchars($_SESSION['user_name']); ?>！(身份: <?php echo $user_type; ?>)</h2>
            
            <div class="nav-section">
                <?php if ($user_type === 'owner'): ?>
                    <h3>🏡 車位擁有者功能</h3>
                    <p>✅ <a href="publish_space.php">發布您的車位</a></p>
                    <p>✅ <a href="set_availability.php">設定車位可用時段</a></p>
                    <p>⭐ <a href="my_spaces.php">我的車位 (查看和管理您的車位)</a></p>
                <?php endif; ?>

                <?php if ($user_type === 'renter'): ?>
                    <h3>👤 租用者功能</h3>
                    <p>🔍 <a href="search_space.php">搜尋和預約車位</a></p>
                    <p>📝 <a href="my_reservations.php">我的預約 (查看已預約記錄)</a></p>
                <?php endif; ?>
            </div>

            <div class="nav-section">
                <h3>系統操作</h3>
                <p>🚪 <a href="logout.php">登出</a></p>
            </div>

        <?php else: ?>
            <h2>訪客模式</h2>
            <p>請先 <a href="login.php">登入</a> 或 <a href="register.php">註冊</a> 以使用完整功能。</p>
            
            <div class="nav-section">
                <h3>開放功能</h3>
                <p>🔍 <a href="search_space.php">搜尋車位</a> (將會導向登入)</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>