<?php
require 'config.php';
require 'lang.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username']);
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
    $stmt->execute([':username' => $user]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    $storedHash = $account['password'] ?? $account['password_hash'] ?? $account['pass'] ?? '';

    if ($account && ($storedHash === $pass || password_verify($pass, $storedHash))) {
        $_SESSION['user_id'] = $account['id'];
        $_SESSION['username'] = $account['username'];
        $_SESSION['role'] = $account['role'] ?? 'recorder';
        header("Location: index.php");
        exit;
    } else {
        $error = t('invalid_login');
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('ministry'); ?> - <?php echo t('login_title'); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 380px; border-top: 5px solid #1a252f; position: relative; }
        .lang-switch { text-align: right; margin-bottom: 10px; font-size: 13px; }
        .lang-switch a { text-decoration: none; color: #1a252f; font-weight: bold; padding: 4px 8px; border-radius: 4px; border: 1px solid #ccc; }
        .lang-switch a.active { background: #1a252f; color: #fff; border-color: #1a252f; }
        h2 { margin: 5px 0; color: #1a252f; text-align: center; font-size: 20px; }
        p.sub { text-align: center; color: #666; font-size: 13px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 13px; color: #333; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        button { width: 100%; background-color: #1a252f; color: #fff; border: none; padding: 12px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
        button:hover { background-color: #2c3e50; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; font-size: 13px; text-align: center; }
        .demo-hint { margin-top: 15px; background: #f8f9fa; padding: 10px; border-radius: 4px; font-size: 12px; color: #555; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
<div class="login-box">
    <div class="lang-switch">
        <a href="?lang=en" class="<?php echo $lang === 'en' ? 'active' : ''; ?>">English</a>
        <a href="?lang=am" class="lang-btn <?php echo $lang === 'am' ? 'active' : ''; ?>">አማርኛ</a>
    </div>
    <div style="text-align:center;margin-bottom:8px;"><img src="logo.png" alt="FDRE Ministry of Justice" style="width:55px;height:42px;object-fit:cover;border-radius:50%;border:2px solid #1a252f;" onerror="this.style.display='none'"></div><h2><?php echo t('ministry'); ?></h2>
    <p class="sub"><?php echo t('subtitle'); ?></p>
    <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="login.php">
        <div class="form-group">
            <label><?php echo t('username'); ?></label>
            <input type="text" name="username" required autofocus>
        </div>
        <div class="form-group">
            <label><?php echo t('password'); ?></label>
            <input type="password" name="password" required>
        </div>
        <button type="submit"><?php echo t('sign_in'); ?></button>
    </form>
    
</div>
</body>
</html>
