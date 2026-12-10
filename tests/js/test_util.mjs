import assert from 'node:assert';
import { formatNumber, deriveStats, crossedMala, shouldSyncOnMala } from '../../util.js';

assert.equal(formatNumber(1234, false), '1,234');
assert.equal(formatNumber(1200, true), '1.2K');
assert.equal(formatNumber(2000, true), '2K');       // drop .0
assert.equal(formatNumber(999, true), '999');       // below 1000, no K
// English short scale: K / M / B
assert.equal(formatNumber(1500000, true, 'en'), '1.5M');
assert.equal(formatNumber(2000000000, true, 'en'), '2B');
// Hindi Indian scale: K / L (lakh) / Cr (crore)
assert.equal(formatNumber(150000, true, 'hi'), '1.5L');
assert.equal(formatNumber(12000000, true, 'hi'), '1.2Cr');
assert.equal(formatNumber(500000, false, 'hi'), '5,00,000');  // Indian grouping

assert.deepEqual(deriveStats(0), {total:0, malas:0, current:0});
assert.deepEqual(deriveStats(108), {total:108, malas:1, current:0});
assert.deepEqual(deriveStats(250), {total:250, malas:2, current:34});

assert.equal(crossedMala(107, 108), true);
assert.equal(crossedMala(108, 109), false);
assert.equal(crossedMala(50, 60), false);

assert.equal(shouldSyncOnMala(107, 108, 120000), true);   // crossed + >100s
assert.equal(shouldSyncOnMala(107, 108, 50000), false);   // crossed but <100s -> defer
assert.equal(shouldSyncOnMala(60, 70, 999999), false);    // no cross
import { dayDiff, requiredPerDay, heatGrid } from '../../util.js';
assert.equal(dayDiff('2026-12-10', '2026-12-15'), 5);
assert.equal(dayDiff('2026-12-10', '2026-12-09'), -1);
assert.equal(requiredPerDay(1000, 400, 6), 100);   // ceil(600/6)
assert.equal(requiredPerDay(1000, 1000, 3), 0);    // done
assert.equal(requiredPerDay(1000, 400, 0), 0);     // no days left
const g = heatGrid(2026, { '2026-01-01': 108, '2026-12-31': 500 });
assert.equal(g.length, 53 * 7);
assert.equal(g.filter(c => c.lv >= 0).length, 365);
assert.equal(g.find(c => c.date === '2026-01-01').lv, 2);
assert.equal(g.find(c => c.date === '2026-12-31').lv, 4);
console.log('test_util OK');
