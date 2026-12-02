// SPDX-License-Identifier: AGPL-3.0-only
// HTML for the one-page hairdresser website. Every text and value comes from
// the site config; this file only holds structure, fixed labels and decoration.

import {
  esc, formatDuration, formatPrice, groupHours, isoDuration, schemaOpeningHours,
} from './format.mjs';

const icon = (name) => {
  const paths = {
    calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    pin: '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1z"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    check: '<path d="m5 12 5 5 9-10"/>',
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
  };
  return `<svg class="icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">${paths[name]}</svg>`;
};

/** Decorative hero artwork, replaced by hero.image when the client has a photo. */
const heroArt = () => `<svg class="hero-art" viewBox="0 0 400 480" role="presentation" aria-hidden="true" focusable="false">
  <rect class="art-arch" x="40" y="20" width="320" height="440" rx="160"/>
  <circle class="art-accent" cx="320" cy="380" r="70"/>
  <circle class="art-dot" cx="90" cy="110" r="10"/>
  <g class="art-line" transform="translate(110 120)">
    <circle cx="50" cy="200" r="26"/>
    <circle cx="130" cy="200" r="26"/>
    <path d="M66 180 170 20M114 180 10 20"/>
    <circle cx="90" cy="118" r="4"/>
  </g>
  <g class="art-line art-comb" transform="rotate(-18 250 110)">
    <rect x="190" y="90" width="130" height="26" rx="6"/>
    <path d="M200 116v24M214 116v24M228 116v24M242 116v24M256 116v24M270 116v24M284 116v24M298 116v24M312 116v24"/>
  </g>
</svg>`;

/** Decorative about-section artwork. */
const aboutArt = () => `<svg class="about-art" viewBox="0 0 400 300" role="presentation" aria-hidden="true" focusable="false">
  <rect class="art-arch" x="0" y="0" width="400" height="300" rx="24"/>
  <path class="art-wave" d="M0 210c60-40 120-40 180 0s120 40 220-10v100H0z"/>
  <g class="art-line" transform="translate(150 60)">
    <path d="M50 0c-30 30-30 70 0 100s30 70 0 100"/>
    <path d="M90 0c-30 30-30 70 0 100s30 70 0 100"/>
  </g>
</svg>`;

const initials = (name) => name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('');

const image = (src, alt, className, { eager = false } = {}) => `<img class="${className}" src="${esc(src)}" alt="${esc(alt)}" ${
  eager ? 'fetchpriority="high"' : 'loading="lazy"'} decoding="async">`;

function jsonLd(config, absolute) {
  const prices = config.services.map((service) => service.price);
  const data = {
    '@context': 'https://schema.org',
    '@type': 'HairSalon',
    name: config.name,
    description: config.description,
    telephone: config.contact.phone,
    email: config.contact.email,
    address: {
      '@type': 'PostalAddress',
      streetAddress: config.contact.street,
      postalCode: config.contact.postal_code,
      addressLocality: config.contact.city,
      addressCountry: config.contact.country || 'HU',
    },
    openingHoursSpecification: schemaOpeningHours(config.hours),
    priceRange: `${formatPrice(Math.min(...prices), config.currency)} – ${formatPrice(Math.max(...prices), config.currency)}`,
    currenciesAccepted: config.currency,
    hasOfferCatalog: {
      '@type': 'OfferCatalog',
      name: 'Szolgáltatások',
      itemListElement: config.services.map((service) => ({
        '@type': 'Offer',
        price: service.price,
        priceCurrency: config.currency,
        itemOffered: {
          '@type': 'Service',
          name: service.name,
          description: service.description || undefined,
          duration: isoDuration(service.duration_minutes),
        },
      })),
    },
    potentialAction: {
      '@type': 'ReserveAction',
      target: { '@type': 'EntryPoint', urlTemplate: config.booking_url },
      name: 'Időpontfoglalás',
    },
  };
  if (config.site_url) data.url = config.site_url;
  if (config.logo && absolute(config.logo)) data.logo = absolute(config.logo);
  if (config.og_image && absolute(config.og_image)) data.image = absolute(config.og_image);
  if (config.contact.maps_url) data.hasMap = config.contact.maps_url;
  if (config.social?.length) data.sameAs = config.social.map((link) => link.url);
  // JSON inside <script>: escape "<" so no text can close the element.
  return JSON.stringify(data, null, 2).replaceAll('<', '\\u003c');
}

