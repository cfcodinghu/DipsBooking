// SPDX-License-Identifier: AGPL-3.0-only
// Formatting and validation helpers for the hairdresser website template.

export const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
export const DAY_NAMES_HU = ['Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat', 'Vasárnap'];
const SCHEMA_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

const NBSP = ' ';

/** Escape text for HTML element content and double-quoted attributes. */
export function esc(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

/** 9500 → "9 500 Ft" (non-breaking spaces, Hungarian grouping). */
export function formatPrice(amount, currency) {
  const grouped = String(Math.round(amount)).replace(/\B(?=(\d{3})+(?!\d))/g, NBSP);
  if (currency === 'HUF') return `${grouped}${NBSP}Ft`;
  if (currency === 'EUR') return `${grouped}${NBSP}€`;
  return `${grouped}${NBSP}${currency}`;
}

/** 90 → "1 óra 30 perc". */
export function formatDuration(minutes) {
  const hours = Math.floor(minutes / 60);
  const rest = minutes % 60;
  const parts = [];
  if (hours > 0) parts.push(`${hours}${NBSP}óra`);
  if (rest > 0) parts.push(`${rest}${NBSP}perc`);
  return parts.join(' ');
}

/** "09:00" → "9:00". */
export function formatTime(time) {
  return time.replace(/^0(\d)/, '$1');
}

/** ISO 8601 duration for schema.org: 90 → "PT1H30M". */
export function isoDuration(minutes) {
  const hours = Math.floor(minutes / 60);
  const rest = minutes % 60;
  return `PT${hours ? `${hours}H` : ''}${rest || !hours ? `${rest}M` : ''}`;
}

/**
 * Group days with identical hours into display rows, in week order.
 * Days missing from the config are closed.
 * @returns {{label: string, value: string, closed: boolean}[]}
 */
export function groupHours(hours) {
  const byDay = new Map(hours.map((entry) => [entry.day, entry]));
  const rows = [];
  for (let i = 0; i < DAYS.length; i++) {
    const entry = byDay.get(DAYS[i]);
    const value = entry ? `${formatTime(entry.open)}–${formatTime(entry.close)}` : 'Zárva';
    const last = rows[rows.length - 1];
    if (last && last.value === value && last.end === i - 1) {
      last.end = i;
    } else {
      rows.push({ start: i, end: i, value, closed: !entry });
    }
  }
  return rows.map((row) => ({
    label: row.start === row.end
      ? DAY_NAMES_HU[row.start]
      : `${DAY_NAMES_HU[row.start]}${row.end - row.start > 1 ? '–' : ', '}${DAY_NAMES_HU[row.end].toLowerCase()}`,
    value: row.value,
    closed: row.closed,
  }));
}

export function schemaOpeningHours(hours) {
  return hours.map((entry) => ({
    '@type': 'OpeningHoursSpecification',
    dayOfWeek: SCHEMA_DAYS[DAYS.indexOf(entry.day)],
    opens: entry.open,
    closes: entry.close,
  }));
}

function luminance(hex) {
  const channels = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
    .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}

/** WCAG 2 contrast ratio of two #RRGGBB colors. */
export function contrast(a, b) {
  const [light, dark] = [luminance(a), luminance(b)].sort((x, y) => y - x);
  return (light + 0.05) / (dark + 0.05);
}

/** Booking page URL → embed script URL: https://host/book/slug → https://host/embed/slug.js */
export function embedScriptUrl(bookingUrl) {
  const url = new URL(bookingUrl);
  const match = url.pathname.match(/^\/book\/([a-z0-9]+(?:-[a-z0-9]+)*)\/?$/);
  if (!match) return null;
  return `${url.origin}/embed/${match[1]}.js`;
}

/**
 * Validate the site config. Returns a list of human-readable problems
 * (empty when the config is usable).
 */
export function validateConfig(config) {
  const problems = [];
  const need = (path, ok, message) => { if (!ok) problems.push(`${path}: ${message}`); };
  const isText = (value) => typeof value === 'string' && value.trim() !== '';
  const isHex = (value) => typeof value === 'string' && /^#[0-9a-fA-F]{6}$/.test(value);
  const isTime = (value) => typeof value === 'string' && /^([01]\d|2[0-3]):[0-5]\d$/.test(value);

  for (const key of ['name', 'slogan', 'description', 'booking_url']) need(key, isText(config[key]), 'kötelező szöveg');
  try {
    const url = new URL(config.booking_url);
    need('booking_url', ['http:', 'https:'].includes(url.protocol), 'http(s) cím kell');
  } catch {
    need('booking_url', false, 'érvénytelen URL');
  }
  if (config.site_url) {
    try { new URL(config.site_url); } catch { need('site_url', false, 'érvénytelen URL (vagy hagyja üresen)'); }
  }
  need('embed', typeof config.embed === 'boolean', 'true vagy false');
  if (config.embed === true && isText(config.booking_url)) {
    let script = null;
    try { script = embedScriptUrl(config.booking_url); } catch { /* reported above */ }
    need('embed', script !== null, 'a booking_url nem …/book/<slug> alakú, a beágyazó szkript címe nem képezhető');
  }

  const colors = config.colors ?? {};
  for (const key of ['brand', 'brand_text', 'accent', 'background', 'surface', 'text', 'muted']) {
    need(`colors.${key}`, isHex(colors[key]), '#RRGGBB alakú szín kell');
  }
  if (problems.length === 0) {
    const pairs = [
      ['brand_text', 'brand', 'gombszöveg a márkaszínen'],
      ['text', 'background', 'szöveg a háttéren'],
      ['muted', 'background', 'halvány szöveg a háttéren'],
      ['text', 'surface', 'szöveg a kártyákon'],
      ['brand', 'background', 'márkaszínű link a háttéren'],
    ];
    for (const [fg, bg, label] of pairs) {
      const ratio = contrast(colors[fg], colors[bg]);
      need(`colors.${fg}/${bg}`, ratio >= 4.5, `${label}: kontraszt ${ratio.toFixed(2)}:1, legalább 4.5:1 kell`);
    }
  }

  need('services', Array.isArray(config.services) && config.services.length > 0, 'legalább egy szolgáltatás kell');
  (config.services ?? []).forEach((service, i) => {
    need(`services[${i}].name`, isText(service.name), 'kötelező');
    need(`services[${i}].duration_minutes`, Number.isInteger(service.duration_minutes) && service.duration_minutes > 0, 'pozitív egész (perc)');
    need(`services[${i}].price`, Number.isInteger(service.price) && service.price >= 0, 'nemnegatív egész');
  });
  (config.team ?? []).forEach((member, i) => {
    need(`team[${i}].name`, isText(member.name), 'kötelező');
  });
  need('hours', Array.isArray(config.hours), 'lista kell (a hiányzó nap zárva)');
  const seen = new Set();
  (config.hours ?? []).forEach((entry, i) => {
    need(`hours[${i}].day`, DAYS.includes(entry.day) && !seen.has(entry.day), `egyedi nap kell: ${DAYS.join(', ')}`);
    seen.add(entry.day);
    need(`hours[${i}]`, isTime(entry.open) && isTime(entry.close) && entry.open < entry.close, 'open < close, ÓÓ:PP alakban');
  });
  const contact = config.contact ?? {};
  for (const key of ['street', 'postal_code', 'city', 'phone', 'email']) need(`contact.${key}`, isText(contact[key]), 'kötelező');
  for (const [path, image, alt] of [
    ['hero.image', config.hero?.image, config.hero?.image_alt],
    ['about.image', config.about?.image, config.about?.image_alt],
    ['logo', config.logo, config.name],
  ]) {
    if (image) need(`${path}_alt`, isText(alt), 'képhez alt szöveg kell');
  }
  return problems;
}
