@extends('layouts.app')

@section('title', 'POGI SKP Tracker - Dashboard Pemantauan SKP Nasional')
@section('content')

  <!-- Main Body -->
  <div class="space-y-5">

    <!-- Clean Page Header (Modern Enterprise Standard matching Activity Log) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-1">
      <div class="space-y-1.5 min-w-0">
        <div class="whitespace-nowrap inline-flex items-center gap-1.5 sm:gap-2 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-black uppercase tracking-wider">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
          <span>Direktori Tenaga Medis</span>
          <span class="hidden sm:inline text-slate-300">•</span>
          <span class="hidden sm:inline text-slate-500 font-semibold normal-case">Integrasi SATUSEHAT</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5 flex-wrap">
          <span>Daftar Dokter &amp; Tenaga Kesehatan</span>
          <span id="headingTotalCount" class="text-xs font-mono font-bold text-slate-500 bg-slate-100 border border-slate-200/80 px-2.5 py-0.5 rounded-full">{{ $metrics['total'] ?? count($doctors ?? []) }} Terdaftar</span>
        </h1>
        <p class="text-xs text-slate-500 max-w-3xl leading-relaxed">
          Direktori kredensialing aktif, pemantauan pengurusan perizinan instansi &amp; akses pemenuhan kredit 160 SKP (Pelayanan, Pengabdian, Pembelajaran) terintegrasi SATUSEHAT.
        </p>
      </div>
      @if(in_array(Auth::user()?->role, ['SUPER_ADMIN', 'ADMIN_POGI']))
      <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap w-full sm:w-auto">
        <button type="button" onclick="openWaBlastModal()" id="btnWaBlastMassal" class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-2xs rbac-write rbac-operational cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-base">campaign</span>
          <span>Kirim WA Blast Massal</span>
        </button>
      </div>
      @endif
    </div>

    <!-- Filter & Search Toolbar (Sesuai Screenshot Klien) -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
      <div class="grid grid-cols-1 sm:grid-cols-2 {{ !Auth::user()?->isAdminCabang() ? 'lg:grid-cols-6' : 'lg:grid-cols-5' }} gap-3 text-xs">
        <!-- Search -->
        <div>
          <label class="block font-bold text-slate-700 mb-1">Cari Dokter / No POGI / STR</label>
          <div class="relative">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base">search</span>
            <input id="searchDoctorInput" onkeyup="applyDoctorFilters()" type="text" placeholder="Ketik nama atau STR..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          </div>
        </div>

        <!-- Quartal Filter (Dipisah sesuai permintaan) -->
        <div>
          <label class="block font-bold text-slate-700 mb-1">Kuartal</label>
          <select id="quarterFilter" onchange="applyDoctorFilters()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua Kuartal</option>
            <option value="Q4">Q4</option>
            <option value="Q3">Q3</option>
            <option value="Q2">Q2</option>
            <option value="Q1">Q1</option>
            
          </select>
        </div>

        <!-- Tahun Filter (Dipisah sesuai permintaan) -->
        <div>
          <label class="block font-bold text-slate-700 mb-1">Tahun</label>
          <select id="yearFilter" onchange="applyDoctorFilters()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL" selected>Semua Tahun</option>
            <option value="2026">2026</option>
            <option value="2025">2025</option>
            <option value="2024">2024</option>
            
          </select>
        </div>

        <!-- Status Filter -->
        <div>
          <label class="block font-bold text-slate-700 mb-1">Status Kepatuhan SKP</label>
          <select id="statusFilter" onchange="applyDoctorFilters()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua Status</option>
            <option value="Complete">Complete</option>
            <option value="Incomplete">Incomplete</option>
          </select>
        </div>

        <!-- Institusi Filter (All Institutions) -->
        <div>
          <label class="block font-bold text-slate-700 mb-1">Institusi / RS Jejaring</label>
          <select id="institutionFilter" onchange="applyDoctorFilters()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
            <option value="ALL">Semua RS Jejaring</option>
            @if(!empty($institutions))
              @foreach($institutions as $inst)
                <option value="{{ $inst->name }}">{{ $inst->name }}</option>
              @endforeach
            @endif
          </select>
        </div>
        @if(!Auth::user()?->isAdminCabang())  
        <!-- Provinsi Filter (38 Cabang POGI) -->
        <div>
          <label class="block font-bold text-slate-700 mb-1">Cabang POGI / Provinsi</label>
          @if(Auth::user()?->isAdminCabang())
            @php
              $userBranch = \Illuminate\Support\Facades\DB::table('pogi_branches')->where('id', Auth::user()?->branch_id)->first();
              $userProvince = $userBranch ? \Illuminate\Support\Facades\DB::table('provinces')->where('id', $userBranch->province_id)->first() : null;
            @endphp
            <select id="provinceFilter" disabled class="w-full py-2 px-3 bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 cursor-not-allowed">
              <option value="{{ $userProvince?->name ?? 'Cabang Anda' }}">{{ $userBranch?->branch_name ?? 'Cabang Wilayah Anda' }} (Terkunci)</option>
            </select>
          @else
            <select id="provinceFilter" onchange="applyDoctorFilters()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
              <option value="ALL">Semua Provinsi (38 Cabang)</option>
              @if(!empty($provinces))
                @foreach($provinces as $p)
                  <option value="{{ $p->name }}">{{ $p->name }}</option>
                @endforeach
              @endif
            </select>
          @endif
        </div>
        @endif
      </div>

      <div class="flex items-center justify-end text-xs pt-1 border-t border-slate-100 text-slate-500">
        <button type="button" onclick="resetDoctorFilters()" class="text-[#16b3ac] font-bold hover:underline">Reset Filter</button>
      </div>
    </div>

    <!-- Tabel Dokter Utama (Sesuai Kolom Screenshot Asli) -->
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-2xs overflow-hidden">
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap">
          <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-extrabold uppercase text-[10px]">
            <tr>
              <th class="py-3 px-4">Name</th>
              <th class="py-3 px-4">SKP</th>
              <th class="py-3 px-4">Pending</th>
              <th class="py-3 px-4 text-center">Tahun Berjalan</th>
              <th class="py-3 px-4">Pengabdian</th>
              <th class="py-3 px-4">Pelayanan</th>
              <th class="py-3 px-4">Pembelajaran</th>
              <th class="py-3 px-4 text-center">Status</th>
              <th class="py-3 px-4">Last Activity</th>
              <th class="py-3 px-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody id="doctorsTableBody" class="divide-y divide-slate-100 font-medium">
            <!-- Rendered dynamically by JavaScript -->
          </tbody>
        </table>
      </div>

      <!-- Mobile Touch Cards (< md) -->
      <div id="doctorsDirectoryMobileCards" class="md:hidden divide-y divide-slate-100 p-2 sm:p-3 space-y-3">
        <!-- Rendered dynamically for mobile -->
      </div>

      <!-- Interactive MedCred Pagination Footer -->
      <div id="doctorsDirectoryPagination" class="px-4 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs"></div>
    </div>
  </div>
@endsection

