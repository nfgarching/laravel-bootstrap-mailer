{{-- Anhänge als Chips (PDF: Klick öffnet die Vorschau); Auswahl aus Akte bzw. übergebenen
     Anhängen und Datei-Upload im Offcanvas „Anhänge“ (sources) --}}
<div class="d-flex flex-wrap align-items-center gap-1 pt-2 border-top">
    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="offcanvas"
        data-bs-target="#nfmSources" aria-controls="nfmSources">
        <i class="bi bi-paperclip text-body-secondary me-1" title="Anhänge"></i>
        {{-- <i class="bi bi-paperclip me-1"></i>Anhänge --}}
        @if (count($this->presetAttachments))
            <span class="badge text-bg-secondary ms-1">{{ $this->presetsActive }}/{{ count($this->presetAttachments) }}</span>
        @endif
    </button>

    @foreach ($this->shownAttachments as $i => $a)
        @include('nfmailer::livewire.mail-composer.attachment-chip', [
            'name' => $a['name'], 'size' => $a['size'], 'i' => $i, 'key' => "att-{$i}-{$a['path']}",
            'preview' => 'previewAttachment', 'remove' => 'removeAttachment',
        ])
    @endforeach
    @foreach ($uploads as $i => $u)
        @include('nfmailer::livewire.mail-composer.attachment-chip', [
            'name' => $u->getClientOriginalName(), 'size' => $u->getSize(), 'i' => $i, 'key' => "up-{$i}-{$u->getFilename()}",
            'preview' => 'previewUpload', 'remove' => 'removeUpload',
        ])
    @endforeach

    @unless ($this->hasAttachments)
        <span class="small text-body-tertiary me-1">Keine Anhänge</span>
    @endunless

    <span wire:loading wire:target="newUploads" class="small text-body-secondary">
        <span class="spinner-border spinner-border-sm"></span> Lädt hoch …
    </span>

</div>
