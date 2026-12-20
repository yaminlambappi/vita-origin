// Keep reading order and layout intact. Only animate elements as they enter.
export function mountArrivals() {
    if (!('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        for (const {target, isIntersecting} of entries) {
            if (target.matches('[data-moving-art], [data-thread-study]')) {
                target.classList.toggle('art-in-view', isIntersecting);
            } else if (isIntersecting) {
                target.classList.add('has-arrived');
                observer.unobserve(target);
            }
        }
    }, {threshold: 0.08});

    document.querySelectorAll([
        '#main :is(h1, .works-head, .reasons-head, .method-head, .section-intro)',
        '#main :is(.exhibit-plate, .journal-plate, .offer-catalog-item)',
        '[data-chapter-arrival]',
        '[data-moving-art], [data-thread-study]',
    ].join(',')).forEach((element) => observer.observe(element));
}
