<?php
require 'db.php';

$order = $_GET['order'] ?? 'latest';
$date  = $_GET['date']  ?? '';

$sql = "SELECT * FROM image_uploads";
$conditions = [];

if (!empty($date)) {
    $conditions[] = "DATE(created_at) = '$date'";
}

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= ($order === 'oldest')
    ? " ORDER BY id ASC"
    : " ORDER BY id DESC";

$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Uploaded Images</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ===== HEADER ===== -->
<div class="top-bar clean-header">
    <h2>Uploaded Images</h2>

    <div class="actions">
        <button id="selectBtn" onclick="toggleSelect()">Select</button>
        <button id="deleteBtn" onclick="bulkDelete()" disabled>Delete</button>
        <button id="shareBtn" onclick="shareSelected()" disabled>Share</button>
        <a href="index.php" class="add-btn">+ Add More Images</a>
    </div>
</div>

<!-- ===== FILTER BAR ===== -->
<div class="filter-bar">
    <input type="text" id="searchInput" placeholder="Search images...">

    <select id="typeFilter">
        <option value="all">All Types</option>
        <option value="jpg">JPG</option>
        <option value="png">PNG</option>
    </select>

    <select id="orderFilter" onchange="applyServerFilter()">
        <option value="latest" <?= $order==='latest'?'selected':'' ?>>Newest First</option>
        <option value="oldest" <?= $order==='oldest'?'selected':'' ?>>Oldest First</option>
    </select>

    <input type="date" id="dateFilter"
           value="<?= htmlspecialchars($date) ?>"
           onchange="applyServerFilter()">
</div>

<!-- ===== GALLERY ===== -->
<div class="gallery">
<?php
foreach ($rows as $row) {
    $imgs = json_decode($row['images'], true);
    if (!$imgs) continue;

    foreach ($imgs as $img) {
        $safe = htmlspecialchars($img);
        $ext  = strtolower(pathinfo($safe, PATHINFO_EXTENSION));

        echo "
        <div class='img-card'
             data-name='".basename($safe)."'
             data-type='$ext'
             data-img='$safe'>

            <input type='checkbox' class='select-img hidden' value='$safe'>

            <img src='$safe' onclick=\"openZoom('$safe')\">

            <div class='img-actions'>
                <span class='icon zoom' onclick=\"openZoom('$safe')\">🔍</span>
                <span class='icon delete' onclick=\"deleteSingle('$safe', this)\">🗑</span>
            </div>
        </div>";
    }
}
?>
</div>

<!-- ===== ZOOM MODAL ===== -->
<!-- ZOOM MODAL -->
<div id="zoomModal" class="zoom-modal">
    <span class="zoom-close" onclick="closeZoom()">✖</span>
    <img id="zoomImg">
</div>

<!-- ===== JS ===== -->
<script>
let selectMode = false;

const searchInput = document.getElementById("searchInput");
const typeFilter  = document.getElementById("typeFilter");
const cards       = document.querySelectorAll(".img-card");
const deleteBtn   = document.getElementById("deleteBtn");
const shareBtn    = document.getElementById("shareBtn");

/* SELECT MODE */
function toggleSelect() {
    selectMode = !selectMode;

    document.querySelectorAll(".select-img").forEach(cb => {
        cb.classList.toggle("hidden", !selectMode);
        cb.checked = false;
    });

    document.getElementById("selectBtn").innerText =
        selectMode ? "Cancel" : "Select";

    updateButtons();
}

function updateButtons() {
    const count = document.querySelectorAll(".select-img:checked").length;
    deleteBtn.disabled = count === 0;
    shareBtn.disabled  = count === 0;
}

document.addEventListener("change", e => {
    if (e.target.classList.contains("select-img")) {
        updateButtons();
    }
});

function getSelected() {
    return [...document.querySelectorAll(".select-img:checked")]
        .map(cb => cb.value);
}

/* BULK DELETE */
function bulkDelete() {
    const imgs = getSelected();
    if (!imgs.length) return;

    if (!confirm("Delete selected images?")) return;

    fetch("delete_multiple.php", {
        method: "POST",
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({images: imgs})
    })
    .then(r=>r.json())
    .then(d=>{
        showToast(d.message);
        imgs.forEach(i=>{
            document.querySelector(`[data-img="${i}"]`)?.remove();
        });
        toggleSelect();
    });
}

/* SINGLE DELETE */
function deleteSingle(path, icon) {
    if (!confirm("Delete this image?")) return;

    fetch("delete_image.php", {
        method: "POST",
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: "path=" + encodeURIComponent(path)
    })
    .then(r=>r.json())
    .then(d=>{
        showToast(d.message);
        if (d.status) icon.closest(".img-card").remove();
    });
}

/* SHARE */
function shareSelected() {
    const imgs = getSelected();
    if (!imgs.length) return;

    const links = imgs.map(i =>
        location.origin + "/image_api/" + i
    ).join("\n");

    if (navigator.clipboard && location.protocol === "https:") {
        navigator.clipboard.writeText(links);
        showToast("Image links copied");
    } else {
        prompt("Copy image links:", links);
    }
}

/* SEARCH + TYPE FILTER */
function applyFilter() {
    const search = searchInput.value.toLowerCase();
    const type   = typeFilter.value;

    cards.forEach(card => {
        const name = card.dataset.name.toLowerCase();
        const ext  = card.dataset.type;

        let show = true;
        if (search && !name.includes(search)) show = false;
        if (type !== "all" && ext !== type) show = false;

        card.style.display = show ? "block" : "none";
    });
}

searchInput.addEventListener("input", applyFilter);
typeFilter.addEventListener("change", applyFilter);

/* SERVER FILTER */
function applyServerFilter() {
    const order = document.getElementById("orderFilter").value;
    const date  = document.getElementById("dateFilter").value;

    const params = new URLSearchParams();
    if (order) params.append("order", order);
    if (date)  params.append("date", date);

    window.location.href = "view_images.php?" + params.toString();
}

/* ZOOM */
function openZoom(src) {
    const modal = document.getElementById("zoomModal");
    const img   = document.getElementById("zoomImg");

    img.src = src;
    modal.classList.add("active");
    document.body.style.overflow = "hidden"; // background scroll lock
}

function closeZoom() {
    const modal = document.getElementById("zoomModal");
    modal.classList.remove("active");
    document.body.style.overflow = "auto";
}



/* TOAST */
function showToast(msg){
    const t = document.getElementById("toast");
    t.innerText = msg;
    t.classList.add("show");
    setTimeout(()=>t.classList.remove("show"),3000);
}
</script>

</body>
</html>
