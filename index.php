<?php
require 'config.php';
require 'lang.php';
require_once 'history_edit_handler.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$currentUser = $_SESSION['username'];
$currentRole = $_SESSION['role'] ?? 'recorder';
$canRecord = in_array($currentRole, ['recorder']);
$canApprove = in_array($currentRole, ['approver', 'admin']);

$message = '';
/* del_hist disabled */ /* clear_hist disabled */ if(isset($_GET["msg"])&&$_GET["msg"]==="hist_deleted"){$message="<div class='alert success'>ታሪኩ ተሰርዟል / History entry deleted.</div>";} if(isset($_GET["msg"])&&$_GET["msg"]==="hist_cleared"){$message="<div class='alert success'>ሁሉም ታሪክ ጸድቷል / All history cleared.</div>";}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['issue_item']) && $canRecord) {
    $mat_id = (int)$_POST['material_id'];
    $out_qty = max(1, (int)$_POST['issue_qty']);
    $recipient = trim($_POST['recipient_name']);
    $out_dept = trim($_POST['issue_dept']);
    $out_note = trim($_POST['issue_remarks']);
    $st = $pdo->prepare("SELECT title, quantity FROM legal_materials WHERE id = :id");
    $st->execute([':id' => $mat_id]);
    $item = $st->fetch(PDO::FETCH_ASSOC);
    if ($item && $item['quantity'] >= $out_qty) {
        $newBal = $item['quantity'] - $out_qty;
        $pdo->prepare("UPDATE legal_materials SET quantity = :bal WHERE id = :id")->execute([':bal' => $newBal, ':id' => $mat_id]);
        $pdo->prepare("INSERT INTO stock_history (material_id, item_title, action_type, quantity, remaining_qty, recipient_name, department, remarks, action_by) VALUES (:mid, :title, 'OUT', :qty, :bal, :rec, :dept, :rem, :by)")
            ->execute([':mid' => $mat_id, ':title' => $item['title'], ':qty' => $out_qty, ':bal' => $newBal, ':rec' => $recipient, ':dept' => $out_dept, ':rem' => $out_note, ':by' => $currentUser]);
        header("Location: index.php?msg=issued"); exit;
    } else {
        $message = "<div class='alert error'>በቂ ክምችት የለም / Insufficient stock!</div>";
    }
}
if (isset($_GET['msg']) && $_GET['msg'] === 'issued') { $message = "<div class='alert success'>ንብረቱ በትክክል ወጪ ተደርጓል፤ ታሪኩም ተመዝግቧል።</div>"; }
$editRecord = null;

$countStmt = $pdo->query("SELECT COUNT(*) FROM legal_materials");
$nextNum = (int)$countStmt->fetchColumn() + 1;
$suggestedSN = 'SN-' . date('Y') . '-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

if (isset($_GET['approve']) && $canApprove) {
    $app_id = (int)$_GET['approve'];
    $stmt = $pdo->prepare("UPDATE legal_materials SET approval_status = 'Approved', approved_by = :approver, approved_at = NOW() WHERE id = :id");
    $stmt->execute([':approver' => $currentUser, ':id' => $app_id]);
    header("Location: index.php?msg=approved");
    exit;
}

