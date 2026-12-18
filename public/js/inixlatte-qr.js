(function (window, document) {
  'use strict';

  function ensureQrEngine() {
    if (typeof window.qrcode !== 'function') {
      throw new Error('Library qrcode-generator belum dimuat.');
    }
    if (window.qrcode.stringToBytesFuncs && window.qrcode.stringToBytesFuncs['UTF-8']) {
      window.qrcode.stringToBytes = window.qrcode.stringToBytesFuncs['UTF-8'];
    }
    return window.qrcode;
  }

  function createQrMatrix(text, ecLevel) {
    var qrFactory = ensureQrEngine();
    var qr = qrFactory(0, ecLevel || 'M');
    qr.addData(String(text || ''), 'Byte');
    qr.make();
    return qr;
  }

  function buildQrSvgElement(text, options) {
    var opts = options || {};
    var margin = typeof opts.margin === 'number' ? opts.margin : 4;
    var darkColor = opts.darkColor || '#182F51';
    var lightColor = opts.lightColor || '#FFFFFF';
    var qr = createQrMatrix(text, opts.ecLevel || 'M');
    var count = qr.getModuleCount();
    var total = count + margin * 2;

    var ns = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 ' + total + ' ' + total);
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', opts.ariaLabel || 'QR Code INIXLATTE');
    svg.setAttribute('shape-rendering', 'crispEdges');
    svg.style.width = '100%';
    svg.style.height = '100%';
    svg.style.display = 'block';

    var bg = document.createElementNS(ns, 'rect');
    bg.setAttribute('x', '0');
    bg.setAttribute('y', '0');
    bg.setAttribute('width', String(total));
    bg.setAttribute('height', String(total));
    bg.setAttribute('fill', lightColor);
    svg.appendChild(bg);

    var pathParts = [];
    for (var row = 0; row < count; row++) {
      for (var col = 0; col < count; col++) {
        if (qr.isDark(row, col)) {
          pathParts.push('M' + (col + margin) + ',' + (row + margin) + 'h1v1h-1z');
        }
      }
    }

    var path = document.createElementNS(ns, 'path');
    path.setAttribute('d', pathParts.join(''));
    path.setAttribute('fill', darkColor);
    svg.appendChild(path);

    return svg;
  }

  function renderSvg(container, text, options) {
    if (!container) return;
    while (container.firstChild) {
      container.removeChild(container.firstChild);
    }
    if (!text) return;
    container.appendChild(buildQrSvgElement(text, options));
  }

  function wrapCanvasText(ctx, text, maxWidth, maxLines) {
    var words = String(text || '').trim().split(/\s+/).filter(Boolean);
    if (!words.length) return ['-'];

    var lines = [];
    var current = words[0];

    for (var i = 1; i < words.length; i++) {
      var testLine = current + ' ' + words[i];
      if (ctx.measureText(testLine).width <= maxWidth) {
        current = testLine;
      } else {
        lines.push(current);
        current = words[i];
        if (maxLines && lines.length === maxLines - 1) {
          var rest = words.slice(i).join(' ');
          while (rest.length > 3 && ctx.measureText(rest + '...').width > maxWidth) {
            rest = rest.slice(0, -1);
          }
          lines.push(ctx.measureText(rest).width > maxWidth ? rest + '...' : rest);
          return lines;
        }
      }
    }
    lines.push(current);
    return lines;
  }

  function drawRoundedRect(ctx, x, y, w, h, r) {
    var radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
  }

  function downloadPosterPng(payload, item) {
    if (!payload || !item || !item.url) return;

    var width = 1080;
    var height = 1360;
    var canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    var ctx = canvas.getContext('2d');
    if (!ctx) return;

    // Background
    ctx.fillStyle = '#F8FAFC';
    ctx.fillRect(0, 0, width, height);

    // Outer white card
    drawRoundedRect(ctx, 48, 48, width - 96, height - 96, 36);
    ctx.fillStyle = '#FFFFFF';
    ctx.fill();
    ctx.lineWidth = 3;
    ctx.strokeStyle = '#E2E8F0';
    ctx.stroke();

    // Top Navy accent bar
    ctx.save();
    drawRoundedRect(ctx, 48, 48, width - 96, height - 96, 36);
    ctx.clip();
    var grad = ctx.createLinearGradient(48, 48, width - 48, 48);
    grad.addColorStop(0, '#182F51');
    grad.addColorStop(0.55, '#355C7C');
    grad.addColorStop(1, '#C8A47E');
    ctx.fillStyle = grad;
    ctx.fillRect(48, 48, width - 96, 16);
    ctx.restore();

    // Brand header
    ctx.textAlign = 'center';
    ctx.fillStyle = '#355C7C';
    ctx.font = '700 24px Inter, Segoe UI, Arial, sans-serif';
    ctx.fillText('INIXINDO BANDUNG  •  INIXLATTE', width / 2, 132);

    // Badge
    var badgeText = String(item.badge || item.label || 'QR CODE').toUpperCase();
    ctx.font = '700 22px Inter, Segoe UI, Arial, sans-serif';
    var badgeWidth = Math.max(240, ctx.measureText(badgeText).width + 64);
    drawRoundedRect(ctx, (width - badgeWidth) / 2, 160, badgeWidth, 50, 25);
    ctx.fillStyle = '#182F51';
    ctx.fill();
    ctx.fillStyle = '#FFFFFF';
    ctx.fillText(badgeText, width / 2, 193);

    // QR frame
    var qrBoxSize = 680;
    var qrBoxX = (width - qrBoxSize) / 2;
    var qrBoxY = 248;
    drawRoundedRect(ctx, qrBoxX, qrBoxY, qrBoxSize, qrBoxSize, 28);
    ctx.fillStyle = '#FFFFFF';
    ctx.fill();
    ctx.lineWidth = 3;
    ctx.strokeStyle = '#CBD5E1';
    ctx.stroke();

    // Draw QR modules
    var qr = createQrMatrix(item.url, 'M');
    var count = qr.getModuleCount();
    var quietModules = 4;
    var totalModules = count + quietModules * 2;
    var innerPad = 24;
    var cellSize = Math.floor((qrBoxSize - innerPad * 2) / totalModules);
    var actualQrSize = cellSize * totalModules;
    var startX = Math.floor((width - actualQrSize) / 2);
    var startY = qrBoxY + Math.floor((qrBoxSize - actualQrSize) / 2);

    ctx.fillStyle = '#182F51';
    for (var r = 0; r < count; r++) {
      for (var c = 0; c < count; c++) {
        if (qr.isDark(r, c)) {
          ctx.fillRect(
            startX + (c + quietModules) * cellSize,
            startY + (r + quietModules) * cellSize,
            cellSize,
            cellSize
          );
        }
      }
    }

    // Course / Exam title
    var displayTitle = item.display_name || payload.nama_materi || 'Materi Pelatihan';
    var y = qrBoxY + qrBoxSize + 64;
    ctx.fillStyle = '#0F172A';
    ctx.font = '700 36px Inter, Segoe UI, Arial, sans-serif';
    var titleLines = wrapCanvasText(ctx, displayTitle, width - 180, 2);
    for (var li = 0; li < titleLines.length; li++) {
      ctx.fillText(titleLines[li], width / 2, y);
      y += 46;
    }

    // Metadata line (tanpa menampilkan ID RKM/Exam ke peserta)
    var metaParts = [];
    if (payload.nama_perusahaan && payload.nama_perusahaan !== '-') {
      metaParts.push(payload.nama_perusahaan);
    }
    if (payload.kode_exam) {
      metaParts.push('Kode Exam: ' + payload.kode_exam);
    }
    ctx.fillStyle = '#475569';
    ctx.font = '600 24px Inter, Segoe UI, Arial, sans-serif';
    if (metaParts.length) {
      var metaLines = wrapCanvasText(ctx, metaParts.join('  •  '), width - 180, 2);
      y += 8;
      for (var mi = 0; mi < metaLines.length; mi++) {
        ctx.fillText(metaLines[mi], width / 2, y);
        y += 34;
      }
    }

    if (payload.periode && payload.periode !== '-') {
      ctx.fillStyle = '#64748B';
      ctx.font = '500 22px Inter, Segoe UI, Arial, sans-serif';
      ctx.fillText('Periode: ' + payload.periode, width / 2, y + 6);
      y += 42;
    }

    // Instruction box
    ctx.fillStyle = '#334155';
    ctx.font = '500 22px Inter, Segoe UI, Arial, sans-serif';
    var instrLines = wrapCanvasText(
      ctx,
      item.instruction || 'Scan QR Code menggunakan kamera HP Anda, lalu masukkan alamat Email.',
      width - 200,
      2
    );
    var instrY = Math.min(y + 22, height - 120);
    for (var ii = 0; ii < instrLines.length; ii++) {
      ctx.fillText(instrLines[ii], width / 2, instrY);
      instrY += 32;
    }

    // Download file (pakai nama materi/exam agar rapi saat dibagikan ke grup peserta)
    var safeType = String(item.type || 'qr').replace(/[^a-z0-9_-]/gi, '-');
    var safeMateri = String(displayTitle || 'INIXLATTE')
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '')
      .slice(0, 48) || 'inixlatte';
    var link = document.createElement('a');
    link.download = 'QR-' + safeType + '-' + safeMateri + '.png';
    link.href = canvas.toDataURL('image/png');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  function copyUrl(url, triggerButton) {
    if (!url) return;

    function showCopiedFeedback() {
      if (!triggerButton) return;
      var labelEl = triggerButton.querySelector('[data-copy-label]') || triggerButton;
      var original = triggerButton.getAttribute('data-original-label') || labelEl.textContent;
      triggerButton.setAttribute('data-original-label', original);
      labelEl.textContent = 'Link Disalin!';
      triggerButton.classList.add('is-copied');
      window.setTimeout(function () {
        labelEl.textContent = original;
        triggerButton.classList.remove('is-copied');
      }, 1800);
    }

    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(url).then(showCopiedFeedback).catch(function () {
        fallbackCopy(url, showCopiedFeedback);
      });
    } else {
      fallbackCopy(url, showCopiedFeedback);
    }
  }

  function fallbackCopy(text, onSuccess) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      if (typeof onSuccess === 'function') onSuccess();
    } catch (e) {
      // ignore
    }
    document.body.removeChild(ta);
  }

  // =========================================================================
  // MODAL CONTROLLER (#inixlatteQrModal)
  // =========================================================================
  var currentModalPayload = null;
  var currentModalType = null;
  var modalEventsBound = false;

  function renderModalState() {
    var modalEl = document.getElementById('inixlatteQrModal');
    if (!modalEl || !currentModalPayload) return;

    var items = currentModalPayload.items || {};
    var keys = Object.keys(items);
    if (!keys.length) return;

    if (!currentModalType || !items[currentModalType]) {
      currentModalType = items[currentModalPayload.default_type] ? currentModalPayload.default_type : keys[0];
    }

    var item = items[currentModalType];

    // Header metadata
    var titleEl = modalEl.querySelector('#iqrModalTitle');
    var subtitleEl = modalEl.querySelector('#iqrModalSubtitle');
    if (titleEl) titleEl.textContent = item.title || 'QR Code INIXLATTE';

    var subParts = [];
    var modalDisplayName = item.display_name || currentModalPayload.nama_materi;
    if (modalDisplayName) subParts.push(modalDisplayName);
    if (currentModalPayload.nama_perusahaan && currentModalPayload.nama_perusahaan !== '-') {
      subParts.push(currentModalPayload.nama_perusahaan);
    }
    if (currentModalPayload.kode_exam) subParts.push('Kode Exam: ' + currentModalPayload.kode_exam);
    if (subtitleEl) subtitleEl.textContent = subParts.join(' • ');

    // Tabs
    var tabsEl = modalEl.querySelector('#iqrModalTabs');
    if (tabsEl) {
      while (tabsEl.firstChild) tabsEl.removeChild(tabsEl.firstChild);
      keys.forEach(function (key) {
        var tabItem = items[key];
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'iqr-tab-btn' + (key === currentModalType ? ' is-active' : '');
        btn.setAttribute('data-qr-type', key);
        btn.textContent = tabItem.label || key;
        tabsEl.appendChild(btn);
      });
    }

    // SVG QR
    var qrWrap = modalEl.querySelector('#iqrModalCanvas');
    renderSvg(qrWrap, item.url, {
      margin: 4,
      darkColor: '#182F51',
      ariaLabel: (item.title || 'QR Code') + ' - ' + (currentModalPayload.nama_materi || ''),
    });

    // Info & URL
    var badgeEl = modalEl.querySelector('#iqrModalBadge');
    var instrEl = modalEl.querySelector('#iqrModalInstruction');
    var periodeEl = modalEl.querySelector('#iqrModalPeriode');
    var urlInput = modalEl.querySelector('#iqrModalUrlInput');
    var openLink = modalEl.querySelector('#iqrModalOpenLink');
    var projectorLink = modalEl.querySelector('#iqrModalProjectorLink');

    if (badgeEl) badgeEl.textContent = item.badge || item.label || 'QR CODE';
    if (instrEl) instrEl.textContent = item.instruction || '';
    if (periodeEl) {
      periodeEl.textContent = currentModalPayload.periode && currentModalPayload.periode !== '-'
        ? 'Periode: ' + currentModalPayload.periode
        : '';
      periodeEl.style.display = periodeEl.textContent ? 'block' : 'none';
    }
    if (urlInput) urlInput.value = item.url || '';
    if (openLink) openLink.setAttribute('href', item.url || '#');
    if (projectorLink) {
      projectorLink.setAttribute('href', item.projector_url || '#');
      projectorLink.style.display = item.projector_url ? 'inline-flex' : 'none';
    }
  }

  function bindModalEvents() {
    if (modalEventsBound) return;
    var modalEl = document.getElementById('inixlatteQrModal');
    if (!modalEl) return;

    modalEventsBound = true;

    modalEl.addEventListener('click', function (e) {
      var tabBtn = e.target.closest('[data-qr-type]');
      if (tabBtn && modalEl.contains(tabBtn)) {
        currentModalType = tabBtn.getAttribute('data-qr-type');
        renderModalState();
        return;
      }

      var copyBtn = e.target.closest('#iqrModalCopyBtn');
      if (copyBtn && currentModalPayload && currentModalType) {
        var item = currentModalPayload.items && currentModalPayload.items[currentModalType];
        if (item) copyUrl(item.url, copyBtn);
        return;
      }

      var dlBtn = e.target.closest('#iqrModalDownloadBtn');
      if (dlBtn && currentModalPayload && currentModalType) {
        var dlItem = currentModalPayload.items && currentModalPayload.items[currentModalType];
        if (dlItem) downloadPosterPng(currentModalPayload, dlItem);
      }
    });
  }

  function openModal(payload, initialType) {
    if (!payload || !payload.items || !Object.keys(payload.items).length) return;
    var modalEl = document.getElementById('inixlatteQrModal');
    if (!modalEl) return;

    bindModalEvents();
    currentModalPayload = payload;
    currentModalType = initialType && payload.items[initialType]
      ? initialType
      : (payload.default_type || Object.keys(payload.items)[0]);

    renderModalState();

    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
      window.jQuery(modalEl).modal('show');
    }
  }

  // =========================================================================
  // PROJECTOR PAGE CONTROLLER
  // =========================================================================
  function initProjector(payload, initialType) {
    if (!payload || !payload.items) return;
    var keys = Object.keys(payload.items);
    if (!keys.length) return;

    var activeType = initialType && payload.items[initialType]
      ? initialType
      : (payload.default_type || keys[0]);

    var qrContainer = document.getElementById('projectorQrBox');
    var badgeEl = document.getElementById('projectorBadge');
    var titleEl = document.getElementById('projectorTitle');
    var nameEl = document.getElementById('projectorDisplayName');
    var instrEl = document.getElementById('projectorInstruction');
    var urlTextEl = document.getElementById('projectorUrlText');
    var tabsContainer = document.getElementById('projectorTabs');
    var copyBtn = document.getElementById('projectorCopyBtn');
    var downloadBtn = document.getElementById('projectorDownloadBtn');
    var openBtn = document.getElementById('projectorOpenBtn');
    var fullscreenBtn = document.getElementById('projectorFullscreenBtn');
    var printBtn = document.getElementById('projectorPrintBtn');

    function render() {
      var item = payload.items[activeType];
      if (!item) return;

      renderSvg(qrContainer, item.url, {
        margin: 4,
        darkColor: '#182F51',
        ariaLabel: (item.title || 'QR Code') + ' - ' + (payload.nama_materi || ''),
      });

      if (badgeEl) badgeEl.textContent = item.badge || item.label || 'QR CODE';
      if (titleEl) titleEl.textContent = item.title || 'QR Code INIXLATTE';
      if (nameEl) nameEl.textContent = item.display_name || payload.nama_materi || '';
      if (instrEl) instrEl.textContent = item.instruction || '';
      if (urlTextEl) urlTextEl.textContent = item.url || '';
      if (openBtn) openBtn.setAttribute('href', item.url || '#');

      if (tabsContainer) {
        var btns = tabsContainer.querySelectorAll('[data-projector-type]');
        btns.forEach(function (b) {
          b.classList.toggle('is-active', b.getAttribute('data-projector-type') === activeType);
        });
      }

      if (item.projector_url && window.history && typeof window.history.replaceState === 'function') {
        try {
          window.history.replaceState(null, '', item.projector_url);
        } catch (e) {
          // ignore
        }
      }
    }

    if (tabsContainer) {
      tabsContainer.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-projector-type]');
        if (!btn) return;
        var nextType = btn.getAttribute('data-projector-type');
        if (nextType && payload.items[nextType]) {
          activeType = nextType;
          render();
        }
      });
    }

    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        var item = payload.items[activeType];
        if (item) copyUrl(item.url, copyBtn);
      });
    }

    if (downloadBtn) {
      downloadBtn.addEventListener('click', function () {
        var item = payload.items[activeType];
        if (item) downloadPosterPng(payload, item);
      });
    }

    if (printBtn) {
      printBtn.addEventListener('click', function () {
        window.print();
      });
    }

    if (fullscreenBtn) {
      fullscreenBtn.addEventListener('click', function () {
        if (!document.fullscreenElement) {
          if (document.documentElement.requestFullscreen) {
            document.documentElement.requestFullscreen().catch(function () {});
          }
        } else if (document.exitFullscreen) {
          document.exitFullscreen().catch(function () {});
        }
      });
    }

    render();
  }

  window.InixlatteQr = {
    renderSvg: renderSvg,
    downloadPosterPng: downloadPosterPng,
    copyUrl: copyUrl,
    openModal: openModal,
    initProjector: initProjector,
  };
})(window, document);
