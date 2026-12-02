function bukaPopupHapusSupplier(id) {
    const popup = document.getElementById("konfirmasiHapusSupplier");
    const tombolHapus = document.getElementById("btnKonfirmasiHapusSupplier");

    if (popup && tombolHapus) {
        tombolHapus.href = "hapus_supplier.php?id=" + encodeURIComponent(id);
        popup.style.display = "flex";
    }
}

function tutupPopupHapusSupplier() {
    document.getElementById("konfirmasiHapusSupplier").style.display = "none";
}