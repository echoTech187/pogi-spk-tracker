@props([
    'prefix' => 'doc',
    'isEdit' => false,
    'provinces' => [],
    'institutions' => [],
    'adminPogiList' => [],
])

<!-- Section 1: Doctor Profile Section -->
<div class="space-y-3.5">
  <div class="flex items-center gap-2 pb-1.5 border-b border-slate-200/60">
    <span class="w-6 h-6 rounded-lg bg-emerald-50 border border-emerald-100/60 text-[#16b3ac] flex items-center justify-center shrink-0">
      <span class="material-symbols-outlined text-[14px]">stethoscope</span>
    </span>
    <h4 class="font-extrabold text-slate-800 text-xs tracking-tight">Informasi &amp; Kredensial Dokter</h4>
  </div>

  <!-- Name -->
  <div>
    <label for="{{ $prefix }}Name" class="block font-bold text-slate-700 mb-1.5">Nama Lengkap Dokter <span class="text-rose-500 font-extrabold">*</span></label>
    <input id="{{ $prefix }}Name" type="text" required placeholder="dr. Budi Santoso, Sp.OG" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
  </div>

  <!-- Birth Place, Birth Date & Address (Untuk Kelengkapan Surat Pernyataan Akses Kemenkes) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
      <label for="{{ $prefix }}BirthPlace" class="block font-bold text-slate-700 mb-1.5">Tempat Lahir</label>
      <input id="{{ $prefix }}BirthPlace" type="text" placeholder="Contoh: Surabaya" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
    </div>
    <div>
      <label for="{{ $prefix }}BirthDate" class="block font-bold text-slate-700 mb-1.5">Tanggal Lahir</label>
      <input id="{{ $prefix }}BirthDate" type="date" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
    </div>
  </div>

  <div>
    <label for="{{ $prefix }}Address" class="block font-bold text-slate-700 mb-1.5">Alamat Domisili / Praktik</label>
    <textarea id="{{ $prefix }}Address" rows="2" placeholder="Contoh: Jl. Dharmahusada No. 10, Surabaya" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15"></textarea>
  </div>

  <!-- STR & Phone (2 Cols) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
      <label for="{{ $prefix }}Str" class="block font-bold text-slate-700 mb-1.5">Nomor STR</label>
      <input id="{{ $prefix }}Str" type="text" placeholder="32.73.100.2.21.0883" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
    </div>
    <div>
      <label for="{{ $prefix }}Phone" class="block font-bold text-slate-700 mb-1.5">Nomor Telepon (WhatsApp) <span class="text-rose-500 font-extrabold">*</span></label>
      <input id="{{ $prefix }}Phone" type="text" required placeholder="08123456789" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-mono font-semibold text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
      <p class="text-[11px] text-slate-400 mt-1 font-medium">Awalan 0 otomatis tersimpan sebagai +62.</p>
    </div>
  </div>

  <!-- Province & Institution (2 Cols) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
      <label for="{{ $prefix }}Prov" class="block font-bold text-slate-700 mb-1.5">Cabang / Wilayah <span class="text-rose-500 font-extrabold">*</span></label>
      <select id="{{ $prefix }}Prov" required onchange="window.filterDoctorFormInstitutions && window.filterDoctorFormInstitutions('{{ $prefix }}')" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
        <option value="">Pilih cabang...</option>
        @foreach($provinces ?? [] as $prov)
          @php
            $pId = is_object($prov) ? ($prov->id ?? '') : (is_array($prov) ? ($prov['id'] ?? '') : '');
            $pName = is_object($prov) ? $prov->name : (is_array($prov) ? $prov['name'] : $prov);
          @endphp
          <option value="{{ $pId !== '' ? $pId : $pName }}" data-name="{{ $pName }}">{{ $pName }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label for="{{ $prefix }}InstId" class="block font-bold text-slate-700 mb-1.5">RS / Faskes Utama <span class="text-rose-500 font-extrabold">*</span></label>
      <select id="{{ $prefix }}InstId" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
        <option value="">Pilih RS / Faskes Utama...</option>
        @foreach($institutions ?? [] as $inst)
          @php
            $iId = is_object($inst) ? $inst->id : (is_array($inst) ? $inst['id'] : $inst);
            $iName = is_object($inst) ? $inst->name : (is_array($inst) ? $inst['name'] : $inst);
            $iProvId = is_object($inst) ? ($inst->province_id ?? '') : (is_array($inst) ? ($inst['province_id'] ?? '') : '');
            $iProv = is_object($inst) ? ($inst->province ?? ($inst->province_name ?? '')) : (is_array($inst) ? ($inst['province'] ?? ($inst['province_name'] ?? '')) : '');
          @endphp
          <option value="{{ $iId }}" data-province-id="{{ $iProvId }}" data-province="{{ $iProv }}">{{ $iName }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <!-- Assigned PIC Admin -->
  <div>
    <label for="{{ $prefix }}AssignedTo" class="block font-bold text-slate-700 mb-1.5">PIC</label>
    <select id="{{ $prefix }}AssignedTo" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
      <option value="">Pilih PIC</option>
      @foreach($adminPogiList ?? [] as $adm)
        @php
          $admRole = is_object($adm) ? ($adm->role ?? '') : (is_array($adm) ? ($adm['role'] ?? '') : '');
          if ($admRole && strtoupper($admRole) !== 'ADMIN_POGI') continue;
          $admId = is_object($adm) ? ($adm->id ?? '') : (is_array($adm) ? ($adm['id'] ?? '') : '');
          $admName = is_object($adm) ? ($adm->full_name ?? $adm->name) : (is_array($adm) ? ($adm['full_name'] ?? $adm['name']) : $adm);
          $optVal = $admId ?: $admName;
        @endphp
        <option value="{{ $optVal }}" data-id="{{ $admId }}" data-name="{{ $admName }}">{{ $admName }} (Admin POGI)</option>
      @endforeach
    </select>
  </div>

  <!-- Email & Status Dokter (2 Cols) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
      <label for="{{ $prefix }}Email" class="block font-bold text-slate-700 mb-1.5">Email <span class="text-rose-500 font-extrabold">*</span></label>
      <div class="relative">
        <input id="{{ $prefix }}Email" type="email" required placeholder="dokter@pogi.or.id" class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15"  autocomplete="email" />
        <span class="material-symbols-outlined text-slate-400 text-[18px] absolute left-2.5 top-2.5 pointer-events-none" aria-hidden="true">mail</span>
      </div>
    </div>
    <div>
      <label for="{{ $prefix }}Status" class="block font-bold text-slate-700 mb-1.5">Status Dokter (Master Data) <span class="text-rose-500 font-extrabold">*</span></label>
      <select id="{{ $prefix }}Status" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15">
        <option value="ACTIVE" selected>Aktif</option>
        <option value="INACTIVE">Non-Aktif</option>
      </select>
    </div>
  </div>

  <!-- Period start & Period end (2 Cols) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
      <label for="{{ $prefix }}PeriodStart" class="block font-bold text-slate-700 mb-1.5">Periode Mulai SKP <span class="text-rose-500 font-extrabold">*</span></label>
      <input id="{{ $prefix }}PeriodStart" type="date" required value="2026-01-01" onchange="window.syncDoctorPeriodEnd && window.syncDoctorPeriodEnd('{{ $prefix }}')" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
    </div>
    <div>
      <label for="{{ $prefix }}PeriodEnd" class="block font-bold text-slate-700 mb-1.5">Periode Berakhir SKP <span class="text-rose-500 font-extrabold">*</span></label>
      <input id="{{ $prefix }}PeriodEnd" type="date" required value="2030-12-31" min="2026-01-01" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 shadow-2xs transition hover:border-slate-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
    </div>
  </div>
</div>

<!-- Section 2: Credentials Section (LMS Plataran Account) -->
<div class="space-y-3.5 pt-2">
  <div class="flex items-center gap-2 pb-1.5 border-b border-slate-200/60">
    <span class="w-6 h-6 rounded-lg bg-sky-50 border border-sky-100/60 text-[#0ea5e9] flex items-center justify-center shrink-0">
      <span class="material-symbols-outlined text-[14px]" aria-hidden="true">vpn_key</span>
    </span>
    <h4 class="font-extrabold text-slate-800 text-xs tracking-tight">Akun Kredensial LMS Plataran Sehat</h4>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
      <label for="{{ $prefix }}PlataranUser" class="block font-bold text-slate-700 mb-1.5">Username LMS</label>
      <input id="{{ $prefix }}PlataranUser" type="text" autocomplete="off" value="" placeholder="Masukkan username LMS..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-sky-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
    </div>
    <div>
      <label for="{{ $prefix }}PlataranPass" class="block font-bold text-slate-700 mb-1.5">Password LMS</label>
      <div class="relative">
        <input id="{{ $prefix }}PlataranPass" type="password" autocomplete="new-password" value="" placeholder="Masukkan password LMS..." class="w-full pl-3.5 pr-10 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 shadow-2xs transition hover:border-sky-300 focus:bg-white focus:outline-none focus:border-[#16b3ac] focus:ring-3 focus:ring-[#16b3ac]/15" />
        <button type="button" aria-label="Tampilkan atau sembunyikan kata sandi LMS" onclick="togglePasswordVisibility('{{ $prefix }}PlataranPass', this)" class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Tampilkan/Sembunyikan Password">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
        </button>
      </div>
    </div>
  </div>
</div>

@once
<script>
  window.filterDoctorFormInstitutions = function (prefix, preserveValue) {
    const provEl = document.getElementById(prefix + 'Prov');
    const instEl = document.getElementById(prefix + 'InstId');
    if (!instEl) return;

    if (!instEl._allInstOptions) {
      instEl._allInstOptions = Array.from(instEl.options)
        .filter(opt => opt.value !== '')
        .map(opt => ({
          value: opt.value,
          text: opt.textContent.trim(),
          provinceId: (opt.dataset.provinceId || '').trim(),
          province: (opt.dataset.province || '').trim()
        }));
    }

    const prevVal = preserveValue !== undefined ? String(preserveValue ?? '') : String(instEl.value || '');
    const selectedProvRaw = (provEl ? provEl.value : '').trim();
    const selectedProvOpt = provEl?.selectedOptions?.[0];
    const selectedProvName = (selectedProvOpt?.dataset?.name || selectedProvRaw).trim().toLowerCase();
    const filtered = selectedProvRaw
      ? instEl._allInstOptions.filter(o =>
          (o.provinceId && o.provinceId === selectedProvRaw) ||
          (selectedProvName && o.province.toLowerCase() === selectedProvName)
        )
      : instEl._allInstOptions;

    instEl.innerHTML = '';
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = (selectedProvRaw && filtered.length === 0)
      ? 'Belum ada RS/Faskes di provinsi ini'
      : 'Pilih RS / Faskes Utama...';
    instEl.appendChild(placeholder);

    filtered.forEach(o => {
      const opt = document.createElement('option');
      opt.value = o.value;
      opt.textContent = o.text;
      opt.dataset.provinceId = o.provinceId;
      opt.dataset.province = o.province;
      instEl.appendChild(opt);
    });

    const canKeep = prevVal !== '' && filtered.some(o => o.value === prevVal);
    instEl.value = canKeep ? prevVal : '';

    if (typeof window.pogiSyncSelect2 === 'function') {
      window.pogiSyncSelect2(instEl);
    }
  };

  window.normalizeToIsoDate = function (val, fallback = '2026-01-01') {
    const raw = String(val || '').trim();
    if (!raw || raw === '-') return fallback;
    if (/^\d{4}-\d{2}-\d{2}/.test(raw)) return raw.substring(0, 10);

    const monthMap = {
      jan: '01', januari: '01', february: '02', feb: '02', februari: '02',
      mar: '03', maret: '03', apr: '04', april: '04', may: '05', mei: '05',
      jun: '06', juni: '06', jul: '07', juli: '07', aug: '08', agu: '08', agustus: '08',
      sep: '09', sept: '09', september: '09', oct: '10', okt: '10', oktober: '10',
      nov: '11', november: '11', dec: '12', des: '12', desember: '12'
    };
    const m = raw.match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
    if (m) {
      const mm = monthMap[m[2].toLowerCase()];
      if (mm) {
        return `${m[3]}-${mm}-${m[1].padStart(2, '0')}`;
      }
    }
    const parsed = new Date(raw);
    if (!isNaN(parsed.getTime())) {
      const y = parsed.getFullYear();
      const mo = String(parsed.getMonth() + 1).padStart(2, '0');
      const d = String(parsed.getDate()).padStart(2, '0');
      return `${y}-${mo}-${d}`;
    }
    return fallback;
  };

  window.syncDoctorPeriodEnd = function (prefix) {
    const startEl = document.getElementById(prefix + 'PeriodStart');
    const endEl = document.getElementById(prefix + 'PeriodEnd');
    if (!startEl || !endEl || !startEl.value) return;

    endEl.min = startEl.value;
    const parts = startEl.value.split('-').map(Number);
    if (parts.length !== 3 || parts.some(isNaN)) return;

    const dt = new Date(Date.UTC(parts[0] + 5, parts[1] - 1, parts[2]));
    dt.setUTCDate(dt.getUTCDate() - 1);
    const y = dt.getUTCFullYear();
    const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
    const d = String(dt.getUTCDate()).padStart(2, '0');
    endEl.value = `${y}-${m}-${d}`;
  };

  document.addEventListener('DOMContentLoaded', function () {
    const prefixes = ['addDoc', 'editDoc', 'newDoc'];
    prefixes.forEach(p => window.filterDoctorFormInstitutions(p));

    if (window.jQuery) {
      $(document).on('change', '#addDocProv, #editDocProv, #newDocProv', function (e) {
        if (e && e.namespace === 'select2') return;
        const p = String(this.id || '').replace(/Prov$/, '');
        if (p) window.filterDoctorFormInstitutions(p);
      });
    }
  });
</script>
@endonce
