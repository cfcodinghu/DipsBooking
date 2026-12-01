// SPDX-License-Identifier: AGPL-3.0-only
// Progressive enhancement only: the page works fully without this file.
(function () {
  'use strict';

  // "Open now" line, computed in the salon's time zone.
  var status = document.querySelector('[data-open-hours]');
  if (status && window.Intl) {
    try {
      var data = JSON.parse(status.getAttribute('data-open-hours'));
      var parts = new Intl.DateTimeFormat('en-GB', {
        timeZone: data.tz, weekday: 'long', hour: '2-digit', minute: '2-digit', hour12: false
      }).formatToParts(new Date());
      var get = function (type) {
        for (var i = 0; i < parts.length; i++) if (parts[i].type === type) return parts[i].value;
        return '';
      };
      var day = get('weekday').toLowerCase();
      var now = get('hour').replace('24', '00') + ':' + get('minute');
      var today = data.hours.filter(function (h) { return h.day === day; })[0];
      var trim = function (t) { return t.replace(/^0/, ''); };
      if (today && now >= today.open && now < today.close) {
        status.textContent = 'Most nyitva, ' + trim(today.close) + '-ig';
      } else if (today && now < today.open) {
        status.textContent = 'Ma ' + trim(today.open) + '-kor nyitunk';
        status.classList.add('is-closed');
      } else {
        status.textContent = 'Most zárva – online most is foglalhat';
        status.classList.add('is-closed');
      }
      status.hidden = false;
    } catch (e) { /* leave the line hidden */ }
  }

  // Mobile booking bar: hidden while the hero's own booking button is on screen.
  var bar = document.querySelector('[data-mobile-bar]');
  var cta = document.querySelector('[data-hero-cta]');
  if (bar && cta && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      bar.classList.toggle('is-hidden', entries[0].isIntersecting);
    }).observe(cta);
  }
})();
