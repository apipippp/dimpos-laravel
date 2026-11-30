@php
    $flashMsg = session('success') ?? session('error') ?? ($errors->any() ? $errors->first() : null);
    $flashType = session('success') ? 'ok' : ($flashMsg ? 'err' : 'ok');
@endphp

@if ($flashMsg)
    <div class="sr-only" role="status">{{ $flashMsg }}</div>
@endif

<div
    class="popup-overlay"
    id="appPopup"
    role="dialog"
    aria-modal="true"
    aria-labelledby="appPopupTitle"
    aria-describedby="appPopupMsg"
    @if ($flashMsg)
        data-flash-msg="{{ $flashMsg }}"
        data-flash-type="{{ $flashType }}"
    @endif
    hidden
>
    <div class="popup-card" id="appPopupBox">
        <div class="popup-icon popup-icon-ok" id="appPopupIcon" aria-hidden="true"></div>
        <h3 id="appPopupTitle">Informasi</h3>
        <p id="appPopupMsg"></p>
        <div class="popup-actions">
            <button type="button" class="btn btn-ghost" id="appPopupCancel" hidden>Batal</button>
            <button type="button" class="btn btn-primary" id="appPopupOk">OK</button>
        </div>
    </div>
</div>
