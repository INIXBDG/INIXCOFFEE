<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR INIXLATTE - {{ $qrPayload['nama_materi'] ?? 'Kelas' }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <style>
        :root {
            --navy: #182F51;
            --steel: #355C7C;
            --caramel: #C8A47E;
            --ink: #0F172A;
            --muted: #475569;
            --border: #E2E8F0;
            --bg: #F8FAFC;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #F7FAFE 0%, #FFFFFF 52%, #FAF3EA 100%);
            color: var(--ink);
            display: flex;
            flex-direction: column;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 24px;
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(24, 47, 81, 0.09);
        }

        .toolbar-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .tab-btn {
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #334155;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .tab-btn:hover {
            border-color: var(--navy);
            color: var(--navy);
        }

        .tab-btn.is-active {
            background: var(--navy);
            border-color: var(--navy);
            color: #FFFFFF;
        }

        .action-btn {
            height: 38px;
            padding: 0 14px;
            border-radius: 10px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: var(--ink);
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .action-btn:hover {
            border-color: var(--navy);
            color: var(--navy);
            background: #F8FAFC;
        }

        .action-btn-primary {
            background: var(--navy);
            border-color: var(--navy);
            color: #FFFFFF;
        }

        .action-btn-primary:hover {
            background: #0F172A;
            color: #FFFFFF;
        }

        .action-btn.is-copied {
            background: #F0FDF4;
            border-color: #86EFAC;
            color: #15803D;
        }

        .stage-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(16px, 3vw, 36px);
        }

        .poster-card {
            width: 100%;
            max-width: 980px;
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(24, 47, 81, 0.1);
            border-radius: 28px;
            box-shadow: 0 28px 64px -22px rgba(24, 47, 81, 0.18);
            overflow: hidden;
        }

        .poster-rim {
            height: 8px;
            background: linear-gradient(90deg, var(--navy) 0%, var(--steel) 55%, var(--caramel) 100%);
        }

        .poster-grid {
            display: grid;
            grid-template-columns: minmax(260px, 420px) 1fr;
            gap: clamp(24px, 4vw, 48px);
            align-items: center;
            padding: clamp(24px, 4vw, 48px);
        }

        .qr-frame {
            aspect-ratio: 1 / 1;
            width: 100%;
            max-width: min(420px, 58dvh);
            margin: 0 auto;
            padding: 14px;
            background: #FFFFFF;
            border: 2px solid #E2E8F0;
            border-radius: 24px;
            box-shadow: 0 16px 36px -16px rgba(24, 47, 81, 0.16);
        }

        .info-col {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .brand-eyebrow {
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--steel);
            margin: 0;
        }

        .type-badge {
            align-self: flex-start;
            background: var(--navy);
            color: #FFFFFF;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            padding: 6px 14px;
            border-radius: 999px;
        }

        .poster-title {
            font-size: clamp(1.5rem, 2.2vw, 2.2rem);
            font-weight: 800;
            color: var(--navy);
            line-height: 1.2;
            margin: 0;
        }

        .materi-name {
            font-size: clamp(1.1rem, 1.5vw, 1.45rem);
            font-weight: 700;
            color: var(--ink);
            margin: 0;
            line-height: 1.35;
        }

        .meta-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .meta-pill {
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            padding: 6px 12px;
            border-radius: 10px;
        }

        .instruction-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-left: 4px solid var(--navy);
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 0.95rem;
            line-height: 1.55;
            color: #334155;
            margin: 4px 0 0;
        }

        .url-preview {
            font-size: 0.78rem;
            color: #64748B;
            word-break: break-all;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            margin: 4px 0 0;
        }

        @media (max-width: 820px) {
            .poster-grid {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .type-badge {
                align-self: center;
            }
            .meta-pills {
                justify-content: center;
            }
            .instruction-box {
                text-align: left;
            }
        }

        @media print {
            body {
                background: #FFFFFF;
            }
            .toolbar {
                display: none !important;
            }
            .stage-wrap {
                padding: 0;
            }
            .poster-card {
                box-shadow: none;
                border: 2px solid #CBD5E1;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="toolbar">
        <div class="toolbar-group">
            <a href="{{ $backUrl }}" class="action-btn">
                &larr; Kembali
            </a>
            <div id="projectorTabs" class="toolbar-group" role="tablist">
                @foreach ($qrPayload['items'] as $typeKey => $item)
                    <button
                        type="button"
                        class="tab-btn {{ $typeKey === $activeType ? 'is-active' : '' }}"
                        data-projector-type="{{ $typeKey }}"
                    >
                        {{ $item['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="toolbar-group">
            <button type="button" id="projectorCopyBtn" class="action-btn">
                <span data-copy-label>Salin Link</span>
            </button>
            <button type="button" id="projectorDownloadBtn" class="action-btn">
                Download PNG
            </button>
            <a id="projectorOpenBtn" href="#" target="_blank" rel="noopener noreferrer" class="action-btn">
                Buka Link
            </a>
            <button type="button" id="projectorPrintBtn" class="action-btn">
                Cetak
            </button>
            <button type="button" id="projectorFullscreenBtn" class="action-btn action-btn-primary">
                Layar Penuh
            </button>
        </div>
    </header>

    <main class="stage-wrap">
        <section class="poster-card">
            <div class="poster-rim"></div>
            <div class="poster-grid">
                <div id="projectorQrBox" class="qr-frame"></div>

                <div class="info-col">
                    <p class="brand-eyebrow">Inixindo Bandung &bull; INIXLATTE</p>
                    <span id="projectorBadge" class="type-badge">QR CODE</span>
                    <h1 id="projectorTitle" class="poster-title">QR Code INIXLATTE</h1>
                    <p id="projectorDisplayName" class="materi-name">{{ $qrPayload['items'][$activeType]['display_name'] ?? $qrPayload['nama_materi'] }}</p>

                    <div class="meta-pills">
                        @if (!empty($qrPayload['nama_perusahaan']) && $qrPayload['nama_perusahaan'] !== '-')
                            <span class="meta-pill">{{ $qrPayload['nama_perusahaan'] }}</span>
                        @endif
                        @if (!empty($qrPayload['kode_exam']))
                            <span class="meta-pill">Kode Exam: {{ $qrPayload['kode_exam'] }}</span>
                        @endif
                        @if (!empty($qrPayload['periode']) && $qrPayload['periode'] !== '-')
                            <span class="meta-pill">{{ $qrPayload['periode'] }}</span>
                        @endif
                    </div>

                    <p id="projectorInstruction" class="instruction-box"></p>
                </div>
            </div>
        </section>
    </main>

    <script src="{{ asset('js/vendor/qrcode-generator.js') }}"></script>
    <script src="{{ asset('js/inixlatte-qr.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            window.InixlatteQr.initProjector(@json($qrPayload), @json($activeType));
        });
    </script>
</body>
</html>
