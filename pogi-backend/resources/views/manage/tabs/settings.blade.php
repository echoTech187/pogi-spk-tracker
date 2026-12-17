    <!-- ========================================== -->
    <!-- PANE 6: SKP REGULATION & PERCENTAGE SETTINGS -->
    <!-- ========================================== -->
    <div id="pane-settings" class="hidden space-y-4 pb-20 sm:pb-0">
      <div class="neu-surface p-4 sm:p-6 rounded-3xl space-y-6">

        <!-- Header Info -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-200/60">
          <div class="space-y-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h3 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">Konfigurasi Regulasi &amp; Persentase SKP</h3>
              <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer"
                title="Buka dokumen resmi KMK 2026 (PDF) di tab baru"
                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50/80 hover:bg-emerald-100 text-emerald-800 border border-emerald-200/80 text-[10px] font-bold transition">
                <span class="w-1.5 h-1.5 rounded-full bg-[#16b3ac] animate-pulse"></span>
                <span>KMK 1111/2026</span>
                <span class="material-symbols-outlined text-[12px] text-[#16b3ac]">open_in_new</span>
              </a>
            </div>
            <p class="text-[11px] sm:text-xs text-slate-500 leading-relaxed">
              Acuan pemenuhan <strong class="text-slate-700">Dokter &amp; Dokter Spesialis</strong> (3 ranah wajib tanpa komposisi bebas) sesuai <a href="{{ \App\Models\SkpRegulationSetting::KMK_2026_PDF_URL }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#0f766e] hover:underline">KMK HK.01.07/MENKES/1111/2026</a>.
            </p>
          </div>
          @rbac('btn.manage.settings_reset')
          <button type="button" data-rbac="btn.manage.settings_reset" onclick="resetSkpSettingsToDefault()" class="pogi-ghost-btn px-3 py-2 rounded-xl text-slate-600 hover:text-[#0f766e] text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-base">restart_alt</span>
            <span>Reset Standar</span>
          </button>
          @endrbac
        </div>

        <form id="skpSettingsForm" onsubmit="saveSkpRegulationSettings(event)" class="space-y-6">
          @csrf

          <!-- STANDAR BAKU KMK 1111/2026 -->
          <div id="cardPresetSpesialis" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();applySkpPreset('spesialis');}" onclick="applySkpPreset('spesialis')"
            class="neu-inset p-4 rounded-2xl border border-teal-300/60 transition-[transform,box-shadow,border-color,background-color] duration-200 cursor-pointer space-y-3.5">
            <div class="flex items-start justify-between gap-2.5">
              <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <span class="material-symbols-outlined text-xl text-[#0f766e] shrink-0" aria-hidden="true">stethoscope</span>
                <div class="min-w-0">
                  <h4 class="font-extrabold text-xs sm:text-sm text-slate-900 leading-snug">Standar PP POGI — Dokter Spesialis</h4>
                  <p class="text-[11px] text-slate-500 mt-0.5">Target <strong class="text-slate-700">160 SKP / 5 Tahun</strong> &bull; Tanpa Poin Bebas</p>
                </div>
              </div>
              <span id="badgeActiveSpesialis" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#16b3ac] text-white whitespace-nowrap shrink-0">
                Aktif
              </span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
              <div class="glass-kpi-emerald p-2.5 rounded-xl text-center">
                <div class="text-[10px] text-emerald-800 font-bold">Pembelajaran</div>
                <div class="text-xs font-black text-emerald-950 mt-0.5">20% – 40%</div>
                <div class="text-[10px] text-emerald-700 font-semibold">32 – 64 SKP</div>
              </div>
              <div class="glass-kpi-sky p-2.5 rounded-xl text-center">
                <div class="text-[10px] text-sky-800 font-bold">Pelayanan</div>
                <div class="text-xs font-black text-sky-950 mt-0.5">60% – 80%</div>
                <div class="text-[10px] text-sky-700 font-semibold">96 – 128 SKP</div>
              </div>
              <div class="glass-kpi-amber p-2.5 rounded-xl text-center">
                <div class="text-[10px] text-amber-800 font-bold">Pengabdian</div>
                <div class="text-xs font-black text-amber-950 mt-0.5">2% – 10%</div>
                <div class="text-[10px] text-amber-700 font-semibold">3,2 – 16 SKP</div>
              </div>
              <div class="p-2.5 rounded-xl bg-white/45 border border-white/70 text-center">
                <div class="text-[10px] text-slate-500 font-bold">Poin Bebas</div>
                <div class="text-xs font-black text-rose-700 mt-0.5">Tidak Ada</div>
                <div class="text-[10px] text-slate-500 font-semibold">0 SKP</div>
              </div>
            </div>
          </div>

          <!-- Section 1: Identitas & Siklus Regulasi -->
          <div class="space-y-3.5">
            <div class="flex items-center gap-2 pb-1.5 border-b border-slate-200/60">
              <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">policy</span>
              <h4 class="font-extrabold text-slate-800 text-xs tracking-tight">Identitas &amp; Siklus Regulasi</h4>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
              <div class="col-span-2">
                <label for="settingRegulationName" class="block">Nama Acuan Regulasi Resmi Kemenkes</label>
                <input type="text" id="settingRegulationName" name="regulation_name" required value="{{ $skpSettings->regulation_name ?? 'KMK No. HK.01.07/MENKES/1111/2026' }}" class="w-full px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-900" />
              </div>
              <div>
                <label for="settingCycleYears" class="block">Durasi Siklus</label>
                <div class="relative">
                  <input type="number" step="1" min="1" max="10" id="settingCycleYears" name="cycle_years" required value="{{ $skpSettings->cycle_years ?? 5 }}" oninput="calcSkpSettings()" class="w-full px-3.5 pr-11 py-2.5 rounded-xl text-xs font-bold text-slate-900" />
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">Thn</span>
                </div>
              </div>
              <div>
                <label for="settingTargetTotal" class="block">Target Total SKP</label>
                <div class="relative">
                  <input type="number" step="0.1" id="settingTargetTotal" name="target_total_credits" required value="{{ $skpSettings->target_total_credits ?? 160 }}" oninput="calcSkpSettings()" class="w-full px-3.5 pr-11 py-2.5 rounded-xl text-xs font-bold text-slate-900" />
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">SKP</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Section 2: Ambang Batas 3 Ranah Wajib -->
          <div class="space-y-3.5">
            <div class="flex items-center gap-2 pb-1.5 border-b border-slate-200/60">
              <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">tune</span>
              <h4 class="font-extrabold text-slate-800 text-xs tracking-tight">Ambang Batas Minimal &amp; Plafon 3 Ranah Wajib</h4>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
              <!-- Ranah 1: Pembelajaran -->
              <div class="glass-kpi-emerald p-4 rounded-2xl space-y-3">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-lg text-emerald-700 shrink-0" aria-hidden="true">school</span>
                  <div class="min-w-0">
                    <h5 class="font-extrabold text-xs text-emerald-950">1. Ranah Pembelajaran</h5>
                    <div class="text-[10.5px] text-emerald-700 font-medium truncate">Simposium PIT, workshop USG, webinar</div>
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-emerald-200/50">
                  <div>
                    <label for="settingPctPembelajaran" class="block">Minimal (%)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" max="100" id="settingPctPembelajaran" name="pct_pembelajaran" required value="{{ $skpSettings->pct_pembelajaran ?? 20 }}" oninput="calcSkpSettings()" class="w-full px-3 pr-7 py-2 rounded-xl text-xs font-bold text-slate-900" />
                      <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                  <div>
                    <label for="settingMaxPctPembelajaran" class="block">Plafon Maks.</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPembelajaran" name="max_pct_pembelajaran" aria-label="Plafon Maksimal Pembelajaran (%)" value="{{ $skpSettings->max_pct_pembelajaran ?? 40 }}" class="w-full px-3 pr-7 py-2 rounded-xl text-xs font-bold text-slate-700" />
                      <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                  <div class="col-span-2">
                    <label for="settingTargetPembelajaran" class="block">Target SKP Minimal (Maks. 64 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPembelajaran" name="target_pembelajaran_credits" required value="{{ $skpSettings->target_pembelajaran_credits ?? 32 }}" class="w-full px-3 pr-11 py-2 rounded-xl text-xs font-bold text-slate-900" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">SKP</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Ranah 2: Pelayanan -->
              <div class="glass-kpi-sky p-4 rounded-2xl space-y-3">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-lg text-sky-700 shrink-0" aria-hidden="true">medical_services</span>
                  <div class="min-w-0">
                    <h5 class="font-extrabold text-xs text-sky-950">2. Ranah Pelayanan</h5>
                    <div class="text-[10.5px] text-sky-700 font-medium truncate">Praktik klinis, IGD PONEK, bedah SC</div>
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-sky-200/50">
                  <div>
                    <label for="settingPctPelayanan" class="block">Minimal (%)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" max="100" id="settingPctPelayanan" name="pct_pelayanan" required value="{{ $skpSettings->pct_pelayanan ?? 60 }}" oninput="calcSkpSettings()" class="w-full px-3 pr-7 py-2 rounded-xl text-xs font-bold text-slate-900" />
                      <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                  <div>
                    <label for="settingMaxPctPelayanan" class="block">Plafon Maks.</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPelayanan" name="max_pct_pelayanan" aria-label="Plafon Maksimal Pelayanan (%)" value="{{ $skpSettings->max_pct_pelayanan ?? 80 }}" class="w-full px-3 pr-7 py-2 rounded-xl text-xs font-bold text-slate-700" />
                      <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                  <div class="col-span-2">
                    <label for="settingTargetPelayanan" class="block">Target SKP Minimal (Maks. 128 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPelayanan" name="target_pelayanan_credits" required value="{{ $skpSettings->target_pelayanan_credits ?? 96 }}" class="w-full px-3 pr-11 py-2 rounded-xl text-xs font-bold text-slate-900" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">SKP</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Ranah 3: Pengabdian -->
              <div class="glass-kpi-amber p-4 rounded-2xl space-y-3">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-lg text-amber-700 shrink-0" aria-hidden="true">volunteer_activism</span>
                  <div class="min-w-0">
                    <h5 class="font-extrabold text-xs text-amber-950">3. Ranah Pengabdian</h5>
                    <div class="text-[10.5px] text-amber-700 font-medium truncate">Baksos serviks, KIA, edukasi KB stunting</div>
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-amber-200/50">
                  <div>
                    <label for="settingPctPengabdian" class="block">Minimal (%)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" max="100" id="settingPctPengabdian" name="pct_pengabdian" required value="{{ $skpSettings->pct_pengabdian ?? 2 }}" oninput="calcSkpSettings()" class="w-full px-3 pr-7 py-2 rounded-xl text-xs font-bold text-slate-900" />
                      <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                  <div>
                    <label for="settingMaxPctPengabdian" class="block">Plafon Maks.</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" max="100" id="settingMaxPctPengabdian" name="max_pct_pengabdian" aria-label="Plafon Maksimal Pengabdian (%)" value="{{ $skpSettings->max_pct_pengabdian ?? 10 }}" class="w-full px-3 pr-7 py-2 rounded-xl text-xs font-bold text-slate-700" />
                      <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                  <div class="col-span-2">
                    <label for="settingTargetPengabdian" class="block">Target SKP Minimal (Maks. 16 SKP)</label>
                    <div class="relative">
                      <input type="number" step="0.1" min="0" id="settingTargetPengabdian" name="target_pengabdian_credits" required value="{{ $skpSettings->target_pengabdian_credits ?? 3.2 }}" class="w-full px-3 pr-11 py-2 rounded-xl text-xs font-bold text-slate-900" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">SKP</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Live Visual Breakdown Progress -->
          <div class="neu-inset p-4 rounded-2xl space-y-2.5 text-xs">
            <div class="flex items-center justify-between font-bold text-slate-700 flex-wrap gap-2">
              <span class="inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-base text-[#16b3ac]" aria-hidden="true">pie_chart</span>
                <span>Distribusi Minimal 3 Ranah Wajib</span>
              </span>
              <span id="settingsSummaryLabel" class="font-extrabold text-[#0f766e]">Pembelajaran 20% + Pelayanan 60% + Pengabdian 2% = 82% (131.2 SKP)</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-200/80 overflow-hidden flex">
              <div id="barVisualPembelajaran" class="bg-emerald-500 h-full transition-[width] duration-300" style="width: 20%" title="Pembelajaran (20%-40%)"></div>
              <div id="barVisualPelayanan" class="bg-sky-500 h-full transition-[width] duration-300" style="width: 60%" title="Pelayanan (60%-80%)"></div>
              <div id="barVisualPengabdian" class="bg-amber-500 h-full transition-[width] duration-300" style="width: 2%" title="Pengabdian (2%-10%)"></div>
              <div id="barVisualSisa" class="bg-slate-300/80 h-full transition-[width] duration-300" style="width: 18%" title="Ruang Pemenuhan dalam Plafon Maksimal 3 Ranah (18%)"></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500 flex-wrap gap-1.5">
              <span>Sisa pemenuhan menuju target dipenuhi di dalam plafon 3 ranah wajib.</span>
              <span id="settingsResidualLabel" class="font-bold text-slate-700">Komposisi Bebas: Tidak Ada (Sisa 28.8 SKP dalam 3 ranah)</span>
            </div>
          </div>

          <!-- Description / Catatan Kebijakan -->
          <div>
            <label for="settingDescription" class="block">Catatan / Keterangan Regulasi</label>
            <textarea id="settingDescription" name="description" rows="2" class="w-full px-3.5 py-2.5 rounded-xl text-xs font-medium text-slate-700">{{ $skpSettings->description ?? 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026 (Dokter dan Dokter Spesialis: Pembelajaran 20%-40%, Pelayanan 60%-80%, Pengabdian 2%-10%, Tanpa Komposisi Bebas)' }}</textarea>
          </div>

          <!-- Feedback message box -->
          <div id="settingsFeedbackBox" class="hidden p-3.5 rounded-xl text-xs font-semibold"></div>

          <!-- Submit Buttons -->
          <div class="pt-3 border-t border-slate-200/60 flex items-center justify-end gap-3">
            @if($canSaveSettings)
            <button type="submit" id="btnSaveSkpSettings" data-rbac="btn.manage.settings_save" class="w-full sm:w-auto justify-center px-5 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition flex items-center gap-2 cursor-pointer">
              <span class="material-symbols-outlined text-base">save</span>
              <span>Simpan Perubahan Regulasi</span>
            </button>
            @else
            <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/50 border border-white/80 text-slate-500 text-xs font-semibold">
              <span class="material-symbols-outlined text-sm">visibility</span>
              <span>Mode Hanya-Lihat &bull; Perubahan Regulasi hanya oleh Super Admin</span>
            </span>
            @endif
          </div>
        </form>

      </div>
    </div>
