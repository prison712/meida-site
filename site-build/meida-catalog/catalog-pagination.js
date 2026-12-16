(function (root, factory) {
  const api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  root.MCCatalogPagination = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  function paginate(rows, requestedPage, perPage) {
    const size = Math.max(1, Number(perPage) || 12);
    const pageCount = Math.max(1, Math.ceil(rows.length / size));
    const page = Math.min(pageCount, Math.max(1, Number(requestedPage) || 1));
    const start = (page - 1) * size;
    const end = Math.min(rows.length, start + size);
    return { page, pageCount, start, end, items: rows.slice(start, end) };
  }

  function pageItems(current, total) {
    if (total <= 5) return Array.from({ length: total }, (_, index) => index + 1);
    let keep;
    if (current <= 3) keep = new Set([1, 2, 3, total]);
    else if (current >= total - 2) keep = new Set([1, total - 2, total - 1, total]);
    else keep = new Set([1, current - 2, current - 1, current, current + 1, total]);
    const pages = [...keep].filter(page => page >= 1 && page <= total).sort((a, b) => a - b);
    const result = [];
    pages.forEach((page, index) => {
      if (index && page - pages[index - 1] > 1) result.push('ellipsis');
      result.push(page);
    });
    return result;
  }

  return { paginate, pageItems };
});
