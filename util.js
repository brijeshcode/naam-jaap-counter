export function formatNumber(n, useK, lang = 'en') {
  n = Number(n) || 0;
  if (useK) {
    // Hindi uses the Indian scale (thousand/lakh/crore); English the short scale.
    const units = lang === 'hi'
      ? [[1e7, 'Cr'], [1e5, 'L'], [1e3, 'K']]
      : [[1e9, 'B'], [1e6, 'M'], [1e3, 'K']];
    const a = Math.abs(n);
    for (const [threshold, suffix] of units) {
      if (a >= threshold) return (n / threshold).toFixed(1).replace(/\.0$/, '') + suffix;
    }
  }
  // Full number: Indian digit grouping (5,00,000) in both languages.
  return new Intl.NumberFormat('en-IN').format(n);
}
export function deriveStats(total) {
  total = Number(total) || 0;
  return { total, malas: Math.floor(total / 108), current: total % 108 };
}
export function crossedMala(prev, next) {
  return Math.floor(next / 108) > Math.floor(prev / 108);
}
export function shouldSyncOnMala(prev, next, msSinceLastSync) {
  return crossedMala(prev, next) && msSinceLastSync >= 100000;
}
// Build the push payload {day: count} for every dirty day, excluding zero counts.
export function dirtyPayload(days, dirty) {
  const out = {};
  for (const k of Object.keys(dirty)) {
    const v = Number(days[k] || 0);
    if (v > 0) out[k] = v;
  }
  return out;
}
export function dayDiff(from, to) {
  return Math.round((Date.parse(to + 'T00:00:00Z') - Date.parse(from + 'T00:00:00Z')) / 864e5);
}
export function requiredPerDay(target, total, daysLeft) {
  const left = target - total;
  return left > 0 && daysLeft > 0 ? Math.ceil(left / daysLeft) : 0;
}
// 53 week-columns x 7 day-rows, column-major. lv: -1 outside the year, 0 empty, 1-4 intensity.
export function heatGrid(year, map) {
  const jan1 = Date.UTC(year, 0, 1), startDow = new Date(jan1).getUTCDay();
  const cells = [];
  for (let w = 0; w < 53; w++) for (let d = 0; d < 7; d++) {
    const dt = new Date(jan1 + (w * 7 + d - startDow) * 864e5);
    if (dt.getUTCFullYear() !== year) { cells.push({ date: '', count: 0, lv: -1 }); continue; }
    const date = dt.toISOString().slice(0, 10), count = Number(map[date] || 0);
    cells.push({ date, count, lv: count <= 0 ? 0 : count < 108 ? 1 : count < 216 ? 2 : count < 432 ? 3 : 4 });
  }
  return cells;
}
// Soft tick per count; bell (decaying sine partials) on mala completion.
export function chime(ctx, kind) {
  const t0 = ctx.currentTime;
  const tone = (freq, peak, dur) => {
    const o = ctx.createOscillator(), g = ctx.createGain();
    o.frequency.value = freq;
    g.gain.setValueAtTime(0.0001, t0);
    g.gain.exponentialRampToValueAtTime(peak, t0 + 0.004);
    g.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
    o.connect(g).connect(ctx.destination);
    o.start(t0); o.stop(t0 + dur + 0.05);
  };
  if (kind === 'bell') [[523.25, 0.3], [1046.5, 0.15], [1569.8, 0.08], [2093, 0.04]].forEach(([f, p]) => tone(f, p, 1.8));
  else tone(1400, 0.1, 0.03);
}
// Browser global fallback so the Alpine inline script can use these without importing.
if (typeof window !== 'undefined') {
  window.NJUtil = { formatNumber, deriveStats, crossedMala, shouldSyncOnMala, dirtyPayload, dayDiff, requiredPerDay, heatGrid, chime };
}