if (isset($_GET['reject']) && $canApprove) {
    $rej_id = (int)$_GET['reject'];
    $stmt = $pdo->prepare("UPDATE legal_materials SET approval_status = 'Rejected', approved_by = :approver, approved_at = NOW() WHERE id = :id");
    $stmt->execute([':approver' => $currentUser, ':id' => $rej_id]);
    header("Location: index.php?msg=rejected");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_record']) && $canRecord) {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $serial_no = trim($_POST['serial_number']);
        $title = trim($_POST['title']);
    $mat_type = $_POST['material_type'] ?? 'Fixed';
    $qty = max(1, (int)$_POST['quantity']);
    $dept = trim($_POST['department']);
    $item_source = $_POST['item_source'] ?? 'From Store';
    $custodian = trim($_POST['custodian_name']);
    $date_added = ethToGregDate($_POST['date_added'] ?? '');
    $status = $_POST['status'];
    $desc = trim($_POST['description']);

    try {
        if ($id) {
            $sql = "UPDATE legal_materials SET 
                    serial_number = :sn, title = :title, material_type = :mat_type, 
                    quantity = :qty, department = :dept, item_source = :item_source, custodian_name = :custodian, 
                    date_added = :date_add, date_recorded = :date_rec, status = :status, 
                    description = :desc, approval_status = 'Pending', approved_by = NULL, approved_at = NULL
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':sn' => $serial_no,
                
                ':title' => $title, ':mat_type' => $mat_type,
                ':qty' => $qty,
                ':dept' => $dept, ':item_source' => $item_source,
                ':custodian' => $custodian,
                ':date_add' => $date_added,
                ':date_rec' => $date_added,
                ':status' => $status,
                ':desc' => $desc
            ]);
            $message = "<div class='alert success'>" . t('msg_updated') . "</div>";
        } else {
            $checkStmt = $pdo->prepare("SELECT id, quantity FROM legal_materials WHERE LOWER(TRIM(title)) = LOWER(TRIM(:title)) AND material_type = :mat_type AND YEARWEEK(date_added, 1) = YEARWEEK(:date_add, 1) LIMIT 1");
            $checkStmt->execute([':title' => $title, ':mat_type' => $mat_type, ':date_add' => $date_added]);
            $existingItem = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($existingItem) {
                $oldQty = (int)$existingItem['quantity'];
                $newQty = $oldQty + $qty;
                $updStmt = $pdo->prepare("UPDATE legal_materials SET quantity = :new_qty, date_added = :date_add, recorded_by = :rec_by, approval_status = 'Pending', approved_by = NULL, approved_at = NULL WHERE id = :id");
                $updStmt->execute([':new_qty' => $newQty, ':date_add' => $date_added, ':rec_by' => $currentUser, ':id' => $existingItem['id']]);
                $formattedMsg = sprintf(t('msg_weekly_added'), htmlspecialchars($title), $oldQty, $qty, $newQty);
                $pdo->prepare("INSERT INTO stock_history (material_id, item_title, action_type, quantity, remaining_qty, recipient_name, department, remarks, action_by) VALUES (:mid, :title, 'IN', :qty, :bal, :rec, :dept, :rem, :by)")->execute([':mid'=>$existingItem['id'], ':title'=>$title, ':qty'=>$qty, ':bal'=>$newQty, ':rec'=>$custodian, ':dept'=>$dept, ':rem'=>$desc, ':by'=>$currentUser]); $message = "<div class='alert info'>" . $formattedMsg . "</div>";
            } else {
                $sql = "INSERT INTO legal_materials (serial_number, title, material_type, quantity, department, item_source, custodian_name, date_added, date_recorded, status, description, recorded_by, approval_status) 
                        VALUES (:sn, :title, :mat_type, :qty, :dept, :item_source, :custodian, :date_add, :date_rec, :status, :desc, :rec_by, 'Pending')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':sn' => $serial_no,
                    
                    ':title' => $title, ':mat_type' => $mat_type,
                    ':qty' => $qty,
                    ':dept' => $dept, ':item_source' => $item_source,
                    ':custodian' => $custodian,
                    ':date_add' => $date_added,
                    ':date_rec' => $date_added,
                    ':status' => $status,
                    ':desc' => $desc,
                    ':rec_by' => $currentUser
                ]);
                $newId = $pdo->lastInsertId(); $pdo->prepare("INSERT INTO stock_history (material_id, item_title, action_type, quantity, remaining_qty, recipient_name, department, remarks, action_by) VALUES (:mid, :title, 'IN', :qty, :bal, :rec, :dept, :rem, :by)")->execute([':mid'=>$newId, ':title'=>$title, ':qty'=>$qty, ':bal'=>$qty, ':rec'=>$custodian, ':dept'=>$dept, ':rem'=>$desc, ':by'=>$currentUser]); $message = "<div class='alert success'>" . t('msg_saved') . "</div>";
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = "<div class='alert error'>" . t('msg_ref_exists') . "</div>";
        } else {
            $message = "<div class='alert error'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

if (isset($_GET['edit']) && $canRecord) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM legal_materials WHERE id = :id");
    $stmt->execute([':id' => $edit_id]);
    $editRecord = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET['delete']) && $canRecord) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM legal_materials WHERE id = :id");
    $stmt->execute([':id' => $id]);
    header("Location: index.php?msg=deleted");
    exit;
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') { $message = "<div class='alert success'>" . t('msg_deleted') . "</div>"; }
    if ($_GET['msg'] === 'approved') { $message = "<div class='alert success'>" . t('msg_approved') . "</div>"; }
    if ($_GET['msg'] === 'rejected') { $message = "<div class='alert error'>" . t('msg_rejected') . "</div>"; }
}

