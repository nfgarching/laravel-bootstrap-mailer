<?php

namespace Nfgarching\Mailer\Http\Controllers;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vorschau eines Anhangs im Composer (PDF inline im iframe).
 *
 * Die URL erzeugt MailComposer::previewUrl(): signiert, kurzlebig und mit
 * verschlüsseltem Ziel (Disk, Pfad, Name, User) – Pfade stehen nicht im Klartext
 * in der URL und gelten nur für den User, der die Vorschau angefordert hat.
 */
class AttachmentPreviewController
{
    public function __invoke(Request $request): Response
    {
        try {
            $file = Crypt::decrypt((string) $request->query('f'));
        } catch (DecryptException) {
            abort(404);
        }

        abort_unless(is_array($file) && ($file['user'] ?? null) === $request->user()?->getAuthIdentifier(), 403);

        $disk = Storage::disk($file['disk']);
        abort_unless($disk->exists($file['path']), 404, 'Die Datei ist nicht mehr verfügbar.');

        return $disk->response($file['path'], $file['name'], [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ], 'inline');
    }
}
