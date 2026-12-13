{{-- Ablage nach dem Versand (nfmailer.archive) als Schalter neben „Signatur“ (nfm-switch):
     an = ablegen. Ohne zugeordneten Datensatz (Kontext nfmailer.archive.into, z. B. Dokument)
     heißt er „Neues Dokument“; mit zugeordnetem Datensatz wählt der Pfeil daneben
     „Zu Dokument #34 hinzufügen“ oder „Neues Dokument anlegen“. --}}
@php
    $mode = $this->archiveMode;
    $target = $this->archiveTarget;
    $label = $target['label'] ?? \Illuminate\Support\Str::headline((string) config('nfmailer.archive.into', 'dokument'));
    $on = $mode !== 'none';
    // Ausschalten → none; Einschalten → hinzufügen, wenn ein Datensatz da ist, sonst neu
    $toggle = $on ? 'none' : ($target ? 'existing' : 'new');
    $text = $mode === 'existing' ? "Zu {$label} #{$target['id']}" : "Neues {$label}";
@endphp

@if ($mode !== null)
    <div class="form-check form-switch nfm-switch"
        title="{{ $on ? "Gesendete Mail wird abgelegt: {$text}" : 'Gesendete Mail nicht ablegen' }}">
        <input class="form-check-input" type="checkbox" role="switch" id="nfmArchiveSwitch"
            wire:click="setArchiveMode('{{ $toggle }}')" @checked($on)>
        <label class="form-check-label" for="nfmArchiveSwitch">
            <i class="bi {{ $mode === 'existing' ? 'bi-file-earmark-arrow-down' : 'bi-file-earmark-plus' }} {{ $on ? 'text-success' : '' }}"></i><span
                class="d-none d-sm-inline ms-1">{{ $text }}</span>
        </label>
        @if ($target && $on)
            <div class="dropdown d-inline-block">
                <button type="button" class="btn btn-link btn-sm text-decoration-none text-body-secondary p-0 ms-1"
                    data-bs-toggle="dropdown" aria-expanded="false" title="Ablage wählen">
                    <i class="bi bi-chevron-down"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach (['existing' => ['bi-file-earmark-arrow-down', "Zu {$label} #{$target['id']} hinzufügen"], 'new' => ['bi-file-earmark-plus', "Neues {$label} anlegen"]] as $value => [$icon, $choice])
                        <li><button type="button" class="dropdown-item d-flex align-items-center {{ $mode === $value ? 'active' : '' }}"
                                wire:click="setArchiveMode('{{ $value }}')">
                                <i class="bi {{ $icon }} me-2"></i>{{ $choice }}
                                @if ($mode === $value)
                                    <i class="bi bi-check2 ms-auto ps-3"></i>
                                @endif
                            </button></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
