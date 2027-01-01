<div id="sharedHistModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);align-items:center;justify-content:center;z-index:9999;">
  <div style="background:#fff;padding:22px;border-radius:6px;width:400px;max-width:92%;box-shadow:0 4px 15px rgba(0,0,0,0.2);">
    <h3 style="margin-top:0;color:#1a252f;" id="shm_title">የወጪ መረጃ ማስተካከያ</h3>
    <form method="POST" action="">
      <input type="hidden" name="hist_id" id="shm_id">
      <div style="margin-bottom:10px;"><label style="display:block;font-weight:bold;font-size:13px;margin-bottom:4px;">ቀን (ቀን/ወር/ዓ.ም) *</label><input type="text" name="hist_date" id="shm_date" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;" required></div>
      <div style="margin-bottom:10px;"><label style="display:block;font-weight:bold;font-size:13px;margin-bottom:4px;">የወጪ ብዛት (Quantity) *</label><input type="number" name="hist_qty" id="shm_qty" min="1" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;" required></div>
      <div style="margin-bottom:10px;"><label style="display:block;font-weight:bold;font-size:13px;margin-bottom:4px;">ተረካቢ ስም (Recipient) *</label><input type="text" name="hist_recipient" id="shm_rec" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;" required></div>
      <div style="margin-bottom:10px;"><label style="display:block;font-weight:bold;font-size:13px;margin-bottom:4px;">የሥራ ክፍል (Department) *</label><input type="text" name="hist_dept" id="shm_dept" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;" required></div>
      <div style="margin-bottom:14px;"><label style="display:block;font-weight:bold;font-size:13px;margin-bottom:4px;">ምክንያት / ማብራሪያ (Remarks)</label><input type="text" name="hist_remarks" id="shm_rem" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;"></div>
      <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button type="button" onclick="document.getElementById('sharedHistModal').style.display='none'" style="background:#7f8c8d;color:#fff;border:none;padding:9px 16px;border-radius:4px;cursor:pointer;font-weight:bold;">ዝጋ / Cancel</button>
        <button type="submit" name="save_hist_edit" style="background:#27ae60;color:#fff;border:none;padding:9px 18px;border-radius:4px;cursor:pointer;font-weight:bold;">አሻሽል / Update</button>
      </div>
    </form>
  </div>
</div>
<script>
function openSharedHistModal(id, title, ethDate, qty, rec, dept, rem) {
    document.getElementById("shm_id").value = id;
    document.getElementById("shm_title").innerText = "ማስተካከያ: " + title;
    document.getElementById("shm_date").value = ethDate;
    document.getElementById("shm_qty").value = qty;
    document.getElementById("shm_rec").value = rec;
    document.getElementById("shm_dept").value = dept;
    document.getElementById("shm_rem").value = rem;
    document.getElementById("sharedHistModal").style.display = "flex";
}
</script>