{{-- Versandoptionen: Ansicht im Composer (Alpine view = 'options') und Offcanvas „Versandoptionen“
     (options-offcanvas). Beide Stellen binden dieselben Livewire-Properties; $idp hält die
     Element-IDs eindeutig. --}}
@php
    $idp ??= 'nfm';
    $total = count($to) + count($cc) + count($bcc);
    $hasAttachments = count(array_filter($attachments, fn ($a) => $a['active'] ?? true)) || count($uploads);
@endphp

<div class="mx-auto" style="max-width: 40rem">

    {{-- Anhänge als Download-Link --}}
    <h6 class="text-body-secondary text-uppercase small fw-semibold mb-2"><i class="bi bi-link-45deg"></i> Anhänge</h6>
    <div class="border rounded p-3 mb-4">
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="{{ $idp }}AsLinks" wire:model.live="asLinks">
            <label class="form-check-label" for="{{ $idp }}AsLinks">
                {{ $this->portalAvailable ? 'Über das Download-Portal bereitstellen statt anhängen' : 'Als Download-Link statt Anhang senden' }}
                @if (config('nfmailer.links.expires_days'))
                    <span class="text-body-secondary small">(gültig {{ config('nfmailer.links.expires_days') }} Tage)</span>
                @endif
            </label>
        </div>
        @if ($asLinks && $this->portalAvailable)
            <div class="small text-body-secondary ms-5 mt-1">
                Jeder Empfänger – auch unter CC und BCC – erhält eine eigene E-Mail mit seinem persönlichen Link.
                Die Empfänger sehen einander dabei nicht.
            </div>
        @endif
        @unless ($hasAttachments)
            <div class="small text-body-secondary ms-5">Wirkt nur, wenn Anhänge vorhanden sind.</div>
        @endunless

        @if ($asLinks)
            <div class="ms-4 mt-2">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="{{ $idp }}UsePin"
                        wire:model.live="usePin">
                    <label class="form-check-label" for="{{ $idp }}UsePin">{{ $this->portalAvailable ? 'Abruf mit Passwort schützen (je Empfänger)' : 'Download mit PIN schützen' }}</label>
                </div>
                @if ($usePin)
                    <div class="form-check mb-0 mt-1">
                        <input class="form-check-input" type="checkbox" id="{{ $idp }}PinByMail" wire:model.live="pinByMail">
                        <label class="form-check-label" for="{{ $idp }}PinByMail">
                            {{ $this->portalAvailable ? 'Passwort' : 'PIN' }} zusätzlich per separater E-Mail senden
                            <span class="text-body-secondary small">(sonst telefonisch/SMS mitteilen)</span>
                        </label>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Bestätigungen wie in Thunderbird: Lesebestätigung (MDN) und Zustellbestätigung (DSN) --}}
    <h6 class="text-body-secondary text-uppercase small fw-semibold mb-2"><i class="bi bi-envelope-check"></i>
        Bestätigungen</h6>
    <div class="border rounded p-3 mb-4">
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="{{ $idp }}Mdn" wire:model.live="mdn">
            <label class="form-check-label" for="{{ $idp }}Mdn">Lesebestätigung anfordern</label>
        </div>
        <div class="small text-body-secondary ms-5">
            Ob eine Bestätigung kommt, entscheidet das Mailprogramm des Empfängers.
            @if ($mdnTo = \Nfgarching\Mailer\Mail\ComposedMail::mdnAddress())
                Sie geht an {{ $mdnTo }}.
            @endif
        </div>

        <div class="form-check form-switch mb-0 mt-2">
            <input class="form-check-input" type="checkbox" role="switch" id="{{ $idp }}Dsn" wire:model.live="dsn">
            <label class="form-check-label" for="{{ $idp }}Dsn">Zustellbestätigung anfordern</label>
        </div>
        <div class="small ms-5 {{ $dsn && $this->dsnSupported === false ? 'text-warning-emphasis' : 'text-body-secondary' }}">
            @if ($this->dsnSupported === false)
                <i class="bi bi-exclamation-triangle"></i> Der Mailserver bietet keine Zustellbestätigung an – die Mail
                geht dann ohne hinaus.
            @else
                Der Mailserver des Empfängers meldet die Zustellung bzw. einen Fehler zurück
                @if ($this->dsnSupported === null)
                    (nur wenn der eigene Mailserver das unterstützt)
                @endif.
            @endif
        </div>
    </div>

    {{-- S/MIME --}}
    @if ($sec['signs'] || $sec['canEncrypt'])
        <h6 class="text-body-secondary text-uppercase small fw-semibold mb-2"><i class="bi bi-shield-lock"></i> Sicherheit
            (S/MIME)</h6>
        <div class="border rounded p-3">
            @if ($sec['signs'])
                <div class="mb-2" title="Die E-Mail wird mit dem S/MIME-Zertifikat der Kanzlei signiert">
                    <i class="bi bi-patch-check text-success"></i> Wird signiert
                </div>
            @endif

            @if ($sec['canEncrypt'])
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="{{ $idp }}Encrypt"
                        wire:model.live="encrypt" @disabled(!$sec['encryptPossible'])>
                    <label class="form-check-label" for="{{ $idp }}Encrypt">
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
                                    <span wire:loading.remove wire:target="lookupCertificates"><i
                                            class="bi bi-search"></i></span>
                                    <span wire:loading wire:target="lookupCertificates"
                                        class="spinner-border spinner-border-sm"></span>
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
        </div>
    @endif

        <span class="text-body-secondary">
            {{ $total }} Empfänger
            @if (count($cc) || count($bcc))
                ({{ count($to) }} An · {{ count($cc) }} CC · {{ count($bcc) }} BCC)
            @endif
        </span>


</div>
