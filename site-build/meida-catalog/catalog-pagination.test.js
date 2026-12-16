const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const root = __dirname;
const helperPath = path.join(root, 'catalog-pagination.js');
const pagination = fs.existsSync(helperPath) ? require(helperPath) : {};

test('paginate returns the requested page and clamps out-of-range pages', () => {
  assert.equal(typeof pagination.paginate, 'function');
  const rows = Array.from({ length: 25 }, (_, index) => index + 1);
  assert.deepEqual(pagination.paginate(rows, 2, 12), {
    page: 2,
    pageCount: 3,
    start: 12,
    end: 24,
    items: rows.slice(12, 24),
  });
  assert.equal(pagination.paginate(rows, 99, 12).page, 3);
  assert.equal(pagination.paginate([], 3, 12).page, 1);
});

test('pageItems keeps first, last and nearby pages compact', () => {
  assert.equal(typeof pagination.pageItems, 'function');
  assert.deepEqual(pagination.pageItems(1, 8), [1, 2, 3, 'ellipsis', 8]);
  assert.deepEqual(pagination.pageItems(4, 8), [1, 2, 3, 4, 5, 'ellipsis', 8]);
  assert.deepEqual(pagination.pageItems(8, 8), [1, 'ellipsis', 6, 7, 8]);
});

test('catalog markup uses numbered pagination instead of Load More', () => {
  const widgets = fs.readFileSync(path.join(root, 'widgets.php'), 'utf8');
  assert.match(widgets, /data-mc-pagination/);
  assert.doesNotMatch(widgets, /data-mc-more>Load More/);
});

test('product grid matches the three-column square-image reference layout', () => {
  const css = fs.readFileSync(path.join(root, 'catalog.css'), 'utf8');
  assert.match(css, /#mc-catalog-products\s+\[data-mc-grid\][^{]*\{[^}]*grid-template-columns:repeat\(3,/s);
  assert.match(css, /#mc-catalog-products\s+\[data-mc-card-image\][^{]*\{[^}]*aspect-ratio:1\/1/s);
  assert.match(css, /data-categories\*="high-school-bed"/);
});
