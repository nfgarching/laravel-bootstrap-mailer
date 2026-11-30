<?php

namespace Nfgarching\Mailer\Livewire\Concerns;

use Livewire\Attributes\Renderless;
use Nfgarching\Textbot\Services\SnippetInserter;

/**
 * Autotext und Textbausteine im Nachrichtenfeld (<x-markdown-textarea snippets>
 * des textbot). Gegenstück zum textbot-Trait Concerns\InsertsSnippets – der
 * lässt sich hier nicht einbinden, weil textbot optional ist; ohne textbot
 * liefern die Methoden nichts und das Feld wird ohne `snippets` gerendert.
 *
 * Die Platzhalter löst die Anwendung zum `context` der Mail auf (Event
 * SnippetDatasetRequested, siehe SnippetInserter::resolverFor()).
 */
trait InsertsSnippets
{
    /** @return list<array<string, mixed>> */
    #[Renderless]
    public function textbotSnippetChoices(): array
    {
        return $this->textbotAvailable ? app(SnippetInserter::class)->choices() : [];
    }

    #[Renderless]
    public function textbotSnippetText(string $key): ?string
    {
        if (! $this->textbotAvailable) {
            return null;
        }

        $inserter = app(SnippetInserter::class);

        return $inserter->text($key, $inserter->resolverFor($this->context));
    }

    /** @return array<string, array{content: ?string, resolve: bool}> */
    #[Renderless]
    public function textbotAutotexts(): array
    {
        return $this->textbotAvailable ? app(SnippetInserter::class)->autotexts() : [];
    }

    #[Renderless]
    public function textbotAutotext(string $shortcut): ?string
    {
        if (! $this->textbotAvailable) {
            return null;
        }

        $inserter = app(SnippetInserter::class);

        return $inserter->autotext($shortcut, $inserter->resolverFor($this->context));
    }

    #[Renderless]
    public function textbotCountAutotext(string $shortcut): void
    {
        if ($this->textbotAvailable) {
            app(SnippetInserter::class)->countAutotext($shortcut);
        }
    }
}
