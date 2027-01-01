<?php
require 'config.php';
require 'lang.php';
require_once 'history_edit_handler.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$period = $_GET['period'] ?? 'all';
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
$dept_filter = $_GET['department'] ?? '';
$type_filter = $_GET['material_type'] ?? '';
$source_filter = $_GET['item_source'] ?? '';
$status_filter = $_GET['status'] ?? '';

$whereClauses = [];
$params = [];

if ($period === 'week') {
    $whereClauses[] = "YEARWEEK(date_added, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($period === 'month') {
    $whereClauses[] = "YEAR(date_added) = YEAR(CURDATE()) AND MONTH(date_added) = MONTH(CURDATE())";
} elseif ($period === 'custom' && !empty($from_date) && !empty($to_date)) {
    $whereClauses[] = "date_added BETWEEN :from_date AND :to_date";
    $params[':from_date'] = $from_date;
    $params[':to_date'] = $to_date;
}

if ($type_filter !== '') { $whereClauses[] = "material_type = :mtype"; $params[':mtype'] = $type_filter; }
if ($dept_filter !== '') {
    $whereClauses[] = "department = :dept";
    $params[':dept'] = $dept_filter;
}

if ($source_filter !== '') {
    $whereClauses[] = "item_source = :src";
    $params[':src'] = $source_filter;
}

if ($status_filter !== '') {
    $whereClauses[] = "status = :status";
    $params[':status'] = $status_filter;
}

/* del_hist disabled */ /* clear_hist disabled */
$whereSQL = count($whereClauses) > 0 ? "WHERE " . implode(" AND ", $whereClauses) : "";

