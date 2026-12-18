<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $venta->tipo_comprobante_label }} {{ $venta->numero_comprobante }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px;
            background: #e2e8f0;
            color: #0f172a;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }
        .toolbar {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 0 auto 18px;
            max-width: 820px;
        }
        .toolbar a, .toolbar button {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #fff;
            color: #334155;
            cursor: pointer;
            font: inherit;
            font-weight: 600;
            padding: 9px 16px;
            text-decoration: none;
        }
        .toolbar button {
            background: #0f766e;
            border-color: #0f766e;
            color: #fff;
        }
        .sheet {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, .12);
            margin: 0 auto;
            max-width: 820px;
            overflow: hidden;
            position: relative;
        }
        .header {
            background: linear-gradient(135deg, #0f766e, #134e4a);
            color: #fff;
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding: 28px 32px;
        }
        .brand { font-size: 22px; font-weight: 800; letter-spacing: -.02em; margin: 0; }
        .slogan { color: #99f6e4; font-size: 12px; margin: 4px 0 0; }
        .company-meta { color: #ccfbf1; font-size: 11px; margin-top: 14px; line-height: 1.7; }
        .doc { text-align: right; }
        .doc-label {
            color: #99f6e4;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
        }
        .doc-number { font-size: 20px; font-weight: 800; margin-top: 4px; }
        .doc-date { color: #ccfbf1; font-size: 11px; margin-top: 6px; }
        .status {
            border: 1px solid rgba(255, 255, 255, .35);
            border-radius: 999px;
            display: inline-block;
            font-size: 10px;
            font-weight: 700;
            margin-top: 10px;
            padding: 3px 10px;
            text-transform: uppercase;
        }
        .body { padding: 28px 32px 32px; }
        .grid { display: grid; gap: 16px; grid-template-columns: 1fr 1fr; margin-bottom: 24px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; }
        .box-title { color: #64748b; font-size: 10px; font-weight: 700; letter-spacing: .12em; margin-bottom: 5px; text-transform: uppercase; }
        .box strong { display: block; font-size: 14px; }
        .box span { color: #64748b; display: block; font-size: 11px; margin-top: 2px; }
        table { border-collapse: collapse; width: 100%; }
        thead th {
            background: #f1f5f9;
            color: #475569;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .08em;
            padding: 10px 12px;
            text-align: left;
            text-transform: uppercase;
        }
        thead th.num, tbody td.num { text-align: right; }
        tbody td { border-bottom: 1px solid #e2e8f0; padding: 11px 12px; vertical-align: top; }
        tbody tr:last-child td { border-bottom: 0; }
        .item-desc { font-weight: 600; }
        .item-meta { color: #94a3b8; font-size: 10px; }
        .totals { display: flex; justify-content: flex-end; margin-top: 18px; }
        .totals table { max-width: 320px; }
        .totals td { border: 0; padding: 4px 0; }
        .totals .label { color: #64748b; padding-right: 28px; }
        .totals .value { font-weight: 600; text-align: right; }
        .totals .grand td {
            border-top: 1px solid #cbd5e1;
            font-size: 17px;
            font-weight: 800;
            padding-top: 10px;
        }
        .totals .grand .value { color: #0f766e; }
        .payments { margin-top: 24px; }
        .section-title { font-size: 12px; font-weight: 700; margin: 0 0 8px; }
        .payment-line { display: flex; justify-content: space-between; border-bottom: 1px dashed #e2e8f0; padding: 6px 0; }
        .payment-line span:last-child { font-weight: 600; }
        .saldo { display: flex; justify-content: space-between; font-weight: 700; margin-top: 8px; }
        .saldo.pending { color: #b45309; }
        .saldo.paid { color: #047857; }
        .notes { background: #f8fafc; border-left: 3px solid #14b8a6; border-radius: 6px; color: #475569; font-size: 11px; margin-top: 22px; padding: 10px 14px; white-space: pre-line; }
        .footer { border-top: 1px solid #e2e8f0; color: #94a3b8; font-size: 10px; margin-top: 26px; padding-top: 14px; text-align: center; }
        .watermark {
            color: rgba(225, 29, 72, .12);
            font-size: 90px;
            font-weight: 900;
            left: 50%;
            letter-spacing: .08em;
            position: absolute;
            top: 46%;
            transform: translate(-50%, -50%) rotate(-24deg);
            white-space: nowrap;
        }
        @media (max-width: 640px) {
            .header, .body { padding-left: 20px; padding-right: 20px; }
            .header { flex-direction: column; }
            .doc { text-align: left; }
            .grid { grid-template-columns: 1fr; }
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; padding: 0; }
            .sheet { border-radius: 0; box-shadow: none; max-width: none; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('ventas.show', $venta) }}">Volver a la venta</a>
        <button type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <main class="sheet">
        @if ($venta->estado === 'anulada')
            <div class="watermark">ANULADA</div>
        @endif

        <header class="header">
            <div>
                <p class="brand">{{ $empresa['nombre'] }}</p>
                <p class="slogan">{{ $empresa['eslogan'] }}</p>
                <div class="company-meta">
                    NIT: {{ $empresa['nit'] }}<br>
                    {{ $empresa['direccion'] }} · {{ $empresa['ciudad'] }}<br>
                    Tel. {{ $empresa['telefono'] }} · {{ $empresa['email'] }}
                </div>
            </div>
            <div class="doc">
                <p class="doc-label">{{ $venta->tipo_comprobante_label }}</p>
                <p class="doc-number">{{ $venta->numero_comprobante }}</p>
                <p class="doc-date">{{ $venta->fecha_label }} · {{ $venta->vendedor?->name }}</p>
                <span class="status">{{ $venta->estado_label }}</span>
            </div>
        </header>

        <div class="body">
            <div class="grid">
                <div class="box">
                    <p class="box-title">Cliente</p>
                    <strong>{{ $venta->cliente_nombre }}</strong>
                    <span>{{ $venta->cliente_documento ? 'CI/NIT: '.$venta->cliente_documento : 'Sin documento' }}</span>
                    @if ($venta->cliente?->telefono)
                        <span>Tel. {{ $venta->cliente->telefono }}</span>
                    @endif
                </div>
                <div class="box">
                    <p class="box-title">Detalle del comprobante</p>
                    <strong>Venta {{ $venta->codigo }}</strong>
                    <span>{{ $venta->items->count() }} ítem(s) · Precios con IVA incluido</span>
                    @if ($venta->ordenServicio)
                        <span>Orden {{ $venta->ordenServicio->codigo }} · {{ $venta->ordenServicio->equipo?->descripcion }}</span>
                    @endif
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Descripción</th>
                        <th class="num">Cant.</th>
                        <th class="num">P. unitario</th>
                        <th class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($venta->items as $item)
                        <tr>
                            <td>
                                <span class="item-desc">{{ $item->descripcion }}</span>
                                @if ($item->producto?->codigo)
                                    <span class="item-meta">Código {{ $item->producto->codigo }}</span>
                                @endif
                            </td>
                            <td class="num">{{ $item->cantidad }}</td>
                            <td class="num">Bs {{ number_format((float) $item->precio_unitario, 2, '.', ',') }}</td>
                            <td class="num">Bs {{ number_format((float) $item->subtotal, 2, '.', ',') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals">
                <table>
                    <tr>
                        <td class="label">Subtotal (sin IVA)</td>
                        <td class="value">Bs {{ number_format((float) $venta->subtotal, 2, '.', ',') }}</td>
                    </tr>
                    <tr>
                        <td class="label">IVA 15%</td>
                        <td class="value">Bs {{ number_format((float) $venta->iva, 2, '.', ',') }}</td>
                    </tr>
                    @if ((float) $venta->descuento > 0)
                        <tr>
                            <td class="label">Descuento</td>
                            <td class="value">− Bs {{ number_format((float) $venta->descuento, 2, '.', ',') }}</td>
                        </tr>
                    @endif
                    <tr class="grand">
                        <td class="label">Total</td>
                        <td class="value">Bs {{ number_format((float) $venta->total, 2, '.', ',') }}</td>
                    </tr>
                </table>
            </div>

            <div class="payments">
                <p class="section-title">Cobros registrados</p>
                @forelse ($venta->pagos as $pago)
                    <div class="payment-line">
                        <span>{{ $pago->fecha_label }} · {{ $pago->metodo_pago_label }}{{ $pago->referencia ? ' · '.$pago->referencia : '' }}</span>
                        <span>Bs {{ number_format((float) $pago->monto, 2, '.', ',') }}</span>
                    </div>
                @empty
                    <p style="color:#94a3b8; font-size:11px; margin:0;">Sin cobros registrados.</p>
                @endforelse

                <div class="saldo {{ $venta->saldo > 0 ? 'pending' : 'paid' }}">
                    <span>{{ $venta->saldo > 0 ? 'Saldo pendiente' : 'Pagado' }}</span>
                    <span>Bs {{ number_format($venta->saldo > 0 ? $venta->saldo : (float) $venta->total, 2, '.', ',') }}</span>
                </div>
            </div>

            @if ($venta->notas)
                <div class="notes">{{ $venta->notas }}</div>
            @endif

            <p class="footer">
                Gracias por confiar en {{ $empresa['nombre'] }}. Documento generado por el sistema el
                {{ now()->format('d/m/Y H:i') }}.
            </p>
        </div>
    </main>
</body>
</html>
