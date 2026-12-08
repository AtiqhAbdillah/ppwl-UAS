@extends('layouts.app', ['title' => 'Join Us | Komunitas Literasi Remaja Tambun Selatan'])

@section('content')
@php
    $activeJoinType = old('type', request('type'));
    $validJoinTypes = ['volunteer', 'event', 'collaboration'];
    $initialJoinType = in_array($activeJoinType, $validJoinTypes, true) ? $activeJoinType : null;
    $volunteerClosed = in_array(strtolower((string) ($settings['volunteer']['status'] ?? 'buka')), ['tutup', 'berakhir', 'closed']);
    $collaborationClosed = in_array(strtolower((string) ($settings['collaboration']['status'] ?? 'buka')), ['tutup', 'berakhir', 'closed']);
@endphp

<section class="join-intro section">
    <div class="container">
        <span class="join-eyebrow">Jadi bagian dari gerakan literasi</span>
        <h1>Bergabung Dengan Komunitas</h1>
        <p>Mari berkontribusi nyata bagi pendidikan generasi muda. Pilih cara yang paling sesuai untuk mulai berjalan bersama kami.</p>

        @if (session('success'))
            <div class="join-feedback join-feedback-success" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="join-feedback join-feedback-error" role="alert">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <div>
                    <strong>Formulir belum dapat dikirim.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="join-choice-grid" aria-label="Pilih cara bergabung">
            <article class="join-choice-card">
                <span class="join-choice-icon"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span>
                <h2>Ikut Volunteer</h2>
                <p>{{ $settings['volunteer']['description'] ?? 'Bergabung sebagai pendamping membaca dan penggerak kegiatan komunitas.' }}</p>
                @if ($volunteerClosed)
                    <button class="btn btn-primary" type="button" disabled>Pendaftaran Ditutup</button>
                @else
                    <button class="btn btn-primary" type="button" data-join-select="volunteer" aria-controls="join-application-form" aria-expanded="false">Pilih volunteer</button>
                @endif
            </article>

            <article class="join-choice-card">
                <span class="join-choice-icon"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i></span>
                <h2>Volunteer Event</h2>
                <p>Terlibat pada agenda literasi tertentu sesuai waktu dan kemampuan Anda.</p>
                @if ($openEvents->isEmpty())
                    <button class="btn btn-primary" type="button" disabled>Belum ada pendaftaran</button>
                @else
                    <button class="btn btn-primary" type="button" data-join-select="event" aria-controls="join-application-form" aria-expanded="false">Pilih event</button>
                @endif
            </article>

            <article class="join-choice-card">
                <span class="join-choice-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
                <h2>Ajukan Kerja Sama</h2>
                <p>{{ $settings['collaboration']['description'] ?? 'Buka peluang kemitraan program, publikasi, atau dukungan operasional.' }}</p>
                @if ($collaborationClosed)
                    <button class="btn btn-primary" type="button" disabled>Penerimaan Ditutup</button>
                @else
                    <button class="btn btn-primary" type="button" data-join-select="collaboration" aria-controls="join-application-form" aria-expanded="false">Pilih kolaborasi</button>
                @endif
            </article>
        </div>

        <section
            class="join-application-panel"
            id="join-application-form"
            data-volunteer-form="{{ $settings['volunteer']['form_link'] ?? '' }}"
            data-collaboration-form="{{ $settings['collaboration']['form_link'] ?? '' }}"
            @if (!$initialJoinType) hidden @endif
        >
            <div class="join-application-heading">
                <div>
                    <span class="join-eyebrow">Formulir pendaftaran</span>
                    <h2 id="join-form-title">Ceritakan rencana Anda</h2>
                    <p id="join-form-description">Isi informasi berikut agar tim kami dapat menghubungi Anda.</p>
                </div>
                <button class="join-form-close" type="button" data-join-close aria-label="Tutup formulir">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <form id="join-application-form-element" action="{{ route('join-us.applications.store') }}" method="POST">
                @csrf
                <input type="hidden" name="type" id="join-form-type" value="{{ $activeJoinType }}">
                <div class="join-honeypot" aria-hidden="true">
                    <label for="join-website">Website</label>
                    <input type="text" name="website" id="join-website" tabindex="-1" autocomplete="off">
                </div>

                <div class="join-form-grid">
                    <div class="join-form-field">
                        <label for="join-name">Nama lengkap <span>*</span></label>
                        <input id="join-name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required>
                    </div>
                    <div class="join-form-field">
                        <label for="join-email">Email aktif <span>*</span></label>
                        <input id="join-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
                    </div>
                    <div class="join-form-field">
                        <label for="join-whatsapp">Nomor WhatsApp <span>*</span></label>
                        <input id="join-whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp') }}" autocomplete="tel" maxlength="30" placeholder="Contoh: 0812 3456 7890" required>
                    </div>

                    <div class="join-form-field join-type-fields" data-join-fields="volunteer" hidden>
                        <label for="join-availability">Waktu yang biasanya tersedia</label>
                        <input id="join-availability" name="availability" type="text" value="{{ old('availability') }}" maxlength="255" placeholder="Contoh: akhir pekan">
                    </div>

                    <div class="join-form-field join-type-fields" data-join-fields="event" hidden>
                        <label for="join-event">Pilih kegiatan <span>*</span></label>
                        <select id="join-event" name="event_id">
                            <option value="">Pilih event yang ingin diikuti</option>
                            @foreach ($openEvents as $event)
                                <option
                                    value="{{ $event['id'] }}"
                                    data-form-url="{{ $event['form_link'] ?? '' }}"
                                    @selected((string) old('event_id', request('event')) === (string) $event['id'])
                                >
                                    {{ $event['title'] }}{{ !empty($event['area']) ? ' — '.$event['area'] : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="join-form-field join-type-fields" data-join-fields="collaboration" hidden>
                        <label for="join-organization">Nama organisasi atau institusi <span>*</span></label>
                        <input id="join-organization" name="organization" type="text" value="{{ old('organization') }}" maxlength="255" autocomplete="organization">
                    </div>

                    <div class="join-form-field join-form-field-wide">
                        <label for="join-motivation" id="join-motivation-label">Apa yang ingin Anda ceritakan? <span>*</span></label>
                        <textarea id="join-motivation" name="motivation" rows="5" maxlength="2000" required placeholder="Ceritakan singkat minat, gagasan, atau hal yang ingin Anda kontribusikan.">{{ old('motivation') }}</textarea>
                        <small>Maksimal 2.000 karakter.</small>
                    </div>
                </div>

                <div class="join-form-actions">
                    <button class="btn btn-primary" type="submit">Kirim formulir <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </div>
            </form>
        </section>
    </div>
</section>

<script>
    const joinFormPanel = document.getElementById('join-application-form');
    const joinFormType = document.getElementById('join-form-type');
    const joinFormTitle = document.getElementById('join-form-title');
    const joinFormDescription = document.getElementById('join-form-description');
    const joinExternalForm = document.getElementById('join-external-form');
    const joinEventSelect = document.getElementById('join-event');
    const joinFormContent = {
        volunteer: {
            title: 'Daftar sebagai volunteer',
            description: 'Ceritakan waktu dan cara Anda ingin terlibat dalam kegiatan komunitas.',
            motivation: 'Apa yang mendorong Anda bergabung sebagai volunteer?'
        },
        event: {
            title: 'Daftar volunteer event',
            description: 'Pilih kegiatan yang ingin diikuti dan ceritakan sedikit tentang diri Anda.',
            motivation: 'Apa yang ingin Anda kontribusikan di kegiatan ini?'
        },
        collaboration: {
            title: 'Ajukan kerja sama',
            description: 'Kenalkan organisasi Anda dan gambarkan bentuk kolaborasi yang ingin dijajaki.',
            motivation: 'Ceritakan gagasan atau bentuk kerja sama yang ingin diajukan.'
        }
    };
    const joinExternalUrls = @json([
        'volunteer' => $settings['volunteer']['form_link'] ?? '',
        'collaboration' => $settings['collaboration']['form_link'] ?? '',
    ]);

    function updateJoinExternalForm(type) {
        let url = joinExternalUrls[type] || '';
        if (type === 'event' && joinEventSelect) {
            url = joinEventSelect.selectedOptions[0]?.dataset.formUrl || '';
        }

        joinExternalForm.hidden = !url;
        if (url) {
            joinExternalForm.href = url;
        }
    }

    function selectJoinForm(type, shouldScroll = true) {
        const content = joinFormContent[type];
        if (!content) return;

        joinFormPanel.hidden = false;
        joinFormType.value = type;
        joinFormTitle.textContent = content.title;
        joinFormDescription.textContent = content.description;
        document.getElementById('join-motivation-label').innerHTML = `${content.motivation} <span>*</span>`;

        document.querySelectorAll('[data-join-fields]').forEach((field) => {
            const active = field.dataset.joinFields === type;
            field.hidden = !active;
            field.querySelectorAll('input, select, textarea').forEach((input) => {
                input.disabled = !active;
                input.required = active && (input.id === 'join-event' || input.id === 'join-organization');
            });
        });

        document.querySelectorAll('[data-join-select]').forEach((button) => {
            const selected = button.dataset.joinSelect === type;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-expanded', String(selected));
        });

        updateJoinExternalForm(type);
        if (shouldScroll) {
            joinFormPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    document.querySelectorAll('[data-join-select]').forEach((button) => {
        button.addEventListener('click', () => selectJoinForm(button.dataset.joinSelect));
    });

    document.querySelector('[data-join-close]').addEventListener('click', () => {
        joinFormPanel.hidden = true;
        document.querySelectorAll('[data-join-select]').forEach((button) => {
            button.classList.remove('is-selected');
            button.setAttribute('aria-expanded', 'false');
        });
    });

    joinEventSelect?.addEventListener('change', () => updateJoinExternalForm('event'));

    const initialJoinType = @json($initialJoinType);
    if (initialJoinType) {
        selectJoinForm(initialJoinType, false);
    }
</script>
@endsection