/**
 * @param {object} config  validated site config
 * @param {object} options
 * @param {(path: string|null|undefined) => string|null} options.asset  config image path → dist URL
 * @param {string|null} options.embedScript  widget script URL when embed is on
 * @param {number} options.year
 */
export function renderPage(config, { asset, embedScript, year }) {
  const c = config.contact;
  const booking = esc(config.booking_url);
  const bookingOrigin = new URL(config.booking_url).origin;
  const siteUrl = config.site_url ? config.site_url.replace(/\/?$/, '/') : null;
  const absolute = (path) => (siteUrl && asset(path) ? new URL(asset(path), siteUrl).href : null);
  const title = config.page_title || `${config.name} – fodrászat, ${c.city} | Időpontfoglalás`;
  const address = `${c.street}, ${c.postal_code} ${c.city}`;
  const mapsUrl = c.maps_url || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${config.name}, ${address}`)}`;
  const phoneHref = `tel:${c.phone.replace(/[^\d+]/g, '')}`;
  const hours = groupHours(config.hours);
  const shortHours = hours.filter((row) => !row.closed).map((row) => `${row.label}: ${row.value}`).join(' · ');

  // Content Security Policy for the static page. The embed widget needs the
  // platform origin for its script, config request and iframe, and injects a
  // <style> element and inline styles, hence 'unsafe-inline' only when embedded.
  const csp = [
    "default-src 'self'",
    "img-src 'self' data:",
    `style-src 'self'${embedScript ? " 'unsafe-inline'" : ''}`,
    `script-src 'self'${embedScript ? ` ${bookingOrigin}` : ''}`,
    `connect-src 'self'${embedScript ? ` ${bookingOrigin}` : ''}`,
    `frame-src ${embedScript ? bookingOrigin : "'none'"}`,
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'none'",
  ].join('; ');

  const nav = [
    ['#szolgaltatasok', 'Szolgáltatások'],
    ['#csapat', 'Csapat'],
    ['#rolunk', 'Rólunk'],
    ['#elerhetoseg', 'Elérhetőség'],
  ].filter(([href]) => href !== '#csapat' || config.team?.length);

  const logo = config.logo
    ? image(asset(config.logo), config.name, 'brand-logo', { eager: true })
    : `<span class="brand-mark" aria-hidden="true">${esc(initials(config.name))}</span>`;

  const heroVisual = config.hero?.image
    ? image(asset(config.hero.image), config.hero.image_alt, 'hero-photo', { eager: true })
    : heroArt();

  const services = config.services.map((service) => `
          <li class="service">
            <div class="service-body">
              <h3 class="service-name">${esc(service.name)}</h3>
              ${service.description ? `<p class="service-desc">${esc(service.description)}</p>` : ''}
              <p class="service-meta">
                <span class="service-duration">${icon('clock')}${esc(formatDuration(service.duration_minutes))}</span>
                <span class="service-price">${esc(formatPrice(service.price, config.currency))}</span>
              </p>
            </div>
            <a class="btn btn-outline service-book" href="${booking}" aria-label="Időpontfoglalás: ${esc(service.name)}">Időpontfoglalás</a>
          </li>`).join('');

  const team = (config.team ?? []).map((member) => `
          <li class="member">
            ${member.photo
              ? image(asset(member.photo), member.photo_alt || `${member.name} portréja`, 'member-photo')
              : `<span class="member-avatar" aria-hidden="true">${esc(initials(member.name))}</span>`}
            <h3 class="member-name">${esc(member.name)}</h3>
            ${member.title ? `<p class="member-title">${esc(member.title)}</p>` : ''}
            ${member.bio ? `<p class="member-bio">${esc(member.bio)}</p>` : ''}
          </li>`).join('');

  const about = config.about ?? {};
  const aboutVisual = about.image ? image(asset(about.image), about.image_alt, 'about-photo') : aboutArt();

  const hoursRows = hours.map((row) => `
                <tr${row.closed ? ' class="closed"' : ''}><th scope="row">${esc(row.label)}</th><td>${esc(row.value)}</td></tr>`).join('');

  const social = (config.social ?? []).map((link) => `<li><a href="${esc(link.url)}" rel="noopener">${esc(link.label)}</a></li>`).join('');

  const openData = esc(JSON.stringify({ tz: config.timezone || 'Europe/Budapest', hours: config.hours }));

  return `<!doctype html>
<html lang="${esc(config.lang || 'hu')}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>${esc(title)}</title>
  <meta name="description" content="${esc(config.description)}">
  <meta http-equiv="Content-Security-Policy" content="${esc(csp)}">
  <meta name="referrer" content="strict-origin-when-cross-origin">
  <meta name="theme-color" content="${esc(config.colors.brand)}">
  <meta name="format-detection" content="telephone=no">
${siteUrl ? `  <link rel="canonical" href="${esc(siteUrl)}">\n` : ''}  <meta property="og:type" content="website">
  <meta property="og:locale" content="hu_HU">
  <meta property="og:site_name" content="${esc(config.name)}">
  <meta property="og:title" content="${esc(title)}">
  <meta property="og:description" content="${esc(config.description)}">
${siteUrl ? `  <meta property="og:url" content="${esc(siteUrl)}">\n` : ''}${absolute(config.og_image) ? `  <meta property="og:image" content="${esc(absolute(config.og_image))}">\n  <meta property="og:image:alt" content="${esc(config.og_image_alt || config.name)}">\n` : ''}  <meta name="twitter:card" content="${absolute(config.og_image) ? 'summary_large_image' : 'summary'}">
  <link rel="icon" href="favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="styles.css">
  <script type="application/ld+json">
${jsonLd(config, absolute)}
  </script>
  <script src="main.js" defer></script>
${embedScript ? `  <script src="${esc(embedScript)}" defer></script>\n` : ''}</head>
<body${embedScript ? ' class="has-embed"' : ''}>
  <a class="skip-link" href="#main">Ugrás a tartalomra</a>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="#top">${logo}<span class="brand-name">${esc(config.name)}</span></a>
      <nav class="site-nav" aria-label="Oldalnavigáció">
        <ul>${nav.map(([href, label]) => `<li><a href="${href}">${label}</a></li>`).join('')}</ul>
      </nav>
      <a class="btn btn-primary btn-header" href="${booking}">Időpontfoglalás</a>
    </div>
  </header>

  <main id="main">
    <section class="hero" id="top" aria-labelledby="hero-title">
      <div class="container hero-inner">
        <div class="hero-text">
          <p class="eyebrow">Fodrászat · ${esc(c.city)}</p>
          <h1 id="hero-title">${esc(config.hero?.title || config.name)}</h1>
          <p class="lead">${esc(config.hero?.text || config.slogan)}</p>
          <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="${booking}" data-hero-cta>${icon('calendar')}Időpontfoglalás</a>
            <a class="btn btn-ghost btn-lg" href="#szolgaltatasok">Árak és szolgáltatások</a>
          </div>
          <ul class="hero-facts">
            <li>${icon('clock')}<span>${esc(shortHours)}</span></li>
            <li>${icon('pin')}<span>${esc(address)}</span></li>
          </ul>
          <p class="open-status" data-open-hours="${openData}" hidden></p>
        </div>
        <div class="hero-visual">${heroVisual}</div>
      </div>
    </section>

    <section class="section" id="szolgaltatasok" aria-labelledby="services-title">
      <div class="container">
        <div class="section-head">
          <h2 id="services-title">Szolgáltatások és árak</h2>
          ${config.services_intro ? `<p>${esc(config.services_intro)}</p>` : ''}
        </div>
        <ul class="service-list">${services}
        </ul>
        <p class="booking-hint">${icon('calendar')}<span>A foglalási oldalon kiválaszthatja a szolgáltatást, a munkatársat és a szabad időpontot. A visszaigazolást e-mailben küldjük.</span></p>
      </div>
    </section>
${team ? `
    <section class="section section-alt" id="csapat" aria-labelledby="team-title">
      <div class="container">
        <div class="section-head">
          <h2 id="team-title">A csapat</h2>
          ${config.team_intro ? `<p>${esc(config.team_intro)}</p>` : ''}
        </div>
        <ul class="team-list">${team}
        </ul>
      </div>
    </section>
` : ''}
    <section class="section" id="rolunk" aria-labelledby="about-title">
      <div class="container about-inner">
        <div class="about-text">
          <h2 id="about-title">${esc(about.title || 'Rólunk')}</h2>
          ${(about.paragraphs ?? []).map((text) => `<p>${esc(text)}</p>`).join('\n          ')}
          ${about.highlights?.length ? `<ul class="highlights">${about.highlights.map((text) => `<li>${icon('check')}<span>${esc(text)}</span></li>`).join('')}</ul>` : ''}
        </div>
        <div class="about-visual">${aboutVisual}</div>
      </div>
    </section>

    <section class="section section-alt" id="elerhetoseg" aria-labelledby="contact-title">
      <div class="container">
        <div class="section-head">
          <h2 id="contact-title">Nyitvatartás és elérhetőség</h2>
        </div>
        <div class="contact-grid">
          <div class="card">
            <h3>${icon('clock')}Nyitvatartás</h3>
            <table class="hours">
              <caption class="sr-only">Nyitvatartás napok szerint</caption>
              <tbody>${hoursRows}
              </tbody>
            </table>
            ${config.hours_note ? `<p class="note">${esc(config.hours_note)}</p>` : ''}
          </div>
          <div class="card">
            <h3>${icon('pin')}Elérhetőség</h3>
            <address>
              <ul class="contact-list">
                <li><a href="${esc(mapsUrl)}" rel="noopener">${icon('pin')}<span>${esc(address)}<small>Útvonal a térképen</small></span></a></li>
                <li><a href="${esc(phoneHref)}">${icon('phone')}<span>${esc(c.phone)}</span></a></li>
                <li><a href="mailto:${esc(c.email)}">${icon('mail')}<span>${esc(c.email)}</span></a></li>
              </ul>
            </address>
            ${c.directions ? `<p class="note">${esc(c.directions)}</p>` : ''}
          </div>
        </div>
        <div class="cta-band">
          <div>
            <h3>Foglaljon időpontot online</h3>
            <p>Csak a valóban szabad időpontokat látja, a foglalás pár kattintás.</p>
          </div>
          <a class="btn btn-light btn-lg" href="${booking}">${icon('calendar')}Időpontfoglalás</a>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <div>
        <p class="footer-name">${esc(config.name)}</p>
        <p>${esc(address)}<br><a href="${esc(phoneHref)}">${esc(c.phone)}</a> · <a href="mailto:${esc(c.email)}">${esc(c.email)}</a></p>
      </div>
      <nav aria-label="Lábléc">
        <ul class="footer-links">
          <li><a href="${booking}">Időpontfoglalás</a></li>
          ${config.privacy_url ? `<li><a href="${esc(config.privacy_url)}">Adatkezelési tájékoztató</a></li>` : ''}
          ${social}
        </ul>
      </nav>
      <p class="footer-small">© ${year} ${esc(config.name)}${config.footer_note ? ` · ${esc(config.footer_note)}` : ''}</p>
    </div>
  </footer>
${embedScript ? '' : `
  <div class="mobile-bar" data-mobile-bar>
    <a class="btn btn-primary" href="${booking}">${icon('calendar')}Időpontfoglalás</a>
    <a class="btn btn-call" href="${esc(phoneHref)}" aria-label="Hívás: ${esc(c.phone)}">${icon('phone')}</a>
  </div>
`}</body>
</html>
`;
}

/** SVG favicon: the brand monogram. */
export function renderFavicon(config) {
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="${esc(config.colors.brand)}"/><text x="32" y="41" text-anchor="middle" font-family="Georgia, serif" font-size="26" fill="${esc(config.colors.brand_text)}">${esc(initials(config.name))}</text></svg>\n`;
}