@section('modals')
  <!-- Modal Detail & Verifikasi Dokter (Standardized Component) -->
  <x-modal 
    id="doctorDetailModal"
    title="Detail Dokter"
    subtitle="-"
    titleId="modalDoctorName"
    subtitleId="modalDoctorMeta"
    avatarId="modalAvatar"
    avatarText="DR"
    closeAction="closeDoctorModal()"
  >
    @php
      $reg = $regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings();
    @endphp
    <!-- 4 Subbidang Progress Cards in Modal (KMK 1111/2026) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
      <div class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-100/90 shadow-2xs">
        <div class="text-[10px] text-sky-800 font-bold uppercase tracking-wider">1. Pelayanan ({{ (int)$reg->pct_pelayanan }}%)</div>
        <div id="modalPelayananScore" class="text-lg font-black text-sky-950 mt-1">0 / {{ (float)$reg->target_pelayanan_credits }} SKP</div>
        <div class="text-[10px] text-sky-700/80 font-medium mt-1">Standar Min. {{ (float)$reg->target_pelayanan_credits }} SKP</div>
      </div>
      <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100/90 shadow-2xs">
        <div class="text-[10px] text-emerald-800 font-bold uppercase tracking-wider">2. Pembelajaran ({{ (int)$reg->pct_pembelajaran }}%)</div>
        <div id="modalPembelajaranScore" class="text-lg font-black text-emerald-950 mt-1">0 / {{ (float)$reg->target_pembelajaran_credits }} SKP</div>
        <div class="text-[10px] text-emerald-700/80 font-medium mt-1">Standar Min. {{ (float)$reg->target_pembelajaran_credits }} SKP</div>
      </div>
      <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-100/90 shadow-2xs">
        <div class="text-[10px] text-amber-800 font-bold uppercase tracking-wider">3. Pengabdian ({{ (float)$reg->pct_pengabdian }}%)</div>
        <div id="modalPengabdianScore" class="text-lg font-black text-amber-950 mt-1">0 / {{ (float)$reg->target_pengabdian_credits }} SKP</div>
        <div class="text-[10px] text-amber-700/80 font-medium mt-1">Standar Min. {{ (float)$reg->target_pengabdian_credits }} SKP</div>
      </div>
      <div class="p-3.5 rounded-2xl bg-purple-50/70 border border-purple-100/90 shadow-2xs">
        <div class="text-[10px] text-purple-800 font-bold uppercase tracking-wider">4. Bebas ({{ (int)$reg->pct_flexibility }}%)</div>
        <div id="modalFleksibilitasScore" class="text-lg font-black text-purple-950 mt-1">0 / {{ (float)$reg->target_flexibility_credits }} SKP</div>
        <div class="text-[10px] text-purple-700/80 font-medium mt-1">Fleksibilitas Bebas</div>
      </div>
    </div>

    <!-- Logbook Entri Menunggu Persetujuan -->
    <div class="space-y-2.5">
      <div class="flex items-center justify-between">
        <h4 class="font-extrabold text-xs text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
          <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac]"></span>
          <span>Logbook Pengajuan Kredit Terbaru</span>
        </h4>
        <span class="text-[11px] text-amber-700 font-bold bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200/80 shadow-2xs">Menunggu Verifikasi</span>
      </div>
      <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs text-xs space-y-2">
        <div class="flex items-center justify-between font-bold text-slate-900 gap-2">
          <span class="truncate">Sertifikat Workshop Hands-on USG Fetomaternal (POGI Jaya)</span>
          <span class="text-[#16b3ac] font-black shrink-0">+4.5 SKP</span>
        </div>
        <div class="text-[11px] text-slate-500 font-medium">Nomor Registrasi: CERT-POGI-2026-9921 &bull; Tanggal: 14 Nov 2026</div>
        <div class="flex items-center gap-2 pt-1 border-t border-slate-100">
          <button type="button" onclick="openCertificatePreviewModal()" class="text-[11px] text-[#16b3ac] font-bold hover:underline flex items-center gap-1 cursor-pointer">
            <span class="material-symbols-outlined text-xs">visibility</span> Lihat Berkas PDF
          </button>
          <span class="text-slate-300">&bull;</span>
          <button type="button" onclick="approvePendingCredits()" class="text-[11px] text-emerald-700 font-bold hover:underline flex items-center gap-1 rbac-operational cursor-pointer">
            <span class="material-symbols-outlined text-xs">check_circle</span> Setujui &amp; Tambahkan ke Akumulasi
          </button>
        </div>
      </div>
    </div>

    <!-- Tindak Lanjut Follow-Up -->
    <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 shadow-2xs text-xs space-y-2.5">
      <div class="font-extrabold text-[#16b3ac] text-xs flex items-center gap-1.5">
        <span class="material-symbols-outlined text-sm">notifications_active</span>
        <span>Kirim Pengingat Langsung ke Dokter / RS:</span>
      </div>
      <div class="flex flex-wrap items-center gap-2.5">
        <button type="button" onclick="sendDoctorReminder('wa')" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs transition flex items-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-sm">chat</span> Hubungi via WhatsApp
        </button>
        <button type="button" onclick="sendDoctorReminder('email')" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 transition flex items-center gap-1.5 shadow-2xs cursor-pointer active:scale-95">
          <span class="material-symbols-outlined text-sm">mail</span> Kirim Email Resmi POGI
        </button>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="openDoctorRepositoryPage()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">cloud_done</span>
        <span>Repositori Dokumen Cloud</span>
      </button>
      <button type="button" onclick="closeDoctorModal()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition cursor-pointer">Tutup</button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal Pratinjau Sertifikat PDF (Standardized Component) -->
  <x-modal 
    id="certificateModal"
    title="Pratinjau Sertifikat Resmi"
    subtitle="Terakreditasi SKP Kemenkes RI"
    icon="picture_as_pdf"
    maxWidth="max-w-lg"
    closeAction="closeCertificatePreviewModal()"
  >
    <div class="space-y-4 text-center">
      <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-2xs space-y-3.5">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-50 border border-slate-200/80 p-1 flex items-center justify-center shadow-2xs">
          <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain">
        </div>
        <div>
          <div class="text-[10px] uppercase font-black tracking-widest text-[#16b3ac]">PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA</div>
          <h4 class="font-black text-sm text-slate-900 mt-1">SERTIFIKAT AKREDITASI ILMIAH</h4>
          <p class="text-xs text-slate-600 mt-1">Diberikan atas partisipasi aktif dalam:<br><strong class="text-slate-900">Workshop Hands-on USG Fetomaternal</strong></p>
        </div>
        <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200/80 text-xs text-emerald-800 font-bold inline-block shadow-2xs">
          Nilai Kredit: +4.5 SKP Subbidang Pembelajaran &bull; Terverifikasi Plataran Sehat
        </div>
        <div class="text-[10px] text-slate-400 font-mono">
          Nomor Registrasi: CERT-POGI-2026-9921 &bull; Terbit: 14 Nov 2026
        </div>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeCertificatePreviewModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Tutup</button>
      <button type="button" onclick="showToast('Mengunduh salinan resmi berkas PDF...', 'success'); closeCertificatePreviewModal();" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-xs transition cursor-pointer">
        <span class="material-symbols-outlined text-sm">download</span>
        <span>Unduh Berkas PDF</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal Tambah Dokter Baru (Standardized Component) -->
  <x-modal 
    id="addDoctorModal" 
    title="Daftarkan Dokter Baru" 
    subtitle="Lengkapi profil dokter spesialis &amp; kredensial LMS Plataran" 
    icon="person_add" 
    closeAction="closeAddDoctorModal()"
    formId="addDoctorForm"
    formOnsubmit="event.preventDefault(); submitNewDoctorForm();"
  >
    @include('partials.doctor-form-fields', [
      'prefix' => 'newDoc',
      'isEdit' => false,
      'provinces' => $provinces ?? [],
      'institutions' => $institutions ?? [],
      'adminPogiList' => $adminPogiList ?? []
    ])

    <x-slot:footer>
      <button type="button" onclick="closeAddDoctorModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button type="button" onclick="submitNewDoctorForm()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs transition shadow-xs flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">person_add</span>
        <span>Simpan Dokter</span>
      </button>
    </x-slot:footer>
  </x-modal>

  <!-- Modal WA Blast Massal (Standardized Component) -->
  <x-modal 
    id="waBlastModal" 
    title="WhatsApp Blast Massal" 
    subtitle="Otomasi pengingat pemenuhan standar 160 SKP kepada dokter" 
    icon="campaign" 
    closeAction="closeWaBlastModal()"
  >
    <div class="space-y-4">
      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs space-y-3">
        <div class="flex items-center justify-between gap-2">
          <label class="font-extrabold text-slate-800 text-xs">1. Sasaran Penerima Blast</label>
          <span id="waBlastRecipientBadge" class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] font-black text-[11px] shadow-2xs">
            {{ $metrics['incomplete'] ?? 0 }} Dokter Incomplete
          </span>
        </div>
        <select id="waBlastTargetSelect" onchange="updateWaBlastRecipientCount()" class="w-full px-3.5 py-2.5 bg-white border border-slate-200/90 rounded-xl text-xs font-bold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
          <option value="all_incomplete" selected>Semua Dokter Status Incomplete (Nasional)</option>
          <option value="lowest_5">5 Cabang POGI dengan Kepatuhan Terendah</option>
        </select>
      </div>

      <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 shadow-2xs space-y-2.5">
        <label class="font-extrabold text-slate-800 text-xs block">2. Saluran Pengiriman</label>
        <div class="flex flex-wrap gap-4">
          <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
            <input type="checkbox" id="waBlastChWhatsapp" checked class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
            <span>WhatsApp Official</span>
          </label>
          <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
            <input type="checkbox" id="waBlastChEmail" class="w-4 h-4 rounded text-[#16b3ac] border-slate-300 focus:ring-[#16b3ac]" />
            <span>Email Resmi POGI</span>
          </label>
        </div>
      </div>

      <div class="space-y-2">
        <label class="font-extrabold text-slate-800 text-xs block">3. Template Pesan Pengingat</label>
        <textarea id="waBlastMessageInput" rows="4" class="w-full p-3.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 leading-relaxed shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">Yth. [Nama Dokter] (Cabang [Cabang] - [Provinsi]), kami mengingatkan agar segera melengkapi bukti berkas SKP (tautan Google Drive) pada portal POGI SKP Tracker sebelum jadwal cutoff bulanan.</textarea>
      </div>
    </div>

    <x-slot:footer>
      <button type="button" onclick="closeWaBlastModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Batal</button>
      <button type="button" id="btnSubmitWaBlast" onclick="submitWaBlast()" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-extrabold text-xs transition shadow-xs flex items-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-sm">send</span>
        <span>Kirim ke Antrean WA Blast</span>
      </button>
    </x-slot:footer>
  </x-modal>
