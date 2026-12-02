{{-- Entwürfe: Popup-Seite, aus der Navbar im iframe-Modal geöffnet (SHIFT = Popup, CTRL = Tab).
     Überschrift nur im Popup/Tab – im iframe-Modal steht der Titel im Modal-Kopf. --}}
<x-popup-layout>

    <div class="container-fluid py-3">
        <div class="frame-hide">
            <h2>E-Mail-Entwürfe</h2>
            <hr>
        </div>

        @livewire('nf-mail-drafts')
    </div>

</x-popup-layout>
