{{--
    E-Mail verfassen – Hülle für Modal (über die ModalRegistry in jedes Layout) und
    eigenständige Seite (Route nfmailer.compose, Popup oder Tab).

    Aufbau (Partials unter mail-composer/):
      content          Kopf, Inhalt (Nachricht | PDF-Vorschau | Ergebnis) und Footer
      recipients       An/CC/BCC mit Chips und Inline-Vorschlägen
      body             Betreff, Nachricht, KI/Diktat, Signatur
      attachments      Anhang-Chips (attachment-chip), Knopf zum Offcanvas „Anhänge“
      footer           Status (Empfänger, Versandoptionen, Entwurf) und Knöpfe
      result           Bestätigung nach Versand mit PIN bzw. Passwörtern
      options          Offcanvas „Versandoptionen“ (Download-Links, Bestätigungen, S/MIME, Ablage)
      addressbook      Offcanvas: Suche, Vorschläge, Favoriten, Mehrfachauswahl
      sources          Offcanvas: Upload, übergebene Anhänge und Dokumente der Akte
      assets           CSS und Alpine-Komponente nfmComposer

    Die Offcanvas liegen im DOM innerhalb der Hülle: ohne Backdrop und mit scroll=true
    aktivieren sie keine eigene Fokusfalle, die des Modals bleibt intakt und lässt den Fokus
    in die Offcanvas. Alpine-Zustand (nfmComposer): view (compose|preview), side (Offcanvas
    offen), preview ({url, name} des angezeigten PDF-Anhangs).
--}}
<div>
    @if ($page)
        {{-- Eigenständige Seite: nach Versand bzw. Übergabe ans Mailprogramm schließt sich das Fenster
             bzw. das iframe-Modal (closePopup() im Layout layout::popup).
             data-frame-fill: Höhe über 100dvh – im iframe-Modal (layout::parts.modal-frame) volle Höhe.
             'nfmailer-sent' geht an das aufrufende Fenster (iframe-Modal: window.parent, Popup:
             window.opener), damit es neu laden kann (z. B. die Rechnungsansicht von invoicing) --}}
        <div class="nfm nfm-page py-3 px-2" id="nfmailerPage" data-frame-fill x-data="nfmComposer()" :class="{ 'nfm-side-open': side }"
            x-init="$el.querySelector('.nfm-free')?.focus()"
            x-on:nfmailer-hide.window="setTimeout(() => closePopup(), 500)"
            x-on:nfmailer-sent.window="notifyCaller($event.detail?.id)">
            <div class="modal-content border rounded nfm-dialog mx-auto">
                @include('nfmailer::livewire.mail-composer.content')
            </div>

            @include('nfmailer::livewire.mail-composer.offcanvas')
        </div>
    @else
        <div class="modal fade nfm" id="nfmailerModal" tabindex="-1" aria-labelledby="nfmailerTitle"
            aria-hidden="true" wire:ignore.self x-data="nfmComposer()" :class="{ 'nfm-side-open': side }"
            x-on:nfmailer-show.window="view = 'compose'; bootstrap.Modal.getOrCreateInstance($el).show()"
            x-on:nfmailer-hide.window="bootstrap.Modal.getOrCreateInstance($el).hide()"
            x-on:hidden-bs-modal.dot="$wire.autosave()"
            x-on:shown-bs-modal.dot="$el.querySelector('.nfm-free')?.focus()"
            x-on:hide-bs-modal.dot="closeSide()">
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down nfm-dialog">
                <div class="modal-content">
                    @include('nfmailer::livewire.mail-composer.content')
                </div>
            </div>

            @include('nfmailer::livewire.mail-composer.offcanvas')
        </div>
    @endif

    @include('nfmailer::livewire.mail-composer.assets')
</div>
