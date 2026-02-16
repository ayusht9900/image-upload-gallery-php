<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Smart Image Uploader</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- IMPORTANT -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="upload-wrapper">

    <h1>Smart Image Uploader</h1>
    <p class="tagline">Drag · Preview · Upload · Manage</p>

    <!-- DROP ZONE -->
    <form id="uploadForm" enctype="multipart/form-data">

        <div class="drop-zone" id="dropZone">
            <div class="upload-icon">☁️</div>
            <p><strong>Drag & Drop Images</strong></p>
            <p>or click to browse</p>

            <input type="file" id="fileInput" name="images[]" multiple hidden>
            <button type="button" onclick="fileInput.click()">Browse Files</button>
        </div>

        <!-- PREVIEW -->
        <div class="preview-grid" id="preview"></div>

        <!-- ACTION BAR -->
        <div class="action-bar">
            <button type="submit" class="primary">🚀 Upload Images</button>
            <button type="reset" class="secondary" onclick="resetPreview()">♻ Reset</button>
            <a href="view_images.php" class="link-btn">📁 View Gallery</a>
        </div>

    </form>
</div>

<div id="toast" class="toast"></div>

<script>
const fileInput = document.getElementById("fileInput");
const preview = document.getElementById("preview");
const dropZone = document.getElementById("dropZone");

fileInput.addEventListener("change", handleFiles);

dropZone.addEventListener("dragover", e => {
    e.preventDefault();
    dropZone.classList.add("drag-active");
});

dropZone.addEventListener("dragleave", () => {
    dropZone.classList.remove("drag-active");
});

dropZone.addEventListener("drop", e => {
    e.preventDefault();
    dropZone.classList.remove("drag-active");
    fileInput.files = e.dataTransfer.files;
    handleFiles();
});

function handleFiles() {
    preview.innerHTML = "";
    [...fileInput.files].forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            preview.innerHTML += `
                <div class="preview-card">
                    <img src="${e.target.result}">
                    <span>${file.name}</span>
                </div>`;
        };
        reader.readAsDataURL(file);
    });
}

document.getElementById("uploadForm").onsubmit = function(e){
    e.preventDefault();

    fetch("upload_images.php", {
        method: "POST",
        body: new FormData(this)
    })
    .then(r => r.json())
    .then(d => {
        showToast(d.message);
        if(d.status){
            setTimeout(() => location.href="view_images.php", 1200);
        }
    });
};

function resetPreview() arguments{
    preview.innerHTML = "";
}

function showToast(msg){
    const t = document.getElementById("toast");
    t.innerText = msg;
    t.classList.add("show");
    setTimeout(() => t.classList.remove("show"), 3000);
}
</script>

</body>
</html>
