<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Bill {{ $bill->bill_number }} - Rona Studio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; font-size: 13px; color: #1a1a2e; background: #f4f4f8; }

        .screen-wrapper { min-height: 100vh; background: #f4f4f8; padding: 32px 24px; display: flex; flex-direction: column; align-items: center; }

        .toolbar { width: 100%; max-width: 820px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; gap: 12px; flex-wrap: wrap; }
        .toolbar-left { display: flex; align-items: center; gap: 10px; }
        .btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; text-decoration: none; transition: all 0.2s; }
        .btn-primary { background: #4B2879; color: #fff; }
        .btn-primary:hover { background: #3D1E64; }
        .btn-secondary { background: #fff; color: #4B2879; border: 1.5px solid #4B2879; }
        .btn-secondary:hover { background: #f3eeff; }
        .btn-ghost { background: #fff; color: #64748b; border: 1.5px solid #e2e8f0; }
        .btn-ghost:hover { background: #f8fafc; }

        .invoice-paper { width: 100%; max-width: 820px; background: #ffffff; border-radius: 16px; box-shadow: 0 4px 32px rgba(75,40,121,0.10), 0 1px 4px rgba(0,0,0,0.06); overflow: hidden; }

        /* Header — warna biru tua untuk membedakan dari invoice penjualan */
        .invoice-header { background: linear-gradient(135deg, #1e3a5f 0%, #1d4ed8 60%, #3b82f6 100%); padding: 36px 44px 32px; display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; }
        .company-brand { color: #fff; }
        .company-logo-box { width: 56px; height: 56px; background: rgba(255,255,255,0.12); border: 1.5px solid rgba(255,255,255,0.2); border-radius: 14px; display: flex; align-items: center; justify-content: center; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 28px; font-weight: 700; color: #fff; margin-bottom: 12px; }
        .company-name { font-family: 'Cormorant Garamond', Georgia, serif; font-size: 22px; font-weight: 700; letter-spacing: 0.12em; color: #fff; }
        .company-tagline { font-size: 11px; color: rgba(255,255,255,0.65); margin-top: 3px; letter-spacing: 0.05em; }
        .company-address { font-size: 11px; color: rgba(255,255,255,0.55); margin-top: 10px; line-height: 1.6; }

        .invoice-title-block { text-align: right; color: #fff; }
        .invoice-label { font-size: 11px; font-weight: 600; letter-spacing: 0.15em; text-transform: uppercase; color: rgba(255,255,255,0.6); }
        .invoice-number { font-size: 26px; font-weight: 700; margin-top: 4px; letter-spacing: 0.03em; }
        .invoice-date { font-size: 12px; color: rgba(255,255,255,0.75); margin-top: 6px; }
        .invoice-status { display: inline-block; margin-top: 10px; padding: 4px 14px; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.3); }
        .invoice-status.posted { background: rgba(52,211,153,0.2); border-color: rgba(52,211,153,0.4); color: #6ee7b7; }
        .invoice-status.paid { background: rgba(52,211,153,0.3); border-color: rgba(52,211,153,0.5); color: #34d399; }

        .invoice-body { padding: 36px 44px; }

        .parties-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-bottom: 32px; }
        .party-block label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.15em; color: #94a3b8; display: block; margin-bottom: 8px; }
        .party-name { font-size: 15px; font-weight: 700; color: #1e293b; }
        .party-detail { font-size: 12px; color: #64748b; margin-top: 3px; line-height: 1.6; }

        .info-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 32px; padding: 16px 20px; background: #eff6ff; border-radius: 12px; border: 1px solid #bfdbfe; }
        .info-item label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; color: #94a3b8; display: block; margin-bottom: 4px; }
        .info-item span { font-size: 13px; font-weight: 600; color: #1e293b; }

        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
        .items-table thead tr { background: #eff6ff; border-bottom: 2px solid #bfdbfe; }
        .items-table thead th { padding: 11px 14px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; color: #1d4ed8; text-align: left; }
        .items-table thead th:last-child, .items-table thead th:nth-child(3), .items-table thead th:nth-child(4), .items-table thead th:nth-child(5) { text-align: right; }
        .items-table tbody tr { border-bottom: 1px solid #f1f5f9; }
        .items-table tbody tr:hover { background: #f0f9ff; }
        .items-table tbody td { padding: 13px 14px; font-size: 13px; color: #334155; }
        .items-table tbody td:last-child, .items-table tbody td:nth-child(3), .items-table tbody td:nth-child(4), .items-table tbody td:nth-child(5) { text-align: right; }
        .product-name { font-weight: 600; color: #1e293b; }
        .product-sku { font-size: 11px; color: #94a3b8; font-family: monospace; margin-top: 2px; }

        .totals-section { display: flex; justify-content: flex-end; margin-bottom: 32px; }
        .totals-box { width: 300px; }
        .totals-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        .totals-row:last-child { border-bottom: none; }
        .totals-row label { color: #64748b; font-weight: 500; }
        .totals-row span { font-weight: 600; color: #1e293b; }
        .totals-row.tax label, .totals-row.tax span { color: #94a3b8; font-size: 12px; }
        .totals-row.grand { margin-top: 4px; padding: 12px 16px; background: linear-gradient(135deg, #1e3a5f, #1d4ed8); border-radius: 10px; }
        .totals-row.grand label { color: rgba(255,255,255,0.8); font-weight: 700; font-size: 14px; }
        .totals-row.grand span { color: #fff; font-weight: 800; font-size: 18px; }

        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .badge-posted { background: #d1fae5; color: #065f46; }
        .badge-paid { background: #bbf7d0; color: #14532d; }
        .badge-draft { background: #e2e8f0; color: #475569; }

        /* Grni note */
        .grni-note { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 14px 18px; margin-bottom: 24px; font-size: 12px; color: #1d4ed8; }
        .grni-note strong { font-weight: 700; }

        .invoice-footer { padding: 24px 44px 28px; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; }
        .footer-note { font-size: 12px; color: #94a3b8; line-height: 1.6; }
        .footer-note strong { color: #64748b; }
        .signature-block { text-align: center; }
        .signature-line { width: 160px; border-bottom: 1.5px solid #cbd5e1; margin: 40px auto 8px; }
        .signature-label { font-size: 11px; color: #94a3b8; }
        .signature-name { font-size: 12px; font-weight: 600; color: #334155; margin-top: 2px; }

        @media print {
            body { background: #fff; }
            .screen-wrapper { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .invoice-paper { box-shadow: none; border-radius: 0; max-width: 100%; }
        }
        @page { margin: 0; size: A4; }
    </style>
</head>
<body>
<div class="screen-wrapper">

    {{-- Toolbar --}}
    <div class="toolbar">
        <div class="toolbar-left">
            <a href="{{ url()->previous() }}" class="btn btn-ghost">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                Kembali
            </a>
            <span style="color:#94a3b8;font-size:13px;">Vendor Bill <strong style="color:#1d4ed8">{{ $bill->bill_number }}</strong></span>
        </div>
        <div style="display:flex;gap:10px;">
            <button onclick="window.print()" class="btn btn-primary">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                Print Vendor Bill
            </button>
            <a href="{{ route('accounting.index', ['tab' => 'bills']) }}" class="btn btn-secondary">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12h6M9 16h6M17 21H7a2 2 0 01-2-2V5a2 2 0 012-2h7l5 5v11a2 2 0 01-2 2z"/></svg>
                Lihat Semua Bills
            </a>
        </div>
    </div>

    {{-- Bill Paper --}}
    <div class="invoice-paper">

        {{-- Header --}}
        <div class="invoice-header">
            <div class="company-brand">
                <div class="company-logo-box">R</div>
                <div class="company-name">RONA STUDIO</div>
                <div class="company-tagline">Fashion for a Better You</div>
                <div class="company-address">
                    PT Rona Busana Nusantara<br>
                    Jl. Fashion No. 1, Jakarta Selatan<br>
                    DKI Jakarta 12345, Indonesia<br>
                    Tel: +62 21 1234 5678
                </div>
            </div>
            <div class="invoice-title-block">
                <div class="invoice-label">Vendor Bill / Tagihan Pemasok</div>
                <div class="invoice-number">{{ $bill->bill_number }}</div>
                <div class="invoice-date">
                    Tanggal: {{ $bill->bill_date ? $bill->bill_date->format('d F Y') : $bill->created_at->format('d F Y') }}
                </div>
                <div class="invoice-status {{ strtolower($bill->status) }}">
                    {{ $bill->status }}
                </div>
            </div>
        </div>

        {{-- Body --}}
        <div class="invoice-body">

            {{-- Vendor & PO Info --}}
            <div class="parties-grid">
                <div class="party-block">
                    <label>Tagihan Dari Pemasok</label>
                    <div class="party-name">{{ $bill->vendor?->name ?? '—' }}</div>
                    <div class="party-detail">
                        {{ $bill->vendor?->city ?? '' }}<br>
                        Syarat Bayar: <strong>{{ $bill->vendor?->payment_terms ?? '—' }}</strong>
                    </div>
                </div>
                <div class="party-block">
                    <label>Referensi Dokumen</label>
                    @if($bill->purchaseOrder)
                    <div class="party-name" style="font-family:monospace;font-size:14px;">{{ $bill->purchaseOrder->po_number }}</div>
                    <div class="party-detail">
                        Purchase Order · {{ $bill->purchaseOrder->order_date?->format('d/m/Y') }}<br>
                        Lokasi Penerima: {{ $bill->purchaseOrder->receipt_location_code }}<br>
                        @if($bill->stockReceipt)
                        Receipt: {{ $bill->stockReceipt->receipt_number }}
                        @endif
                    </div>
                    @else
                    <div class="party-detail" style="color:#94a3b8;">Tidak ada PO terkait</div>
                    @endif
                </div>
            </div>

            {{-- Info Row --}}
            <div class="info-row">
                <div class="info-item">
                    <label>No. Bill</label>
                    <span>{{ $bill->bill_number }}</span>
                </div>
                <div class="info-item">
                    <label>Tanggal Bill</label>
                    <span>{{ $bill->bill_date ? $bill->bill_date->format('d/m/Y') : $bill->created_at->format('d/m/Y') }}</span>
                </div>
                <div class="info-item">
                    <label>Status</label>
                    <span class="badge badge-{{ strtolower($bill->status) }}">{{ $bill->status }}</span>
                </div>
                <div class="info-item">
                    <label>Sisa Tagihan</label>
                    <span style="{{ $bill->residual_amount > 0 ? 'color:#ef4444' : 'color:#16a34a' }}">
                        Rp {{ number_format($bill->residual_amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            {{-- GRNI Note --}}
            <div class="grni-note">
                <strong>Three-Way Match (SR-06):</strong>
                Tagihan ini didasarkan pada Accepted Qty yang lolos QC.
                Akun GRNI (1290) telah dikliringkan saat bill diposting.
            </div>

            {{-- Items Table --}}
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th>Produk / SKU</th>
                        <th>Qty Diterima (Accepted)</th>
                        <th>Harga Satuan (PO)</th>
                        <th>PPN 11%</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bill->lines as $i => $line)
                    <tr>
                        <td style="color:#94a3b8;font-size:12px;">{{ $i + 1 }}</td>
                        <td>
                            <div class="product-name">{{ $line->product?->name ?? 'Produk' }}</div>
                            <div class="product-sku">{{ $line->variant_sku }}</div>
                        </td>
                        <td>{{ $line->quantity }} pcs</td>
                        <td>Rp {{ number_format($line->unit_price, 0, ',', '.') }}</td>
                        <td style="color:#94a3b8;">Rp {{ number_format($line->tax_amount, 0, ',', '.') }}</td>
                        <td><strong>Rp {{ number_format($line->subtotal, 0, ',', '.') }}</strong></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:#94a3b8;padding:24px;">Tidak ada item</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Totals --}}
            <div class="totals-section">
                <div class="totals-box">
                    <div class="totals-row">
                        <label>Subtotal</label>
                        <span>Rp {{ number_format($bill->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="totals-row tax">
                        <label>PPN 11% (VAT Input)</label>
                        <span>Rp {{ number_format($bill->tax_amount, 0, ',', '.') }}</span>
                    </div>
                    @if($bill->paid_amount > 0)
                    <div class="totals-row" style="padding:8px 0;">
                        <label style="color:#16a34a;">Sudah Dibayar</label>
                        <span style="color:#16a34a;">Rp {{ number_format($bill->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($bill->residual_amount > 0)
                    <div class="totals-row" style="padding:8px 0;">
                        <label style="color:#ef4444;">Sisa Belum Dibayar</label>
                        <span style="color:#ef4444;">Rp {{ number_format($bill->residual_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="totals-row grand">
                        <label>Total Tagihan</label>
                        <span>Rp {{ number_format($bill->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Notes --}}
            <div style="background:#f0f9ff;border:1px solid #bfdbfe;border-radius:10px;padding:16px 20px;margin-bottom:4px;">
                <div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.12em;margin-bottom:6px;">Catatan Pembayaran</div>
                <div style="font-size:12px;color:#64748b;line-height:1.6;">
                    Mohon melakukan pembayaran sesuai jumlah yang tertera sebelum jatuh tempo.<br>
                    Pembayaran dikirimkan ke rekening PT Rona Busana Nusantara.
                </div>
            </div>

        </div>

        {{-- Footer --}}
        <div class="invoice-footer">
            <div class="footer-note">
                <strong>PT Rona Busana Nusantara</strong><br>
                Dicetak pada: {{ now()->format('d/m/Y H:i') }}<br>
                Dokumen ini digenerate secara otomatis oleh sistem ERP Rona Studio.
            </div>
            <div class="signature-block">
                <div class="signature-line"></div>
                <div class="signature-label">Disetujui oleh</div>
                <div class="signature-name">{{ auth()->user()?->name ?? 'Finance' }}</div>
            </div>
        </div>

    </div>

</div>

<script>
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        window.addEventListener('load', () => setTimeout(() => window.print(), 500));
    }
</script>
</body>
</html>
