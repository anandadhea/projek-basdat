
let formYangAkanDihapus = null;

function tampilkanKonfirmasi(button) {
    formYangAkanDihapus = button.closest("form");

    const modal = document.getElementById("modalHapus");
    modal.classList.add("active");
}

function tutupKonfirmasi() {
    const modal = document.getElementById("modalHapus");
    modal.classList.remove("active");

    formYangAkanDihapus = null;
}

function konfirmasiHapus() {
    if (formYangAkanDihapus) {
        formYangAkanDihapus.submit();
    }
}