if (isset($_GET["export_history"])) { while (ob_get_level()) { ob_end_clean(); } header("Content-Type: application/vnd.ms-excel; charset=UTF-8"); header("Content-Disposition: attachment; filename=MOJ_History_" . date("Y-m-d") . ".xls"); $hRows = $pdo->query("SELECT * FROM stock_history WHERE action_type = 'OUT' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC); echo "<html xmlns:x=\"urn:schemas-microsoft-com:office:excel\"><head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=UTF-8\"></head><body><table border=\"1\" style=\"font-family:Nyala,Ebrima,Arial;border-collapse:collapse;\"><tr style=\"background:#1a252f;color:#fff;font-weight:bold;\"><th>" . implode("</th><th>", [t("col_no"), t("col_date"), t("col_action_type"), t("col_item"), t("col_qty"), t("col_rem_qty"), t("col_recipient"), t("col_dept"), t("col_recorded_by")]) . "</th></tr>"; $i=1; foreach($hRows as $h){ $isOut=($h["action_type"]==="OUT"); echo "<tr><td>".($i++)."</td><td>".htmlspecialchars($h["created_at"])."</td><td>".htmlspecialchars(t("act_".$h["action_type"]))."</td><td>".htmlspecialchars($h["item_title"])."</td><td>".($isOut?"-":"+").(int)$h["quantity"]."</td><td>".(int)$h["remaining_qty"]."</td><td>".htmlspecialchars($h["recipient_name"]??"")."</td><td>".htmlspecialchars($h["department"]??"")."</td><td>".htmlspecialchars($h["action_by"])."</td></tr>"; } echo "</table></body></html>"; exit; }
if (isset($_GET['export'])) {
    while (ob_get_level()) { ob_end_clean(); }
    header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
    header("Content-Disposition: attachment; filename=MOJ_Report_" . date('Y-m-d') . ".xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    $stmt = $pdo->prepare("SELECT * FROM legal_materials $whereSQL ORDER BY date_added DESC, id DESC");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8"></head><body>';
    echo '<table border="1" style="font-family: Nyala, Ebrima, Arial, sans-serif; border-collapse: collapse;">';
    echo '<tr style="background:#1a252f;color:#fff;font-weight:bold;">';
    echo '<th>' . htmlspecialchars(t("col_no")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_sn")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_item")) . '</th><th>' . htmlspecialchars(t("col_mat_type")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_qty")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_dept")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_source")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_custodian")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_date")) . '</th>';
    echo '<th>' . htmlspecialchars(t("col_status")) . '</th>';
    echo '<th>' . htmlspecialchars(t("description")) . '</th>';
    echo '</tr>';

    $i = 1;
    foreach ($rows as $r) {
        $src = trim($r['item_source'] ?: 'From Store');
        $st = strtolower(trim($r['status'] ?: 'new'));
        echo '<tr>';
        echo '<td>' . ($i++) . '</td>';
        echo '<td>' . htmlspecialchars($r['serial_number'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($r['title'] ?? '') . '</td><td>' . htmlspecialchars(t('type_' . trim($r['material_type'] ?: 'Fixed'))) . '</td>';
        echo '<td>' . (int)($r['quantity'] ?? 0) . '</td>';
        echo '<td>' . htmlspecialchars($r['department'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars(t('src_' . $src)) . '</td>';
        echo '<td>' . htmlspecialchars($r['custodian_name'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($r['date_added'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars(t('stat_' . $st)) . '</td>';
        echo '<td>' . htmlspecialchars($r['description'] ?? '') . '</td>';
        echo '</tr>';
    }
    echo '</table></body></html>';
    exit;
}

$departments = $pdo->query("SELECT DISTINCT department FROM legal_materials ORDER BY department ASC")->fetchAll(PDO::FETCH_COLUMN);
$stmt = $pdo->prepare("SELECT * FROM legal_materials $whereSQL ORDER BY date_added DESC, id DESC");
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalEntries = count($records);
$totalQuantity = array_sum(array_column($records, 'quantity')); $rLimit=10; $rPage=max(1,(int)($_GET["rpage"]??1)); $rPages=max(1,(int)ceil($totalEntries/$rLimit)); if($rPage>$rPages)$rPage=$rPages; $rOffset=($rPage-1)*$rLimit; $pagedRecords=array_slice($records,$rOffset,$rLimit);
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo t("report_page_title"); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f4f6f9; color: #333; margin: 0; }
        header { background: #1a252f; color: #fff; padding: 18px 25px; border-bottom: 4px solid #c0392b; display: flex; justify-content: space-between; align-items: center; }
        .lang-btn { color: #fff; text-decoration: none; padding: 5px 10px; border: 1px solid rgba(255,255,255,0.4); border-radius: 4px; font-size: 13px; margin-right: 6px; }
        .lang-btn.active { background: #c0392b; border-color: #c0392b; font-weight: bold; }
        .btn-csv { background: #27ae60; color: #fff; text-decoration: none; padding: 10px 18px; border-radius: 4px; font-weight: bold; display: inline-block; }
        .btn-primary { background: #1a252f; color: #fff; border: none; padding: 10px 18px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-print { background: #2980b9; color: #fff; border: none; padding: 10px 18px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-back { background: #2980b9; color: #fff; text-decoration: none; padding: 7px 14px; border-radius: 4px; font-weight: bold; }
        .container { max-width: 1280px; margin: 20px auto; padding: 0 20px; }
        .card { background: #fff; padding: 22px; border-radius: 6px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-group { display: flex; flex-direction: column; }
        input, select { padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        @media print { header, .no-print { display: none !important; } }
    </style>
</head>
<body>
<header>
    <div class="header-title"><h1><?php echo t("ministry"); ?></h1><p><?php echo t("report_page_title"); ?></p></div>
    <div>
        <a href="?<?php echo http_build_query(array_merge($_GET, ["lang" => "en"])); ?>" class="lang-btn <?php echo $lang==="en"?"active":""; ?>">English</a>
        <a href="?<?php echo http_build_query(array_merge($_GET, ["lang" => "am"])); ?>" class="lang-btn <?php echo $lang==="am"?"active":""; ?>">አማርኛ</a>
<a href="index.php" class="btn-back"><?php echo t("back_dashboard"); ?></a>
    </div>
</header>
<div class="container">
    <div class="card no-print">
        <h2><?php echo t("filter_report"); ?></h2>
        <form method="GET" action="report.php">
            <input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
            <div class="filter-grid">
                <div class="form-group"><label><?php echo t("period"); ?></label>
                    <select name="period">
                        <option value="all" <?php if ($period==="all") echo "selected"; ?>><?php echo t("period_all"); ?></option>
                        <option value="week" <?php if ($period==="week") echo "selected"; ?>><?php echo t("period_week"); ?></option>
                        <option value="month" <?php if ($period==="month") echo "selected"; ?>><?php echo t("period_month"); ?></option>
                        <option value="custom" <?php if ($period==="custom") echo "selected"; ?>><?php echo t("period_custom"); ?></option>
                    </select>
                </div>
                <div class="form-group"><label><?php echo t("department"); ?></label>
                    <select name="department">
                        <option value=""><?php echo t("all_departments"); ?></option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?php echo htmlspecialchars($d); ?>" <?php if ($dept_filter===$d) echo "selected"; ?>><?php echo htmlspecialchars($d); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                                <div class="form-group"><label><?php echo t("material_type"); ?></label>
                    <select name="material_type">
                        <option value=""><?php echo t("all_mat_types"); ?></option>
                        <option value="Fixed" <?php if ($type_filter==="Fixed") echo "selected"; ?>><?php echo t("type_Fixed"); ?></option>
                        <option value="Semi-Permanent" <?php if ($type_filter==="Semi-Permanent") echo "selected"; ?>><?php echo t("type_Semi-Permanent"); ?></option>
                        <option value="Consumable" <?php if ($type_filter==="Consumable") echo "selected"; ?>><?php echo t("type_Consumable"); ?></option>
                    </select>
                </div>
                <div class="form-grid-item form-group"><label><?php echo t("item_source"); ?></label>
                    <select name="item_source">
                        <option value=""><?php echo t("all_sources"); ?></option>
                        <option value="From Store" <?php if ($source_filter==="From Store") echo "selected"; ?>><?php echo t("src_From Store"); ?></option>
                        <option value="From Work" <?php if ($source_filter==="From Work") echo "selected"; ?>><?php echo t("src_From Work"); ?></option>
                    </select>
                </div>
                <div class="form-group"><label><?php echo t("status"); ?></label>
                    <select name="status">
                        <option value=""><?php echo t("all_statuses"); ?></option>
                        <option value="new" <?php if ($status_filter==="new") echo "selected"; ?>><?php echo t("new"); ?></option>
                        <option value="old" <?php if ($status_filter==="old") echo "selected"; ?>><?php echo t("old"); ?></option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-primary"><?php echo t("generate_report"); ?></button>
            <button type="button" class="btn-print" onclick="window.print()"><?php echo t("print_report"); ?></button>
            <a href="report.php?<?php echo http_build_query(array_merge($_GET, ["export" => "xls", "lang" => $lang])); ?>" class="btn-csv"><?php echo t("export_csv"); ?></a> <a href="report.php?export_history=1&lang=<?php echo urlencode($lang); ?>" class="btn-csv" style="background:#8e44ad;"><?php echo t("history_title"); ?> (Excel)</a>
        </form>
    </div>
    <div class="card">
        <h2><?php echo t("detailed_list"); ?> (<?php echo $totalEntries; ?> / <?php echo $totalQuantity; ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th><?php echo t("col_no"); ?></th><th><?php echo t("col_sn"); ?></th><th><?php echo t("col_item"); ?></th><th><?php echo t("col_mat_type"); ?></th>
                    <th><?php echo t("col_qty"); ?></th><th><?php echo t("col_dept"); ?></th><th><?php echo t("col_source"); ?></th>
                    <th><?php echo t("col_custodian"); ?></th><th><?php echo t("col_date"); ?></th><th><?php echo t("col_status"); ?></th>
                </tr>
            </thead>
            <tbody><?php $n=$rOffset+1; foreach ($pagedRecords as $r): ?><tr><td><?php echo $n++; ?></td><td><?php echo htmlspecialchars($r["serial_number"] ?? "-"); ?></td><td><strong><?php echo htmlspecialchars($r["title"]); ?></strong></td><td><?php echo t("type_" . trim($r["material_type"] ?: "Fixed")); ?></td><td><?php echo (int)$r["quantity"]; ?></td><td><?php echo htmlspecialchars($r["department"]); ?></td><td><?php echo t("src_" . trim($r["item_source"] ?: "From Store")); ?></td><td><?php echo htmlspecialchars($r["custodian_name"]); ?></td><td><?php echo toEthDate($r["date_added"]); ?></td><td><?php echo t("stat_" . strtolower(trim($r["status"] ?: "new"))); ?></td></tr><?php endforeach; ?></tbody>
        </table>
        <?php if (($rPages ?? 1) > 1) { echo "<div class=\"no-print\" style=\"display:flex;gap:6px;justify-content:center;margin-top:14px;flex-wrap:wrap;\">"; for ($p=1;$p<=$rPages;$p++) { $bg=($p===$rPage)?"#1a252f;color:#fff":"#eef2f7;color:#1a252f"; $qs=http_build_query(array_merge($_GET,["rpage"=>$p])); echo "<a href=\"?$qs\" style=\"padding:5px 10px;border-radius:3px;text-decoration:none;font-size:12px;font-weight:bold;background:$bg;\">$p</a>"; } echo "</div>"; } ?>
    </div>
<div class="card"><div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #eee;padding-bottom:10px;margin-bottom:12px;"><h2 style="border:none;margin:0;padding:0;"><?php echo t("history_title"); ?></h2></div><table><thead><tr><th><?php echo t("col_no"); ?></th><th><?php echo t("col_date"); ?></th><th><?php echo t("col_action_type"); ?></th><th><?php echo t("col_item"); ?></th><th><?php echo t("col_qty"); ?></th><th><?php echo t("col_rem_qty"); ?></th><th><?php echo t("col_recipient"); ?></th><th><?php echo t("col_dept"); ?></th><th><?php echo t("col_recorded_by"); ?></th><th class="no-print"><?php echo t("col_actions"); ?></th></tr></thead><tbody><?php $hLimit=10; $hPage=max(1,(int)($_GET["hpage"]??1)); $hTotal=(int)$pdo->query("SELECT COUNT(*) FROM stock_history WHERE action_type = 'OUT'")->fetchColumn(); $hPages=max(1,(int)ceil($hTotal/$hLimit)); if($hPage>$hPages)$hPage=$hPages; $hOffset=($hPage-1)*$hLimit; $hRows=$pdo->query("SELECT * FROM stock_history WHERE action_type = 'OUT' ORDER BY id DESC LIMIT $hLimit OFFSET $hOffset")->fetchAll(PDO::FETCH_ASSOC); $hn=$hOffset+1; foreach($hRows as $h): $isOut=($h["action_type"]==="OUT"); ?><tr><td><?php echo $hn++; ?></td><td><?php echo toEthDate($h["created_at"]); ?></td><td><strong><?php echo t("act_".$h["action_type"]); ?></strong></td><td><?php echo htmlspecialchars($h["item_title"]); ?></td><td><strong><?php echo ($isOut?"-":"+").(int)$h["quantity"]; ?></strong></td><td><?php echo (int)$h["remaining_qty"]; ?></td><td><?php echo htmlspecialchars($h["recipient_name"]??"-"); ?></td><td><?php echo htmlspecialchars($h["department"]??"-"); ?></td><td><?php echo htmlspecialchars($h["action_by"]); ?></td><td class="no-print" style="white-space:nowrap;"><?php echo renderHistEditBtn($h); ?></td></tr><?php endforeach; ?></tbody></table>
        <?php if (($hPages ?? 1) > 1) { echo "<div class=\"no-print\" style=\"display:flex;gap:6px;justify-content:center;margin-top:14px;flex-wrap:wrap;\">"; for ($p=1;$p<=$hPages;$p++) { $bg=($p===$hPage)?"#1a252f;color:#fff":"#eef2f7;color:#1a252f"; $qs=http_build_query(array_merge($_GET,["hpage"=>$p])); echo "<a href=\"?$qs\" style=\"padding:5px 10px;border-radius:3px;text-decoration:none;font-size:12px;font-weight:bold;background:$bg;\">$p</a>"; } echo "</div>"; } ?></div></div><?php include "history_edit_modal.php"; ?></body>
</html>
