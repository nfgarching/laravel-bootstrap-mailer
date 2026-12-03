<?php

namespace Nfgarching\Mailer\Transport;

use Error;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mime\RawMessage;
use Throwable;

/**
 * SMTP-Transport mit Zustellbestätigung (DSN, RFC 3461), wie „Übermittlungsbestätigung“
 * in Thunderbird.
 *
 * DSN ist kein Header, sondern ein Zusatz in der SMTP-Sitzung:
 *   MAIL FROM:<absender> RET=HDRS
 *   RCPT TO:<empfänger> NOTIFY=SUCCESS,FAILURE
 * Symfony baut diese Befehle in privaten Methoden, schickt sie aber alle über das
 * öffentliche executeCommand() – dort werden die Parameter angehängt.
 *
 * Angefordert wird je Mail über requestDsn() (SecureTransport liest dafür den
 * Steuer-Header X-Nfmailer-Dsn). Bietet der Server die Erweiterung im EHLO nicht an
 * (z. B. smtp.gmail.com), geht die Mail ohne DSN hinaus – nie ein Abbruch.
 */
class DsnEsmtpTransport extends EsmtpTransport
{
    /** NOTIFY-Wert für die nächste Mail (z. B. 'SUCCESS,FAILURE'); null = keine DSN */
    protected ?string $notify = null;

    /** Ob bei der letzten Mail DSN tatsächlich angefordert wurde (Server unterstützt DSN) */
    protected bool $dsnApplied = false;

    /**
     * Gleiche Einstellungen wie Laravels MailManager::createSmtpTransport() samt
     * Symfonys EsmtpTransportFactory – nur mit dieser Klasse statt EsmtpTransport.
     *
     * @param  array<string, mixed>  $config  Eintrag aus config('mail.mailers.*')
     */
    public static function fromConfig(array $config): self
    {
        $scheme = ($config['scheme'] ?? null) ?: ((int) ($config['port'] ?? 0) === 465 ? 'smtps' : 'smtp');
        $autoTls = filter_var($config['auto_tls'] ?? true, FILTER_VALIDATE_BOOL);

        $transport = new self(
            (string) $config['host'],
            (int) ($config['port'] ?? 0),
            $scheme === 'smtps' ? true : ($autoTls ? null : false),
        );
        $transport->setAutoTls($autoTls);
        $transport->setRequireTls(filter_var($config['require_tls'] ?? false, FILTER_VALIDATE_BOOL));

        $stream = $transport->getStream();
        if ($stream instanceof SocketStream) {
            if (! empty($config['source_ip'])) {
                $stream->setSourceIp($config['source_ip']);
            }
            if (isset($config['timeout'])) {
                $stream->setTimeout((float) $config['timeout']);
            }

            $options = $stream->getStreamOptions();
            if (isset($config['verify_peer']) && ! filter_var($config['verify_peer'], FILTER_VALIDATE_BOOL)) {
                $options['ssl']['verify_peer'] = false;
                $options['ssl']['verify_peer_name'] = false;
            }
            if (! empty($config['peer_fingerprint'])) {
                $options['ssl']['peer_fingerprint'] = $config['peer_fingerprint'];
            }
            $stream->setStreamOptions($options);
        }

        if (! empty($config['username'])) {
            $transport->setUsername((string) $config['username']);
        }
        if (! empty($config['password'])) {
            $transport->setPassword((string) $config['password']);
        }
        if (! empty($config['local_domain'])) {
            $transport->setLocalDomain((string) $config['local_domain']);
        }
        if (isset($config['max_per_second'])) {
            $transport->setMaxPerSecond((float) $config['max_per_second']);
        }
        if (isset($config['restart_threshold'])) {
            $transport->setRestartThreshold((int) $config['restart_threshold'], (int) ($config['restart_threshold_sleep'] ?? 0));
        }
        if (isset($config['ping_threshold'])) {
            $transport->setPingThreshold((int) $config['ping_threshold']);
        }

        return $transport;
    }

    /** DSN für die nächste Mail anfordern; null = keine */
    public function requestDsn(?string $notify): void
    {
        $this->notify = $notify ? strtoupper(str_replace(' ', '', $notify)) : null;
    }

    public function dsnApplied(): bool
    {
        return $this->dsnApplied;
    }

