const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const root = __dirname;
const widgets = fs.readFileSync(path.join(root, 'widgets.php'), 'utf8');
const css = fs.readFileSync(path.join(root, 'catalog.css'), 'utf8');
const plugin = fs.readFileSync(path.join(root, 'meida-catalog.php'), 'utf8');

test('product catalog renders the selected scene-led showroom structure', () => {
  assert.match(widgets, /data-mc-showroom/);
  assert.match(widgets, /data-mc-family-links/);
  assert.match(widgets, /data-mc-library-intro/);
  assert.match(widgets, /data-mc-library-layout/);
  assert.match(widgets, /data-mc-family-rail/);
  assert.match(widgets, /data-mc-project-cta/);
});

test('the six reorganized material families are presented in the required order', () => {
  const expected = [
    'desk-chair',
    'high-school-bed',
    'university-bed',
    'steel-bunk-bed',
    'tables',
    'coat-racks',
  ];
  let cursor = -1;
  for (const slug of expected) {
    const next = widgets.indexOf(`'${slug}'`, cursor + 1);
    assert.ok(next > cursor, `${slug} is missing or out of order`);
    cursor = next;
  }
});

test('product cards support a main image, scene reveal and concise specifications', () => {
  assert.match(widgets, /mc-product-photo/);
  assert.match(widgets, /mc-scene-photo/);
  assert.match(widgets, /data-mc-card-spec/);
});

test('showroom and library are responsive without changing the existing hero', () => {
  assert.match(css, /#mc-categories\s*\{[^}]*display:none!important/s);
  assert.match(css, /data-mc-library-layout[^}]*grid-template-columns:220px minmax\(0,1fr\)/s);
  assert.match(css, /@media\(max-width:1024px\)[\s\S]*data-mc-library-layout/s);
  assert.match(css, /@media\(max-width:767px\)[\s\S]*data-mc-showroom/s);
});

test('plugin assets are cache-busted for the rebuilt product center', () => {
  assert.match(plugin, /Version:\s*2\.0\.1/);
  assert.match(plugin, /catalog\.css',array\(\),'2\.0\.1'/);
  assert.match(plugin, /catalog\.js',array\('mc-catalog-pagination'\),'2\.0\.1'/);
});
