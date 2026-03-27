(function() {
  'use strict';

  function clamp(n, min, max) {
    return Math.max(min, Math.min(max, n));
  }

  function createPageItem(page, label, isActive, isDisabled) {
    var li = document.createElement('li');
    li.className = 'page-item' + (isActive ? ' active' : '') + (isDisabled ? ' disabled' : '');
    var a = document.createElement('a');
    a.className = 'page-link';
    a.href = '#';
    a.innerHTML = label;
    a.setAttribute('data-page', String(page));
    li.appendChild(a);
    return li;
  }

  function renderPagination(containerEl, opts) {
    var page = Number(opts.page) || 1;
    var pageSize = Number(opts.pageSize) || 9;
    var totalItems = typeof opts.totalItems === 'number' ? opts.totalItems : undefined;
    var totalPages = typeof opts.totalPages === 'number' ? opts.totalPages : undefined;
    var showFirstLast = opts.showFirstLast === true;
    var windowSize = Number(opts.windowSize || 1);

    if (typeof totalPages !== 'number' && typeof totalItems === 'number') {
      totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
    }

    if (typeof totalPages !== 'number' || totalPages < 1) {
      containerEl.innerHTML = '';
      return;
    }

    page = clamp(page, 1, totalPages);
    containerEl.innerHTML = '';

    // First
    if (showFirstLast) {
      containerEl.appendChild(createPageItem(1, '<i class="fas fa-angle-double-left"></i>', false, page === 1));
    }
    // Prev
    containerEl.appendChild(createPageItem(page - 1, '<i class="fas fa-chevron-left"></i>', false, page === 1));

    // Page numbers with ellipses
    // If windowSize is 0, we only show current page
    if (windowSize === 0) {
        containerEl.appendChild(createPageItem(page, String(page), true, false));
    } else {
        var start = Math.max(1, page - windowSize);
        var end = Math.min(totalPages, page + windowSize);

        if (start > 1) {
            containerEl.appendChild(createPageItem(1, '1', page === 1, false));
            if (start > 2) {
                var ellipsisPrev = document.createElement('li');
                ellipsisPrev.className = 'page-item disabled';
                ellipsisPrev.innerHTML = '<span class="page-link">…</span>';
                containerEl.appendChild(ellipsisPrev);
            }
        }

        for (var i = start; i <= end; i++) {
            containerEl.appendChild(createPageItem(i, String(i), page === i, false));
        }

        if (end < totalPages) {
            if (end < totalPages - 1) {
                var ellipsisNext = document.createElement('li');
                ellipsisNext.className = 'page-item disabled';
                ellipsisNext.innerHTML = '<span class="page-link">…</span>';
                containerEl.appendChild(ellipsisNext);
            }
            containerEl.appendChild(createPageItem(totalPages, String(totalPages), page === totalPages, false));
        }
    }

    // Next
    containerEl.appendChild(createPageItem(page + 1, '<i class="fas fa-chevron-right"></i>', false, page === totalPages));
    // Last
    if (showFirstLast) {
      containerEl.appendChild(createPageItem(totalPages, '<i class="fas fa-angle-double-right"></i>', false, page === totalPages));
    }

    // Click handling
    containerEl.querySelectorAll('a.page-link').forEach(function(a) {
      a.addEventListener('click', function(e) {
        e.preventDefault();
        var li = a.parentElement;
        if (li && li.classList.contains('disabled')) return;
        var nextPage = parseInt(a.getAttribute('data-page'), 10);
        if (!isFinite(nextPage)) return;
        if (typeof opts.onPageChange === 'function') {
          opts.onPageChange(nextPage);
        }
      });
    });
  }

  function updateRange(rangeEl, page, pageSize, totalItems) {
    if (!rangeEl) return;
    if (typeof totalItems !== 'number' || totalItems < 0) {
      rangeEl.textContent = '';
      return;
    }
    var start = totalItems === 0 ? 0 : ((page - 1) * pageSize) + 1;
    var end = Math.min(page * pageSize, totalItems);
    rangeEl.textContent = start + ' - ' + end + ' of ' + totalItems;
  }

  window.Paginator = function(containerSelector, options) {
    var containerEl = typeof containerSelector === 'string'
      ? document.querySelector(containerSelector)
      : containerSelector;
    if (!containerEl) return;
    renderPagination(containerEl, options || {});
    return {
      update: function(opts) { renderPagination(containerEl, Object.assign({}, options, opts)); },
      updateRange: function(rangeSelector, page, pageSize, totalItems) {
        var rangeEl = typeof rangeSelector === 'string' ? document.querySelector(rangeSelector) : rangeSelector;
        updateRange(rangeEl, page, pageSize, totalItems);
      }
    };
  };
})();