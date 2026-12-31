/**
 * Whether the shopper has asked their device for less motion.
 */
const prefersStillness = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;

/**
 * Let pictures marked `data-grow` grow as they come into view, including ones Vue adds later.
 */
const watchGrowth = () => {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (! entry.isIntersecting) {
                return;
            }

            entry.target.classList.add("is-grown");

            observer.unobserve(entry.target);
        });
    }, { rootMargin: "0px 0px -8% 0px" });

    const collect = () => document
        .querySelectorAll("[data-grow]:not(.is-grown)")
        .forEach((element) => observer.observe(element));

    collect();

    new MutationObserver(collect).observe(document.body, { childList: true, subtree: true });

    document.documentElement.classList.add("aq-moves");
};

/**
 * Move `data-drift` pictures a little slower than the page, and tell the header how far down the page is and which way it is going.
 */
const watchScroll = () => {
    let isQueued = false;

    let lastY = window.scrollY;

    const update = () => {
        isQueued = false;

        const height = window.innerHeight;

        document.querySelectorAll("[data-drift]").forEach((element) => {
            const box = element.parentElement.getBoundingClientRect();

            if (box.bottom < -100 || box.top > height + 100) {
                return;
            }

            const offset = (box.top + box.height / 2 - height / 2) / height;

            element.style.transform = `translate3d(0, ${(offset * Number(element.dataset.drift)).toFixed(1)}px, 0) scale(1.14)`;
        });

        if (Math.abs(window.scrollY - lastY) > 3) {
            document.documentElement.style.setProperty("--aq-face", window.scrollY < lastY ? -1 : 1);

            lastY = window.scrollY;
        }

        const distance = document.documentElement.scrollHeight - height;

        document.documentElement.style.setProperty("--aq-read", distance > 0 ? (window.scrollY / distance).toFixed(4) : 0);
    };

    const queue = () => {
        if (isQueued) {
            return;
        }

        isQueued = true;

        requestAnimationFrame(update);
    };

    window.addEventListener("scroll", queue, { passive: true });

    window.addEventListener("resize", queue);

    update();
};

export default {
    install(app) {
        app.config.globalProperties.$motion = {
            prefersStillness,

            /**
             * Send a copy of a product's picture to the cart in the header.
             */
            flyToCart(picture) {
                const cart = document.querySelector("[data-cart-target]");

                if (
                    ! picture
                    || ! cart
                    || prefersStillness()
                ) {
                    return;
                }

                const from = picture.getBoundingClientRect();

                const to = cart.getBoundingClientRect();

                const flyer = picture.cloneNode();

                flyer.className = "aq-flyer";

                flyer.removeAttribute("data-grow");

                Object.assign(flyer.style, {
                    left: `${from.left}px`,
                    top: `${from.top}px`,
                    width: `${from.width}px`,
                    height: `${from.height}px`,
                    transform: "none",
                });

                document.body.appendChild(flyer);

                const x = to.left + to.width / 2 - from.left - from.width / 2;

                const y = Math.max(to.top, 12) + to.height / 2 - from.top - from.height / 2;

                flyer.animate([
                    { transform: "none", opacity: 1 },
                    { transform: `translate(${x * 0.45}px, ${y * 0.6 - 80}px) scale(.5)`, opacity: 1, offset: 0.55 },
                    { transform: `translate(${x}px, ${y}px) scale(.06)`, opacity: 0.4 },
                ], { duration: 780, easing: "cubic-bezier(.4, 0, .3, 1)" }).onfinish = () => flyer.remove();
            },

            /**
             * Mark the picture that should stay on screen while the product page opens.
             */
            keepPicture(picture) {
                document.querySelectorAll("[data-kept-picture]").forEach((element) => {
                    element.style.viewTransitionName = "";
                });

                if (picture) {
                    picture.dataset.keptPicture = "";

                    picture.style.viewTransitionName = "product-picture";
                }
            },
        };

        const start = () => {
            if (prefersStillness()) {
                return;
            }

            watchGrowth();

            watchScroll();
        };

        window.addEventListener("load", start, { once: true });
    },
};
