{{-- Offcanvas „Versandoptionen“: dieselben Optionen wie die Ansicht view = 'options', aber neben der
     Nachricht – Optionen ändern und dabei Empfänger/Text im Blick behalten. Öffnen wechselt eine
     offene Optionen-Ansicht zurück zur Nachricht, damit die Optionen nicht doppelt zu sehen sind. --}}
@php $sec = $this->security; @endphp

<div class="offcanvas offcanvas-end nfm-offcanvas" tabindex="-1" id="nfmOptions" aria-labelledby="nfmOptionsTitle"
    data-bs-backdrop="false" data-bs-scroll="true" wire:ignore.self x-on:keydown.escape.stop
    x-on:show-bs-offcanvas.dot="if ($event.target === $el && view === 'options') view = 'compose'">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="nfmOptionsTitle"><i class="bi bi-gear me-1"></i> Versandoptionen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Schließen"></button>
    </div>

    <div class="offcanvas-body">
        @unless ($result)
            @include('nfmailer::livewire.mail-composer.options', ['idp' => 'nfmOc'])
        @endunless
    </div>
</div>