@endsection

@section('scripts')
  <script src="/js/pdf_exporter.js"></script>
  <script>
    
    // MedCred Standard Pagination Component
    function renderMedCredPaginationControls({ containerId, currentPage, totalPages, totalItems, startIdx, endIdx, itemLabel, onPageChangeFn, onLimitChangeFn, currentLimit, limits = [10, 25, 50] }) {
      const el = document.getElementById(containerId);
      if (!el) return;

      if (totalItems === 0) {
        el.innerHTML = '<div class="text-slate-400 text-xs py-1 text-center w-full">Tidak ada data untuk ditampilkan</div>';
        return;
      }

      let btnsHtml = '';

      // Prev Button
      const isFirst = currentPage <= 1;
      btnsHtml += `
        <button type="button" onclick="${onPageChangeFn}(${currentPage - 1})" ${isFirst ? 'disabled class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-100 text-slate-300 text-xs font-bold cursor-not-allowed inline-flex items-center gap-1 shrink-0"' : 'class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
          <span class="material-symbols-outlined text-sm">chevron_left</span>
          <span class="hidden sm:inline">Sebelumnya</span>
          <span class="sm:hidden">Prev</span>
        </button>
      `;

      // Page numbers with smart responsive window
      const isMobile = typeof window !== 'undefined' && window.innerWidth < 640;
      const maxButtons = isMobile ? 3 : 5;
      let startP = Math.max(1, currentPage - Math.floor(maxButtons / 2));
      let endP = Math.min(totalPages, startP + maxButtons - 1);
      if (endP - startP < maxButtons - 1) {
        startP = Math.max(1, endP - maxButtons + 1);
      }

      if (startP > 1) {
        btnsHtml += `<button type="button" onclick="${onPageChangeFn}(1)" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg text-xs font-bold transition inline-flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 shrink-0 cursor-pointer">1</button>`;
        if (startP > 2) {
          btnsHtml += `<span class="px-0.5 sm:px-1 text-slate-400 font-bold self-center text-xs shrink-0">...</span>`;
        }
      }

      for (let p = startP; p <= endP; p++) {
        const isActive = (p === currentPage);
        btnsHtml += `
          <button type="button" onclick="${onPageChangeFn}(${p})" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg text-xs font-bold transition inline-flex items-center justify-center shrink-0 cursor-pointer ${isActive ? 'bg-[#16b3ac] text-white shadow-2xs font-black' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'}">
            ${p}
          </button>
        `;
      }

      if (endP < totalPages) {
        if (endP < totalPages - 1) {
          btnsHtml += `<span class="px-0.5 sm:px-1 text-slate-400 font-bold self-center text-xs shrink-0">...</span>`;
        }
        btnsHtml += `<button type="button" onclick="${onPageChangeFn}(${totalPages})" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg text-xs font-bold transition inline-flex items-center justify-center bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 shrink-0 cursor-pointer">${totalPages}</button>`;
      }

      // Next Button
      const isLast = currentPage >= totalPages;
      btnsHtml += `
        <button type="button" onclick="${onPageChangeFn}(${currentPage + 1})" ${isLast ? 'disabled class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-100 text-slate-300 text-xs font-bold cursor-not-allowed inline-flex items-center gap-1 shrink-0"' : 'class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold inline-flex items-center gap-1 transition shadow-2xs shrink-0 cursor-pointer"'}>
          <span class="hidden sm:inline">Selanjutnya</span>
          <span class="sm:hidden">Next</span>
          <span class="material-symbols-outlined text-sm">chevron_right</span>
        </button>
      `;

      let limitSelectorHtml = '';
      if (onLimitChangeFn && limits && limits.length > 0) {
        limitSelectorHtml = `
          <div class="flex items-center gap-1 shrink-0">
            <span class="text-slate-400 text-[11px]">Tampilkan:</span>
            <select onchange="${onLimitChangeFn}(this.value)" class="py-1 px-2 border border-slate-200 rounded-lg bg-white text-slate-700 text-xs font-bold focus:outline-none">
              ${limits.map(l => `<option value="${l}" ${l === currentLimit ? 'selected' : ''}>${l}</option>`).join('')}
            </select>
          </div>
        `;
      }

      el.innerHTML = `
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 w-full">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between sm:justify-start gap-2 w-full sm:w-auto text-slate-500 font-medium text-xs">
            <div class="text-[11px] sm:text-xs text-slate-600 text-center sm:text-left">
              Menampilkan <strong class="text-slate-900">${startIdx} — ${endIdx}</strong> dari <strong class="text-slate-900">${totalItems}</strong> <span class="hidden sm:inline">${itemLabel}</span><span class="sm:hidden">data</span>
            </div>
            ${limitSelectorHtml ? `<div class="self-center sm:self-auto">${limitSelectorHtml}</div>` : ''}
          </div>
          <div class="flex items-center justify-center gap-1 sm:gap-1.5 flex-nowrap w-full sm:w-auto overflow-x-auto no-scrollbar py-0.5">
            ${btnsHtml}
          </div>
        </div>
      `;
    }


    const LIVE_DATABASE_DOCTORS = @json($doctors ?? []);
    const LIVE_SERVER_PROVINCES = @json($provinces ?? []);
    const LIVE_SERVER_INSTITUTIONS = @json($institutions ?? []);
    const ACTIVE_REGULATION_SETTINGS = @json($regulationSettings ?? \App\Models\SkpRegulationSetting::getActiveSettings());
    window.LIVE_DATABASE_DOCTORS = LIVE_DATABASE_DOCTORS;
    window.LIVE_SERVER_DOCTORS = LIVE_DATABASE_DOCTORS;
    window.LIVE_SERVER_PROVINCES = LIVE_SERVER_PROVINCES;
    window.LIVE_SERVER_INSTITUTIONS = LIVE_SERVER_INSTITUTIONS;
    window.ACTIVE_REGULATION_SETTINGS = ACTIVE_REGULATION_SETTINGS;
    let activeDoctorId = null;
    let doctorPagination = { page: 1, limit: 10, total: LIVE_DATABASE_DOCTORS.length || 0 };
    let currentFilteredDoctors = null;
    let currentPipelineFilter = 'all';

    document.addEventListener('DOMContentLoaded', () => {
      // Inisialisasi dataset dokter langsung dari basis data live
      const allDoctors = LIVE_DATABASE_DOCTORS || [];
      const instSelect = document.getElementById('institutionFilter');
      if (instSelect && instSelect.options.length <= 1) {
        populateInstitutionFilter(allDoctors);
      }

      // Sinkronkan filter awal dari parameter URL (?province=, ?status=, ?filter=pending)
      try {
        const params = new URLSearchParams(window.location.search);
        const provParam = params.get('province');
        if (provParam) {
          const provSelect = document.getElementById('provinceFilter');
          if (provSelect && !provSelect.disabled) {
            const matchedOpt = Array.from(provSelect.options).find(
              opt => opt.value.toLowerCase() === provParam.trim().toLowerCase()
            );
            if (matchedOpt) {
              provSelect.value = matchedOpt.value;
            }
          }
        }
        const statusParam = params.get('status');
        if (statusParam) {
          const statusSelect = document.getElementById('statusFilter');
          if (statusSelect) {
            const matchedStatus = Array.from(statusSelect.options).find(
              opt => opt.value.toLowerCase() === statusParam.trim().toLowerCase()
            );
            if (matchedStatus) statusSelect.value = matchedStatus.value;
          }
        }
        if (params.get('filter') === 'pending') {
          currentPipelineFilter = 'pending';
        }
      } catch (e) { }

      initDoctorSelect2();
      applyDoctorFilters();
    });

    function initDoctorSelect2() {
      if (window.jQuery && $.fn.select2) {
        $('#quarterFilter, #yearFilter, #statusFilter, #institutionFilter, #provinceFilter').select2({
          width: '100%'
        }).on('change', function() {
          applyDoctorFilters();
        });

        $('#newDocProv, #newDocInst, #newDocAssignedTo, #newDocStatus').select2({
          dropdownParent: $('#addDoctorModal'),
          width: '100%'
        });

        $('#waBlastTargetSelect').select2({
          dropdownParent: $('#waBlastModal'),
          width: '100%'
        }).on('change', function() {
          updateWaBlastRecipientCount();
        });
      }
    }

    function populateInstitutionFilter(doctors) {
      const select = document.getElementById('institutionFilter');
      if (!select) return;
      const currentVal = select.value || 'ALL';
      const instSet = new Set();
      (doctors || LIVE_DATABASE_DOCTORS || []).forEach(d => {
        if (d.hospital) instSet.add(d.hospital.trim());
        if (d.institution) instSet.add(d.institution.trim());
      });
      const sorted = Array.from(instSet).filter(Boolean).sort((a, b) => a.localeCompare(b));
      let html = '<option value="ALL">Semua RS Jejaring</option>';
      sorted.forEach(name => {
        html += `<option value="${name}">${name}</option>`;
      });
      select.innerHTML = html;
      if (currentVal && Array.from(select.options).some(o => o.value === currentVal)) {
        select.value = currentVal;
      }
      if (window.jQuery && $.fn.select2) {
        $(select).trigger('change.select2');
      }
    }

    function setDoctorStatusPipeline(status) {
      currentPipelineFilter = status;
      ['all', 'complete', 'incomplete', 'pending'].forEach(tab => {
        const btn = document.getElementById('pipe-tab-' + tab);
        if (btn) {
          if (tab === status) {
            btn.className = 'px-3 py-1 rounded-lg bg-white text-slate-900 shadow-2xs transition font-bold';
          } else {
            btn.className = 'px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 transition font-bold';
          }
        }
      });
      applyDoctorFilters();
    }

    function changeDoctorPage(p) {
      const list = currentFilteredDoctors || LIVE_DATABASE_DOCTORS || [];
      const totalPages = Math.max(1, Math.ceil(list.length / doctorPagination.limit));
      if (p < 1) p = 1;
      if (p > totalPages) p = totalPages;
      doctorPagination.page = p;
      renderDoctorTable(currentFilteredDoctors, false);
      const el = document.getElementById('doctorsDirectoryTableWrapper') || document.getElementById('doctorsDirectoryTableBody');
      if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function setDoctorPageLimit(limit) {
      doctorPagination.limit = parseInt(limit, 10) || 10;
      doctorPagination.page = 1;
      renderDoctorTable(currentFilteredDoctors, false);
    }

    function formatNumberID(num) {
      if (num === null || num === undefined || isNaN(num)) return '0';
      const parsed = parseFloat(num);
      if (Number.isInteger(parsed)) return parsed.toString();
      return parsed.toString().replace('.', ',');
    }

    function renderDomainCell(achieved, target) {
      const ach = +(achieved || 0);
      const tgt = +(target || 0);
      const isDeficit = tgt > 0 && ach < tgt;
      const achStr = formatNumberID(ach);
      const tgtStr = formatNumberID(tgt);
      const achColor = isDeficit ? 'text-red-500 font-bold' : 'text-slate-800 font-semibold';
      return `<span class="${achColor}">${achStr}</span> <span class="text-slate-400 font-normal">/</span> ${tgtStr}`;
    }

    function calculateDoctorStats(d) {
      const isComp = (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE');
      const reg = window.ACTIVE_REGULATION_SETTINGS || {};
      const defTarget = Number(reg.target_total_credits || 160.0);
      const achieved = Number(d.achievedCredits !== undefined ? d.achievedCredits : (d.q4Credits || 0));
      const target = Number(d.targetCredits !== undefined ? d.targetCredits : defTarget);
      const pending = Number(d.pendingCredits || 0);
      const pel = Number(d.pelayananCredits || 0);
      const tgtPel = Number(d.targetPelayananCredits || reg.target_pelayanan_credits || 96.0);
      const peng = Number(d.pengabdianCredits || 0);
      const tgtPeng = Number(d.targetPengabdianCredits || reg.target_pengabdian_credits || 3.2);
      const pemb = Number(d.pembelajaranCredits || 0);
      const tgtPemb = Number(d.targetPembelajaranCredits || reg.target_pembelajaran_credits || 32.0);
      const tgtFleks = Number(d.targetFlexibilityCredits || reg.target_flexibility_credits || 28.8);

      let redWidth = 0;
      let yellowWidth = 0;
      if (!isComp) {
        const tgt = Math.max(0.1, target);
        redWidth = Math.min(100, Math.round((achieved / tgt) * 100));
        yellowWidth = Math.min(100 - redWidth, Math.round((pending / tgt) * 100));
      }

      return {
        achieved,
        target,
        redPercent: redWidth,
        yellowPercent: yellowWidth,
        isGreen: isComp,
        isComplete: isComp,
        pendingCredits: pending,
        pengabdian: { achieved: peng, target: tgtPeng },
        pelayanan: { achieved: pel, target: tgtPel },
        pembelajaran: { achieved: pemb, target: tgtPemb },
        lastActivity: d.lastActivity || 'Baru saja'
      };
    }

    function renderDoctorTable(customList, resetPage = true) {
      if (resetPage) doctorPagination.page = 1;
      const allDoctors = customList || LIVE_DATABASE_DOCTORS || [];
      currentFilteredDoctors = allDoctors;
      doctorPagination.total = allDoctors.length;

      const totalPages = Math.max(1, Math.ceil(doctorPagination.total / doctorPagination.limit));
      if (doctorPagination.page > totalPages) doctorPagination.page = totalPages;
      if (doctorPagination.page < 1) doctorPagination.page = 1;

      const start = (doctorPagination.page - 1) * doctorPagination.limit;
      const end = Math.min(start + doctorPagination.limit, doctorPagination.total);
      const pageDoctors = allDoctors.slice(start, end);

      const tbody = document.getElementById('doctorsDirectoryTableBody') || document.getElementById('doctorsTableBody');
      const mobileContainer = document.getElementById('doctorsDirectoryMobileCards');
      
      const filterSummaryRange = document.getElementById('filterSummaryRange');
      const filterSummaryTotal = document.getElementById('filterSummaryTotal');
      const headingTotalCount = document.getElementById('headingTotalCount');
      const doctorFilteredCount = document.getElementById('doctorFilteredCount');
      const doctorTotalFilteredCount = document.getElementById('doctorTotalFilteredCount');
      if (filterSummaryRange) filterSummaryRange.innerText = (doctorPagination.total === 0 ? '0' : `${start + 1} — ${end}`);
      if (filterSummaryTotal) filterSummaryTotal.innerText = doctorPagination.total;
      if (headingTotalCount) headingTotalCount.innerText = `${doctorPagination.total} Terdaftar`;
      if (doctorFilteredCount) doctorFilteredCount.innerText = pageDoctors.length;
      if (doctorTotalFilteredCount) doctorTotalFilteredCount.innerText = doctorPagination.total;

      const qVal = document.getElementById('quarterFilter') ? document.getElementById('quarterFilter').value : 'ALL';
      const yVal = document.getElementById('yearFilter') ? document.getElementById('yearFilter').value : 'ALL';
      let activePeriod = 'Q4 2026';
      if (qVal === 'ALL' && yVal === 'ALL') {
        activePeriod = 'Q4 2026';
      } else if (qVal === 'ALL' && yVal !== 'ALL') {
        activePeriod = yVal;
      } else if (qVal !== 'ALL' && yVal === 'ALL') {
        activePeriod = `${qVal} 2026`;
      } else {
        activePeriod = `${qVal} ${yVal}`;
      }

      if (pageDoctors.length === 0) {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="10" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">person_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Data Dokter</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ditemukan dokter yang sesuai dengan kriteria filter atau pencarian saat ini.
                  </p>
                  <button type="button" onclick="openAddDoctorModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">person_add</span>
                    <span>Tambah Dokter Baru</span>
                  </button>
                </div>
              </td>
            </tr>
          `;
        }
        if (mobileContainer) {
          mobileContainer.innerHTML = `
            <div class="py-12 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-xs mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">person_off</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Tidak Ada Data Dokter</div>
                <p class="text-[11px] text-slate-500">Tidak ada dokter yang cocok dengan filter saat ini.</p>
                <button type="button" onclick="openAddDoctorModal()" class="mt-1 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1 shadow-2xs cursor-pointer rbac-write">
                  <span class="material-symbols-outlined text-xs">person_add</span>
                  <span>Tambah Dokter Baru</span>
                </button>
              </div>
            </div>
          `;
        }
      } else {
        // Desktop / Tablet Rows (9 Kolom sesuai referensi gambar)
        if (tbody) {
          tbody.innerHTML = pageDoctors.map(d => {
            const stats = calculateDoctorStats(d);
            const redWidth = stats.redPercent;
            const yellowWidth = stats.yellowPercent;
            const pendingVal = stats.pendingCredits;
            const lastAct = stats.lastActivity;

            return `
              <tr class="hover:bg-slate-50/90 transition cursor-pointer" onclick="openDoctorDetail('${d.id}')">
                <!-- 1. Name -->
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-900 text-xs">${d.name}</div>
                  <div class="text-[10px] text-slate-400 font-mono mt-0.5 flex items-center gap-1.5">
                    <span>STR: ${d.strNumber || '-'}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-indigo-600 font-semibold font-sans" title="PIC Admin Binaan">PIC: ${d.assignedTo || 'Belum Ditentukan'}</span>
                  </div>
                </td>
                <!-- 2. SKP -->
                <td class="py-3 px-4">
                  <div class="text-xs font-semibold text-slate-800">
                    ${formatNumberID(stats.achieved)} <span class="text-slate-400 font-normal">/</span> ${formatNumberID(stats.target)}
                  </div>
                </td>
                <!-- 3. Pending -->
                <td class="py-3 px-4">
                  ${pendingVal > 0
                    ? `<span class="text-amber-500 font-bold">${formatNumberID(pendingVal)}</span>`
                    : `<span class="text-slate-400">—</span>`
                  }
                </td>
                <!-- 4. Tahun Berjalan -->
                <td class="py-3 px-4 text-center">
                  <div class="inline-flex flex-col items-center">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-tight ${
                      (d.currentYear || 5) >= 5 
                        ? 'bg-purple-50 text-purple-700 border border-purple-200' 
                        : 'bg-sky-50 text-sky-700 border border-sky-200'
                    }">
                      <span class="w-1.5 h-1.5 rounded-full ${(d.currentYear || 5) >= 5 ? 'bg-purple-500' : 'bg-sky-500'}"></span>
                      <span>Tahun ke-${d.currentYear || 5}</span>
                    </span>
                    <span class="text-[9px] font-mono text-slate-400 mt-0.5">${d.cyclePeriodLabel || 'Siklus 5 Thn'}</span>
                  </div>
                </td>
                <!-- 5. Pengabdian -->
                <td class="py-3 px-4">
                  ${renderDomainCell(stats.pengabdian.achieved, stats.pengabdian.target)}
                </td>
                <!-- 5. Pelayanan -->
                <td class="py-3 px-4">
                  ${renderDomainCell(stats.pelayanan.achieved, stats.pelayanan.target)}
                </td>
                <!-- 6. Pembelajaran -->
                <td class="py-3 px-4">
                  ${renderDomainCell(stats.pembelajaran.achieved, stats.pembelajaran.target)}
                </td>
                <!-- 7. Status -->
                <td class="py-3 px-4 text-center">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">
                    ${stats.isComplete ? 'Complete' : 'Incomplete'}
                  </span>
                </td>
                <!-- 8. Last Activity -->
                <td class="py-3 px-4 text-slate-600 text-xs">
                  ${lastAct}
                </td>
                <!-- 9. Aksi -->
                <td class="py-3 px-4 text-center">
                  <button type="button" onclick="event.stopPropagation(); openDoctorDetail('${d.id}')" title="Detail Dokter" class="text-slate-400 hover:text-slate-700 font-extrabold text-base tracking-widest px-2 py-1 rounded hover:bg-slate-100 transition">
                    &hellip;
                  </button>
                </td>
              </tr>
            `;
          }).join('');
        }

        // Mobile Touch Cards (< md)
        if (mobileContainer) {
          mobileContainer.innerHTML = pageDoctors.map(d => {
            const stats = calculateDoctorStats(d);
            const pendingVal = stats.pendingCredits;
            const lastAct = stats.lastActivity;

            return `
              <div onclick="openDoctorDetail('${d.id}')" class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-3 cursor-pointer hover:border-emerald-300 transition">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <div class="font-bold text-slate-900 text-xs leading-snug">${d.name}</div>
                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">STR: ${d.strNumber || '-'}</div>
                  </div>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold ${stats.isComplete ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'} shrink-0">
                    ${stats.isComplete ? 'Complete' : 'Incomplete'}
                  </span>
                </div>

                <!-- Domain Credits Grid -->
                <div class="grid grid-cols-3 gap-2 p-2 rounded-lg bg-slate-50 border border-slate-100 text-[11px]">
                  <div>
                    <span class="block text-[9px] text-slate-400 uppercase font-bold">Pengabdian</span>
                    ${renderDomainCell(stats.pengabdian.achieved, stats.pengabdian.target)}
                  </div>
                  <div>
                    <span class="block text-[9px] text-slate-400 uppercase font-bold">Pelayanan</span>
                    ${renderDomainCell(stats.pelayanan.achieved, stats.pelayanan.target)}
                  </div>
                  <div>
                    <span class="block text-[9px] text-slate-400 uppercase font-bold">Pembelajaran</span>
                    ${renderDomainCell(stats.pembelajaran.achieved, stats.pembelajaran.target)}
                  </div>
                </div>

                <!-- SKP, Pending & Tahun Berjalan -->
                <div class="flex items-center justify-between text-xs pt-1">
                  <div>
                    <span class="text-[10px] text-slate-400">SKP:</span>
                    <span class="font-bold text-slate-800 ml-1">${formatNumberID(stats.achieved)} / ${formatNumberID(stats.target)}</span>
                  </div>
                  <div class="flex items-center gap-2.5">
                    <div>
                      <span class="text-[10px] text-slate-400">Tahun:</span>
                      <span class="font-bold text-slate-700 ml-1">Ke-${d.currentYear || 5}</span>
                    </div>
                    <div>
                      <span class="text-[10px] text-slate-400">Pending:</span>
                      <span class="font-bold text-amber-500 ml-1">${pendingVal > 0 ? formatNumberID(pendingVal) : '—'}</span>
                    </div>
                  </div>
                </div>

                <div class="text-[10px] text-slate-400 pt-1 border-t border-slate-100 flex items-center justify-between">
                  <span>Last Activity: ${lastAct}</span>
                  <span class="text-emerald-700 font-bold flex items-center gap-0.5">Detail &rarr;</span>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      // Render Pagination
      renderMedCredPaginationControls({
        containerId: 'doctorsDirectoryPagination',
        currentPage: doctorPagination.page,
        totalPages: totalPages,
        totalItems: doctorPagination.total,
        startIdx: doctorPagination.total === 0 ? 0 : start + 1,
        endIdx: end,
        itemLabel: `dokter (${doctorPagination.total} terdata nasional)`,
        onPageChangeFn: 'changeDoctorPage',
        onLimitChangeFn: 'setDoctorPageLimit',
        currentLimit: doctorPagination.limit,
        limits: [10, 25, 50, 200]
      });
    }

    function applyDoctorFilters() {
      const q = (document.getElementById('searchDoctorInput') ? document.getElementById('searchDoctorInput').value : '').toLowerCase().trim();
      const prov = document.getElementById('provinceFilter') ? document.getElementById('provinceFilter').value : 'ALL';
      const inst = document.getElementById('institutionFilter') ? document.getElementById('institutionFilter').value : 'ALL';
      const status = document.getElementById('statusFilter') ? document.getElementById('statusFilter').value : 'ALL';
      const qVal = document.getElementById('quarterFilter') ? document.getElementById('quarterFilter').value : 'ALL';
      const yVal = document.getElementById('yearFilter') ? document.getElementById('yearFilter').value : 'ALL';
      let activePeriod = 'Q4 2026';
      if (qVal === 'ALL' && yVal === 'ALL') {
        activePeriod = 'Q4 2026';
      } else if (qVal === 'ALL' && yVal !== 'ALL') {
        activePeriod = yVal;
      } else if (qVal !== 'ALL' && yVal === 'ALL') {
        activePeriod = `${qVal} 2026`;
      } else {
        activePeriod = `${qVal} ${yVal}`;
      }

      let list = [...(LIVE_DATABASE_DOCTORS || [])];

      const currentUser = (typeof PogiStore !== 'undefined') ? PogiStore.getCurrentUser() : null;
      if (currentUser && currentUser.role === 'ADMIN_CABANG' && currentUser.branch && currentUser.branch !== 'Nasional') {
        const provFilter = document.getElementById('provinceFilter');
        if (provFilter) {
          provFilter.value = currentUser.branch;
          provFilter.setAttribute('disabled', 'true');
        }
        const headCount = document.getElementById('headingTotalCount');
        if (headCount) {
          headCount.innerText = `${list.length} Terdaftar (Cabang ${currentUser.branch})`;
        }
      } else if (currentUser && (currentUser.role === 'DOKTER' || currentUser.role === 'USER/DOKTER' || currentUser.role === 'USER')) {
        const provFilter = document.getElementById('provinceFilter');
        if (provFilter) provFilter.setAttribute('disabled', 'true');
        const headCount = document.getElementById('headingTotalCount');
        if (headCount) {
          headCount.innerText = `1 Dokter (Portofolio Mandiri Saya)`;
        }
      } else if (currentUser && (currentUser.role === 'ADMIN_PUSAT' || currentUser.role === 'ADMIN PUSAT')) {
        const headCount = document.getElementById('headingTotalCount');
        if (headCount) {
          headCount.innerText = `${list.length} Terdaftar (Mode Audit Nasional)`;
        }
      }

      // Pipeline status filter
      if (currentPipelineFilter === 'complete') {
        list = list.filter(d => (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE'));
      } else if (currentPipelineFilter === 'incomplete') {
        list = list.filter(d => (d.status !== 'Complete' && d.status !== 'COMPLETE' && d.rawStatus !== 'COMPLETE'));
      } else if (currentPipelineFilter === 'pending') {
        list = list.filter(d => Number(d.pendingCredits || 0) > 0);
      }

      // Toolbar filters
      if (q) {
        list = list.filter(d =>
          d.name.toLowerCase().includes(q) ||
          (d.pogiId && d.pogiId.toLowerCase().includes(q)) ||
          (d.strNumber && d.strNumber.toLowerCase().includes(q)) ||
          (d.nik && d.nik.includes(q)) ||
          (d.hospital && d.hospital.toLowerCase().includes(q)) ||
          (d.province && d.province.toLowerCase().includes(q)) ||
          (d.branch && d.branch.toLowerCase().includes(q)) ||
          (d.assignedTo && d.assignedTo.toLowerCase().includes(q))
        );
      }

      if (prov && prov !== 'ALL') {
        const provNorm = prov.trim().toLowerCase();
        list = list.filter(d => d.province && d.province.trim().toLowerCase() === provNorm);
      }

      if (inst && inst !== 'ALL') {
        list = list.filter(d => (d.hospital && d.hospital === inst) || (d.institution && d.institution === inst));
      }

      if (status && status !== 'ALL') {
        list = list.filter(d => {
          const isComp = (d.status === 'Complete' || d.status === 'COMPLETE' || d.rawStatus === 'COMPLETE');
          return status === 'Complete' ? isComp : !isComp;
        });
      }

      renderDoctorTable(list, true);
    }

    function resetDoctorFilters() {
      if (document.getElementById('searchDoctorInput')) document.getElementById('searchDoctorInput').value = '';
      if (document.getElementById('topGlobalSearchInput')) document.getElementById('topGlobalSearchInput').value = '';
      if (document.getElementById('quarterFilter')) document.getElementById('quarterFilter').value = 'ALL';
      if (document.getElementById('yearFilter')) document.getElementById('yearFilter').value = 'ALL';
      if (document.getElementById('institutionFilter')) document.getElementById('institutionFilter').value = 'ALL';
      if (document.getElementById('provinceFilter') && !document.getElementById('provinceFilter').disabled) {
        document.getElementById('provinceFilter').value = 'ALL';
      }
      if (document.getElementById('statusFilter')) document.getElementById('statusFilter').value = 'ALL';
      if (window.jQuery && $.fn.select2) {
        $('#quarterFilter, #yearFilter, #statusFilter, #institutionFilter, #provinceFilter').trigger('change.select2');
      }
      currentPipelineFilter = 'all';
      setDoctorStatusPipeline('all');
    }

    function exportDoctorsPdf() {
      if (typeof window.PogiPdfExporter !== 'undefined') {
        window.exportDoctorsPdf(currentFilteredDoctors);
      }
    }
    const exportDoctorsCsv = exportDoctorsPdf;

    function openDoctorDetail(docId) {
      window.location.href = '/doctor-detail?id=' + encodeURIComponent(docId);
    }

    function openDoctorDetailModal(docId) {
      activeDoctorId = docId;
      const d = (typeof LIVE_DATABASE_DOCTORS !== 'undefined' ? LIVE_DATABASE_DOCTORS.find(x => x.id === docId) : null);
      if (!d) return;

      const initials = d.initials || d.avatar || 'DR';
      const pel = Number(d.pelayananCredits || 0);
      const peng = Number(d.pengabdianCredits || 0);
      const pemb = Number(d.pembelajaranCredits || 0);
      const strNum = d.strNumber || d.nik || '-';

      const reg = window.ACTIVE_REGULATION_SETTINGS || {};
      const tgtPel = Number(d.targetPelayananCredits || reg.target_pelayanan_credits || 96.0);
      const tgtPeng = Number(d.targetPengabdianCredits || reg.target_pengabdian_credits || 3.2);
      const tgtPemb = Number(d.targetPembelajaranCredits || reg.target_pembelajaran_credits || 32.0);
      const tgtFleks = Number(d.targetFlexibilityCredits || reg.target_flexibility_credits || 28.8);
      const totalAch = Number(d.achievedCredits !== undefined ? d.achievedCredits : (pel + peng + pemb));
      const achievedFleks = Math.max(0, Math.round((totalAch - (pel + peng + pemb)) * 10) / 10);

      if (document.getElementById('modalAvatar')) document.getElementById('modalAvatar').innerText = initials;
      if (document.getElementById('modalDoctorName')) document.getElementById('modalDoctorName').innerText = d.name;
      if (document.getElementById('modalDoctorMeta')) document.getElementById('modalDoctorMeta').innerText = `${d.pogiId} • STR: ${strNum} • ${d.province}`;
      if (document.getElementById('modalPelayananScore')) document.getElementById('modalPelayananScore').innerText = `${pel} / ${tgtPel} SKP`;
      if (document.getElementById('modalPengabdianScore')) document.getElementById('modalPengabdianScore').innerText = `${peng} / ${tgtPeng} SKP`;
      if (document.getElementById('modalPembelajaranScore')) document.getElementById('modalPembelajaranScore').innerText = `${pemb} / ${tgtPemb} SKP`;
      if (document.getElementById('modalFleksibilitasScore')) document.getElementById('modalFleksibilitasScore').innerText = `${achievedFleks} / ${tgtFleks} SKP`;

      const modal = document.getElementById('doctorDetailModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeDoctorModal() {
      document.getElementById('doctorDetailModal').classList.add('hidden');
    }

    function openDoctorRepositoryPage() {
      if (activeDoctorId) {
        window.location.href = '/doctor-detail?id=' + encodeURIComponent(activeDoctorId) + '&tab=repository';
      }
    }

    function openCertificatePreviewModal() {
      const modal = document.getElementById('certificateModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeCertificatePreviewModal() {
      const modal = document.getElementById('certificateModal');
      if (modal) modal.classList.add('hidden');
    }

    function approvePendingCredits() {
      if (!activeDoctorId) return;
      fetch(`/doctors/${activeDoctorId}/verify-credits`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          credit_amount: 4.5,
          domain: 'PEMBELAJARAN',
          description: 'Verifikasi Kredit SKP Pembelajaran'
        })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const doc = (LIVE_DATABASE_DOCTORS || []).find(d => d.id === activeDoctorId);
          if (doc) {
            doc.pendingCredits = 0;
            doc.pembelajaranCredits = (doc.pembelajaranCredits || 0) + 4.5;
            doc.achievedCredits = (doc.achievedCredits || 0) + 4.5;
            if (doc.achievedCredits >= (doc.targetCredits || 160)) {
              doc.status = 'Complete';
              doc.rawStatus = 'COMPLETE';
            }
            doc.lastActivity = 'Baru saja diverifikasi';
            renderDoctorTable(currentFilteredDoctors, false);
          }
          showToast('Kredit SKP Pembelajaran (+4.5 SKP) Berhasil Diverifikasi & Disimpan ke Database!', 'success');
        } else {
          showToast(data.message || 'Gagal memverifikasi kredit', 'error');
        }
        closeDoctorModal();
      })
      .catch(err => {
        showToast('Gagal menghubungi server verifikasi: ' + err.message, 'error');
        closeDoctorModal();
      });
    }

    function sendDoctorReminder(channel) {
      const type = channel === 'wa' ? 'WhatsApp' : 'Email';
      showToast('Pengingat kelengkapan 160 SKP terkirim ke dokter via ' + type, 'success');
    }

    const exportDoctorData = exportDoctorsPdf;

    function openAddDoctorModal() {
      const modal = document.getElementById('addDoctorModal');
      if (modal) {
        modal.classList.remove('hidden');
        const bodyEl = document.getElementById('addDoctorModalBody');
        if (bodyEl) bodyEl.scrollTop = 0;
        if (window.jQuery && $.fn.select2) {
          $('#newDocProv, #newDocInstId, #newDocAssignedTo, #newDocStatus').trigger('change.select2');
        }
      }
    }

    function togglePasswordVisibility(inputId, btn) {
      const inp = document.getElementById(inputId);
      const ic = btn?.querySelector('.material-symbols-outlined');
      if (!inp) return;
      if (inp.type === 'password') {
        inp.type = 'text';
        if (ic) ic.textContent = 'visibility_off';
      } else {
        inp.type = 'password';
        if (ic) ic.textContent = 'visibility';
      }
    }

    function closeAddDoctorModal() {
      const modal = document.getElementById('addDoctorModal');
      if (modal) modal.classList.add('hidden');
    }

    function submitNewDoctorForm() {
      const name = (document.getElementById('newDocName')?.value || '').trim();
      const str = (document.getElementById('newDocStr')?.value || '').trim();
      let phone = (document.getElementById('newDocPhone')?.value || '').trim();
      const prov = document.getElementById('newDocProv')?.value || 'DKI Jakarta';
      const instSel = document.getElementById('newDocInstId') || document.getElementById('newDocInst');
      const inst = instSel ? (instSel.options?.[instSel.selectedIndex]?.text || instSel.value || '-') : '-';
      const email = (document.getElementById('newDocEmail')?.value || '').trim();
      const status = document.getElementById('newDocStatus')?.value || 'ACTIVE';
      const periodStart = (document.getElementById('newDocPeriodStart')?.value || '1 Jan 2026').trim();
      const periodEnd = (document.getElementById('newDocPeriodEnd')?.value || '31 Des 2030').trim();
      const lmsUser = (document.getElementById('newDocPlataranUser')?.value || document.getElementById('newDocLmsUsername')?.value || '').trim();
      const lmsPass = (document.getElementById('newDocPlataranPass')?.value || document.getElementById('newDocLmsPassword')?.value || '').trim();
      const assignedTo = (document.getElementById('newDocAssignedTo') ? document.getElementById('newDocAssignedTo').value : 'Anna');

      if (!name) {
        showToast('Mohon masukkan nama dokter!', 'error');
        return;
      }
      if (!email) {
        showToast('Mohon masukkan email dokter!', 'error');
        return;
      }

      // Format Telepon: Numbers starting with 0 are saved as +62
      if (phone.startsWith('0')) {
        phone = '+62' + phone.substring(1);
      } else if (phone && !phone.startsWith('+')) {
        phone = '+62' + phone;
      } else if (!phone) {
        phone = '+628123456789';
      }

      const initials = name.replace(/dr\.\s*|Sp\.OG|Sp\.PD|Prof\.|Dr\./gi, '').trim().split(' ').filter(c => /[A-Za-z]/.test(c)).slice(0, 2).map(w => w[0]).join('').toUpperCase() || 'DR';
      const yearMatch = periodEnd.match(/\d{4}/);
      const endYear = yearMatch ? yearMatch[0] : '2030';
      const periodLabel = `${periodStart} - ${periodEnd}`;

      const payload = {
        name: name,
        str: str,
        phone: phone,
        province: prov,
        institution: inst,
        assigned_to: assignedTo,
        email: email,
        status: status,
        period_start: periodStart,
        period_end: periodEnd,
        plataran_sehat_username: lmsUser,
        plataran_sehat_password: lmsPass
      };

      fetch('/doctors', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.doctor) {
          const created = data.doctor;
          const newDocItem = {
            id: created.id,
            pogiId: created.pogiId,
            name: created.name,
            initials: initials,
            nik: created.nik || created.strNumber || str,
            strNumber: created.strNumber || str,
            sipNumber: created.sipNumber || '-',
            province: created.province || prov,
            hospital: created.hospital || inst,
            institution: created.hospital || inst,
            phone: phone,
            assignedTo: created.assignedTo || assignedTo,
            status: 'Incomplete',
            rawStatus: 'INCOMPLETE',
            validUntilLabel: 'Siklus 5 Thn: Habis ' + endYear,
            avatar: initials,
            lastActivity: 'Baru didaftarkan (Live Database)',
            periodLabel: periodLabel,
            currentYear: 1,
            currentYearLabel: 'Tahun ke-1',
            cyclePeriodLabel: new Date().getFullYear() + '–' + (new Date().getFullYear() + 5),
            achievedCredits: 0,
            targetCredits: 160,
            pendingCredits: 0,
            q4Credits: 0,
            pelayananCredits: 0,
            pengabdianCredits: 0,
            pembelajaranCredits: 0,
            targetPelayananCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pelayanan_credits) || 96),
            targetPengabdianCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pengabdian_credits) || 3.2),
            targetPembelajaranCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_pembelajaran_credits) || 32),
            targetFlexibilityCredits: Number((window.ACTIVE_REGULATION_SETTINGS && window.ACTIVE_REGULATION_SETTINGS.target_flexibility_credits) || 28.8)
          };

          if (typeof LIVE_DATABASE_DOCTORS !== 'undefined') {
            LIVE_DATABASE_DOCTORS.unshift(newDocItem);
          }

          closeAddDoctorModal();
          applyDoctorFilters();
          showToast('Dokter baru ' + name + ' berhasil didaftarkan ke sistem & database!', 'success');
        } else {
          showToast(data.message || 'Gagal mendaftarkan dokter baru', 'error');
        }
      })
      .catch(err => {
        showToast('Gagal menghubungi server database: ' + (err.message || 'Terjadi kesalahan'), 'error');
      });
    }

    // -------------------------------------------------------------
    // WA BLAST MASSAL (Terhubung ke /dashboard/send-follow-up)
    // -------------------------------------------------------------
    function openWaBlastModal() {
      const sel = document.getElementById('waBlastTargetSelect');
      if (sel && sel.options.length <= 2 && typeof LIVE_SERVER_PROVINCES !== 'undefined') {
        LIVE_SERVER_PROVINCES.forEach(p => {
          const pName = p.name || p;
          const opt = document.createElement('option');
          opt.value = pName;
          opt.textContent = 'Dokter Incomplete - ' + pName;
          sel.appendChild(opt);
        });
      }
      updateWaBlastRecipientCount();
      const modal = document.getElementById('waBlastModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeWaBlastModal() {
      const modal = document.getElementById('waBlastModal');
      if (modal) modal.classList.add('hidden');
    }

    function updateWaBlastRecipientCount() {
      const sel = document.getElementById('waBlastTargetSelect');
      const badge = document.getElementById('waBlastRecipientBadge');
      if (!sel || !badge) return;
      const val = sel.value;
      const allDocs = Array.isArray(LIVE_DATABASE_DOCTORS) ? LIVE_DATABASE_DOCTORS : [];
      const incompleteDocs = allDocs.filter(d => (d.status || '').toUpperCase() !== 'COMPLETE');
      if (val === 'all_incomplete') {
        badge.innerText = incompleteDocs.length + ' Dokter Incomplete';
      } else if (val === 'lowest_5') {
        badge.innerText = '5 Cabang Terendah';
      } else {
        const count = incompleteDocs.filter(d => (d.province || '').toLowerCase().includes(val.toLowerCase())).length;
        badge.innerText = count + ' Dokter Incomplete';
      }
    }

    async function submitWaBlast() {
      const target = document.getElementById('waBlastTargetSelect')?.value || 'all_incomplete';
      const message = document.getElementById('waBlastMessageInput')?.value?.trim() || '';
      if (!message) {
        showToast('Template pesan tidak boleh kosong.', 'warning');
        return;
      }
      const channels = [];
      if (document.getElementById('waBlastChWhatsapp')?.checked) channels.push('whatsapp');
      if (document.getElementById('waBlastChEmail')?.checked) channels.push('email');
      if (channels.length === 0) channels.push('whatsapp');

      const btn = document.getElementById('btnSubmitWaBlast');
      if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }

      try {
        const res = await fetch('/dashboard/send-follow-up', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({ target, channels, message })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          closeWaBlastModal();
          showToast(data.message || 'Kampanye WA Blast berhasil dimasukkan ke antrean!', 'success');
        } else {
          showToast(data.message || 'Gagal mengirim kampanye WA Blast.', 'error');
        }
      } catch (err) {
        showToast('Gagal terhubung ke server untuk mengirim WA Blast.', 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.classList.remove('opacity-60'); }
      }
    }
  </script>
@endsection
