@php
  $widgetTopics = \App\Domain\Chat\GuidedChatCatalog::topics();
  $widgetGreeting = \App\Domain\Chat\GuidedChatCatalog::politeGreeting((string) (auth()->user()->full_name ?? 'Dokter'));
@endphp
<div id="doctorFloatingChatRoot" data-rbac="menu.pic_chat" class="fixed bottom-20 right-4 lg:bottom-5 lg:right-5 z-40">
  <button
    type="button"
    onclick="openDoctorChatWidget()"
    aria-label="Buka layanan tanya Admin PIC POGI"
    class="px-4 py-3 rounded-full bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-lg flex items-center gap-2 cursor-pointer transition"
  >
    <span class="material-symbols-outlined text-lg">support_agent</span>
    <span class="hidden sm:inline">Tanya PIC POGI</span>
    <span id="doctorChatWidgetBadge" class="hidden px-1.5 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white">0</span>
  </button>

  <div id="doctorChatWidgetPanel" role="dialog" aria-modal="true" aria-labelledby="doctorChatWidgetTitle" class="hidden fixed bottom-20 right-4 sm:right-5 w-[calc(100vw-2rem)] sm:w-96 max-h-[75vh] bg-white rounded-3xl border border-slate-200 shadow-2xl flex flex-col overflow-hidden z-50">
    <div class="px-4 py-3.5 bg-gradient-to-r from-[#0f766e] to-[#16b3ac] text-white flex items-center justify-between">
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="material-symbols-outlined text-xl">support_agent</span>
        <div class="min-w-0">
          <h3 id="doctorChatWidgetTitle" class="text-xs font-black truncate">Layanan Pendampingan PIC POGI</h3>
          <p class="text-[10px] text-teal-100 truncate">Sopan, Terpandu &amp; Langsung ke Admin PIC</p>
        </div>
      </div>
      <div class="flex items-center gap-1">
        <a href="{{ route('pic-chat.index') }}" class="p-1.5 rounded-lg hover:bg-white/15 text-white" title="Buka halaman penuh Konsultasi PIC" aria-label="Buka halaman penuh Konsultasi PIC">
          <span class="material-symbols-outlined text-base">open_in_full</span>
        </a>
        <button type="button" onclick="closeDoctorChatWidget()" aria-label="Tutup panel chat" class="p-1.5 rounded-lg hover:bg-white/15 text-white cursor-pointer">
          <span class="material-symbols-outlined text-base">close</span>
        </button>
      </div>
    </div>

    <div class="p-4 overflow-y-auto flex-1 space-y-3 text-xs">
      <div class="p-3 rounded-2xl bg-teal-50/90 border border-teal-200 text-slate-800 leading-relaxed">
        {{ $widgetGreeting }}
      </div>

      <div id="wChatStep1" class="space-y-1.5">
        <div class="text-[11px] font-extrabold text-slate-700">1. Pilih Jenis Keperluan <span class="text-rose-500">*</span></div>
        <div id="wChatTopics" class="space-y-1.5"></div>
      </div>

      <div id="wChatStep2" class="hidden space-y-1.5">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-extrabold text-slate-700">2. Pilih Layanan Spesifik <span class="text-rose-500">*</span></span>
          <button type="button" onclick="wChatBackStep1()" class="text-[10px] font-bold text-[#0f766e] hover:underline cursor-pointer">&larr; Kembali</button>
        </div>
        <div id="wChatServices" class="space-y-1.5"></div>
      </div>

      <div id="wChatStep3" class="hidden space-y-2.5">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-extrabold text-slate-700">3. Panduan &amp; Pesan ke PIC</span>
          <button type="button" onclick="wChatBackStep2()" class="text-[10px] font-bold text-[#0f766e] hover:underline cursor-pointer">&larr; Ubah</button>
        </div>
        <div class="p-3 rounded-2xl bg-sky-50 border border-sky-200 text-[11px] text-slate-700 leading-relaxed">
          <div id="wChatSummary" class="font-extrabold text-sky-900 mb-1"></div>
          <div id="wChatSelfHelp"></div>
        </div>
        <div>
          <label for="wChatMsgInput" class="block text-[11px] font-bold text-slate-700 mb-1">Pesan untuk Admin PIC:</label>
          <textarea id="wChatMsgInput" rows="3" placeholder="Tuliskan pertanyaan singkat Anda di sini..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:border-[#16b3ac]"></textarea>
        </div>
        <button type="button" id="wChatSubmitBtn" onclick="wChatSendToPic()" class="w-full py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold cursor-pointer transition">
          Kirim &amp; Lanjut Chat ke Admin PIC
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  window.__POGI_CHAT_WIDGET_CONFIG__ = {
    csrfToken: @json(csrf_token()),
    topics: @json($widgetTopics),
    threadsUrl: @json(route('pic-chat.threads')),
    storeThreadUrl: @json(route('pic-chat.threads.store')),
    inboxUrl: @json(route('pic-chat.index'))
  };
</script>
<script src="{{ \App\Support\AssetUrl::versioned('js/pages/pic-chat-widget.min.js') }}"></script>
