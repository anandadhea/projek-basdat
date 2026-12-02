document.addEventListener("DOMContentLoaded", function () {
    const popup = document.getElementById("popupObat");
    const tombolTutup = document.getElementById("tutupPopupObat");

    if (popup && tombolTutup) {
        tombolTutup.addEventListener("click", function () {
            popup.remove();
        });
    }
});