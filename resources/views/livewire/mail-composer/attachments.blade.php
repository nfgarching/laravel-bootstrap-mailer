{{-- Anhänge als Chips (PDF: Klick öffnet die Vorschau); Auswahl aus Akte bzw. übergebenen
     Anhängen und Datei-Upload im Offcanvas „Anhänge“ (sources) --}}
@php
    $activeAttachments = array_filter($attachments, fn ($a) => $a['active'] ?? true);
    $presets = array_filter($attachments, fn ($a) => $a['origin'] === 'preset');
    $presetsActive = count(array_filter($presets, fn ($a) => $a['active'] ?? true));
@endphp

<div class="d-flex flex-wrap align-items-center gap-1 pt-2 border-top">
    <i class="bi bi-paperclip text-body-secondary me-1" title="Anhänge"></i>

    @foreach ($activeAttachments as $i => $a)
        <span class="nfm-chip badge rounded-pill d-inline-flex align-items-center gap-1"
            wire:key="att-{{ $i }}-{{ $a['path'] }}" title="{{ $a['name'] }}">
            @if (\Nfgarching\Mailer\Livewire\MailComposer::previewable($a['name']))
                <button type="button" class="nfm-chip-text nfm-chip-preview" title="Vorschau: {{ $a['name'] }}"
                    x-on:click="$wire.previewAttachment({{ $i }}).then(url => { if (url) { preview = { url, name: @js($a['name']) }; view = 'preview' } })">
                    <i class="bi bi-file-earmark-pdf text-danger"></i> {{ $a['name'] }}
                </button>
            @else
                <span class="nfm-chip-text">{{ $a['name'] }}</span>
            @endif
            <span class="text-body-secondary fw-normal">{{ \Nfgarching\Mailer\Support\AttachmentGuard::humanSize($a['size']) }}</span>
            <button type="button" class="btn-close nfm-chip-x" aria-label="Entfernen"
                wire:click="removeAttachment({{ $i }})"></button>
        </span>
    @endforeach
    @foreach ($uploads as $i => $u)
        <span class="nfm-chip badge rounded-pill d-inline-flex align-items-center gap-1"
            wire:key="up-{{ $i }}-{{ $u->getFilename() }}" title="{{ $u->getClientOriginalName() }}">
            @if (\Nfgarching\Mailer\Livewire\MailComposer::previewable($u->getClientOriginalName()))
                <button type="button" class="nfm-chip-text nfm-chip-preview" title="Vorschau: {{ $u->getClientOriginalName() }}"
                    x-on:click="$wire.previewUpload({{ $i }}).then(url => { if (url) { preview = { url, name: @js($u->getClientOriginalName()) }; view = 'preview' } })">
                    <i class="bi bi-file-earmark-pdf text-danger"></i> {{ $u->getClientOriginalName() }}
                </button>
            @else
                <span class="nfm-chip-text">{{ $u->getClientOriginalName() }}</span>
            @endif
            <span class="text-body-secondary fw-normal">{{ \Nfgarching\Mailer\Support\AttachmentGuard::humanSize($u->getSize()) }}</span>
            <button type="button" class="btn-close nfm-chip-x" aria-label="Entfernen"
                wire:click="removeUpload({{ $i }})"></button>
        </span>
    @endforeach

    @if (!count($activeAttachments) && !count($uploads))
        <span class="small text-body-tertiary me-1">Keine Anhänge</span>
    @endif

    <span wire:loading wire:target="newUploads" class="small text-body-secondary">
        <span class="spinner-border spinner-border-sm"></span> Lädt hoch …
    </span>

    {{-- Auswahl aus Akte/übergebenen Anhängen und Datei-Upload liegen im Offcanvas „Anhänge“ (sources) --}}
    <div class="ms-auto d-flex gap-1">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="offcanvas"
            data-bs-target="#nfmSources" aria-controls="nfmSources">
            <i class="bi bi-paperclip me-1"></i>Anhänge
            @if (count($presets))
                <span class="badge text-bg-secondary ms-1">{{ $presetsActive }}/{{ count($presets) }}</span>
            @endif
        </button>
    </div>
</div>