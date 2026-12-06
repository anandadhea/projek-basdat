
document.addEventListener("DOMContentLoaded", function () {

    const body = document.querySelector(".customer-dashboard");
    if (!body) return;

    // TOPBAR
    const topbar = document.querySelector(".main-content > .topbar");

    setTimeout(() => {
        topbar?.classList.add("tampil");
    }, 100);

    // SAPAAN
    const greeting = document.querySelector(".welcome-greeting");

    setTimeout(() => {
        greeting?.classList.add("tampil");
    }, 200);

    // WELCOME
    const welcome = document.querySelector(".welcome-section");

    setTimeout(() => {
        welcome?.classList.add("tampil");
    }, 300);

    // ANIMASI SAAT SCROLL
    const sections = document.querySelectorAll(
        ".search-section, .category-section, .product-section"
    );

    const observer = new IntersectionObserver((entries, observer) => {

        entries.forEach(entry => {

            if (entry.isIntersecting) {
                entry.target.classList.add("tampil");
                observer.unobserve(entry.target);
            }

        });

    }, {
        threshold: 0.1
    });

    sections.forEach(section => observer.observe(section));

});