    /** Bietet der (verbundene) Server die Erweiterung DSN an? */
    public function supportsDsn(): bool
    {
        try {
            return array_key_exists('DSN', $this->getCapabilities());
        } catch (Error) {
            return false; // vor dem ersten EHLO (Eigenschaft noch nicht gesetzt)
        }
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $this->dsnApplied = false;

        try {
            $sent = parent::send($message, $envelope);

            // Für den Hinweis im Composer merken, ob dieser Server DSN anbietet
            $stream = $this->getStream();
            if ($stream instanceof SocketStream) {
                self::rememberSupport($stream->getHost(), $stream->getPort(), $this->supportsDsn());
            }

            return $sent;
        } finally {
            // gilt nur für diese eine Mail
            $this->notify = null;
        }
    }

    // ------------------------------------------------------------------ DSN-Fähigkeit des Servers

    /**
     * Zuletzt festgestellte DSN-Fähigkeit des Servers aus dem Mailer-Eintrag:
     * true/false, null = noch unbekannt (weder versendet noch nfmailer:check gelaufen).
     *
     * @param  array<string, mixed>  $config
     */
    public static function knownSupport(array $config): ?bool
    {
        $value = Cache::get(self::cacheKey((string) ($config['host'] ?? ''), (int) ($config['port'] ?? 0)));

        return $value === null ? null : (bool) $value;
    }

    public static function rememberSupport(string $host, int $port, bool $supported): void
    {
        try {
            Cache::forever(self::cacheKey($host, $port), $supported);
        } catch (Throwable) {
            // Cache nicht erreichbar (z. B. Redis vom Host aus): nur der Hinweis fehlt
        }
    }

    /**
     * Fragt die Fähigkeiten des Servers per EHLO ab (ohne Anmeldung, ohne Versand).
     *
     * @param  array<string, mixed>  $config
     * @return list<string>|null Erweiterungen, null = keine Verbindung
     */
    public static function probe(array $config, float $timeout = 10): ?array
    {
        $host = (string) ($config['host'] ?? '');
        $port = (int) ($config['port'] ?? 0);
        $implicit = (($config['scheme'] ?? null) ?: ($port === 465 ? 'smtps' : 'smtp')) === 'smtps';

        $socket = @stream_socket_client(($implicit ? 'ssl://' : 'tcp://').$host.':'.$port, $errno, $error, $timeout);
        if (! $socket) {
            return null;
        }

        stream_set_timeout($socket, (int) ceil($timeout));

        $read = function () use ($socket): string {
            $out = '';
            while (($line = fgets($socket)) !== false) {
                $out .= $line;
                if (($line[3] ?? '') === ' ') {
                    break;
                }
            }

            return $out;
        };

        $local = (string) ($config['local_domain'] ?? '') ?: (gethostname() ?: 'localhost');

        $read();
        fwrite($socket, "EHLO {$local}\r\n");
        $ehlo = $read();

        // Nach STARTTLS können sich die angebotenen Erweiterungen ändern
        if (! $implicit && preg_match('/^250[ -]STARTTLS/mi', $ehlo)) {
            fwrite($socket, "STARTTLS\r\n");
            $read();
            if (@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fwrite($socket, "EHLO {$local}\r\n");
                $ehlo = $read();
            }
        }

        fwrite($socket, "QUIT\r\n");
        fclose($socket);

        preg_match_all('/^250[ -]([A-Z0-9-]+)/mi', $ehlo, $matches);
        $extensions = array_map('strtoupper', array_slice($matches[1], 1));

        self::rememberSupport($host, $port, in_array('DSN', $extensions, true));

        return $extensions;
    }

    protected static function cacheKey(string $host, int $port): string
    {
        return 'nfmailer.dsn.'.strtolower($host).':'.$port;
    }

    public function executeCommand(string $command, array $codes): string
    {
        // Erst MAIL FROM/RCPT TO prüfen: auch EHLO läuft hier durch, davor sind die
        // Fähigkeiten des Servers noch nicht bekannt
        $mailFrom = str_starts_with($command, 'MAIL FROM:');
        $rcptTo = str_starts_with($command, 'RCPT TO:');

        if ($this->notify !== null && ($mailFrom || $rcptTo) && $this->supportsDsn()) {
            $command = $mailFrom
                // RET=HDRS: nur die Kopfzeilen zurückschicken, nicht die ganze Mail samt Anhängen
                ? rtrim($command, "\r\n")." RET=HDRS\r\n"
                : rtrim($command, "\r\n").' NOTIFY='.$this->notify."\r\n";
            $this->dsnApplied = true;
        }

        return parent::executeCommand($command, $codes);
    }
}
