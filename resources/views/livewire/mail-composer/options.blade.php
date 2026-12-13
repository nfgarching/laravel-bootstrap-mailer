{{-- Offcanvas „Versandoptionen“ neben der Nachricht: Download-Links/PIN, Bestätigungen, S/MIME, Ablage.
     Öffnen über „Optionen“ oder die Status-Badges im Footer. --}}
@php
    $sec = $this->security;
    $portal = $this->portalAvailable;
@endphp

<div class="offcanvas offcanvas-end nfm-offcanvas" tabindex="-1" id="nfmOptions" aria-labelledby="nfmOptionsTitle"
    data-bs-backdrop="false" data-bs-scroll="true" wire:ignore.self x-on:keydown.escape.stop>
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="nfmOptionsTitle"><i class="bi bi-gear me-1"></i> Versandoptionen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Schließen"></button>
    </div>

    <div class="offcanvas-body">
        @unless ($result)
            {{-- Anhänge als Download-Link bzw. über das Download-Portal --}}
            @component('nfmailer::livewire.mail-composer.section', ['icon' => 'bi-link-45deg', 'title' => 'Anhänge'])
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="nfmAsLinks" wire:model.live="asLinks">
                    <label class="form-check-label" for="nfmAsLinks">
                        {{ $portal ? 'Über das Download-Portal bereitstellen statt anhängen' : 'Als Download-Link statt Anhang senden' }}
                        @if (config('nfmailer.links.expires_days'))
                            <span class="text-body-secondary small">(gültig {{ config('nfmailer.links.expires_days') }} Tage)</span>
                        @endif
                    </label>
                </div>
                @if ($asLinks && $portal)
                    <div class="nfm-hint">
                        Jeder Empfänger – auch unter CC und BCC – erhält eine eigene E-Mail mit seinem persönlichen Link.
                        Die Empfänger sehen einander dabei nicht.
                    </div>
                @endif
                @unless ($this->hasAttachments)
                    <div class="nfm-hint">Wirkt nur, wenn Anhänge vorhanden sind.</div>
                @endunless

                @if ($asLinks)
                    <div class="ms-4 mt-2">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="nfmUsePin" wire:model.live="usePin">
                            <label class="form-check-label" for="nfmUsePin">
                                {{ $portal ? 'Abruf mit Passwort schützen (je Empfänger)' : 'Download mit PIN schützen' }}</label>
                        </div>
                        @if ($usePin)
                            <div class="form-check mb-0 mt-1">
                                <input class="form-check-input" type="checkbox" id="nfmPinByMail" wire:model.live="pinByMail">
                                <label class="form-check-label" for="nfmPinByMail">
                                    {{ $portal ? 'Passwort' : 'PIN' }} zusätzlich per separater E-Mail senden
                                    <span class="text-body-secondary small">(sonst telefonisch/SMS mitteilen)</span>
                                </label>
                            </div>
                        @endif
                    </div>
                @endif
            @endcomponent

            {{-- Bestätigungen wie in Thunderbird: Lesebestätigung (MDN) und Zustellbestätigung (DSN) --}}
            @component('nfmailer::livewire.mail-composer.section', ['icon' => 'bi-envelope-check', 'title' => 'Bestätigungen'])
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="nfmMdn" wire:model.live="mdn">
                    <label class="form-check-label" for="nfmMdn">Lesebestätigung anfordern</label>
                </div>
                <div class="nfm-hint">
                    Ob eine Bestätigung kommt, entscheidet das Mailprogramm des Empfängers.
                    @if ($mdnTo = \Nfgarching\Mailer\Mail\ComposedMail::mdnAddress())
                        Sie geht an {{ $mdnTo }}.
                    @endif
                </div>

                <div class="form-check form-switch mb-0 mt-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="nfmDsn" wire:model.live="dsn">
                    <label class="form-check-label" for="nfmDsn">Zustellbestätigung anfordern</label>
                </div>
                <div class="nfm-hint {{ $dsn && $this->dsnSupported === false ? 'text-warning-emphasis' : '' }}">
                    @if ($this->dsnSupported === false)
                        <i class="bi bi-exclamation-triangle"></i> Der Mailserver bietet keine Zustellbestätigung an – die Mail
                        geht dann ohne hinaus.
                    @else
                        Der Mailserver des Empfängers meldet die Zustellung bzw. einen Fehler zurück{{ $this->dsnSupported === null ? ' (nur wenn der eigene Mailserver das unterstützt)' : '' }}.
                    @endif
                </div>
            @endcomponent

            {{-- S/MIME --}}
            @if ($sec['signs'] || $sec['canEncrypt'])
                @component('nfmailer::livewire.mail-composer.section', ['icon' => 'bi-shield-lock', 'title' => 'Sicherheit (S/MIME)'])
                    @if ($sec['signs'])
                        <div class="mb-2" title="Die E-Mail wird mit dem S/MIME-Zertifikat der Kanzlei signiert">
                            <i class="bi bi-patch-check text-success"></i> Wird signiert
                        </div>
                    @endif

                    @if ($sec['canEncrypt'])
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="nfmEncrypt"
                                wire:model.live="encrypt" @disabled(!$sec['encryptPossible'])>
                            <label class="form-check-label" for="nfmEncrypt">
                                <i class="bi {{ $encrypt && $sec['encryptPossible'] ? 'bi-lock-fill text-success' : 'bi-unlock' }}"></i>
                                Verschlüsseln
                            </label>
                        </div>

                        @if ($sec['missing'])
                            <div class="alert alert-warning small py-2 mt-2 mb-0">
                                Verschlüsselung nicht möglich für: {{ implode(', ', $sec['missing']) }}
                                @if ($sec['canLookup'])
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary bg-body"
                                            wire:click="lookupCertificates" wire:loading.attr="disabled"
                                            wire:target="lookupCertificates"
                                            title="Sucht in den öffentlichen Verzeichnissen der Zertifizierungsstellen (D-Trust, DFN, TeleSec, SwissSign). Die Adressen werden dabei an diese Verzeichnisse übermittelt.">
                                            <span wire:loading.remove wire:target="lookupCertificates"><i class="bi bi-search"></i></span>
                                            <span wire:loading wire:target="lookupCertificates" class="spinner-border spinner-border-sm"></span>
                                            Zertifikate in öffentlichen Verzeichnissen suchen
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @elseif ($encrypt && $sec['encryptPossible'])
                            <div class="small text-body-secondary mt-1">Hinweis: Der Betreff wird nicht verschlüsselt.</div>
                        @endif

                        @if ($lookupResults)
                            <ul class="list-unstyled small text-body-secondary mt-2 mb-0">
                                @foreach ($lookupResults as $line)
                                    <li wire:key="lookup-{{ $loop->index }}"><i class="bi bi-search"></i> {{ $line }}</li>
                                @endforeach
                            </ul>
                        @endif
                    @endif
                @endcomponent
            @endif

            {{-- Gesendete Mail ablegen: der mailer löst nach dem Versand MailSent aus, die Anwendung legt ab --}}
            @if (config('nfmailer.archive.enabled', false))
                @component('nfmailer::livewire.mail-composer.section', ['icon' => 'bi-archive', 'title' => 'Ablage'])
                    {{-- Gleiche Wahl wie der Ablage-Knopf im Footer (archive) --}}
                    @php
                        $target = $this->archiveTarget;
                        $label = $target['label'] ?? \Illuminate\Support\Str::headline((string) config('nfmailer.archive.into', 'dokument'));
                        $choices = array_filter([
                            'existing' => $target ? "Zu {$label} #{$target['id']} hinzufügen" : null,
                            'new' => "Als neues {$label} ablegen",
                            'none' => 'Nicht ablegen',
                        ]);
                    @endphp
                    @foreach ($choices as $value => $text)
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="radio" name="nfmArchiveMode" id="nfmArchive-{{ $value }}"
                                wire:click="setArchiveMode('{{ $value }}')" @checked($this->archiveMode === $value)>
                            <label class="form-check-label" for="nfmArchive-{{ $value }}">{{ $text }}</label>
                        </div>
                    @endforeach
                @endcomponent
            @endif
        @endunless
    </div>
</div>
