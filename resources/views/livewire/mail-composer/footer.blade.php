{{-- Footer: links Status (Versandoptionen als Badges – Klick öffnet die Versandoptionen –, Stand
     des Entwurfs); rechts Optionen · Schließen · Entwurf (▾ verwerfen) · Senden (▾ Mailprogramm) --}}
@if ($result)
    <button type="button" class="btn btn-primary ms-auto" wire:click="closeResult">Schließen</button>
@else
    <div class="d-flex flex-wrap align-items-center gap-2 me-auto small">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="offcanvas"
            data-bs-target="#nfmOptions" aria-controls="nfmOptions"
            title="Versandoptionen: Download-Links, Bestätigungen, Verschlüsselung">
            <i class="bi bi-gear"></i>
        </button>
        <button type="button"
            class="btn btn-link btn-sm p-0 text-decoration-none d-inline-flex flex-wrap align-items-center gap-1"
            data-bs-toggle="offcanvas" data-bs-target="#nfmOptions" aria-controls="nfmOptions" title="Versandoptionen">
            @if ($sec['signs'])
                <span class="badge text-bg-light border"><i class="bi bi-patch-check text-success"></i>
                    signiert</span>
            @endif
            @if ($sec['canEncrypt'] && $encrypt)
                @if ($sec['encryptPossible'])
                    <span class="badge text-bg-light border"><i class="bi bi-lock-fill text-success"></i>
                        verschlüsselt</span>
                @elseif ($sec['missing'])
                    <span class="badge text-bg-warning"><i class="bi bi-unlock"></i> nicht verschlüsselbar
                        ({{ count($sec['missing']) }})</span>
                @endif
            @endif
            @if ($mdn)
                <span class="badge text-bg-light border" title="Lesebestätigung angefordert"><i class="bi bi-eye"></i>
                    Lesebestätigung</span>
            @endif
            @if ($dsn)
                <span class="badge {{ $this->dsnSupported === false ? 'text-bg-warning' : 'text-bg-light border' }}"
                    title="{{ $this->dsnSupported === false ? 'Der Mailserver bietet keine Zustellbestätigung an' : 'Zustellbestätigung angefordert' }}"><i
                        class="bi bi-truck"></i> Zustellbestätigung</span>
            @endif
            @if ($asLinks && $this->hasAttachments)
                <span class="badge text-bg-light border"><i class="bi bi-link-45deg"></i>
                    {{ $this->portalAvailable ? 'Portal-Link' : 'Download-Link' }}{{ $usePin ? ($this->portalAvailable ? ' + Passwort' : ' + PIN') : '' }}</span>
            @endif
        </button>

        @if (config('nfmailer.drafts.enabled', true))
            @php
                $draft = $this->draftState;
                $fmt = fn ($t) => $t?->isToday() ? $t->format('H:i') : $t?->format('d.m. H:i');
            @endphp
            <span class="text-body-secondary text-nowrap" wire:loading.remove wire:target="saveDraft,autosave">
                @if ($draft['elsewhere'] ?? null)
                    <span class="badge text-bg-warning" title="Details im Menü am Entwurf-Knopf">
                        <i class="bi bi-exclamation-triangle"></i>
                        {{ $draft['elsewhere'] === 'gone' ? 'Entwurf nicht mehr vorhanden' : 'Entwurf anderswo geändert' }}</span>
                @elseif ($this->dirty)
                    {{-- <i class="bi bi-circle-fill text-warning nfm-dot" title="Ungespeicherte Änderungen"></i> --}}
                @elseif ($draft['savedAt'] ?? null)
                    {{-- <i class="bi bi-check2"></i> Entwurf {{ $fmt($draft['savedAt']) }} --}}
                @endif
            </span>
            <span class="text-body-secondary text-nowrap" wire:loading wire:target="saveDraft,autosave">
                <span class="spinner-border spinner-border-sm"></span> speichert …
            </span>
        @endif
    </div>
    <div class="btn-group btn-group-sm" role="group">
        @if (config('nfmailer.drafts.enabled', true))
            {{-- wire:dirty (ohne wire:target): Eingaben im Browser, die noch nicht übertragen sind --}}
            <div class="btn-group btn-group-sm" wire:dirty.class="nfm-changed">
                @if ($draftId)
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="visually-hidden">Weitere Entwurfsaktionen</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end nfm-draft-menu">
                        {{-- Stand des Entwurfs: eigene Fassung, ungespeicherte Änderungen, Änderung in anderem Fenster --}}
                        <li>
                            <h6 class="dropdown-header">Entwurf · Version {{ $draft['version'] }}</h6>
                        </li>
                        <li class="px-3 small">
                            @if ($draft['savedAt'])
                                <div><i class="bi bi-clock-history me-1"></i>
                                    {{ $draft['savedAt']->format('d.m.Y') }} um {{ $draft['savedAt']->format('H:i') }}</div>
                            @endif
                            @if ($this->dirty)
                                <div class="text-warning-emphasis"><i class="bi bi-circle-fill nfm-dot me-1"></i>
                                    ungespeicherte Änderungen</div>
                            @endif
                            @if ($draft['elsewhere'] === 'changed')
                                <div class="text-warning-emphasis mt-1"><i class="bi bi-exclamation-triangle me-1"></i>
                                    In einem anderen Fenster geändert: Version {{ $draft['otherVersion'] }}
                                    @if ($draft['otherAt'])
                                        vom {{ $draft['otherAt']->format('d.m.Y') }} um {{ $draft['otherAt']->format('H:i') }}
                                    @endif
                                </div>
                            @elseif ($draft['elsewhere'] === 'gone')
                                <div class="text-warning-emphasis mt-1"><i class="bi bi-exclamation-triangle me-1"></i>
                                    Inzwischen versandt oder gelöscht.</div>
                            @endif
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        @if ($draft['elsewhere'] === 'changed')
                            <li><button type="button" class="dropdown-item" wire:click="reloadDraft"
                                    @if ($this->dirty) wire:confirm="Die Fassung aus dem anderen Fenster laden? Ihre Änderungen hier gehen verloren." @endif>
                                    <i class="bi bi-arrow-clockwise me-2"></i>Andere Fassung laden</button></li>
                            <li><button type="button" class="dropdown-item" wire:click="saveDraft(true)">
                                    <i class="bi bi-floppy me-2"></i>Meine Fassung speichern</button></li>
                        @elseif ($draft['elsewhere'] === 'gone')
                            <li><button type="button" class="dropdown-item" wire:click="saveAsNewDraft">
                                    <i class="bi bi-floppy me-2"></i>Als neuen Entwurf speichern</button></li>
                        @endif
                        @unless ($draft['elsewhere'] === 'gone')
                            <li><button type="button" class="dropdown-item text-danger" wire:click="discardDraft"
                                    wire:confirm="Entwurf löschen?"><i class="bi bi-trash me-2"></i>Entwurf
                                    verwerfen</button></li>
                        @endunless
                    </ul>
                @endif
                {{-- Noch nie gespeichert: immer aktiv. Sonst erst bei Änderungen: gespeicherter Stand weicht
                     ab ($this->dirty) oder es gibt Eingaben, die noch nicht beim Server sind (nfm-changed am
                     btn-group, siehe assets) --}}
                <button type="button" class="btn btn-outline-secondary nfm-save {{ ! $draftId || $this->dirty ? '' : 'nfm-save-idle' }}"
                    wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft,send,newUploads"
                    title="Als Entwurf speichern">
                    <i class="bi bi-floppy"></i>
                    {{-- <span class="d-none d-md-inline ms-1">Entwurf</span> --}}
                </button>
            </div>
        @endif
        {{-- Schließen speichert ungesicherte Änderungen als Entwurf (Modal: hidden.bs.modal → autosave) --}}
        <button type="button" class="btn btn-outline-secondary"
            @if ($page) x-on:click="$wire.autosave().then(() => closePopup())" @else data-bs-dismiss="modal" @endif>
            Schließen
        </button>
    </div>

    <div class="btn-group" x-on:nfmailer-mailto.window="window.top.location.href = $event.detail.url">
        <button type="button" class="btn btn-primary" wire:click="send" wire:loading.attr="disabled"
            wire:target="send,mailto,newUploads">
            <span wire:loading wire:target="send" class="spinner-border spinner-border-sm me-1"></span>
            <i class="bi bi-send" wire:loading.remove wire:target="send"></i> Senden
        </button>
        <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown"
            aria-expanded="false" wire:loading.attr="disabled" wire:target="send,mailto,newUploads">
            <span class="visually-hidden">Weitere Versandarten</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><button type="button" class="dropdown-item" wire:click="mailto">
                    <i class="bi bi-box-arrow-up-right me-2"></i>Im Mailprogramm öffnen
                    <div class="small text-body-secondary ms-4">ohne Anhänge, ohne Protokoll</div>
                </button></li>
        </ul>
    </div>
@endif
