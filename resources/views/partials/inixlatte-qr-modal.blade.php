@once
<style>
    .iqr-modal-content {
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        box-shadow: 0 24px 54px -16px rgba(15, 23, 42, 0.25);
        overflow: hidden;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    .iqr-modal-header {
        background: #FFFFFF;
        border-bottom: 1px solid #E2E8F0;
        padding: 18px 22px 14px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .iqr-modal-title {
        font-size: 1.05rem;
        font-weight: 600;
        color: #0F172A;
        margin: 0;
        line-height: 1.3;
    }

    .iqr-modal-subtitle {
        font-size: 0.8125rem;
        color: #64748B;
        margin-top: 3px;
        line-height: 1.4;
    }

    .iqr-modal-close {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    .iqr-modal-close:hover {
        background: #F1F5F9;
        color: #0F172A;
        border-color: #CBD5E1;
    }

    .iqr-modal-body {
        background: #F8FAFC;
        padding: 18px 22px 20px;
    }

    .iqr-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: center;
        margin-bottom: 16px;
    }

    .iqr-tab-btn {
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        color: #334155;
        font-size: 0.8125rem;
        font-weight: 600;
        padding: 7px 14px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .iqr-tab-btn:hover {
        border-color: #182F51;
        color: #182F51;
    }

    .iqr-tab-btn.is-active {
        background: #182F51;
        border-color: #182F51;
        color: #FFFFFF;
        box-shadow: 0 4px 12px -4px rgba(24, 47, 81, 0.45);
    }

    .iqr-stage {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        padding: 20px;
        text-align: center;
    }

    .iqr-badge {
        display: inline-block;
        background: #EFF6FF;
        color: #182F51;
        border: 1px solid #BFDBFE;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        padding: 4px 12px;
        border-radius: 999px;
        margin-bottom: 12px;
    }

    .iqr-canvas-frame {
        width: 248px;
        height: 248px;
        margin: 0 auto 14px;
        padding: 8px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        box-shadow: 0 8px 20px -12px rgba(15, 23, 42, 0.16);
    }

    .iqr-instruction {
        font-size: 0.8125rem;
        color: #475569;
        margin: 0 auto;
        max-width: 400px;
        line-height: 1.5;
    }

    .iqr-periode {
        font-size: 0.78rem;
        font-weight: 600;
        color: #355C7C;
        margin-top: 8px;
    }

    .iqr-url-row {
        margin-top: 14px;
        display: flex;
        gap: 8px;
    }

    .iqr-url-input {
        flex: 1;
        min-width: 0;
        font-size: 0.78rem;
        color: #334155;
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        padding: 8px 10px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .iqr-modal-footer {
        background: #FFFFFF;
        border-top: 1px solid #E2E8F0;
        padding: 14px 22px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .iqr-btn {
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.15s ease;
    }

    .iqr-btn-primary {
        background: #182F51;
        color: #FFFFFF;
    }

    .iqr-btn-primary:hover {
        background: #0F172A;
        color: #FFFFFF;
    }

    .iqr-btn-outline {
        background: #FFFFFF;
        color: #1E293B;
        border-color: #CBD5E1;
    }

    .iqr-btn-outline:hover {
        background: #F8FAFC;
        border-color: #182F51;
        color: #182F51;
    }

    .iqr-btn.is-copied {
        background: #F0FDF4;
        border-color: #86EFAC;
        color: #15803D;
    }
</style>

<div class="modal fade" id="inixlatteQrModal" tabindex="-1" aria-labelledby="iqrModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
        <div class="modal-content iqr-modal-content">
            <div class="iqr-modal-header">
                <div>
                    <h5 class="iqr-modal-title" id="iqrModalTitle">QR Code INIXLATTE</h5>
                    <div class="iqr-modal-subtitle" id="iqrModalSubtitle"></div>
                </div>
                <button type="button" class="iqr-modal-close" data-bs-dismiss="modal" aria-label="Tutup">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <div class="iqr-modal-body">
                <div id="iqrModalTabs" class="iqr-tabs" role="tablist"></div>

                <div class="iqr-stage">
                    <span id="iqrModalBadge" class="iqr-badge">QR CODE</span>
                    <div id="iqrModalCanvas" class="iqr-canvas-frame"></div>
                    <p id="iqrModalInstruction" class="iqr-instruction"></p>
                    <div id="iqrModalPeriode" class="iqr-periode"></div>
                </div>

                <div class="iqr-url-row">
                    <input type="text" id="iqrModalUrlInput" class="iqr-url-input" readonly aria-label="URL QR INIXLATTE" onclick="this.select()">
                    <button type="button" id="iqrModalCopyBtn" class="iqr-btn iqr-btn-outline">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                        <span data-copy-label>Salin Link</span>
                    </button>
                </div>
            </div>

            <div class="iqr-modal-footer">
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" id="iqrModalDownloadBtn" class="iqr-btn iqr-btn-outline">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                        <span>Download PNG</span>
                    </button>
                    <a id="iqrModalOpenLink" href="#" target="_blank" rel="noopener noreferrer" class="iqr-btn iqr-btn-outline">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                        <span>Buka Link</span>
                    </a>
                </div>
                <a id="iqrModalProjectorLink" href="#" target="_blank" rel="noopener noreferrer" class="iqr-btn iqr-btn-primary">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" x2="14" y1="3" y2="10"/><line x1="3" x2="10" y1="21" y2="14"/></svg>
                    <span>Mode Proyektor</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/vendor/qrcode-generator.js') }}"></script>
<script src="{{ asset('js/inixlatte-qr.js') }}"></script>
@endonce
