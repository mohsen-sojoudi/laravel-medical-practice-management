<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('ui.report_export_title') }}</title>
    <style>
        body{font-family:Tahoma,Arial,sans-serif;color:#172033;margin:28px;line-height:1.7}
        h1{font-size:22px;margin-bottom:8px} .muted{color:#64748b;font-size:12px;margin-bottom:20px}
        table{width:100%;border-collapse:collapse;margin:14px 0 24px} th,td{border:1px solid #cbd5e1;padding:9px 12px;text-align:start} th{background:#e2e8f0}
        .section{font-size:16px;font-weight:bold;margin-top:22px} .number{font-variant-numeric:tabular-nums}
        @media print{body{margin:12mm} .no-print{display:none!important} table{page-break-inside:avoid}}
    </style>
    @if($printMode)<script>window.addEventListener('load',()=>window.print());</script>@endif
</head>
<body>
    @if($printMode)<div class="no-print" style="margin-bottom:20px"><button onclick="window.print()">{{ __('ui.export_pdf') }}</button></div>@endif
    <h1>{{ __('ui.report_export_title') }}</h1>
    <div class="muted">{{ __('ui.report_period') }}: {{ $filters['from'] }} — {{ $filters['to'] }} | {{ __('ui.generated_at') }}: {{ now()->format('Y-m-d H:i') }}</div>

    <div class="section">{{ __('ui.report_summary') }}</div>
    <table>
        <thead><tr><th>{{ __('ui.details') }}</th><th>{{ __('ui.total') }}</th></tr></thead>
        <tbody>
            <tr><td>{{ __('ui.report_patients_total') }}</td><td class="number">{{ $report['patients']['total'] }}</td></tr>
            <tr><td>{{ __('ui.report_new_patients') }}</td><td class="number">{{ $report['patients']['new_in_period'] }}</td></tr>
            <tr><td>{{ __('ui.report_appointments_total') }}</td><td class="number">{{ $report['appointments']['total'] }}</td></tr>
        </tbody>
    </table>

    <div class="section">{{ __('ui.report_payment_currency') }}</div>
    <table><thead><tr><th>{{ __('ui.currency') }}</th><th>{{ __('ui.received_payments') }}</th></tr></thead><tbody>
        @forelse($report['payments'] as $payment)
            <tr><td>{{ $payment->currency }}</td><td class="number">{{ number_format((float) $payment->total, 2) }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('ui.no_report_data') }}</td></tr>
        @endforelse
    </tbody></table>

    <div class="section">{{ __('ui.report_appointment_status') }}</div>
    <table><thead><tr><th>{{ __('ui.status') }}</th><th>{{ __('ui.total') }}</th></tr></thead><tbody>
        @forelse($report['appointments']['by_status'] as $row)
            <tr><td>{{ __('ui.status_'.$row->status) }}</td><td class="number">{{ $row->total }}</td></tr>
        @empty
            <tr><td colspan="2">{{ __('ui.no_report_data') }}</td></tr>
        @endforelse
    </tbody></table>
</body>
</html>
