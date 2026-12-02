document.addEventListener("DOMContentLoaded", function () {
    const popup = document.getElementById("popupObat");
    const tombolTutup = document.getElementById("tutupPopupObat");

    if (popup && tombolTutup) {
        tombolTutup.addEventListener("click", function () {
            popup.remove();
        });
    }
});

function bukaPopupHapus(id) {
    const popup = document.getElementById("konfirmasiHapus");
    const tombolHapus = document.getElementById("btnKonfirmasiHapus");

    if (popup && tombolHapus) {
        tombolHapus.href = "hapus_obat.php?id=" + encodeURIComponent(id);
        popup.style.display = "flex";
    }
}

function tutupPopupHapus() {
    const popup = document.getElementById("konfirmasiHapus");

    if (popup) {
        popup.style.display = "none";
    }
}