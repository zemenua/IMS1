<?php
require "config.php";
require "lang.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$currentUser = $_SESSION["username"];
$currentRole = $_SESSION["role"] ?? "recorder";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {
    $newUsername = trim($_POST["new_username"] ?? "");
    $currentPass = $_POST["current_password"] ?? "";
    $newPass = $_POST["new_password"] ?? "";
    $confirmPass = $_POST["confirm_password"] ?? "";

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([":id" => $userId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    $storedHash = $account["password"] ?? "";
    $passValid = $account && ($storedHash === $currentPass || password_verify($currentPass, $storedHash));

    if (!$passValid) {
        $message = "<div class='alert error'>" . ($lang === "am" ? "የአሁኑ የይለፍ ቃል ትክክል አይደለም።" : "Current password is incorrect.") . "</div>";
    } elseif ($newUsername === "") {
        $message = "<div class='alert error'>" . ($lang === "am" ? "የተጠቃሚ ስም ባዶ መሆን አይችልም።" : "Username cannot be empty.") . "</div>";
    } elseif ($newPass !== "" && $newPass !== $confirmPass) {
        $message = "<div class='alert error'>" . ($lang === "am" ? "አዲሱ የይለፍ ቃል አይመሳሰልም።" : "New passwords do not match.") . "</div>";
    } else {
        try {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username = :u AND id != :id LIMIT 1");
            $chk->execute([":u" => $newUsername, ":id" => $userId]);
            if ($chk->fetch()) {
                $message = "<div class='alert error'>" . ($lang === "am" ? "ይህ የተጠቃሚ ስም ቀድሞ ተይዟል።" : "This username is already taken.") . "</div>";
            } else {
                if ($newPass !== "") {
                    $hashed = password_hash($newPass, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET username = :u, password = :p WHERE id = :id")->execute([":u" => $newUsername, ":p" => $hashed, ":id" => $userId]);
                } else {
                    $pdo->prepare("UPDATE users SET username = :u WHERE id = :id")->execute([":u" => $newUsername, ":id" => $userId]);
                }

                if ($newUsername !== $currentUser) {
                    $pdo->prepare("UPDATE legal_materials SET recorded_by = :nu WHERE recorded_by = :ou")->execute([":nu" => $newUsername, ":ou" => $currentUser]);
                    $pdo->prepare("UPDATE legal_materials SET approved_by = :nu WHERE approved_by = :ou")->execute([":nu" => $newUsername, ":ou" => $currentUser]);
                    $pdo->prepare("UPDATE stock_history SET action_by = :nu WHERE action_by = :ou")->execute([":nu" => $newUsername, ":ou" => $currentUser]);
                }

                $_SESSION["username"] = $newUsername;
                $currentUser = $newUsername;
                $message = "<div class='alert success'>" . ($lang === "am" ? "መገለጫዎ በትክክል ተሻሽሏል!" : "Profile updated successfully!") . "</div>";
            }
        } catch (PDOException $e) {
            $message = "<div class='alert error'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo t("ministry"); ?> - <?php echo $lang === "am" ? "መገለጫ" : "Profile"; ?></title>
<style>
body{font-family:"Segoe UI",Tahoma,Arial,sans-serif;background:#f4f6f9;color:#333;margin:0}
header{background:#1a252f;color:#fff;padding:18px 25px;border-bottom:4px solid #c0392b;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
.header-title h1{margin:0;font-size:22px}
.header-title p{margin:4px 0 0;font-size:13px;color:#bdc3c7}
.lang-btn{color:#fff;text-decoration:none;padding:5px 10px;border:1px solid rgba(255,255,255,0.4);border-radius:4px;font-size:13px}
.lang-btn.active{background:#c0392b;border-color:#c0392b;font-weight:bold}
.btn-back{background:#2980b9;color:#fff;text-decoration:none;padding:7px 14px;border-radius:4px;font-weight:bold;font-size:13px}
.container{max-width:560px;margin:30px auto;padding:0 20px}
.card{background:#fff;padding:24px;border-radius:6px;box-shadow:0 2px 6px rgba(0,0,0,0.08);border-top:4px solid #1a252f}
h2{margin-top:0;color:#1a252f;border-bottom:1px solid #eee;padding-bottom:10px;font-size:18px}
.form-group{margin-bottom:15px;display:flex;flex-direction:column}
label{font-weight:bold;margin-bottom:5px;font-size:13px;color:#2c3e50}
input{padding:10px;border:1px solid #ccc;border-radius:4px;font-size:14px}
.btn-save{background:#27ae60;color:#fff;border:none;padding:11px 22px;border-radius:4px;cursor:pointer;font-size:14px;font-weight:bold;width:100%}
.btn-save:hover{background:#219150}
.alert{padding:12px 15px;border-radius:4px;margin-bottom:18px;font-weight:bold;font-size:13px}
.success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
.error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
.hint{font-size:12px;color:#666;margin-top:4px}
</style>
</head>
<body>
<header>
<div class="header-title"><h1><?php echo t("ministry"); ?></h1><p><?php echo t("subtitle"); ?></p></div>
<div style="display:flex;align-items:center;gap:10px;">
<a href="?lang=en" class="lang-btn <?php echo $lang==="en"?"active":""; ?>">English</a>
<a href="?lang=am" class="lang-btn <?php echo $lang==="am"?"active":""; ?>">አማርኛ</a>
<a href="index.php" class="btn-back"><?php echo t("back_dashboard"); ?></a>
</div>
</header>
<div class="container">
<?php echo $message; ?>
<div class="card">
<h2><?php echo $lang === "am" ? "የተጠቃሚ ስም እና የይለፍ ቃል መለወጫ" : "Change Username & Password"; ?></h2>
<form method="POST" action="profile.php">
<div class="form-group">
<label><?php echo t("username"); ?> *</label>
<input type="text" name="new_username" value="<?php echo htmlspecialchars($currentUser); ?>" required>
<span class="hint"><?php echo $lang === "am" ? "ይህ ስም በመዝገቦች ላይ «የመዘገበው» ተብሎ ይታያል።" : "This name appears under Recorded By on your entries."; ?></span>
</div>
<div class="form-group">
<label><?php echo $lang === "am" ? "የአሁኑ የይለፍ ቃል (ለማረጋገጫ) *" : "Current Password (Required) *"; ?></label>
<input type="password" name="current_password" required>
</div>
<hr style="border:none;border-top:1px solid #eee;margin:18px 0;">
<div class="form-group">
<label><?php echo $lang === "am" ? "አዲስ የይለፍ ቃል (መቀየር ካልፈለጉ ባዶ ይተዉት)" : "New Password (Leave blank to keep current)"; ?></label>
<input type="password" name="new_password">
</div>
<div class="form-group">
<label><?php echo $lang === "am" ? "አዲሱን የይለፍ ቃል ያረጋግጡ" : "Confirm New Password"; ?></label>
<input type="password" name="confirm_password">
</div>
<button type="submit" name="update_profile" class="btn-save"><?php echo $lang === "am" ? "ለውጦችን አስቀምጥ" : "Save Profile Changes"; ?></button>
</form>
</div>
</div>
</body>
</html>