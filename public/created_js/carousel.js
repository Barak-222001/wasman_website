document.addEventListener('DOMContentLoaded', () => {
    const element = document.querySelector('.hero-banner .hero-swiper');
    if (!element || typeof Swiper === 'undefined') return;
    const count = element.querySelectorAll('.swiper-wrapper > .swiper-slide').length;
    if (count < 2) return;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const navigation = {
        nextEl: element.querySelector('.swiper-button-next'),
        prevEl: element.querySelector('.swiper-button-prev'),
    };
    const pager = element.querySelector('.swiper-pagination');
    new Swiper(element, {
        slidesPerView: 1,
        slidesPerGroup: 1,
        spaceBetween: 0,
        centeredSlides: false,
        speed: reducedMotion ? 0 : 750,
        loop: count >= 3,
        rewind: count === 2,
        loopAdditionalSlides: count >= 3 ? Math.min(2, count) : 0,
        watchOverflow: true,
        allowTouchMove: true,
        grabCursor: true,
        observer: false,
        observeParents: false,
        resizeObserver: true,
        autoplay: reducedMotion ? false : { delay: 6000, disableOnInteraction: false, pauseOnMouseEnter: true },
        navigation,
        pagination: pager ? { el: pager, clickable: true } : undefined,
        a11y: { enabled: true },
    });
});
