{{-- Chip eines Anhangs bzw. Uploads: $name, $size, $preview (Livewire-Methode der Vorschau),
     $remove (Livewire-Methode zum Entfernen), $i (Index), $key (wire:key). PDF: Klick zeigt die Vorschau. --}}
<span class="nfm-chip badge rounded-pill d-inline-flex align-items-center gap-1" wire:key="{{ $key }}" title="{{ $name }}">
    @if (\Nfgarching\Mailer\Livewire\MailComposer::previewable($name))
        <button type="button" class="nfm-chip-text nfm-chip-preview" title="Vorschau: {{ $name }}"
            x-on:click="$wire.{{ $preview }}({{ $i }}).then(url => showPreview(url, @js($name)))">
            <i class="bi bi-file-earmark-pdf text-danger"></i> {{ $name }}
        </button>
    @else
        <span class="nfm-chip-text">{{ $name }}</span>
    @endif
    <span class="text-body-secondary fw-normal">{{ \Nfgarching\Mailer\Support\AttachmentGuard::humanSize($size) }}</span>
    <button type="button" class="btn-close nfm-chip-x" aria-label="Entfernen" wire:click="{{ $remove }}({{ $i }})"></button>
</span>
