{{-- Abschnitt der Versandoptionen: @component('nfmailer::livewire.mail-composer.section', ['icon' => …, 'title' => …]) --}}
<section class="mb-4">
    <h6 class="text-body-secondary text-uppercase small fw-semibold mb-2"><i class="bi {{ $icon }}"></i> {{ $title }}</h6>
    <div class="border rounded p-3">
        {{ $slot }}
    </div>
</section>
