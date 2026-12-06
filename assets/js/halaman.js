
document.addEventListener("DOMContentLoaded", function () {

    const navbar = document.querySelector(".navbar");
    const heroContent = document.querySelector(".hero-content");
    const heroLogo = document.querySelector(".hero-logo");
    const about = document.querySelector(".about");
    
    // Navbar
    setTimeout(() => {
        navbar?.classList.add("muncul");
    }, 100);

    // Tulisan hero
    setTimeout(() => {
        heroContent?.classList.add("muncul");
    }, 250);

    // Logo masuk dari samping
    setTimeout(() => {
        heroLogo?.classList.add("muncul");
    }, 450);


    if (about && "IntersectionObserver" in window) {

        const observer = new IntersectionObserver(
            function (entries) {

                entries.forEach(function (entry) {

                    if (entry.isIntersecting) {

                        entry.target.classList.add("muncul");

                        observer.unobserve(entry.target);
                    }

                });

            },
            {
                threshold: 0.2
            }
        );

        observer.observe(about);

    } else if (about) {

        about.classList.add("muncul");

    }

    const buttons = document.querySelectorAll(
        ".hero-buttons a, .nav-buttons a"
    );

    buttons.forEach(function (button) {

        button.addEventListener("mouseenter", function () {
            button.style.transform = "translateY(-4px)";
        });

        button.addEventListener("mouseleave", function () {
            button.style.transform = "";
        });

    });

});


