<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ajukan booking servis motor dan lihat riwayat pekerjaan melalui akun pelanggan.">
    <title>{{ $workshop->name }}</title>
    @include('partials.favicon')
    @include('partials.theme')
    @fonts
    @vite(['resources/css/app.css', 'resources/css/public-home.css', 'resources/js/app.ts'])
</head>
<body class="ajm-home ajm-customer">
    @php
        $customerAccount = auth()->user()?->role === \App\Enums\Role::Customer;
        $bookingUrl = route($customerAccount ? 'booking.mine' : 'booking.guest');
    @endphp
    <a href="#main-content" class="ajm-skip">Langsung ke konten</a>
    <x-customer-navbar />
    <main id="main-content" tabindex="-1">
        <section class="ajm-container ajm-hero" aria-labelledby="home-heading">
            <div class="ajm-hero-copy">
                <p class="ajm-intro">{{ $workshop->name }}</p>
                <h1 id="home-heading">Motor mulai nggak enak dipakai?</h1>
                <p class="ajm-hero-description">Bawa motormu ke AJM. Kami cek dulu, lalu bahas pekerjaan dan biayanya sebelum mulai.</p>
                <div class="ajm-actions">
                    <a href="{{ $bookingUrl }}" class="ajm-button ajm-button-primary" data-home-booking>Booking servis</a>
                    @if ($whatsappUrl)<a href="{{ $whatsappUrl }}" class="ajm-button" target="_blank" rel="noopener noreferrer">Chat AJM</a>@endif
                </div>
                <p class="ajm-hero-note">{{ $customerAccount ? 'Pilih motor yang sudah terhubung saat booking.' : 'Tanpa akun, kamu tetap bisa booking atau langsung datang.' }}</p>
            </div>
            <figure class="ajm-hero-photo">
                <img src="{{ asset('images/workshop/ajm-front-960.webp') }}"
                    srcset="{{ asset('images/workshop/ajm-front-640.webp') }} 640w, {{ asset('images/workshop/ajm-front-960.webp') }} 960w, {{ asset('images/workshop/ajm-front-1280.webp') }} 1280w"
                    sizes="(max-width: 899px) calc(100vw - 40px), 650px" width="1280" height="720"
                    alt="Bagian depan bengkel Ahad Jaya Motor" fetchpriority="high" decoding="async">
            </figure>
        </section>

        <section id="cara-booking" class="ajm-container ajm-section ajm-visit" aria-labelledby="visit-heading">
            <div class="ajm-section-heading">
                <h2 id="visit-heading">Sebelum dan sesudah servis</h2>
                <p>Pilih jadwal atau langsung mampir. Catatan pekerjaan bisa kamu buka setelah servis dicatat.</p>
            </div>
            <div class="ajm-visit-options">
                <article>
                    <h3>Booking dulu</h3>
                    <p>Isi data motor, keluhan, dan jadwal yang kamu inginkan. Tunggu konfirmasi dari petugas sebelum datang.</p>
                    <a href="{{ $bookingUrl }}" class="ajm-text-link">Ajukan booking</a>
                </article>
                <article>
                    <h3>Langsung datang</h3>
                    <p>Temui petugas saat tiba dan ceritakan keluhan motor. Kalau sudah booking, sebutkan nama atau kontak kamu.</p>
                    <a href="#lokasi" class="ajm-text-link">Cek lokasi bengkel</a>
                </article>
                <article>
                    <h3>Cek hasil servis</h3>
                    <p>Setelah data motor terhubung ke akun kamu, lihat progres, foto pekerjaan, dan bon yang sudah tersedia.</p>
                    @if ($customerAccount || auth()->guest())
                        <a href="{{ route($customerAccount ? 'portal' : 'login') }}" class="ajm-text-link">{{ $customerAccount ? 'Buka portal pelanggan' : 'Masuk ke portal pelanggan' }}</a>
                    @endif
                </article>
            </div>
        </section>

        <section id="layanan" class="ajm-container ajm-section ajm-services" aria-labelledby="services-heading">
            <div>
                <h2 id="services-heading">Yang bisa kami bantu</h2>
                <p>Rem bunyi, tarikan berat, atau starter susah? Bilang kapan terasa, nanti kami cek dari situ.</p>
            </div>
            <dl class="ajm-service-list">
                <div><dt>Tune up</dt><dd>Cek busi, filter, dan setelan saat langsam mulai nggak stabil.</dd></div>
                <div><dt>Ganti oli</dt><dd>Ganti oli sesuai kebutuhan motor, sekalian lihat takaran dan rembesnya.</dd></div>
                <div><dt>Rem</dt><dd>Cek kampas, kaliper, atau tromol kalau rem bunyi atau terasa dalam.</dd></div>
                <div><dt>Rantai</dt><dd>Bersihkan dan setel rantai. Kondisi gir ikut kami lihat.</dd></div>
                <div><dt>Kelistrikan</dt><dd>Cek aki, pengisian, dan jalur kabel saat starter atau lampu melemah.</dd></div>
            </dl>
        </section>

        <section id="bengkel" class="ajm-container ajm-section" aria-labelledby="workshop-heading">
            <div class="ajm-section-heading">
                <h2 id="workshop-heading">Motornya kami lihat dulu</h2>
                <p>Kalau ada bagian yang perlu dibuka atau diganti, pekerjaan dan biayanya dibicarakan dulu.</p>
            </div>
            <div class="ajm-work-photos">
                <figure>
                    <img src="{{ asset('images/workshop/ajm-work-960.webp') }}"
                        srcset="{{ asset('images/workshop/ajm-work-640.webp') }} 640w, {{ asset('images/workshop/ajm-work-960.webp') }} 960w"
                        sizes="(max-width: 767px) calc(100vw - 40px), 700px" width="960" height="540" loading="lazy" decoding="async" alt="Motor yang sedang dibongkar dan dikerjakan di bengkel AJM">
                    <figcaption>Pengecekan dan pengerjaan di bengkel.</figcaption>
                </figure>
                <figure>
                    <img src="{{ asset('images/workshop/ajm-workshop-640.webp') }}"
                        srcset="{{ asset('images/workshop/ajm-workshop-640.webp') }} 640w, {{ asset('images/workshop/ajm-workshop-960.webp') }} 960w"
                        sizes="(max-width: 767px) calc(100vw - 40px), 480px" width="640" height="360" loading="lazy" decoding="async" alt="Motor dan perlengkapan di dalam bengkel AJM">
                    <figcaption>Motor dan perlengkapan servis di AJM.</figcaption>
                </figure>
            </div>
        </section>

        <section class="ajm-container ajm-section ajm-product" aria-labelledby="product-heading">
            <div>
                <h2 id="product-heading">Dudukan shockbreaker custom</h2>
                <p>Dudukan shockbreaker mobil sudah aus? Bawa contohnya ke AJM. Ukurannya dilihat dulu sebelum membahas bahan dan harga.</p>
                @if ($whatsappUrl)<a href="{{ $whatsappUrl }}" class="ajm-text-link" target="_blank" rel="noopener noreferrer">Chat AJM <span aria-hidden="true">↗</span></a>@endif
            </div>
            <div class="ajm-product-photos">
                <figure><img src="{{ asset('images/workshop/shock-front-480.webp') }}" width="480" height="852" loading="lazy" decoding="async" alt="Contoh dudukan shockbreaker depan custom AJM"><figcaption>Dudukan depan</figcaption></figure>
                <figure><img src="{{ asset('images/workshop/shock-rear-480.webp') }}" width="480" height="852" loading="lazy" decoding="async" alt="Contoh dudukan shockbreaker belakang custom AJM"><figcaption>Dudukan belakang</figcaption></figure>
            </div>
        </section>

        <section id="faq" class="ajm-container ajm-section ajm-faq" data-slot="faq" data-layout="split" aria-labelledby="faq-heading">
            <div class="ajm-faq-intro" data-slot="faq-header">
                <p class="ajm-faq-eyebrow" data-slot="faq-eyebrow">FAQ</p>
                <h2 id="faq-heading" data-slot="faq-title">Yang sering ditanyakan</h2>
                <p data-slot="faq-description">Mau booking atau langsung datang? Cek jawabannya di sini.</p>
            </div>
            <div class="ajm-faq-list" data-slot="faq-list">
                <details name="ajm-faq" class="ajm-faq-item" data-slot="faq-item">
                    <summary class="ajm-faq-question" data-slot="faq-question">Bagaimana cara booking servis?</summary>
                    <div class="ajm-faq-answer" data-slot="faq-answer">
                        <p>Booking untuk mengajukan jadwal sebelum datang. Isi data motor, keluhan, dan waktu kedatangan, lalu tunggu konfirmasi petugas. Saat tiba, petugas akan mencatat penerimaan motor sebelum servis dimulai.</p>
                        <p><a href="{{ $bookingUrl }}">Ajukan booking</a></p>
                    </div>
                </details>
                <details name="ajm-faq" class="ajm-faq-item" data-slot="faq-item">
                    <summary class="ajm-faq-question" data-slot="faq-question">Kalau mau booking, perlu punya akun?</summary>
                    <div class="ajm-faq-answer" data-slot="faq-answer"><p>Tidak. Kamu bisa booking tanpa akun dengan mengisi kontak, data motor, jadwal, dan keluhan. Petugas akan menghubungi kamu untuk mengonfirmasi jadwal; mengirim formulir belum berarti jadwal sudah disetujui.</p></div>
                </details>
                <details name="ajm-faq" class="ajm-faq-item" data-slot="faq-item">
                    <summary class="ajm-faq-question" data-slot="faq-question">Sudah sampai di bengkel, harus bagaimana?</summary>
                    <div class="ajm-faq-answer" data-slot="faq-answer"><p>Temui petugas, sebutkan nama atau kontak booking jika ada, lalu ceritakan keluhan motor. Petugas akan memeriksa data dan mencatat motor yang diterima. Tidak perlu mengisi formulir kedatangan sendiri.</p></div>
                </details>
                <details name="ajm-faq" class="ajm-faq-item" data-slot="faq-item">
                    <summary class="ajm-faq-question" data-slot="faq-question">Bisa langsung datang tanpa booking?</summary>
                    <div class="ajm-faq-answer" data-slot="faq-answer"><p>Bisa. Datang langsung dengan motor kamu, lalu sampaikan keluhannya ke petugas. Petugas mencatat data pelanggan, motor, kilometer, dan keluhan sebelum menerima servis.</p></div>
                </details>
                <details name="ajm-faq" class="ajm-faq-item" data-slot="faq-item">
                    <summary class="ajm-faq-question" data-slot="faq-question">Apa yang harus disiapkan sebelum motor dicek?</summary>
                    <div class="ajm-faq-answer" data-slot="faq-answer"><p>Siapkan pelat nomor, informasi motor, perkiraan kilometer saat ini, dan ceritakan gejala yang kamu rasakan. Kalau sudah booking, sebutkan nama atau kontak yang dipakai agar petugas mudah menemukan pengajuannya.</p></div>
                </details>
                <details name="ajm-faq" class="ajm-faq-item" data-slot="faq-item">
                    <summary class="ajm-faq-question" data-slot="faq-question">Setelah servis, catatannya bisa dilihat di mana?</summary>
                    <div class="ajm-faq-answer" data-slot="faq-answer"><p>Melalui akun pelanggan setelah identitas dan motor kamu diverifikasi petugas. Kamu bisa melihat progres, riwayat servis, dokumentasi pekerjaan jika tersedia, dan bon yang sudah dibuat.</p></div>
                </details>
            </div>
        </section>

        <section id="lokasi" tabindex="-1" class="ajm-container ajm-section ajm-contact" aria-labelledby="contact-heading">
            <div>
                <h2 id="contact-heading">Mau mampir ke AJM?</h2>
                @if (filled($workshop->address))<p class="ajm-address">{{ $workshop->address }}</p>
                @else<p>Tanya petugas untuk alamat dan waktu kedatangan sebelum berangkat.</p>@endif
            </div>
            <div class="ajm-contact-actions">
                <iframe class="ajm-location-map" title="Peta lokasi {{ $workshop->name }}" src="{{ $mapsEmbedUrl }}" width="640" height="360" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                @if ($mapsUrl)<a href="{{ $mapsUrl }}" class="ajm-button" target="_blank" rel="noopener noreferrer">Lihat rute <span aria-hidden="true">↗</span></a>@endif
                @if (filled($workshop->phone))<div class="ajm-phone"><span>Telepon / WhatsApp</span><p>{{ $workshop->phone }}</p></div>@endif
            </div>
        </section>
    </main>
    <footer class="ajm-container ajm-footer">
        <span>{{ $workshop->name }}</span>
        <span>Developed by <a href="https://github.com/nnazuaff" target="_blank" rel="noopener noreferrer">nnazuaff</a></span>
        <div><a href="{{ $bookingUrl }}">Booking servis</a>@guest @if (Route::has('register'))<a href="{{ route('register') }}">Daftar akun</a>@endif @endguest</div>
    </footer>
    @fluxScripts
</body>
</html>
