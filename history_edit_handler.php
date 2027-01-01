<?php
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_hist_edit"]) && (($_SESSION["role"] ?? "") === "admin")) {
    $hid = (int)$_POST["hist_id"];
    $newQty = max(1, (int)$_POST["hist_qty"]);
    $newRec = trim($_POST["hist_recipient"] ?? "");
    $newDept = trim($_POST["hist_dept"] ?? "");
    $newRem = trim($_POST["hist_remarks"] ?? "");
    $newDate = !empty($_POST["hist_date"]) ? ethToGregDate($_POST["hist_date"]) . " " . date("H:i:s") : null;

    $st = $pdo->prepare("SELECT * FROM stock_history WHERE id = :id AND action_type = 'OUT'");
    $st->execute([":id" => $hid]);
    $oldH = $st->fetch(PDO::FETCH_ASSOC);

    if ($oldH) {
        $diff = $newQty - (int)$oldH["quantity"];
        $mSt = $pdo->prepare("SELECT quantity FROM legal_materials WHERE id = :mid");
        $mSt->execute([":mid" => (int)$oldH["material_id"]]);
        $curQty = $mSt->fetchColumn();

        if ($curQty !== false && ((int)$curQty - $diff) >= 0) {
            $newStock = (int)$curQty - $diff;
            $newRemQty = max(0, (int)$oldH["remaining_qty"] - $diff);
            $pdo->prepare("UPDATE legal_materials SET quantity = :q WHERE id = :mid")->execute([":q" => $newStock, ":mid" => (int)$oldH["material_id"]]);
            $pdo->prepare("UPDATE stock_history SET quantity = :q, remaining_qty = :rq, recipient_name = :rec, department = :dept, remarks = :rem, created_at = COALESCE(:dt, created_at) WHERE id = :id")
                ->execute([":q" => $newQty, ":rq" => $newRemQty, ":rec" => $newRec, ":dept" => $newDept, ":rem" => $newRem, ":dt" => $newDate, ":id" => $hid]);
            header("Location: " . basename($_SERVER["PHP_SELF"]) . "?msg=hist_updated");
            exit;
        } else {
            $message = "<div class='alert error'>በቂ ክምችት የለም / Insufficient stock!</div>";
        }
    }
}

function renderHistEditBtn($h) {
    if (($_SESSION["role"] ?? "") !== "admin") return "";
    $id = (int)$h["id"];
    $title = htmlspecialchars(json_encode($h["item_title"]), ENT_QUOTES);
    $dt = htmlspecialchars(json_encode(substr(toEthDate($h["created_at"]), 0, 10)), ENT_QUOTES);
    $qty = (int)$h["quantity"];
    $rec = htmlspecialchars(json_encode($h["recipient_name"] ?? ""), ENT_QUOTES);
    $dept = htmlspecialchars(json_encode($h["department"] ?? ""), ENT_QUOTES);
    $rem = htmlspecialchars(json_encode($h["remarks"] ?? ""), ENT_QUOTES);
    $lbl = t("edit_link");
    return "<button type=\"button\" onclick='openSharedHistModal($id,$title,$dt,$qty,$rec,$dept,$rem)' style=\"background:#2980b9;color:#fff;padding:4px 8px;border:none;border-radius:3px;font-size:12px;font-weight:bold;margin-right:4px;cursor:pointer;\">$lbl</button>";
}
?>