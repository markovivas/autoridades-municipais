(function () {
  'use strict';

  function closeAllEmailTooltips(root, except) {
    var openItems = root.querySelectorAll('.lam-email.is-open');
    Array.prototype.forEach.call(openItems, function (item) {
      if (except && item === except) return;
      item.classList.remove('is-open');
      var btn = item.querySelector('.lam-email__trigger');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function init(root) {
    if (!root || root.dataset.lamReady === '1') return;
    root.dataset.lamReady = '1';

    var filterButtons = Array.prototype.slice.call(
      root.querySelectorAll('[data-lam-filter]')
    );
    var sections = Array.prototype.slice.call(
      root.querySelectorAll('[data-lam-category]')
    );

    function setActiveFilter(filter) {
      filterButtons.forEach(function (btn) {
        var isActive = btn.getAttribute('data-lam-filter') === filter;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });

      sections.forEach(function (section) {
        var match = filter === 'all' || section.getAttribute('data-lam-category') === filter;
        section.hidden = !match;
        section.style.display = match ? '' : 'none';
      });
    }

    filterButtons.forEach(function (btn) {
      btn.setAttribute('aria-pressed', btn.classList.contains('is-active') ? 'true' : 'false');
      btn.addEventListener('click', function () {
        var filter = btn.getAttribute('data-lam-filter') || 'all';
        setActiveFilter(filter);
      });
    });

    // Email tooltip toggle (for touch/click)
    root.addEventListener('click', function (e) {
      var trigger = e.target.closest('.lam-email__trigger');
      if (trigger && root.contains(trigger)) {
        e.preventDefault();
        e.stopPropagation();
        var wrapper = trigger.closest('.lam-email');
        if (!wrapper) return;
        var isOpen = wrapper.classList.contains('is-open');
        closeAllEmailTooltips(root, wrapper);
        wrapper.classList.toggle('is-open', !isOpen);
        trigger.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
        return;
      }

      // Click inside tooltip link should work normally.
      if (e.target.closest('.lam-email__tooltip')) {
        return;
      }

      closeAllEmailTooltips(root);
    });

    document.addEventListener('click', function (e) {
      if (!root.contains(e.target)) {
        closeAllEmailTooltips(root);
      }
    });

    root.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' || e.key === 'Esc') {
        closeAllEmailTooltips(root);
      }
    });

    // CSV export (exports all rows)
    var csvBtn = root.querySelector('[data-lam-export="csv"]');
    if (csvBtn) {
      csvBtn.addEventListener('click', function () {
        var rows = [];
        rows.push(['categoria', 'instituicao', 'cargo', 'autoridade', 'telefone', 'email']);

        sections.forEach(function (section) {
          var titleEl = section.querySelector('.lam-section__title');
          var categoria = titleEl ? titleEl.textContent.trim() : '';
          var trs = section.querySelectorAll('tbody tr');
          Array.prototype.forEach.call(trs, function (tr) {
            var cells = tr.querySelectorAll('td');
            if (cells.length < 5) return;

            var instituicao = cells[0].textContent.trim();
            var cargo = cells[1].textContent.trim();
            var autoridade = cells[2].textContent.trim();
            var telefone = cells[3].textContent.replace(/\s+/g, ' ').trim();
            var telefoneNorm = telefone.toLowerCase();
            if (telefoneNorm === 'não informado' || telefoneNorm === 'nao informado' || telefoneNorm === 'nǜo informado') {
              telefone = '';
            }

            var email = '';
            var emailTrigger = cells[4].querySelector('[data-email]');
            if (emailTrigger) {
              email = emailTrigger.getAttribute('data-email') || '';
            } else {
              var emailLink = cells[4].querySelector('a[href^="mailto:"]');
              if (emailLink) {
                email = emailLink.textContent.trim();
              }
            }

            rows.push([categoria, instituicao, cargo, autoridade, telefone, email]);
          });
        });

        var csv = rows.map(function (row) {
          return row.map(function (value) {
            var v = String(value == null ? '' : value).replace(/"/g, '""');
            return '"' + v + '"';
          }).join(';');
        }).join('\n');

        var blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = 'autoridades-municipais.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
      });
    }

    // Print (prints visible sections)
    var printBtn = root.querySelector('[data-lam-export="print"]');
    if (printBtn) {
      printBtn.addEventListener('click', function () {
        var printWindow = window.open('', '_blank', 'width=1024,height=768');
        if (!printWindow) {
          window.print();
          return;
        }

        var titleEl = root.querySelector('.lam-title, .ds-page-header__title');
        var title = titleEl ? titleEl.textContent.trim() : 'Lista de Autoridades Municipais';

        var sectionsHtml = [];
        sections.forEach(function (section) {
          var isHidden = section.hidden || section.style.display === 'none';
          if (isHidden) return;
          var catTitle = section.querySelector('.lam-section__title');
          var catName = catTitle ? catTitle.textContent.trim() : '';
          var countEl = section.querySelector('.lam-section__count');
          var count = countEl ? countEl.textContent.trim() : '';
          var table = section.querySelector('table');
          if (!table) return;

          // Clone table and replace email icons with actual email text for print
          var clone = table.cloneNode(true);
          var emailCells = clone.querySelectorAll('.lam-email');
          Array.prototype.forEach.call(emailCells, function (cell) {
            var btn = cell.querySelector('[data-email]');
            var email = btn ? btn.getAttribute('data-email') : '';
            cell.parentNode.textContent = email || '—';
          });

          sectionsHtml.push(
            '<div class="print-section">' +
              '<div class="print-section-header">' +
                '<h2>' + escapeHtml(catName) + '</h2>' +
                '<span class="count">' + escapeHtml(count) + '</span>' +
              '</div>' +
              clone.outerHTML +
            '</div>'
          );
        });

        var html = '<!doctype html>' +
          '<html lang="pt-BR">' +
          '<head>' +
            '<meta charset="utf-8">' +
            '<meta name="viewport" content="width=device-width, initial-scale=1">' +
            '<title>' + escapeHtml(title) + '</title>' +
            '<style>' +
              'body{font-family:"Inter","Segoe UI",Arial,sans-serif;margin:24px;color:#0f172a;line-height:1.45;}' +
              'h1{font-size:24px;margin:0 0 4px;letter-spacing:-0.01em;}' +
              '.subtitle{margin:0 0 20px;color:#475569;font-size:13px;}' +
              '.print-section{margin:0 0 24px;page-break-inside:avoid;}' +
              '.print-section-header{display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:2px solid #334155;padding-bottom:8px;margin-bottom:10px;}' +
              '.print-section-header h2{margin:0;font-size:16px;color:#0f172a;}' +
              '.print-section-header .count{font-size:12px;color:#475569;white-space:nowrap;}' +
              'table{width:100%;border-collapse:collapse;font-size:12px;}' +
              'th,td{border:1px solid #cbd5e1;padding:8px 10px;text-align:left;vertical-align:top;}' +
              'th{background:#f8fafc;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#334155;font-weight:700;}' +
              'tbody tr:nth-child(even){background:#fcfdff;}' +
              'a{color:#075b7c;text-decoration:none;}' +
              '.lam-muted{color:#64748b;font-style:italic;}' +
              '.lam-person-name,.ds-table__primary{font-weight:600;color:#0f172a;}' +
              '@media print{body{margin:10mm;}}' +
            '</style>' +
          '</head>' +
          '<body>' +
            '<h1>' + escapeHtml(title) + '</h1>' +
            '<p class="subtitle">Prefeitura de Três Corações &bull; Gerado em ' + escapeHtml(new Date().toLocaleDateString('pt-BR')) + '</p>' +
            sectionsHtml.join('') +
            '<script>window.onload=function(){window.print();};<\/script>' +
          '</body>' +
          '</html>';

        printWindow.document.open();
        printWindow.document.write(html);
        printWindow.document.close();
      });
    }
  }

  function boot() {
    var roots = document.querySelectorAll('[data-lam-root]');
    Array.prototype.forEach.call(roots, init);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
