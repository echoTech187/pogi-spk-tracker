@extends('layouts.app')

@section('title', $isDoctor ? 'Konsultasi & Chat PIC POGI' : 'Inbox Konsultasi Dokter')

@section('content')
<div class="space-y-4 sm:space-y-5">
  <!-- Bare Consistent Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-0.5">
    <div class="space-y-1 min-w-0">
      <div class="flex items-center gap-2 flex-wrap">
        <h1 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
          {{ $isDoctor ? 'Konsultasi Langsung dengan Admin PIC POGI' : 'Inbox Konsultasi Dokter Sp.OG' }}
        </h1>
        <span id="picChatRealtimeBadge" class="hidden items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Terhubung secara real-time via WebSocket">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
          <span>Live</span>
        </span>
      </div>
      <p class="hidden sm:block text-xs text-slate-500 max-w-3xl leading-relaxed">
        {{ $isDoctor
            ? 'Pilih jenis keperluan dan layanan terlebih dahulu agar Admin PIC dapat membantu Anda dengan cepat dan tepat.'
            : 'Kelola dan balas pertanyaan dokter binaan secara terstruktur berdasarkan kategori keperluan & layanan.' }}
      </p>
    </div>
    <div class="flex items-center justify-between sm:justify-end gap-2 w-full sm:w-auto shrink-0">
      @if(!$isDoctor)
        <select id="picChatStatusFilter" onchange="loadPicChatThreads()" aria-label="Filter status konsultasi" class="flex-1 sm:flex-initial min-w-0 h-10 sm:h-9 px-3 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 shadow-2xs">
          <option value="">Semua Status</option>
          <option value="OPEN">Baru / Menunggu PIC</option>
          <option value="IN_PROGRESS">Sedang Ditangani</option>
          <option value="RESOLVED">Selesai</option>
        </select>
      @endif
      @if($isDoctor || $role === 'SUPER_ADMIN')
        <button type="button" onclick="openGuidedChatModal()" class="h-10 sm:h-9 px-3.5 sm:px-4 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs inline-flex items-center gap-1.5 cursor-pointer transition shrink-0 whitespace-nowrap">
          <span class="material-symbols-outlined text-base">add_comment</span>
          <span><span class="sm:hidden">Konsultasi</span><span class="hidden sm:inline">Mulai Konsultasi Baru</span></span>
        </button>
      @endif
    </div>
  </div>

  <!-- WhatsApp-style Responsive Split Inbox Layout (Dokter: Direct 1-on-1 ke PIC; Admin/PIC: Split Inbox Sticky) -->
  <div class="grid grid-cols-1 md:grid-cols-12 gap-4 md:items-start">
    <!-- Contact / Thread List (Hidden for Dokter karena chat langsung 1 arah ke PIC terkait) -->
    <div id="picChatListPanel" class="{{ $isDoctor ? 'hidden' : 'md:col-span-4 rounded-2xl sm:rounded-3xl p-4 flex flex-col bg-white/90 border border-white/85 shadow-sm md:sticky md:top-4 md:h-[calc(100dvh-13.5rem)] md:min-h-[420px] md:max-h-[720px]' }}">
      <div class="flex items-center justify-between pb-3 mb-2.5 border-b border-slate-200/80 shrink-0">
        <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Daftar Percakapan</h2>
        <span id="picChatUnreadBadge" class="hidden px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-500 text-white">0 baru</span>
      </div>
      <div class="relative mb-3 shrink-0">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-slate-400 text-[15px] pointer-events-none" aria-hidden="true">search</span>
        <input id="picChatSearchInput" type="text" oninput="filterPicChatThreads()" placeholder="Cari dokter, tiket, atau topik..." class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium focus:bg-white focus:outline-none focus:border-[#16b3ac]" />
      </div>
      <div id="picChatThreadList" tabindex="0" class="space-y-2 overflow-y-auto overscroll-contain touch-pan-y flex-1 min-h-0 pr-1 focus:outline-none" style="-webkit-overflow-scrolling: touch;" aria-busy="true">
        @for($i = 0; $i < 3; $i++)
          <div class="p-3 rounded-2xl bg-white/80 border border-slate-200/80 flex items-start gap-3" aria-hidden="true">
            <div class="pogi-skeleton w-10 h-10 rounded-full shrink-0"></div>
            <div class="flex-1 space-y-2 min-w-0">
              <div class="flex items-center justify-between gap-2">
                <div class="pogi-skeleton h-3.5 w-3/5 rounded-md"></div>
                <div class="pogi-skeleton h-4 w-12 rounded-full"></div>
              </div>
              <div class="pogi-skeleton h-3 w-4/5 rounded-md"></div>
              <div class="pogi-skeleton h-2.5 w-2/3 rounded-md"></div>
            </div>
          </div>
        @endfor
      </div>
    </div>

    <!-- Conversation Detail (Dokter: Langsung tampil penuh ke PIC terkait; Admin/PIC: Kolom kanan sticky; tanpa backdrop-filter agar wheel scroll Chrome stabil) -->
    <div id="picChatDetailPanel" class="{{ $isDoctor ? 'flex md:col-span-12' : 'hidden md:flex md:col-span-8 md:sticky md:top-4' }} rounded-2xl sm:rounded-3xl p-4 sm:p-5 flex-col bg-white/90 border border-white/85 shadow-sm h-[calc(100dvh-11rem)] md:h-[calc(100dvh-13.5rem)] min-h-[420px] max-h-[720px]">
      <div id="picChatEmptyState" class="flex-1 flex flex-col items-center justify-center text-center p-8 space-y-3">
        <div class="neu-icon-well w-14 h-14 rounded-2xl flex items-center justify-center text-[#16b3ac]">
          <span class="material-symbols-outlined text-3xl">forum</span>
        </div>
        <h3 class="text-sm font-black text-slate-900">
          {{ $isDoctor ? ('Konsultasi Langsung dengan ' . ($doctor->assigned_pic_name ?? 'Admin PIC POGI')) : 'Pilih Percakapan untuk Membuka Chat' }}
        </h3>
        <p class="text-xs text-slate-500 max-w-md">
          {{ $isDoctor
              ? 'Belum ada percakapan aktif. Klik tombol di bawah untuk mulai berkonsultasi langsung dengan Admin PIC pendamping Anda.'
              : 'Klik salah satu kontak dokter untuk membaca konteks keperluan dan membalas pesan secara langsung.' }}
        </p>
        @if($isDoctor)
          <button type="button" onclick="openGuidedChatModal()" class="mt-1 h-10 px-4 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-xs cursor-pointer transition">
            <span class="material-symbols-outlined text-base" aria-hidden="true">add_comment</span>
            <span>Mulai Konsultasi dengan PIC</span>
          </button>
        @endif
      </div>

      <div id="picChatActivePane" class="hidden flex-1 flex flex-col min-h-0">
        <!-- Active Thread Header with Mobile Back Button -->
        <div class="pb-3 mb-3 border-b border-slate-200/80 space-y-2.5 shrink-0">
          <!-- Header Shimmer Skeleton while loading thread -->
          <div id="picChatHeaderSkeleton" class="hidden space-y-2" aria-hidden="true">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <div class="pogi-skeleton h-5 w-28 rounded-full"></div>
                <div class="pogi-skeleton h-5 w-16 rounded-full"></div>
              </div>
              <div class="pogi-skeleton h-7 w-24 rounded-xl"></div>
            </div>
            <div class="pogi-skeleton h-4 w-64 max-w-full rounded-md"></div>
            <div class="pogi-skeleton h-3 w-80 max-w-full rounded-md"></div>
            <div class="pogi-skeleton h-3 w-48 max-w-full rounded-md"></div>
          </div>

          <div id="picChatHeaderContent" class="flex items-start gap-2.5 min-w-0">
            @if(!$isDoctor)
            <button
              type="button"
              onclick="backToPicChatListMobile()"
              aria-label="Kembali ke daftar percakapan"
              class="md:hidden w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 inline-flex items-center justify-center shrink-0 cursor-pointer transition"
            >
              <span class="material-symbols-outlined text-lg leading-none">chevron_left</span>
            </button>
            @endif
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                  <span id="chatHeaderTicket" class="text-[10px] font-mono font-extrabold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700"></span>
                  <span id="chatHeaderStatus" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200"></span>
                </div>
                <div id="chatHeaderActions" class="flex items-center gap-2 shrink-0">
                  <button type="button" id="chatResolveBtn" onclick="togglePicChatStatus()" class="px-2.5 py-1 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold cursor-pointer transition whitespace-nowrap">
                    Tandai Selesai
                  </button>
                </div>
              </div>
              <h3 id="chatHeaderDoctor" class="text-sm font-black text-slate-900 mt-1.5 break-words leading-snug"></h3>
              <p id="chatHeaderMeta" class="text-[11px] text-slate-500 break-words leading-snug mt-0.5"></p>
              <span id="chatHeaderTopic" class="text-[10px] font-bold text-[#0f766e] block mt-0.5"></span>
            </div>
          </div>
        </div>

        <!-- Messages Timeline -->
        <div id="picChatMessagesBox" tabindex="0" class="flex-1 min-h-0 overflow-y-auto overscroll-contain touch-pan-y space-y-3 pr-1 py-2 focus:outline-none" style="-webkit-overflow-scrolling: touch; will-change: scroll-position;"></div>

        <!-- Reply Composer -->
        @if($canReply)
          <div class="pt-3 mt-3 border-t border-slate-200/80 space-y-2 shrink-0">
            @if(!$isDoctor)
              <div id="picQuickReplyGroup" class="flex flex-wrap gap-1.5" role="group" aria-label="Balasan cepat PIC">
                <button type="button" data-quick-reply-key="salam" onclick="insertPicQuickReply('salam')" aria-pressed="false" class="pic-quick-reply-btn px-2.5 py-1.5 rounded-full bg-white hover:bg-teal-50 border border-slate-200/90 hover:border-teal-300 text-[10px] font-bold text-slate-700 hover:text-[#0f766e] shadow-2xs cursor-pointer transition">Salam &amp; Cek Berkas</button>
                <button type="button" data-quick-reply-key="verified" onclick="insertPicQuickReply('verified')" aria-pressed="false" class="pic-quick-reply-btn px-2.5 py-1.5 rounded-full bg-white hover:bg-teal-50 border border-slate-200/90 hover:border-teal-300 text-[10px] font-bold text-slate-700 hover:text-[#0f766e] shadow-2xs cursor-pointer transition">Konfirmasi Terverifikasi</button>
                <button type="button" data-quick-reply-key="kelengkapan" onclick="insertPicQuickReply('kelengkapan')" aria-pressed="false" class="pic-quick-reply-btn px-2.5 py-1.5 rounded-full bg-white hover:bg-teal-50 border border-slate-200/90 hover:border-teal-300 text-[10px] font-bold text-slate-700 hover:text-[#0f766e] shadow-2xs cursor-pointer transition">Minta Kelengkapan</button>
              </div>
            @endif
            <div id="picChatAttachmentPreview" class="hidden items-center justify-between gap-2 px-3 py-2 rounded-xl bg-teal-50/80 border border-teal-200/80 text-xs">
              <div class="flex items-center gap-2 min-w-0">
                <span id="picChatAttachmentIcon" class="material-symbols-outlined text-base text-[#0f766e] shrink-0" aria-hidden="true">description</span>
                <span id="picChatAttachmentName" class="font-bold text-slate-800 truncate"></span>
                <span id="picChatAttachmentSize" class="text-[10px] text-slate-500 font-mono shrink-0"></span>
              </div>
              <button type="button" onclick="clearPicChatAttachment()" aria-label="Hapus lampiran" class="w-6 h-6 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-white inline-flex items-center justify-center shrink-0 cursor-pointer transition">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
              </button>
            </div>
            <form onsubmit="submitPicChatReply(event)" data-skip-global-loading="1" class="flex items-end gap-2">
              <input type="file" id="picChatFileInput" accept=".pdf,.jpg,.jpeg,.png,.webp" onchange="onPicChatFileSelected(this)" class="hidden" />
              <button type="button" onclick="document.getElementById('picChatFileInput')?.click()" aria-label="Lampirkan dokumen PDF atau gambar (maks 5 MB)" title="Lampirkan PDF / Gambar (maks. 5 MB)" class="h-10 w-10 rounded-xl bg-white hover:bg-teal-50 border border-slate-200 hover:border-[#16b3ac] text-slate-600 hover:text-[#0f766e] inline-flex items-center justify-center shrink-0 cursor-pointer transition">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">attach_file</span>
              </button>
              <label for="picChatReplyInput" class="sr-only">Tulis pesan balasan</label>
              <textarea id="picChatReplyInput" rows="2" oninput="syncPicQuickReplyButtons()" placeholder="Tulis pesan atau lampirkan PDF/Gambar (maks. 5 MB)..." class="flex-1 px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#16b3ac] resize-none"></textarea>
              <button type="submit" id="picChatSendBtn" data-pogi-manual-loading="1" class="h-10 px-4 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer shrink-0 transition">
                <span class="material-symbols-outlined text-base" aria-hidden="true">send</span>
                <span>Kirim</span>
              </button>
            </form>
          </div>
        @else
          <div class="pt-3 mt-3 border-t border-slate-200/80 text-center text-[11px] font-semibold text-slate-500">
            Mode Hanya-Lihat &bull; Percakapan konsultasi bersifat privat antara Dokter dan Admin PIC Pendamping terkait.
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection

@section('modals')
  <x-drawer-bottom
    id="guidedChatModal"
    title="Layanan Konsultasi Terpandu POGI"
    title-id="guidedChatModalTitle"
    subtitle="Silakan pilih keperluan dan layanan Anda sebelum terhubung ke Admin PIC."
    icon="support_agent"
    max-width="max-w-lg"
    close-action="closeGuidedChatModal()"
    close-aria-label="Tutup dialog konsultasi"
  >
    <div id="guidedChatBody" class="space-y-4 text-xs">
      <!-- Polite Greeting Banner -->
      <div class="p-3.5 rounded-2xl bg-teal-50/80 border border-teal-200 text-slate-800 leading-relaxed">
        <div class="font-extrabold text-[#0f766e] mb-1 flex items-center gap-1.5">
          <span class="material-symbols-outlined text-base">waving_hand</span>
          <span>Asisten Layanan Pendampingan POGI</span>
        </div>
        <p id="guidedChatGreeting">{{ $greeting }}</p>
      </div>

      <!-- Step 1: Topic Selection -->
      <div id="guidedStep1" class="space-y-2">
        <div class="font-extrabold text-slate-800">Langkah 1 dari 3 &bull; Pilih Jenis Keperluan <span class="text-rose-500">*</span></div>
        <div id="guidedTopicOptions" class="grid grid-cols-1 gap-2"></div>
      </div>

      <!-- Step 2: Sub-Service Selection -->
      <div id="guidedStep2" class="hidden space-y-2">
        <div class="flex items-center justify-between">
          <div class="font-extrabold text-slate-800">Langkah 2 dari 3 &bull; Pilih Layanan Spesifik <span class="text-rose-500">*</span></div>
          <button type="button" onclick="backToGuidedStep1()" class="text-[11px] font-bold text-[#0f766e] hover:underline cursor-pointer">&larr; Ubah Keperluan</button>
        </div>
        <div id="guidedServiceOptions" class="grid grid-cols-1 gap-2"></div>
      </div>

      <!-- Step 3: Self-Help Answer & Escalate to PIC -->
      <div id="guidedStep3" class="hidden space-y-3">
        <div class="flex items-center justify-between">
          <div class="font-extrabold text-slate-800">Langkah 3 dari 3 &bull; Informasi &amp; Pesan ke Admin PIC</div>
          <button type="button" onclick="backToGuidedStep2()" class="text-[11px] font-bold text-[#0f766e] hover:underline cursor-pointer">&larr; Ubah Layanan</button>
        </div>
        <div class="p-3.5 rounded-2xl bg-sky-50/80 border border-sky-200 space-y-1.5">
          <div class="text-[11px] font-extrabold text-sky-900 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm">info</span>
            <span id="guidedSelectedSummary">-</span>
          </div>
          <p id="guidedSelfHelpText" class="text-xs text-slate-700 leading-relaxed"></p>
        </div>
        <div>
          <label for="guidedInitialMessage" class="block font-bold text-slate-700 mb-1">Apakah masih memerlukan bantuan Admin PIC? Tuliskan pesan singkat Anda:</label>
          <textarea id="guidedInitialMessage" rows="3" placeholder="Contoh: Mohon bantuannya untuk memeriksa sertifikat PIT POGI yang saya unggah kemarin..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:border-[#16b3ac]"></textarea>
        </div>
      </div>
    </div>
    <x-slot:footer>
      <button type="button" onclick="closeGuidedChatModal()" class="px-3.5 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Terima Kasih, Tutup</button>
      <button type="button" id="guidedSubmitBtn" onclick="submitGuidedChatThread()" class="hidden px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold cursor-pointer">Lanjut Chat dengan Admin PIC</button>
    </x-slot:footer>
  </x-drawer-bottom>
@endsection

@section('scripts')
  @php
    $reverbEnabled = in_array((string) config('broadcasting.default', 'log'), ['reverb', 'pusher'], true)
        && trim((string) config('broadcasting.connections.reverb.key', '')) !== '';
  @endphp
  <script>
    window.__POGI_PIC_CHAT_CONFIG__ = {
      csrfToken: @json(csrf_token()),
      userId: @json((string) (auth()->id() ?? '')),
      isDoctor: @json($isDoctor),
      topics: @json($topics),
      threadsUrl: @json(route('pic-chat.threads')),
      storeThreadUrl: @json(route('pic-chat.threads.store')),
      reverb: {
        enabled: @json($reverbEnabled),
        key: @json((string) config('broadcasting.connections.reverb.key', '')),
        host: @json((string) config('broadcasting.connections.reverb.options.host', '127.0.0.1')),
        port: @json((int) config('broadcasting.connections.reverb.options.port', 8080)),
        scheme: @json((string) config('broadcasting.connections.reverb.options.scheme', 'http')),
        authEndpoint: '/broadcasting/auth'
      }
    };
  </script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/reverb-client.js') }}"></script>
  <script src="{{ \App\Support\AssetUrl::versioned('js/pages/pic-chat.min.js') }}"></script>
@endsection
