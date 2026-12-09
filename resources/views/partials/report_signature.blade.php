{{--
    Signature block for primary/secondary report cards. Pass $level = 'primary'
    or 'secondary'. Falls back to a blank line when no signature is set.
--}}
@php
    $signatureDataUri = \App\Support\ReportSignatures::dataUri($level);
    $signatureName = \App\Support\ReportSignatures::name($level);
    $signatureTitle = \App\Support\ReportSignatures::title($level);
@endphp
<div style="height: 62px; margin-top: 10px; border-bottom: 1px solid #000; text-align: center;">
    @if($signatureDataUri)
        <img src="{{ $signatureDataUri }}" alt="{{ $signatureTitle }} signature"
             style="height: 58px; max-width: 100%; object-fit: contain;">
    @endif
</div>
@if($signatureName)
    <div style="text-align: center; font-size: 12px; font-weight: bold; margin-top: 2px;">
        {{ $signatureName }}
    </div>
@endif
@if($signatureTitle)
    <div style="text-align: center; font-size: 11px;">
        {{ $signatureTitle }}
    </div>
@endif
