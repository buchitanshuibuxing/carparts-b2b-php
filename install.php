<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (file_exists(__DIR__ . '/.installed')) {
    header('Location: /');
    exit;
}

$step = intval($_GET['step'] ?? 1);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'install') {
        $dbHost = $_POST['db_host'] ?? '127.0.0.1';
        $dbPort = $_POST['db_port'] ?? '3306';
        $dbName = $_POST['db_name'] ?? 'carparts';
        $dbUser = $_POST['db_user'] ?? 'root';
        $dbPass = $_POST['db_pass'] ?? '';
        $adminUser = $_POST['admin_user'] ?? 'admin';
        $adminPass = $_POST['admin_pass'] ?? 'admin123';
        $adminEmail = $_POST['admin_email'] ?? 'admin@carparts.com';
        $siteName = $_POST['site_name'] ?? 'CarParts B2B';

        try {
            $pdo = new PDO("mysql:host=$dbHost;port=$dbPort", $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$dbName`");

            $migration = file_get_contents(__DIR__ . '/database/migrations/001_create_tables.sql');
            $pdo->exec($migration);

            $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, display_name, role, is_active) VALUES (?, ?, ?, ?, 'admin', 1) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)");
            $stmt->execute([$adminUser, $adminEmail, $passwordHash, 'Administrator']);

            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
            $stmt->execute(['company_name', $siteName]);

            $configContent = "<?php\nreturn [\n    'driver' => 'mysql',\n    'host' => '" . addslashes($dbHost) . "',\n    'port' => $dbPort,\n    'database' => '" . addslashes($dbName) . "',\n    'username' => '" . addslashes($dbUser) . "',\n    'password' => '" . addslashes($dbPass) . "',\n    'charset' => 'utf8mb4',\n    'collation' => 'utf8mb4_unicode_ci',\n    'prefix' => '',\n    'options' => [\n        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,\n        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n        PDO::ATTR_EMULATE_PREPARES => false,\n    ],\n];\n";
            file_put_contents(__DIR__ . '/config/database.php', $configContent);

            @file_put_contents(__DIR__ . '/.installed', date('Y-m-d H:i:s'));

            $step = 2;
            $success = '安装成功！';
        } catch (PDOException $e) {
            $error = '安装失败: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CarParts B2B - 安装向导</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .container { background: white; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); padding: 40px; max-width: 500px; width: 100%; }
        h1 { text-align: center; color: #1e40af; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #374151; font-size: 14px; }
        input { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; }
        input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
        .btn { width: 100%; padding: 14px; background: #1e40af; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 500; cursor: pointer; }
        .btn:hover { background: #1e3a8a; }
        .error { color: #dc2626; background: #fef2f2; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .success { color: #059669; background: #f0fdf4; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .section { margin-bottom: 30px; }
        .section-title { font-size: 16px; font-weight: 600; color: #374151; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e5e7eb; }
        .info { color: #1e40af; background: #eff6ff; padding: 12px; border-radius: 8px; margin-top: 20px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚗 CarParts B2B</h1>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <?php if ($success): ?>
                <div class="success">
                    <div style="font-size: 48px; margin-bottom: 16px;">🎉</div>
                    <h2>安装成功！</h2>
                </div>
                <a href="/" class="btn" style="display:block;text-align:center;text-decoration:none;">进入系统</a>
                <div class="info">请在首次登录后修改管理员密码，并删除 install.php 文件。</div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="install">

                    <div class="section">
                        <div class="section-title">数据库配置</div>
                        <div class="form-group">
                            <label>数据库主机</label>
                            <input type="text" name="db_host" value="127.0.0.1" required>
                        </div>
                        <div class="form-group">
                            <label>数据库端口</label>
                            <input type="text" name="db_port" value="3306" required>
                        </div>
                        <div class="form-group">
                            <label>数据库名称</label>
                            <input type="text" name="db_name" value="carparts" required>
                        </div>
                        <div class="form-group">
                            <label>数据库用户</label>
                            <input type="text" name="db_user" value="root" required>
                        </div>
                        <div class="form-group">
                            <label>数据库密码</label>
                            <input type="password" name="db_pass">
                        </div>
                    </div>

                    <div class="section">
                        <div class="section-title">管理员设置</div>
                        <div class="form-group">
                            <label>网站名称</label>
                            <input type="text" name="site_name" value="CarParts B2B">
                        </div>
                        <div class="form-group">
                            <label>管理员用户名</label>
                            <input type="text" name="admin_user" value="admin" required>
                        </div>
                        <div class="form-group">
                            <label>管理员密码</label>
                            <input type="password" name="admin_pass" value="admin123" required>
                        </div>
                        <div class="form-group">
                            <label>管理员邮箱</label>
                            <input type="email" name="admin_email" value="admin@carparts.com">
                        </div>
                    </div>

                    <button type="submit" class="btn">开始安装</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
