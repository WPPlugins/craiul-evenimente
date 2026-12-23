/**
 * Săgețile caruselului de evenimente (CR-666). Fără dependențe: derulează banda
 * cu câte un card și ascunde săgeata de la capăt. Fără JS, banda tot se
 * derulează (degetul, trackpad-ul, rotița cu Shift).
 */
(function () {
  'use strict';

  function setup(carousel) {
    var track = carousel.querySelector('.crl-track');
    var prev = carousel.querySelector('.crl-nav--prev');
    var next = carousel.querySelector('.crl-nav--next');
    if (!track || !prev || !next) {
      return;
    }

    function step() {
      var card = track.querySelector('.crl-card');
      var gap = parseInt(window.getComputedStyle(track).columnGap, 10) || 12;
      return card ? card.getBoundingClientRect().width + gap : track.clientWidth;
    }

    // Toleranța: scroll-snap aliniază primul card cu marginea interioară a
    // benzii, deci la început scrollLeft e câțiva pixeli, nu 0.
    var EDGE = 4;

    function update() {
      var end = track.scrollWidth - track.clientWidth;
      prev.hidden = end <= EDGE || track.scrollLeft <= EDGE;
      next.hidden = end <= EDGE || track.scrollLeft >= end - EDGE;
    }

    prev.addEventListener('click', function () {
      track.scrollBy({ left: -step(), behavior: 'smooth' });
    });
    next.addEventListener('click', function () {
      track.scrollBy({ left: step(), behavior: 'smooth' });
    });
    track.addEventListener(
      'scroll',
      function () {
        window.requestAnimationFrame(update);
      },
      { passive: true },
    );
    window.addEventListener('resize', update);
    update();
  }

  document.querySelectorAll('[data-crl-carousel]').forEach(setup);
})();
