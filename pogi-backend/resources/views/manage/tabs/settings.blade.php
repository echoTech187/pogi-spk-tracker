    <!-- ========================================== -->
    <!-- PANE 6: SKP REGULATION & PERCENTAGE SETTINGS -->
    <!-- ========================================== -->
    <div id="pane-settings" class="hidden space-y-4 pb-20 sm:pb-0">
      <div class="p-4 sm:p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-5">
        
        <!-- Header Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3.5 sm:pb-4 border-b border-slate-100 gap-2.5 sm:gap-3">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h3 class="hidden sm:block text-base font-black text-slate-900">Konfigurasi Standar Regulasi &amp; Persentase SKP</h3>
              <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer"
                title="Buka dokumen resmi KMK 2026 (PDF) di tab baru"
                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-extrabold uppercase tracking-wider transition">
                <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac] animate-pulse"></span>
                <span>Regulasi Aktif: KMK 1111/2026</span>
                <span class="material-symbols-outlined text-[12px] text-[#16b3ac]">open_in_new</span>
              </a>
            </div>
            <p class="hidden sm:block text-xs text-slate-500 mt-1 leading-relaxed">
              Komposisi pemenuhan kecukupan SKP khusus <strong class="text-slate-700">Dokter dan Dokter Spesialis</strong> (3 ranah wajib tanpa komposisi bebas) sesuai Tabel 1 <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#16b3ac] hover:underline">Keputusan Menteri Kesehatan RI Nomor HK.01.07/MENKES/1111/2026</a>.
            </p>
          </div>
          @rbac('btn.manage.settings_reset')
          <button type="button" data-rbac="btn.manage.settings_reset" onclick="resetSkpSettingsToDefault()" class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-sm">restart_alt</span>
            <span>Reset Standar Dokter Spesialis</span>
          </button>
          @endrbac
        </div>

        <form id="skpSettingsForm" onsubmit="saveSkpRegulationSettings(event)" class="space-y-6">
          @csrf

          <!-- STANDAR BAKU KMK 1111/2026: KHUSUS DOKTER DAN DOKTER SPESIALIS -->
          <div class="space-y-2.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
              <span class="block text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-[#16b3ac]">verified</span>
                <span>Tabel 1 — Komposisi Pemenuhan Kecukupan SKP (Dokter &amp; Dokter Spesialis)</span>
              </span>
              <span class="text-[11px] text-slate-500 font-medium">Acuan baku PP POGI sesuai lampiran KMK No. HK.01.07/MENKES/1111/2026:</span>
            </div>

            <div id="cardPresetSpesialis" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();applySkpPreset('spesialis');}" onclick="applySkpPreset('spesialis')"
              class="p-4 rounded-2xl border-2 border-[#16b3ac] ring-2 ring-[#16b3ac]/15 bg-teal-50/35 transition-[transform,box-shadow,border-color,background-color,color] duration-200 cursor-pointer relative shadow-xs space-y-3">
              <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                  <div class="w-9 h-9 rounded-xl bg-teal-100 text-[#16b3ac] flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">stethoscope</span>
                  </div>
                  <div class="min-w-0 flex-1 space-y-0.5">
                    <h4 class="font-black text-xs text-slate-900">Dokter dan Dokter Spesialis (Standar PP POGI)</h4>
                    <p class="text-[11px] text-slate-600 font-medium leading-relaxed">Target Total: <strong class="text-slate-800">160 SKP / 5 Tahun</strong> &bull; Komposisi Pembelajaran/Pelayanan/Pengabdian Bebas: <strong class="text-rose-600">Tidak Ada</strong></p>
                  </div>
                </div>
                <span id="badgeActiveSpesialis" class="self-start px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#16b3ac] text-white whitespace-nowrap shrink-0">
                  ✓ Standar Aktif
                </span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-2 border-t border-teal-200/60 text-center">
                <div class="p-2 rounded-xl bg-emerald-50 border border-emerald-200/80">
                  <div class="text-[10px] text-emerald-700 font-bold uppercase tracking-wide">Pembelajaran</div>
                  <div class="text-xs font-black text-emerald-950 mt-0.5">20% – 40%</div>
                  <div class="text-[10px] text-emerald-700 font-semibold">32 – 64 SKP</div>
                </div>
                <div class="p-2 rounded-xl bg-sky-50 border border-sky-200/80">
                  <div class="text-[10px] text-sky-700 font-bold uppercase tracking-wide">Pelayanan</div>
                  <div class="text-xs font-black text-sky-950 mt-0.5">60% – 80%</div>
                  <div class="text-[10px] text-sky-700 font-semibold">96 – 128 SKP</div>
                </div>
                <div class="p-2 rounded-xl bg-amber-50 border border-amber-200/80">
                  <div class="text-[10px] text-amber-700 font-bold uppercase tracking-wide">Pengabdian</div>
                  <div class="text-xs font-black text-amber-950 mt-0.5">2% – 10%</div>
                  <div class="text-[10px] text-amber-700 font-semibold">3,2 – 16 SKP</div>
                </div>
                <div class="p-2 rounded-xl bg-slate-100 border border-slate-200">
                  <div class="text-[10px] text-slate-600 font-bold uppercase tracking-wide">Pembelajaran / Pelayanan / Pengabdian</div>
                  <div class="text-xs font-black text-rose-700 mt-0.5">Tidak Ada</div>
                  <div class="text-[10px] text-slate-500 font-semibold">Tanpa Poin Bebas</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Row 1: Nama Regulasi, Durasi Siklus & Target Total SKP -->
          <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="sm:col-span-2 space-y-1.5">
              <label for="settingRegulationName" class="block text-xs font-extrabold text-slate-700">Nama Acuan Regulasi Resmi Kemenkes</label>
              <input type="text" id="settingRegulationName" name="regulation_name" required value="{{ $skpSettings->regulation_name ?? 'KMK No. HK.01.07/MENKES/1111/2026' }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
              <p class="text-[10px] text-slate-400">Dicantumkan pada sertifikat, laporan kepatuhan, dan detektor kekurangan berkas SKP.</p>
            </div>
            <div class="space-y-1.5">
              <label for="settingCycleYears" class="block text-xs font-extrabold text-slate-700">Durasi Siklus (Tahun)</label>
              <div class="relative">
                <input type="number" step="1" min="1" max="10" id="settingCycleYears" name="cycle_years" required value="{{ $skpSettings->cycle_years ?? 5 }}" oninput="calcSkpSettings()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-black text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">Thn</span>
              </div>
              <p class="text-[10px] text-slate-400">Default periode resertifikasi SIP: 5 tahun.</p>
            </div>
            <div class="space-y-1.5">
              <label for="settingTargetTotal" class="block text-xs font-extrabold text-slate-700">Target Total SKP Siklus</label>
              <div class="relative">
                <input type="number" step="0.1" id="settingTargetTotal" name="target_total_credits" required value="{{ $skpSettings->target_total_credits ?? 160 }}" oninput="calcSkpSettings()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-black text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
              </div>
              <p class="text-[10px] text-slate-400">Standar POGI: 160 SKP (32 SKP/tahun).</p>
            </div>
          </div>

          <!-- 3 RANAH PENILAIAN CARDS GRID -->
          <div>
            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-[#16b3ac]"></span>
              <span>Ambang Batas Minimal &amp; Plafon 3 Ranah Wajib</span>
            </h4>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <!-- Ranah 1: Pembelajaran -->
              <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 space-y-3">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">school</span>
                  </div>
                  <div>
                    <h5 class="font-black text-xs text-emerald-950">1. Ranah Pembelajaran (20%–40%)</h5>
                    <div class="text-[10px] text-emerald-700 font-semibold">Simposium PIT, workshop USG, webinar</div>
                  </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-emerald-100">
                  <div>
                    <label for="settingPctPembelajaran" class="block text-[11px] font-bold text-slate-600 mb-1">Persentase Minimal (%) — Plafon Maks.</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingPctPembelajaran" name="pct_pembelajaran" required value="{{ $skpSettings->pct_pembelajaran ?? 20 }}" oninput="calcSkpSettings()" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">%</span>
                      </div>
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPembelajaran" name="max_pct_pembelajaran" aria-label="Plafon Maksimal Pembelajaran (%)" value="{{ $skpSettings->max_pct_pembelajaran ?? 40 }}" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">Max%</span>
                      </div>
                    </div>
                  </div>
                  <div>
                    <label for="settingTargetPembelajaran" class="block text-[11px] font-bold text-slate-600 mb-1">Target SKP Minimal (Maks. 64 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPembelajaran" name="target_pembelajaran_credits" required value="{{ $skpSettings->target_pembelajaran_credits ?? 32 }}" class="w-full px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Ranah 2: Pelayanan -->
              <div class="p-4 rounded-2xl bg-sky-50/60 border border-sky-100 space-y-3">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">medical_services</span>
                  </div>
                  <div>
                    <h5 class="font-black text-xs text-sky-950">2. Ranah Pelayanan (60%–80%)</h5>
                    <div class="text-[10px] text-sky-700 font-semibold">Praktik klinis, IGD PONEK, bedah SC</div>
                  </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-sky-100">
                  <div>
                    <label for="settingPctPelayanan" class="block text-[11px] font-bold text-slate-600 mb-1">Persentase Minimal (%) — Plafon Maks.</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingPctPelayanan" name="pct_pelayanan" required value="{{ $skpSettings->pct_pelayanan ?? 60 }}" oninput="calcSkpSettings()" class="w-full px-3 py-2 bg-white border border-sky-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500" />
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">%</span>
                      </div>
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPelayanan" name="max_pct_pelayanan" aria-label="Plafon Maksimal Pelayanan (%)" value="{{ $skpSettings->max_pct_pelayanan ?? 80 }}" class="w-full px-3 py-2 bg-white border border-sky-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500" />
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">Max%</span>
                      </div>
                    </div>
                  </div>
                  <div>
                    <label for="settingTargetPelayanan" class="block text-[11px] font-bold text-slate-600 mb-1">Target SKP Minimal (Maks. 128 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPelayanan" name="target_pelayanan_credits" required value="{{ $skpSettings->target_pelayanan_credits ?? 96 }}" class="w-full px-3 py-2 bg-white border border-sky-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Ranah 3: Pengabdian -->
              <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-100 space-y-3">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold shrink-0">
                    <span class="material-symbols-outlined text-lg">volunteer_activism</span>
                  </div>
                  <div>
                    <h5 class="font-black text-xs text-amber-950">3. Ranah Pengabdian (2%–10%)</h5>
                    <div class="text-[10px] text-amber-700 font-semibold">Baksos serviks, KIA, edukasi KB stunting</div>
                  </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-amber-100">
                  <div>
                    <label for="settingPctPengabdian" class="block text-[11px] font-bold text-slate-600 mb-1">Persentase Minimal (%) — Plafon Maks.</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingPctPengabdian" name="pct_pengabdian" required value="{{ $skpSettings->pct_pengabdian ?? 2 }}" oninput="calcSkpSettings()" class="w-full px-3 py-2 bg-white border border-amber-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500" />
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400">%</span>
                      </div>
                      <div class="relative">
                        <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPengabdian" name="max_pct_pengabdian" aria-label="Plafon Maksimal Pengabdian (%)" value="{{ $skpSettings->max_pct_pengabdian ?? 10 }}" class="w-full px-3 py-2 bg-white border border-amber-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500" />
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">Max%</span>
                      </div>
                    </div>
                  </div>
                  <div>
                    <label for="settingTargetPengabdian" class="block text-[11px] font-bold text-slate-600 mb-1">Target SKP Minimal (Maks. 16 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPengabdian" name="target_pengabdian_credits" required value="{{ $skpSettings->target_pengabdian_credits ?? 3.2 }}" class="w-full px-3 py-2 bg-white border border-amber-200 rounded-xl text-xs font-black text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">SKP</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Live Visual Breakdown Progress -->
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
            <div class="flex items-center justify-between font-bold text-slate-700 flex-wrap gap-2">
              <span class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-[#16b3ac]">pie_chart</span>
                <span>Distribusi Minimal 3 Ranah Wajib:</span>
              </span>
              <span id="settingsSummaryLabel" class="font-extrabold text-[#16b3ac]">Pembelajaran 20% + Pelayanan 60% + Pengabdian 2% = 82% (131.2 SKP)</span>
            </div>
            <div class="w-full h-3 rounded-full bg-slate-200 overflow-hidden flex">
              <div id="barVisualPembelajaran" class="bg-emerald-500 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 20%" title="Pembelajaran (20%-40%)"></div>
              <div id="barVisualPelayanan" class="bg-sky-500 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 60%" title="Pelayanan (60%-80%)"></div>
              <div id="barVisualPengabdian" class="bg-amber-500 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 2%" title="Pengabdian (2%-10%)"></div>
              <div id="barVisualSisa" class="bg-slate-300 h-full transition-[transform,box-shadow,border-color,background-color,color] duration-300" style="width: 18%" title="Ruang Pemenuhan dalam Plafon Maksimal 3 Ranah (18%)"></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 flex-wrap gap-2">
              <span>Komposisi bebas (Pembelajaran/Pelayanan/Pengabdian): <strong>Tidak Ada</strong>. Kekurangan menuju 160 SKP dipenuhi di dalam plafon 3 ranah wajib (Pembelajaran maks. 40%, Pelayanan maks. 80%, Pengabdian maks. 10%).</span>
              <span id="settingsResidualLabel" class="font-bold text-slate-700">Komposisi Bebas: Tidak Ada (Sisa 28.8 SKP dalam 3 ranah)</span>
            </div>
          </div>

          <!-- Description / Catatan Kebijakan -->
          <div class="space-y-1.5">
            <label for="settingDescription" class="block text-xs font-extrabold text-slate-700">Catatan / Keterangan Regulasi</label>
            <textarea id="settingDescription" name="description" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]">{{ $skpSettings->description ?? 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Dokter dan Dokter Spesialis: Pembelajaran 20%-40%, Pelayanan 60%-80%, Pengabdian 2%-10%, Tanpa Komposisi Bebas)' }}</textarea>
          </div>

          <!-- Feedback message box -->
          <div id="settingsFeedbackBox" class="hidden p-3.5 rounded-xl text-xs font-semibold"></div>

          <!-- Submit Buttons -->
          <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
            @if($canSaveSettings)
            <button type="submit" id="btnSaveSkpSettings" data-rbac="btn.manage.settings_save" class="w-full sm:w-auto justify-center px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-black transition flex items-center gap-2 shadow-md hover:shadow-lg cursor-pointer">
              <span class="material-symbols-outlined text-base">save</span>
              <span>Simpan Perubahan Regulasi</span>
            </button>
            @else
            <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 text-xs font-semibold">
              <span class="material-symbols-outlined text-sm">visibility</span>
              <span>Mode Hanya-Lihat &bull; Perubahan Regulasi hanya oleh Super Admin</span>
            </span>
            @endif
          </div>
        </form>

      </div>
    </div>
