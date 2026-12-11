{{-- Navbar-Button: E-Mail verfassen (Seite nfmailer.compose).
     Klick => iframe-Modal (xl), SHIFT => Popup, CTRL => Tab.
     Daneben: Entwürfe (Seite nfmailer.drafts, iframe-Modal xl) mit Anzahl der eigenen (bzw. bei drafts.shared aller) Entwürfe. --}}
@auth
    {{-- <li class="nav-item d-none d-lg-inline">
        <x-nav.popup frame frameSize="xl" :href="route('nfmailer.compose')" popup="width=1200,height=900"
            tooltip="E-Mail verfassen">
            <i class="bi bi-envelope-plus"></i>
            <span class="d-lg-none ms-1">Chatbot</span>
        </x-nav.popup>
    </li> --}}
    @if (config('nfmailer.drafts.enabled', true))
        @php
            $nfmDrafts = \Nfgarching\Mailer\Models\SentMail::drafts()->visibleTo(auth()->id())->count();
        @endphp
        <li class="nav-item d-none d-lg-inline">
            <x-nav.popup frame frameSize="xl" 
                class="position-relative" 
                :href="route('nfmailer.drafts')"
                :data="['title' => 'E-Mail-Entwürfe']" popup="width=1200,height=900" tooltip="E-Mail-Entwürfe">
                <span class="position-relative">
                    <i class="bi bi-envelope-paper"></i>
                    @if ($nfmDrafts)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-secondary"
                            style="font-size: .5rem">{{ $nfmDrafts }}</span>
                    @endif
                    {{-- <span class="d-lg-none ms-1">Chatbot</span> --}}
                </span>
            </x-nav.popup>
        </li>
    @endif
@endauth