$statsStmt = $pdo->query("SELECT COUNT(*) as total_filed, COALESCE(SUM(quantity), 0) as total_items FROM legal_materials");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$pendingStmt = $pdo->query("SELECT COUNT(*) FROM legal_materials WHERE approval_status = 'Pending'");
$pendingCount = (int)$pendingStmt->fetchColumn();

$weekStmt = $pdo->query("SELECT COALESCE(SUM(quantity), 0) as week_items FROM legal_materials WHERE YEARWEEK(date_added, 1) = YEARWEEK(CURDATE(), 1)");
$weekItems = (int)$weekStmt->fetchColumn(); $lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM legal_materials WHERE quantity <= 5")->fetchColumn();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM legal_materials WHERE serial_number LIKE :search OR title LIKE :search OR custodian_name LIKE :search OR department LIKE :search ORDER BY id DESC");
    $mLimit=10; $mPage=max(1,(int)($_GET["mpage"]??1)); $mc=$pdo->prepare("SELECT COUNT(*) FROM legal_materials WHERE serial_number LIKE :search OR title LIKE :search OR material_type LIKE :search OR custodian_name LIKE :search OR department LIKE :search"); $mc->execute([":search"=>"%$search%"]); $mTotal=(int)$mc->fetchColumn(); $mPages=max(1,(int)ceil($mTotal/$mLimit)); if($mPage>$mPages)$mPage=$mPages; $mOffset=($mPage-1)*$mLimit; $stmt=$pdo->prepare("SELECT * FROM legal_materials WHERE serial_number LIKE :search OR title LIKE :search OR material_type LIKE :search OR custodian_name LIKE :search OR department LIKE :search ORDER BY id DESC LIMIT $mLimit OFFSET $mOffset"); $stmt->execute([":search"=>"%$search%"]);
} else {
    $mLimit=10; $mPage=max(1,(int)($_GET["mpage"]??1)); $mTotal=(int)$pdo->query("SELECT COUNT(*) FROM legal_materials")->fetchColumn(); $mPages=max(1,(int)ceil($mTotal/$mLimit)); if($mPage>$mPages)$mPage=$mPages; $mOffset=($mPage-1)*$mLimit; $stmt = $pdo->query("SELECT * FROM legal_materials ORDER BY id DESC LIMIT $mLimit OFFSET $mOffset");
}
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('ministry'); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background-color: #f4f6f9; color: #333; margin: 0; padding: 0; }
        header { background-color: #1a252f; color: #fff; padding: 18px 25px; border-bottom: 4px solid #c0392b; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .header-title h1 { margin: 0; font-size: 22px; }
        .header-title p { margin: 4px 0 0; font-size: 13px; color: #bdc3c7; }
        .header-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .lang-btn { color: #fff; text-decoration: none; padding: 5px 10px; border: 1px solid rgba(255,255,255,0.4); border-radius: 4px; font-size: 13px; }
        .lang-btn.active { background: #c0392b; border-color: #c0392b; font-weight: bold; }
        .btn-report { background: #27ae60; color: #fff; text-decoration: none; font-weight: bold; padding: 7px 14px; border-radius: 4px; font-size: 13px; }
        .btn-report:hover { background: #219150; }
        .btn-logout { background: #fff; color: #c0392b; text-decoration: none; font-weight: bold; padding: 7px 14px; border-radius: 4px; font-size: 13px; }
        .role-pill { background: #f39c12; color: #1a252f; padding: 2px 8px; border-radius: 10px; font-weight: bold; font-size: 11px; text-transform: uppercase; }
        .container { max-width: 1360px; margin: 20px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: #fff; padding: 18px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border-left: 5px solid #1a252f; }
        .stat-card.green { border-left-color: #27ae60; }
        .stat-card.orange { border-left-color: #f39c12; }
        .stat-card.blue { border-left-color: #2980b9; }
        .stat-card span { display: block; font-size: 13px; color: #666; font-weight: bold; }
        .stat-card strong { display: block; font-size: 28px; color: #1a252f; margin-top: 5px; }
        .card { background: #fff; padding: 22px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); margin-bottom: 20px; }
        h2 { margin-top: 0; color: #1a252f; border-bottom: 1px solid #eee; padding-bottom: 10px; font-size: 18px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full-width { grid-column: 1 / -1; }
        label { font-weight: bold; margin-bottom: 5px; font-size: 13px; color: #2c3e50; }
        input, select, textarea { padding: 9px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; font-family: inherit; }
        .form-buttons { margin-top: 18px; display: flex; gap: 10px; }
        .btn-save { background-color: #27ae60; color: white; border: none; padding: 11px 22px; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-save:hover { background-color: #219150; }
        .btn-cancel { background-color: #7f8c8d; color: white; text-decoration: none; padding: 11px 18px; border-radius: 4px; font-size: 14px; font-weight: bold; }
        .alert { padding: 12px 15px; border-radius: 4px; margin-bottom: 20px; font-weight: bold; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .search-bar { display: flex; gap: 10px; margin-bottom: 15px; }
        .search-bar input { flex: 1; }
        .search-bar button { background: #1a252f; color: #fff; border: none; padding: 10px 18px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 11px 9px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background-color: #f8f9fa; color: #1a252f; font-weight: bold; white-space: nowrap; }
        .badge { padding: 4px 8px; border-radius: 3px; font-size: 11px; font-weight: bold; color: #fff; white-space: nowrap; }
        .appr-Pending { background-color: #f39c12; }
        .appr-Approved { background-color: #27ae60; }
        .appr-Rejected { background-color: #c0392b; }
        .row-low { background-color: #fff5f5; } .qty-low { background: #fde8e8; color: #c0392b; font-weight: bold; padding: 3px 9px; border-radius: 12px; border: 1px solid #f5c6cb; } .low-tag { background: #c0392b; color: #fff; font-size: 10px; font-weight: bold; padding: 2px 6px; border-radius: 3px; margin-left: 5px; } .qty-pill { background: #eef2f7; color: #1a252f; font-weight: bold; padding: 3px 9px; border-radius: 12px; border: 1px solid #cbd5e1; }
        .btn-edit { background: #2980b9; color: #fff; text-decoration: none; padding: 5px 9px; border-radius: 3px; font-size: 12px; font-weight: bold; margin-right: 4px; display: inline-block; }
        .btn-delete { background: #c0392b; color: #fff; text-decoration: none; padding: 5px 9px; border-radius: 3px; font-size: 12px; font-weight: bold; display: inline-block; }
        .btn-approve { background: #27ae60; color: #fff; text-decoration: none; padding: 5px 9px; border-radius: 3px; font-size: 12px; font-weight: bold; margin-right: 4px; display: inline-block; }
        .btn-reject { background: #e67e22; color: #fff; text-decoration: none; padding: 5px 9px; border-radius: 3px; font-size: 12px; font-weight: bold; display: inline-block; }
    </style>
</head>
<body>

<header>
    <div class="header-title">
        <h1><?php echo t('ministry'); ?></h1>
        <p><?php echo t('subtitle'); ?></p>
    </div>
    <div class="header-actions">
        <a href="?lang=en" class="lang-btn <?php echo $lang === 'en' ? 'active' : ''; ?>">English</a>
        <a href="?lang=am" class="lang-btn <?php echo $lang === 'am' ? 'active' : ''; ?>">አማርኛ</a>
        <button type="button" onclick="var d=document.getElementById('itemsListCard');d.style.display=(d.style.display==='none')?'block':'none';d.scrollIntoView({behavior:'smooth'});" class="btn-report" style="background:#2980b9;border:none;cursor:pointer;"><?php echo t('view_items_btn'); ?> (<?php echo (int)$stats['total_filed']; ?>)</button> <a href="report.php" class="btn-report"><?php echo t('reports_btn'); ?></a>
        <span style="font-size: 13px;">
            <?php echo t('logged_in'); ?>: <strong><?php echo htmlspecialchars($currentUser); ?></strong>
            <span class="role-pill"><?php echo htmlspecialchars($currentRole); ?></span>
        </span>
        <a href="profile.php" class="btn-report" style="background:#8e44ad;"><?php echo $lang === "am" ? "መገለጫ" : "Profile"; ?></a> <a href="logout.php" class="btn-logout"><?php echo t('logout'); ?></a>
    </div>
</header>

<div class="container">
    <?php echo $message; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <span><?php echo t('total_filed'); ?></span>
            <strong><?php echo (int)$stats['total_filed']; ?></strong>
        </div>
        <div class="stat-card green">
            <span><?php echo t('total_items'); ?></span>
            <strong><?php echo (int)$stats['total_items']; ?></strong>
        </div>
        <div class="stat-card orange">
            <span><?php echo t('pending_approvals'); ?></span>
            <strong><?php echo $pendingCount; ?></strong>
        </div>
        <div class="stat-card blue">
            <span><?php echo t('weekly_items'); ?></span>
            <strong><?php echo $weekItems; ?></strong></div><div class="stat-card" style="border-left-color:#c0392b;"><span><?php echo t("low_stock_card"); ?></span><strong style="color:#c0392b;"><?php echo $lowStockCount; ?></strong></div>
    </div>

    <?php if ($canRecord) { ?>
    <div class="card">
        <h2><?php echo $editRecord ? t('edit_record') : t('log_new'); ?></h2>
        <form method="POST" action="index.php">
            <input type="hidden" name="id" value="<?php echo $editRecord ? (int)$editRecord['id'] : ''; ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label><?php echo t('serial_no'); ?> *</label>
                    <input type="text" name="serial_number" value="<?php echo $editRecord ? htmlspecialchars($editRecord['serial_number'])   : ''; ?>" placeholder="S/N-2026-001" required>
                </div>
                                <div class="form-group">
                    <label><?php echo t('item_title'); ?> *</label>
                    <input type="text" name="title" value="<?php echo $editRecord ? htmlspecialchars($editRecord['title']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label><?php echo t('material_type'); ?> *</label>
                    <select name="material_type" required>
                        <?php $curType = $editRecord['material_type'] ?? 'Fixed'; ?>
                        <option value="Fixed" <?php if ($curType === 'Fixed') { echo 'selected'; } ?>><?php echo t('type_Fixed'); ?></option>
                        <option value="Semi-Permanent" <?php if ($curType === 'Semi-Permanent') { echo 'selected'; } ?>><?php echo t('type_Semi-Permanent'); ?></option>
                        <option value="Consumable" <?php if ($curType === 'Consumable') { echo 'selected'; } ?>><?php echo t('type_Consumable'); ?></option>
                    </select>
                </div>
                <div class="form-group">
                    <label><?php echo t('quantity'); ?> *</label>
                    <input type="text" name="quantity" inputmode="numeric" pattern="[0-9]+" value="<?php echo $editRecord ? (int)$editRecord['quantity'] : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label><?php echo t('department'); ?> *</label>
                    <input type="text" name="department" value="<?php echo $editRecord ? htmlspecialchars($editRecord['department']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label><?php echo t('item_source'); ?> *</label>
                    <select name="item_source" required>
                        <?php $curSrc = $editRecord['item_source'] ?? 'From Store'; ?>
                        <option value="From Store" <?php if ($curSrc === 'From Store') { echo 'selected'; } ?>><?php echo t('src_From Store'); ?></option>
                        <option value="From Work" <?php if ($curSrc === 'From Work') { echo 'selected'; } ?>><?php echo t('src_From Work'); ?></option>
                    </select>
                </div>
                <div class="form-group">
                    <label><?php echo t('custodian'); ?> *</label>
                    <input type="text" name="custodian_name" value="<?php echo $editRecord ? htmlspecialchars($editRecord['custodian_name']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label><?php echo t('date_added'); ?> *</label>
                    <input type="text" name="date_added" placeholder="ቀን/ወር/ዓ.ም (20/04/2019)" value="<?php echo $editRecord ? toEthDate($editRecord['date_added']) : todayEthDate(); ?>" required>
                </div>
                <div class="form-group">
                    <label><?php echo t('status'); ?> *</label>
                    <select name="status" required>
                        <?php $curStatus = $editRecord['status'] ?? 'new'; ?>
                        <option value="new" <?php if ($curStatus === 'new') { echo 'selected'; } ?>><?php echo t('new'); ?></option>
                        <option value="old" <?php if ($curStatus === 'old') { echo 'selected'; } ?>><?php echo t('old'); ?></option>
                        
                    </select>
                </div>
                <div class="form-group full-width">
                    <label><?php echo t('description'); ?></label>
                    <textarea name="description" rows="2"><?php echo $editRecord ? htmlspecialchars($editRecord['description']) : ''; ?></textarea>
                </div>
            </div>
            <div class="form-buttons">
                <button type="submit" name="save_record" class="btn-save">
                    <?php echo $editRecord ? t('update_btn') : t('save_btn'); ?>
                </button>
                <?php if ($editRecord) { ?>
                    <a href="index.php" class="btn-cancel"><?php echo t('cancel_btn'); ?></a>
                <?php } ?>
            </div>
        </form>
    </div>
    <?php } ?>

    <div class="card" id="itemsListCard" style="display:<?php echo ($search !== '' || isset($_GET['show_items']) || isset($_GET['mpage'])) ? 'block' : 'none'; ?>;">
        <h2><?php echo t('directory_title'); ?></h2>
        <form method="GET" action="index.php" class="search-bar">
            <input type="text" name="search" placeholder="<?php echo t('search_placeholder'); ?>" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit"><?php echo t('search_btn'); ?></button>
            <?php if ($search !== '') { ?>
                <a href="index.php" style="padding: 10px; text-decoration: none; color: #555; font-weight: bold;"><?php echo t('clear_btn'); ?></a>
            <?php } ?>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?php echo t('col_no'); ?></th>
                        <th><?php echo t('col_sn'); ?></th>
                                                <th><?php echo t('col_item'); ?></th><th><?php echo t('col_mat_type'); ?></th>
                        <th><?php echo t('col_qty'); ?></th>
                        <th><?php echo t('col_dept'); ?></th>
                        <th><?php echo t('col_source'); ?></th>
                        <th><?php echo t('col_custodian'); ?></th>
                        <th><?php echo t('col_date'); ?></th>
                        <th><?php echo t('col_recorded_by'); ?></th>
                        <th><?php echo t('col_approval'); ?></th>
                        <th><?php echo t('col_approved_by'); ?></th>
                        <th><?php echo t('col_actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($records) > 0) {
                        $rowNum = ($mOffset ?? 0) + 1;
                        foreach ($records as $row) {
                            $apprStatus = $row['approval_status'] ?? 'Pending'; ?>
                            <tr class="<?php echo ((int)$row["quantity"] <= 5) ? "row-low" : ""; ?>"><td><?php echo $rowNum++; ?></td>
                                <td><?php echo htmlspecialchars($row['serial_number'] ?? '-'); ?></td>
                                                                <td>
                                    <strong><?php echo htmlspecialchars($row['title']); ?></strong>
                                    <br><small style="color: #555;"><?php echo t('stat_' . $row['status']); ?></small>
                                    <?php if (!empty($row['description'])) { ?>
                                        <br><small style="color: #666;"><?php echo htmlspecialchars($row['description']); ?></small>
                                    <?php } ?>
                                </td>
                                <td><?php echo t('type_' . ($row['material_type'] ?? 'Fixed')); ?></td><td><?php $q=(int)$row["quantity"]; ?><span class="<?php echo $q<=5?"qty-low":"qty-pill"; ?>"><?php echo $q; ?></span><?php if($q<=5): ?><span class="low-tag"><?php echo t("low_stock_badge"); ?></span><?php endif; ?></td>
                                <td><?php echo htmlspecialchars($row['department']); ?></td>
                                <td><?php echo t('src_' . ($row['item_source'] ?? 'From Store')); ?></td>
                                <td><?php echo htmlspecialchars($row['custodian_name']); ?></td>
                                <td><?php echo toEthDate($row['date_added']); ?></td>
                                <td><?php echo htmlspecialchars($row['recorded_by'] ?? '-'); ?></td>
                                <td><span class="badge appr-<?php echo $apprStatus; ?>"><?php echo t('appr_' . $apprStatus); ?></span></td>
                                <td>
                                    <?php if (!empty($row['approved_by'])) { ?>
                                        <strong><?php echo htmlspecialchars($row['approved_by']); ?></strong>
                                        <br><small style="color: #666;"><?php echo toEthDate($row['approved_at']); ?></small>
                                    <?php } else { ?> - <?php } ?>
                                </td>
                                <td style="white-space: nowrap;">
                                    <?php if ($canApprove && $apprStatus === 'Pending') { ?>
                                        <a href="index.php?approve=<?php echo (int)$row['id']; ?>" class="btn-approve" onclick="return confirm('<?php echo t('confirm_approve'); ?>');"><?php echo t('approve_link'); ?></a>
                                        <a href="index.php?reject=<?php echo (int)$row['id']; ?>" class="btn-reject" onclick="return confirm('<?php echo t('confirm_reject'); ?>');"><?php echo t('reject_link'); ?></a>
                                    <?php } ?>
                                    <?php if ($canRecord) { ?>
                                        <button type="button" class="btn-approve" style="border:none;cursor:pointer;" onclick="openIssueModal(<?php echo (int)$row['id']; ?>, '<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>', <?php echo (int)$row['quantity']; ?>)"><?php echo t('issue_link'); ?></button> <a href="index.php?edit=<?php echo (int)$row['id']; ?>" class="btn-edit"><?php echo t('edit_link'); ?></a>
                                        <a href="index.php?delete=<?php echo (int)$row['id']; ?>" class="btn-delete" onclick="return confirm('<?php echo t('confirm_delete'); ?>');"><?php echo t('delete_link'); ?></a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr>
                            <td colspan="12" style="text-align: center; padding: 20px;"><?php echo t('no_records'); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php if (($mPages ?? 1) > 1) { echo "<div style=\"display:flex;gap:6px;justify-content:center;margin-top:14px;flex-wrap:wrap;\">"; for ($p=1;$p<=$mPages;$p++) { $bg=($p===$mPage)?"#1a252f;color:#fff":"#eef2f7;color:#1a252f"; $qs=http_build_query(array_merge($_GET,["mpage"=>$p,"show_items"=>1])); echo "<a href=\"?$qs#itemsListCard\" style=\"padding:5px 10px;border-radius:3px;text-decoration:none;font-size:12px;font-weight:bold;background:$bg;\">$p</a>"; } echo "</div>"; } ?>
        </div>
    </div>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #eee;padding-bottom:10px;margin-bottom:12px;"><h2 style="border:none;margin:0;padding:0;"><?php echo t('history_title'); ?></h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?php echo t('col_no'); ?></th>
                        <th><?php echo t('col_date'); ?></th>
                        <th><?php echo t('col_action_type'); ?></th>
                        <th><?php echo t('col_item'); ?></th>
                        <th><?php echo t('col_qty'); ?></th>
                        <th><?php echo t('col_rem_qty'); ?></th>
                        <th><?php echo t('col_recipient'); ?></th>
                        <th><?php echo t('col_dept'); ?></th>
                        <th><?php echo t('col_recorded_by'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $hLimit=10; $hPage=max(1,(int)($_GET["hpage"]??1)); $hTotal=(int)$pdo->query("SELECT COUNT(*) FROM stock_history WHERE action_type = 'OUT'")->fetchColumn(); $hPages=max(1,(int)ceil($hTotal/$hLimit)); if($hPage>$hPages)$hPage=$hPages; $hOffset=($hPage-1)*$hLimit; $hRows = $pdo->query("SELECT * FROM stock_history WHERE action_type = 'OUT' ORDER BY id DESC LIMIT $hLimit OFFSET $hOffset")->fetchAll(PDO::FETCH_ASSOC);
                    $hn = ($hOffset ?? 0) + 1; foreach ($hRows as $h): $isOut = ($h['action_type'] === 'OUT'); ?>
                    <tr>
                        <td><?php echo $hn++; ?></td>
                        <td><?php echo toEthDate($h['created_at']); ?></td>
                        <td><span class="badge <?php echo $isOut ? 'appr-Rejected' : 'appr-Approved'; ?>"><?php echo t('act_' . $h['action_type']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($h['item_title']); ?></strong><?php if(!empty($h['remarks'])) echo "<br><small style='color:#666;'>".htmlspecialchars($h['remarks'])."</small>"; ?></td>
                        <td><strong><?php echo ($isOut ? '-' : '+') . (int)$h['quantity']; ?></strong></td>
                        <td><span class="qty-pill"><?php echo (int)$h['remaining_qty']; ?></span></td>
                        <td><?php echo htmlspecialchars($h['recipient_name'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($h['department'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($h['action_by']); ?></td><?php if (($_SESSION["role"] ?? "") === "admin"): ?><td style="white-space:nowrap;"><?php echo renderHistEditBtn($h); ?></td><?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php if (($hPages ?? 1) > 1) { echo "<div style=\"display:flex;gap:6px;justify-content:center;margin-top:14px;flex-wrap:wrap;\">"; for ($p=1;$p<=$hPages;$p++) { $bg=($p===$hPage)?"#1a252f;color:#fff":"#eef2f7;color:#1a252f"; $qs=http_build_query(array_merge($_GET,["hpage"=>$p])); echo "<a href=\"?$qs\" style=\"padding:5px 10px;border-radius:3px;text-decoration:none;font-size:12px;font-weight:bold;background:$bg;\">$p</a>"; } echo "</div>"; } ?>
        </div>
    </div>
</div>
<div id="issueModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;z-index:999;">
    <div style="background:#fff;padding:22px;border-radius:6px;width:380px;max-width:92%;">
        <h3 style="margin-top:0;color:#1a252f;" id="issueModalTitle">ወጪ ማድረጊያ (Issue Item)</h3>
        <form method="POST" action="index.php">
            <input type="hidden" name="material_id" id="issue_mat_id">
            <div class="form-group" style="margin-bottom:10px;"><label>የወጪ ብዛት (Quantity) *</label><input type="number" name="issue_qty" id="issue_qty" min="1" required></div>
            <div class="form-group" style="margin-bottom:10px;"><label>ተረካቢ ስም (Recipient Name) *</label><input type="text" name="recipient_name" required></div>
            <div class="form-group" style="margin-bottom:10px;"><label>የሥራ ክፍል (Department) *</label><input type="text" name="issue_dept" required></div>
            <div class="form-group" style="margin-bottom:14px;"><label>ምክንያት / ማብራሪያ (Remarks)</label><input type="text" name="issue_remarks"></div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn-cancel" style="border:none;cursor:pointer;" onclick="document.getElementById('issueModal').style.display='none'">ዝጋ</button>
                <button type="submit" name="issue_item" class="btn-save">ወጪ አድርግ</button>
            </div>
        </form>
    </div>
</div>
<script>
function openIssueModal(id, title, maxQty) {
    document.getElementById('issue_mat_id').value = id;
    document.getElementById('issueModalTitle').innerText = 'ወጪ: ' + title + ' (ያለው: ' + maxQty + ')';
    var qInput = document.getElementById('issue_qty');
    qInput.max = maxQty; qInput.value = 1;
    document.getElementById('issueModal').style.display = 'flex';
}
</script>
<?php include "history_edit_modal.php"; ?></body>
</html>