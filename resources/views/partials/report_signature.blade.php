{{-- The signature picture (transparent PNG) above the signing line on a report card. $level: nursery | primary | secondary --}}
@php
    $sigUri = \App\Support\ReportSignatures::dataUri($level);
    $sigName = \App\Support\ReportSignatures::name($level);
    $sigTitle = \App\Support\ReportSignatures::title($level);
@endphp
<div style="height: 62px; margin-top: 8px; border-bottom: 1px solid #000; text-align: center;">
    @if($sigUri)<img src="{{ $sigUri }}" alt="Signature" style="height: 58px; max-width: 70%; object-fit: contain; display: inline-block; vertical-align: bottom;">@endif
</div>
@if($sigName)<div style="font-size: 11px; font-weight: bold; margin-top: 2px;">{{ $sigName }}</div>@endif
@if(\App\Models\AppSetting::get("sig_{$level}_title"))<div style="font-size: 11px;">{{ $sigTitle }}</div>@endif
