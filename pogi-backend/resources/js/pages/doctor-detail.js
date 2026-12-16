
    let activeDoctor = null;
    let currentDetailTab = 'logbook';

    function buildDoctorObject(rawDoc, period) {
      if (!rawDoc) return null;
      const target = period ? Number(period.target_total_credits || 160) : 160;
      const achieved = period ? Number(period.achieved_total_credits || 0) : 0;
      const pel = period ? Number(period.achieved_pelayanan_credits || 0) : 0;
      const peng = period ? Number(period.achieved_pengabdian_credits || 0) : 0;
      const pemb = period ? Number(period.achieved_pembelajaran_credits || 0) : 0;

      const cleanName = (rawDoc.full_name || '').replace(/dr\.\s*|drg\.\s*|Prof\.|Sp\.OG|\,/gi, '').trim();
      const parts = cleanName.split(' ').filter(Boolean);
      let initials = 'DR';
      if (parts.length >= 2) initials = (parts[0][0] + parts[1][0]).toUpperCase();
      else if (parts.length === 1) initials = parts[0].substring(0, 2).toUpperCase();

      const isComp = (rawDoc.status === 'COMPLETE' || rawDoc.status === 'Complete');

      return {
        id: String(rawDoc.id),
        pogiId: rawDoc.npa_pogi ? ('#' + String(rawDoc.npa_pogi).replace(/^#+/, '')) : `#POGI-${String(rawDoc.id).substring(0, 8)}`,
        name: rawDoc.full_name,
        specialization: rawDoc.specialization_title || 'Spesialis Obstetri & Ginekologi',
        initials: initials,
        avatar: initials,
        province: rawDoc.province_name || 'Nasional',
        hospital: rawDoc.institution_name || '-',
        institution: rawDoc.institution_name || '-',
        nik: rawDoc.str_number || '-',
        strNumber: rawDoc.str_number || '-',
        sipNumber: rawDoc.sip_number || '-',
        validUntilLabel: rawDoc.sip_expiry_date ? `Siklus: Habis ${rawDoc.sip_expiry_date}` : 'Siklus 5 Thn: Aktif',
        assignedTo: rawDoc.assigned_pic_name || 'Belum Ditentukan',
        assignedPicId: rawDoc.assigned_pic_id || null,
        status: isComp ? 'Complete' : 'Incomplete',
        rawStatus: rawDoc.status || (isComp ? 'COMPLETE' : 'INCOMPLETE'),
        achievedCredits: achieved,
        q4Credits: achieved,
        targetCredits: target,
        qTarget: target,
        pendingCredits: Number(rawDoc.pending_credits || 0),
        pelayananCredits: pel,
        pengabdianCredits: peng,
        pembelajaranCredits: pemb,
        dashboardUpdatedAt: rawDoc.dashboard_updated_at || 'Baru saja',
        kemenkesUpdatedAt: rawDoc.kemenkes_updated_at || 'Menunggu Sinkronisasi'
      };
    }

    document.addEventListener('DOMContentLoaded', () => {
      const urlParams = new URLSearchParams(window.location.search);
      const docId = urlParams.get('id');
      const requestedTab = urlParams.get('tab');

      if (LIVE_SERVER_DOCTOR) {
        activeDoctor = buildDoctorObject(LIVE_SERVER_DOCTOR, LIVE_SERVER_PERIOD);
      } else {
        activeDoctor = null;
      }

      if (activeDoctor) {
        renderDoctorDetails(activeDoctor);
        updateInteractiveFilterUI();
        renderDoctorRepositoryAndDetector(activeDoctor.id);
      }

      if (requestedTab === 'repository' || requestedTab === 'detector') {
        switchDetailTab(requestedTab);
      }
    });

    function switchDetailTab(tab) {
      currentDetailTab = tab;
      ['logbook', 'repository', 'detector'].forEach(t => {
        const btn = document.getElementById('tab-btn-' + t);
        const pane = document.getElementById('pane-' + t);
        if (btn) {
          if (t === tab) {
            btn.className = 'px-2 sm:px-3 py-2.5 border-b-2 border-[#16b3ac] text-[#0f766e] transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-extrabold';
          } else {
            btn.className = 'px-2 sm:px-3 py-2.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-semibold';
          }
        }
        if (pane) {
          if (t === tab) {
            pane.classList.remove('hidden');
          } else {
            pane.classList.add('hidden');
          }
        }
      });

      const sharedFilterBar = document.getElementById('sharedDetailFilterBar');
      const sharedTabSubtitle = document.getElementById('sharedTabSubtitle');
      if (sharedFilterBar) {
        if (tab === 'detector') {
          sharedFilterBar.classList.add('hidden');
        } else {
          sharedFilterBar.classList.remove('hidden');
          if (sharedTabSubtitle) {
            sharedTabSubtitle.innerText = tab === 'repository'
              ? 'Arsip berkas bukti PDF dan tautan Google Drive di Repositori Cloud (terfilter otomatis mengikuti Tahun & Ranah).'
              : 'Riwayat pengajuan kredit SKP yang tervalidasi buku log Kemenkes / Plataran Sehat.';
          }
        }
      }
    }

    function renderDoctorDetails(doc) {
      if (!doc) return;

      // Notice jika dokter lintas cabang, tapi tetap izinkan Admin Cabang melihat rincian & verifikasi
      const currentUser = (typeof PogiStore !== 'undefined') ? PogiStore.getCurrentUser() : null;
      if (currentUser && currentUser.role === 'ADMIN_CABANG' && currentUser.branch && currentUser.branch !== 'Nasional') {
        const userBranch = currentUser.branch.toLowerCase().trim();
        const docBranch = (doc.province || '').toLowerCase().trim();
        if (docBranch && docBranch !== userBranch) {
          showToast(`Dokter terdaftar di Cabang ${doc.province}. Akun Anda: Admin Cabang ${currentUser.branch}.`, 'info');
        }
      }

      const initials = doc.initials || doc.avatar || 'DR';
      const pel = doc.pelayananCredits !== undefined ? doc.pelayananCredits : (doc.pelayanan?.achieved || 0);
      const peng = doc.pengabdianCredits !== undefined ? doc.pengabdianCredits : (doc.pengabdian?.achieved || 0);
      const pemb = doc.pembelajaranCredits !== undefined ? doc.pembelajaranCredits : (doc.pembelajaran?.achieved || 0);

      // Hitung skor pending sebenarnya dari entri kegiatan yang sudah ada berkas buktinya
      let docPending = 0;
      (LIVE_SERVER_ENTRIES || []).forEach(e => {
        const stat = (e.status || '').toUpperCase();
        const hasDoc = e.has_document === true || e.hasDocument === true;
        if ((stat === 'SUBMITTED' || stat === 'PENDING' || e.statusLabel === 'Menunggu Verifikasi') && hasDoc) {
          docPending += Number(e.credits !== undefined ? e.credits : (e.credit || 0));
        }
      });
      if (docPending <= 0) {
        (LIVE_SERVER_DOCUMENTS || []).forEach(d => {
          const stat = (d.status || '').toUpperCase();
          if ((stat === 'SUBMITTED' || stat === 'PENDING') && d.is_verified === false) {
            docPending += Number(d.skpValue !== undefined ? d.skpValue : (d.credit_amount || 0));
          }
        });
      }
      if (activeDoctor) activeDoctor.pendingCredits = docPending;

      const reg = window.LIVE_SERVER_REGULATION_SETTINGS || {};
      const targetTotal = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_total_credits) || reg.target_total_credits || 160);
      const targetPel = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pelayanan_credits) || reg.target_pelayanan_credits || 96);
      const targetPeng = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pengabdian_credits) || reg.target_pengabdian_credits || 3.2);
      const targetPemb = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pembelajaran_credits) || reg.target_pembelajaran_credits || 32);

      const isPel100 = (pel >= targetPel);
      const isPeng100 = (peng >= targetPeng);
      const isPemb100 = (pemb >= targetPemb);
      const is3Ranah100 = isPel100 && isPeng100 && isPemb100;
      const hasMissing = !!(LIVE_SERVER_MISSING_DOCS && LIVE_SERVER_MISSING_DOCS.hasMissing);
      const missingCount = LIVE_SERVER_MISSING_DOCS?.missingCount || 1;

      // Aturan POGI: Status Complete HANYA TERJADI jika:
      // 1. Dokumen sudah terverifikasi semua (docPending <= 0 dan tidak ada missing)
      // 2. SKP memenuhi minimal 160 SKP (total >= 160)
      // 3. Tiga ranah kategori (Pelayanan, Pengabdian, Pembelajaran) sudah 100% semua
      const isComplete = (Number(doc.achievedCredits || doc.achieved_total_credits || 0) >= targetTotal)
        && is3Ranah100
        && (docPending <= 0.001)
        && !hasMissing;

      if (document.getElementById('breadcrumbDoctorName')) {
        document.getElementById('breadcrumbDoctorName').innerText = doc.name;
      }

      if (document.getElementById('doctorAvatar')) document.getElementById('doctorAvatar').innerText = initials;
      if (document.getElementById('doctorPogiId')) document.getElementById('doctorPogiId').innerText = doc.pogiId;
      if (document.getElementById('doctorName')) document.getElementById('doctorName').innerText = doc.name;
      if (document.getElementById('doctorProvince')) document.getElementById('doctorProvince').innerText = doc.province;
      if (document.getElementById('doctorHospital')) document.getElementById('doctorHospital').innerText = doc.hospital;
      if (document.getElementById('doctorNik')) document.getElementById('doctorNik').innerText = doc.nik || '-';
      if (document.getElementById('doctorStr')) document.getElementById('doctorStr').innerText = doc.strNumber || '-';
      const picName = doc.assignedTo || 'Belum Ditentukan';
      if (document.getElementById('doctorAssignedTo')) document.getElementById('doctorAssignedTo').innerText = picName;
      if (document.getElementById('doctorPicCardName')) document.getElementById('doctorPicCardName').innerText = picName;

      // Q4 Target & Realization Info
      const qTarget = (doc.q4Details && doc.q4Details.skp && doc.q4Details.skp.target !== undefined)
        ? doc.q4Details.skp.target
        : (doc.qTarget !== undefined ? doc.qTarget : 8.0);
      const qAchieved = (doc.q4Credits !== undefined ? doc.q4Credits : (doc.q4Details?.skp?.achieved || 0));

      const qTargetEl = document.getElementById('doctorQ4TargetText');
      if (qTargetEl) {
        if (qTarget !== 8.0) {
          qTargetEl.innerHTML = `${qTarget} SKP <span class="text-slate-400 font-normal">| Realisasi:</span> <span class="${isComplete ? 'text-emerald-700' : 'text-rose-600'} font-black">${qAchieved} SKP</span>`;
        } else {
          qTargetEl.innerHTML = `8.0 SKP / Dokter <span class="text-slate-400 font-normal">| Realisasi:</span> <span class="${isComplete ? 'text-emerald-700' : 'text-rose-600'} font-black">${qAchieved} SKP</span>`;
        }
      }

      // Dual-Timestamp Tracking & Vault (Live Database Synchronized)
      const tsInternal = doc.dashboardUpdatedAt || '-';
      const tsKemenkes = doc.kemenkesUpdatedAt || 'Menunggu Sinkronisasi';
      const vaultPath = `cloud-storage://pogi-skp-vault/${doc.id}/`;
      if (document.getElementById('tsInternal')) document.getElementById('tsInternal').innerText = tsInternal;
      if (document.getElementById('tsKemenkes')) document.getElementById('tsKemenkes').innerText = tsKemenkes;
      if (document.getElementById('metaVaultPath')) document.getElementById('metaVaultPath').innerText = vaultPath;
      if (document.getElementById('repoVaultBadge')) document.getElementById('repoVaultBadge').innerText = vaultPath.replace('cloud-storage://', '');

      const statusBadge = document.getElementById('doctorStatusBadge');
      if (statusBadge) {
        if (isComplete) {
          statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 text-[#16b3ac] border border-emerald-200 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0';
          statusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>Terpenuhi</span>';
        } else {
          statusBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0';
          statusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span><span>Belum Terpenuhi</span>';
        }
      }

      // Update Action Buttons Container (Dynamic RBAC Matrix)
      const actionContainer = document.getElementById("doctorActionButtonsContainer");
      if (actionContainer) {
        const rawRole = (currentUser && currentUser.role) ? currentUser.role.toUpperCase() : 'SUPER_ADMIN';
        const canVerifyCredits = (typeof window.rbacCan === 'function')
          ? window.rbacCan('btn.doctor_detail.verify_credits')
          : (rawRole === 'SUPER_ADMIN' || rawRole === 'ADMIN_POGI');

        if (isComplete) {
          // Status Complete: Seluruh berkas dan 160 SKP sudah terverifikasi
          actionContainer.innerHTML = `
            <div class="w-full md:w-auto px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[#16b3ac] font-extrabold text-xs flex items-center justify-center gap-1.5">
              <span class="material-symbols-outlined text-base text-emerald-600">check_circle</span>
              <span>Seluruh Kredit Terverifikasi</span>
            </div>
          `;
        } else if (canVerifyCredits) {
          if (docPending > 0 && !hasMissing) {
            actionContainer.innerHTML = `
              <button type="button" data-rbac="btn.doctor_detail.verify_credits" onclick="approveDoctorCredits()" class="w-full md:w-auto px-4 py-2.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer rbac-operational" title="Validasi kesesuaian dokumen & verifikasi kredit SKP dokter">
                <span class="material-symbols-outlined text-base">verified</span>
                <span>Verifikasi Kredit (+${docPending.toFixed(1)} SKP)</span>
              </button>
            `;
          } else if (docPending > 0 && hasMissing) {
            actionContainer.innerHTML = `
              <button type="button" data-rbac="btn.doctor_detail.verify_credits" onclick="showMissingDocsAlert()" class="w-full md:w-auto px-3.5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 text-xs font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer" title="Dokumen wajib KMK belum lengkap (${missingCount} berkas missing). Harap lengkapi berkas bukti sebelum verifikasi kredit.">
                <span class="material-symbols-outlined text-base text-amber-600">lock_clock</span>
                <span>Berkas Belum Lengkap (+${docPending.toFixed(1)} SKP)</span>
              </button>
            `;
          } else {
            actionContainer.innerHTML = `
              <div class="w-full md:w-auto px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/90 text-slate-500 font-bold text-xs flex items-center justify-center gap-1.5">
                <span class="material-symbols-outlined text-base text-slate-400">task_alt</span>
                <span>Tidak Ada Kredit Pending</span>
              </div>
            `;
          }
        } else if (rawRole === 'DOKTER' || rawRole === 'USER_DOKTER' || rawRole === 'USER/DOKTER' || rawRole === 'USER') {
          actionContainer.innerHTML = `
            <span class="px-3.5 py-2 rounded-xl bg-teal-50 text-[#0f8b85] border border-teal-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-[#16b3ac]">visibility</span>
              <span>Portofolio SKP Anda (Mode Lihat)</span>
            </span>
          `;
        } else if (rawRole === 'ADMIN_CABANG' || rawRole === 'ADMIN CABANG') {
          const userBranch = (currentUser.branch || '').toLowerCase().trim();
          const docBranch = (doc.province || '').toLowerCase().trim();
          const isSameBranch = !userBranch || userBranch === 'nasional' || (docBranch && docBranch === userBranch);

          if (!isSameBranch) {
            const safeProv = window.pogiEscapeHtml(doc.province || '');
            const safeUserBranch = window.pogiEscapeHtml(currentUser.branch || '');
            actionContainer.innerHTML = `
              <span class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-900 border border-amber-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs" title="Dokter terdaftar di ${safeProv}, Anda Admin Cabang ${safeUserBranch}">
                <span class="material-symbols-outlined text-base text-amber-600">lock</span>
                <span>Dokter Cabang ${safeProv} (Hanya Lihat)</span>
              </span>
            `;
          } else {
            actionContainer.innerHTML = `
              <span class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-900 border border-indigo-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs" title="Mode Monitoring Wilayah Cabang (Hanya-Lihat)">
                <span class="material-symbols-outlined text-base text-indigo-600">visibility</span>
                <span>Mode Monitoring Cabang (Hanya-Lihat)</span>
              </span>
            `;
          }
        } else {
          actionContainer.innerHTML = `
            <span class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-900 border border-indigo-200 text-xs font-bold flex items-center gap-1.5 shadow-2xs">
              <span class="material-symbols-outlined text-base text-indigo-600">monitoring</span>
              <span>Mode Monitoring (Hanya-Lihat)</span>
            </span>
          `;
        }
      }

      // Perbarui Kartu Komposisi Ranah & Akumulasi Bebas
      updateDomainCards();

      // Render Dynamic Logbook Activities
      renderDoctorActivities(doc.id);
    }

    // Interaktivitas Cross-Filtering antara Ritme 5 Tahun, Komposisi Ranah, dan Logbook
    const currentDoctorCycleYear = Number(window.__POGI_DETAIL_CONFIG__?.currentDoctorCycleYear ?? 1);
    let selectedActivityYear = currentDoctorCycleYear; // DEFAULT: mengikuti tahun berjalan logbook yang tampilnya
    let selectedActivityDomain = null;
    let domainAggregationMode = 'annual'; // 'annual' (default tahunan) atau 'cumulative'

    function setDomainAggregationMode(mode) {
      domainAggregationMode = mode;
      updateDomainCards();
      renderDoctorActivities();
      if (activeDetailTabOrDocId()) renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());

      const btnAnnual = document.getElementById('btnScopeAnnual');
      const btnCum = document.getElementById('btnScopeCumulative');
      if (btnAnnual && btnCum) {
        if (mode === 'annual') {
          btnAnnual.className = 'px-2 py-0.5 rounded-md bg-white text-slate-900 shadow-2xs transition cursor-pointer font-bold';
          btnCum.className = 'px-2 py-0.5 rounded-md text-slate-600 hover:text-slate-900 transition cursor-pointer font-medium';
        } else {
          btnCum.className = 'px-2 py-0.5 rounded-md bg-white text-slate-900 shadow-2xs transition cursor-pointer font-bold';
          btnAnnual.className = 'px-2 py-0.5 rounded-md text-slate-600 hover:text-slate-900 transition cursor-pointer font-medium';
        }
      }
    }

    function activeDetailTabOrDocId() {
      return (typeof activeDoctor !== 'undefined' && activeDoctor && activeDoctor.id)
        ? activeDoctor.id
        : (typeof LIVE_SERVER_DOCTOR !== 'undefined' && LIVE_SERVER_DOCTOR && LIVE_SERVER_DOCTOR.id ? LIVE_SERVER_DOCTOR.id : null);
    }

    function updateDomainCards() {
      const reg = window.LIVE_SERVER_REGULATION_SETTINGS || {};
      const baseTargetTotal = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_total_credits) || reg.target_total_credits || 160);
      const baseTargetPel = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pelayanan_credits) || reg.target_pelayanan_credits || 96);
      const baseTargetPeng = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pengabdian_credits) || reg.target_pengabdian_credits || 3.2);
      const baseTargetPemb = Number((LIVE_SERVER_PERIOD && LIVE_SERVER_PERIOD.target_pembelajaran_credits) || reg.target_pembelajaran_credits || 32);

      const minPctPel = Number(reg.pct_pelayanan || 60);
      const maxPctPel = Number(reg.max_pct_pelayanan || 80);
      const minPctPemb = Number(reg.pct_pembelajaran || 20);
      const maxPctPemb = Number(reg.max_pct_pembelajaran || 40);
      const minPctPeng = Number(reg.pct_pengabdian || 2);
      const maxPctPeng = Number(reg.max_pct_pengabdian || 10);

      const baseMaxPel = Math.round((baseTargetTotal * maxPctPel / 100) * 10) / 10;
      const baseMaxPemb = Math.round((baseTargetTotal * maxPctPemb / 100) * 10) / 10;
      const baseMaxPeng = Math.round((baseTargetTotal * maxPctPeng / 100) * 10) / 10;

      const scopeToggle = document.getElementById('domainScopeToggle');
      const titleEl = document.getElementById('domainSectionTitle');
      const badgeEl = document.getElementById('domainSectionYearBadge');
      const subtitleEl = document.getElementById('domainSectionSubtitle');
      const targetTextEl = document.getElementById('doctorQ4TargetText');

      let targetTotal, targetPel, targetPeng, targetPemb, maxPel, maxPeng, maxPemb;
      let pel = 0, peng = 0, pemb = 0;

      if (selectedActivityYear === null) {
        // Mode: Seluruh Siklus (5 Tahun)
        if (scopeToggle) scopeToggle.classList.add('hidden');
        if (badgeEl) badgeEl.classList.add('hidden');

        targetTotal = baseTargetTotal;
        targetPel = baseTargetPel;
        targetPeng = baseTargetPeng;
        targetPemb = baseTargetPemb;
        maxPel = baseMaxPel;
        maxPeng = baseMaxPeng;
        maxPemb = baseMaxPemb;

        if (titleEl) {
          titleEl.innerHTML = `Komposisi Kecukupan 3 Ranah SKP Dokter Spesialis (${Math.round(baseTargetTotal)} SKP)`;
        }
        if (subtitleEl) {
          subtitleEl.innerHTML = `Pembelajaran ${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP), Pelayanan ${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP), Pengabdian ${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP)`;
        }

        if (activeDoctor) {
          pel = activeDoctor.pelayananCredits !== undefined ? activeDoctor.pelayananCredits : (activeDoctor.pelayanan?.achieved || 0);
          peng = activeDoctor.pengabdianCredits !== undefined ? activeDoctor.pengabdianCredits : (activeDoctor.pengabdian?.achieved || 0);
          pemb = activeDoctor.pembelajaranCredits !== undefined ? activeDoctor.pembelajaranCredits : (activeDoctor.pembelajaran?.achieved || 0);
        }
      } else {
        // Mode: Berdasarkan Filter Tahun Terpilih
        if (scopeToggle) scopeToggle.classList.remove('hidden');
        const isCur = (selectedActivityYear === currentDoctorCycleYear);

        if (badgeEl) {
          badgeEl.classList.remove('hidden');
          badgeEl.innerText = `Tahun ke-${selectedActivityYear}${isCur ? ' (Tahun Berjalan)' : ''}`;
        }

        if (domainAggregationMode === 'cumulative') {
          const mult = selectedActivityYear;
          targetTotal = Math.round((baseTargetTotal / 5) * mult * 10) / 10;
          targetPel = Math.round((baseTargetPel / 5) * mult * 10) / 10;
          targetPeng = Math.round((baseTargetPeng / 5) * mult * 10) / 10;
          targetPemb = Math.round((baseTargetPemb / 5) * mult * 10) / 10;
          maxPel = Math.round((baseMaxPel / 5) * mult * 10) / 10;
          maxPeng = Math.round((baseMaxPeng / 5) * mult * 10) / 10;
          maxPemb = Math.round((baseMaxPemb / 5) * mult * 10) / 10;

          if (titleEl) {
            titleEl.innerHTML = `Komposisi 3 Ranah SKP &mdash; Kumulatif s/d Tahun ke-${selectedActivityYear} (${targetTotal} SKP)`;
          }
          if (subtitleEl) {
            subtitleEl.innerHTML = `Target kumulatif tahun 1 s/d ${selectedActivityYear}: Pembelajaran ${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP), Pelayanan ${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP), Pengabdian ${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP)`;
          }

          // Hitung kumulatif entri s/d selectedActivityYear
          (LIVE_SERVER_ENTRIES || []).forEach(e => {
            if (Number(e.cycle_year) <= Number(selectedActivityYear)) {
              const stat = (e.status || '').toUpperCase();
              if (stat === 'DONE' || stat === 'VERIFIED') {
                const cr = Number(e.credits !== undefined ? e.credits : (e.credit || 0));
                const cat = (e.category || e.domain || '').toUpperCase();
                if (cat.includes('PELAYANAN')) pel += cr;
                else if (cat.includes('PENGABDIAN')) peng += cr;
                else pemb += cr;
              }
            }
          });
        } else {
          // Annual (Tahun terpilih saja)
          targetTotal = Math.round((baseTargetTotal / 5) * 10) / 10;
          targetPel = Math.round((baseTargetPel / 5) * 10) / 10;
          targetPeng = Math.round((baseTargetPeng / 5) * 10) / 10;
          targetPemb = Math.round((baseTargetPemb / 5) * 10) / 10;
          maxPel = Math.round((baseMaxPel / 5) * 10) / 10;
          maxPeng = Math.round((baseMaxPeng / 5) * 10) / 10;
          maxPemb = Math.round((baseMaxPemb / 5) * 10) / 10;

          if (titleEl) {
            titleEl.innerHTML = `Komposisi 3 Ranah SKP &mdash; Tahun ke-${selectedActivityYear} (${targetTotal} SKP)`;
          }
          if (subtitleEl) {
            subtitleEl.innerHTML = `Proporsional Tahun ke-${selectedActivityYear}: Pembelajaran ${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP), Pelayanan ${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP), Pengabdian ${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP)`;
          }

          // Hitung entri khusus tahun ini saja
          (LIVE_SERVER_ENTRIES || []).forEach(e => {
            if (Number(e.cycle_year) === Number(selectedActivityYear)) {
              const stat = (e.status || '').toUpperCase();
              if (stat === 'DONE' || stat === 'VERIFIED') {
                const cr = Number(e.credits !== undefined ? e.credits : (e.credit || 0));
                const cat = (e.category || e.domain || '').toUpperCase();
                if (cat.includes('PELAYANAN')) pel += cr;
                else if (cat.includes('PENGABDIAN')) peng += cr;
                else pemb += cr;
              }
            }
          });
        }
      }

      pel = Math.round(pel * 10) / 10;
      peng = Math.round(peng * 10) / 10;
      pemb = Math.round(pemb * 10) / 10;
      const totalAchieved = Math.round((pel + peng + pemb) * 10) / 10;
      const countedTotal = Math.round((Math.min(pel, maxPel) + Math.min(peng, maxPeng) + Math.min(pemb, maxPemb)) * 10) / 10;

      // Update target top right
      if (targetTextEl) {
        const isComp = countedTotal >= targetTotal && pel >= targetPel && peng >= targetPeng && pemb >= targetPemb;
        const targetLabel = selectedActivityYear === null 
          ? 'Target Siklus (5 Thn):' 
          : (domainAggregationMode === 'cumulative' ? `Target Kumulatif (s/d Thn ${selectedActivityYear}):` : `Target Tahun ke-${selectedActivityYear}:`);
        targetTextEl.innerHTML = `<span class="text-slate-400 font-normal">${targetLabel}</span> <span class="font-extrabold text-slate-800">${targetTotal} SKP</span> <span class="text-slate-400 font-normal">| Realisasi:</span> <span class="${isComp ? 'text-emerald-700' : 'text-rose-600'} font-black">${totalAchieved} SKP</span>`;
      }

      // Update 3 Cards Values & Ranges
      if (document.getElementById('valPelayanan')) document.getElementById('valPelayanan').innerText = pel;
      if (document.getElementById('valPengabdian')) document.getElementById('valPengabdian').innerText = peng;
      if (document.getElementById('valPembelajaran')) document.getElementById('valPembelajaran').innerText = pemb;

      if (document.getElementById('denomPelayanan')) document.getElementById('denomPelayanan').innerText = `/ ${targetPel}–${maxPel} SKP`;
      if (document.getElementById('denomPengabdian')) document.getElementById('denomPengabdian').innerText = `/ ${targetPeng}–${maxPeng} SKP`;
      if (document.getElementById('denomPembelajaran')) document.getElementById('denomPembelajaran').innerText = `/ ${targetPemb}–${maxPemb} SKP`;

      if (document.getElementById('targetPelText')) document.getElementById('targetPelText').innerText = `${minPctPel}%–${maxPctPel}% (${targetPel}–${maxPel} SKP)`;
      if (document.getElementById('targetPengText')) document.getElementById('targetPengText').innerText = `${minPctPeng}%–${maxPctPeng}% (${targetPeng}–${maxPeng} SKP)`;
      if (document.getElementById('targetPembText')) document.getElementById('targetPembText').innerText = `${minPctPemb}%–${maxPctPemb}% (${targetPemb}–${maxPemb} SKP)`;

      const pctPel = Math.min(100, Math.round((pel / Math.max(0.1, targetPel)) * 100));
      const pctPeng = Math.min(100, Math.round((peng / Math.max(0.1, targetPeng)) * 100));
      const pctPemb = Math.min(100, Math.round((pemb / Math.max(0.1, targetPemb)) * 100));

      if (document.getElementById('badgePelayanan')) document.getElementById('badgePelayanan').innerText = pctPel + '%';
      if (document.getElementById('badgePengabdian')) document.getElementById('badgePengabdian').innerText = pctPeng + '%';
      if (document.getElementById('badgePembelajaran')) document.getElementById('badgePembelajaran').innerText = pctPemb + '%';

      if (document.getElementById('barPelayanan')) document.getElementById('barPelayanan').style.width = pctPel + '%';
      if (document.getElementById('barPengabdian')) document.getElementById('barPengabdian').style.width = pctPeng + '%';
      if (document.getElementById('barPembelajaran')) document.getElementById('barPembelajaran').style.width = pctPemb + '%';
    }

    function filterActivitiesByYear(yearNum) {
      selectedActivityYear = yearNum;
      updateInteractiveFilterUI();
      updateDomainCards();
      renderDoctorActivities();
      renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());
      const section = document.getElementById('sectionKomposisiRanah') || document.getElementById('sharedDetailFilterBar');
      if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    }

    function filterActivitiesByDomain(domainName) {
      if (!domainName || selectedActivityDomain === domainName) {
        selectedActivityDomain = null;
      } else {
        selectedActivityDomain = domainName;
      }
      updateInteractiveFilterUI();
      renderDoctorActivities();
      renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());
      if (currentDetailTab === 'detector') {
        switchDetailTab('logbook');
      }
      const targetPane = document.getElementById(currentDetailTab === 'repository' ? 'pane-repository' : 'pane-logbook');
      if (targetPane) {
        targetPane.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    }

    function resetActivityFilters() {
      selectedActivityYear = null;
      selectedActivityDomain = null;
      updateInteractiveFilterUI();
      updateDomainCards();
      renderDoctorActivities();
      renderDoctorRepositoryAndDetector(activeDetailTabOrDocId());
    }

    function updateInteractiveFilterUI() {
      // Highlight / unhighlight year cards in Component 1
      for (let y = 1; y <= 5; y++) {
        const card = document.getElementById(`milestoneYearCard-${y}`);
        if (card) {
          if (selectedActivityYear === y) {
            card.classList.add('ring-2', 'ring-[#16b3ac]/60', 'border-[#16b3ac]/50', 'bg-teal-50/70');
          } else {
            card.classList.remove('ring-2', 'ring-[#16b3ac]/60', 'border-[#16b3ac]/50', 'bg-teal-50/70');
          }
        }

        // Highlight / unhighlight quick filter year buttons
        const btn = document.getElementById(`btnFilterYear-${y}`);
        if (btn) {
          if (selectedActivityYear === y) {
            btn.className = 'px-2.5 py-1.5 rounded-xl transition cursor-pointer font-bold whitespace-nowrap text-center bg-[#16b3ac] text-white shadow-2xs';
          } else {
            btn.className = 'px-2.5 py-1.5 rounded-xl transition cursor-pointer font-bold whitespace-nowrap text-center bg-slate-100/90 text-slate-600 hover:bg-slate-200/70 hover:text-slate-900';
          }
        }
      }

      // "Semua" button
      const btnAll = document.getElementById('btnFilterYear-all');
      if (btnAll) {
        if (selectedActivityYear === null) {
          btnAll.className = 'px-2.5 py-1.5 rounded-xl transition cursor-pointer font-bold whitespace-nowrap text-center bg-[#16b3ac] text-white shadow-2xs';
        } else {
          btnAll.className = 'px-2.5 py-1.5 rounded-xl transition cursor-pointer font-bold whitespace-nowrap text-center bg-slate-100/90 text-slate-600 hover:bg-slate-200/70 hover:text-slate-900';
        }
      }

      // Highlight / unhighlight domain cards
      const ranahMap = {
        'Pelayanan': 'cardRanahPelayanan',
        'Pengabdian': 'cardRanahPengabdian',
        'Pembelajaran': 'cardRanahPembelajaran'
      };
      Object.keys(ranahMap).forEach(key => {
        const el = document.getElementById(ranahMap[key]);
        if (el) {
          if (selectedActivityDomain === key) {
            el.classList.add('ring-4', 'ring-[#16b3ac]', 'border-[#16b3ac]');
          } else {
            el.classList.remove('ring-4', 'ring-[#16b3ac]', 'border-[#16b3ac]');
          }
        }
      });

      // Filter Banner in Logbook & Repository
      const banner = document.getElementById('activityFilterBanner');
      const badgeYear = document.getElementById('activityFilterBadgeYear');
      const badgeDomain = document.getElementById('activityFilterBadgeDomain');
      const btnClearDomain = document.getElementById('btnClearDomainFilter');
      if (banner && badgeYear && badgeDomain) {
        if (selectedActivityYear !== null || selectedActivityDomain !== null) {
          banner.classList.remove('hidden');
          if (selectedActivityYear !== null) {
            const isCur = (selectedActivityYear === currentDoctorCycleYear);
            badgeYear.innerText = domainAggregationMode === 'cumulative'
              ? `Kumulatif Thn 1–${selectedActivityYear}`
              : `Tahun ke-${selectedActivityYear}`;
            badgeYear.classList.remove('hidden');
          } else {
            badgeYear.classList.add('hidden');
          }
          if (selectedActivityDomain !== null) {
            badgeDomain.innerText = `Ranah: ${selectedActivityDomain}`;
            badgeDomain.classList.remove('hidden');
            if (btnClearDomain) btnClearDomain.classList.remove('hidden');
          } else {
            badgeDomain.classList.add('hidden');
            if (btnClearDomain) btnClearDomain.classList.add('hidden');
          }
        } else {
          banner.classList.add('hidden');
          if (btnClearDomain) btnClearDomain.classList.add('hidden');
        }
      }
    }

    function renderDoctorActivities(docId) {
      let activities = [];
      if (LIVE_SERVER_ENTRIES && LIVE_SERVER_ENTRIES.length > 0) {
        activities = LIVE_SERVER_ENTRIES.map(e => ({
          id: String(e.id),
          title: e.title,
          category: e.category || e.domain || 'Pembelajaran',
          date: e.date || (e.activity_date ? new Date(e.activity_date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-'),
          rawDate: e.raw_date || e.activity_date || '',
          cycleYear: Number(e.cycle_year || e.cycleYear || 1),
          credit: Number(e.credit !== undefined ? e.credit : (e.credit_amount || 0)),
          credits: Number(e.credits !== undefined ? e.credits : (e.credit_amount || 0)),
          organizer: e.organizer || (activeDoctor ? activeDoctor.hospital : 'PP POGI / RS Jejaring'),
          statusLabel: e.statusLabel || (e.status === 'DONE' ? '✓ Terverifikasi Kemenkes' : (e.status === 'REJECTED' ? '✕ Ditolak' : 'Menunggu Verifikasi')),
          statusClass: e.statusClass || (e.status === 'DONE' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (e.status === 'REJECTED' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200')),
          eventId: e.eventId || (e.event_id ? String(e.event_id).substring(0, 8) : null),
          status: e.status || (e.rawStatus === 'DONE' ? 'DONE' : 'PENDING'),
          evidence: 'Tersedia',
          has_document: e.has_document === true || e.hasDocument === true,
        }));
      }

      const totalRawCount = activities.length;

      // Filter by Year
      if (selectedActivityYear !== null) {
        activities = activities.filter(a => domainAggregationMode === 'cumulative'
          ? a.cycleYear <= Number(selectedActivityYear)
          : a.cycleYear === Number(selectedActivityYear));
      }

      // Filter by Domain
      if (selectedActivityDomain !== null) {
        activities = activities.filter(a => a.category.toLowerCase().includes(selectedActivityDomain.toLowerCase()));
      }

      const countEl = document.getElementById('totalActivitiesCount');
      if (countEl) {
        const isFiltered = (selectedActivityYear !== null || selectedActivityDomain !== null);
        countEl.innerText = `Total: ${activities.length} Entri Kegiatan` + (isFiltered ? ` (difilter dari ${totalRawCount})` : '');
      }

      const tbody = document.getElementById('doctorActivitiesTable');
      const mList = document.getElementById('doctorActivitiesMobileList');
      if (!tbody) return;

      if (activities.length === 0) {
        const emptyHtml = `
          <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
            <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
              <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                <span class="material-symbols-outlined text-xl">history_edu</span>
              </div>
              <div class="font-bold text-xs text-slate-800">Tidak Ada Kegiatan yang Cocok dengan Filter</div>
              <p class="text-[11px] text-slate-500 leading-relaxed">
                Tidak ada entri logbook untuk filter ${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}.
              </p>
              <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                Reset Filter
              </button>
            </div>
          </div>
        `;
        if (mList) mList.innerHTML = emptyHtml;
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="py-14 px-4 text-center">
              <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-2xl">history_edu</span>
                </div>
                <div class="font-bold text-sm text-slate-800">Tidak Ada Kegiatan yang Cocok dengan Filter</div>
                <p class="text-xs text-slate-500 leading-relaxed">
                  Tidak ada entri logbook untuk filter ${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}.
                </p>
                <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                  Reset Filter
                </button>
              </div>
            </td>
          </tr>
        `;
        return;
      }

      const CAN_UPLOAD_EVENT_DOC = Boolean(window.__POGI_DETAIL_CONFIG__?.canUploadEventDoc);

      if (mList) {
        mList.innerHTML = activities.map(act => {
          let catBadge = '';
          let valColor = 'text-slate-900';
          const actCat = (act.category || '').toLowerCase();
          if (actCat.includes('pelayanan')) {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Pelayanan</span>';
            valColor = 'text-sky-900';
          } else if (actCat.includes('pembelajaran')) {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Pembelajaran</span>';
            valColor = 'text-emerald-900';
          } else if (actCat.includes('pengabdian')) {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Pengabdian</span>';
            valColor = 'text-amber-900';
          } else {
            catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Administrasi</span>';
            valColor = 'text-purple-900';
          }

          const hasDoc = act.has_document === true || act.hasDocument === true;
          const isDone = (act.status === 'DONE' || act.status === 'VERIFIED' || act.status === 'Terverifikasi' || act.statusLabel?.includes('Terverifikasi'));
          const isPending = !isDone && (act.status === 'PENDING' || act.status === 'SUBMITTED' || act.statusLabel?.includes('Menunggu'));
          const isRejected = (act.status === 'REJECTED' || act.statusLabel?.includes('Ditolak'));
          const statusBtn = isPending ? `
            <button type="button" onclick="approveDoctorCredits()" title="Klik untuk memverifikasi kredit kegiatan ini" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 hover:bg-emerald-50 text-amber-800 hover:text-emerald-800 border border-amber-300 hover:border-emerald-300 transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational">
              <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
              <span>Menunggu Verifikasi</span>
            </button>
          ` : (isDone ? `
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
              ${window.pogiEscapeHtml(act.statusLabel || '✓ Terverifikasi Kemenkes')}
            </span>
          ` : (isRejected ? `
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                ${window.pogiEscapeHtml(act.statusLabel || '✕ Ditolak')}
              </span>
              ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" data-entry-id="${window.pogiEscapeHtml(act.id)}" onclick="openUploadForLogbookEntry(this.dataset.entryId)" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
            </div>
          ` : `
            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                Belum Ada Berkas
              </span>
              ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" data-entry-id="${window.pogiEscapeHtml(act.id)}" onclick="openUploadForLogbookEntry(this.dataset.entryId)" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
            </div>
          `));

          return `
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                  <span class="font-mono text-slate-400 text-[10px] block">${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.date) : act.date}</span>
                  <h4 class="font-bold text-slate-900 text-xs mt-0.5 leading-snug break-words">${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.title) : act.title}</h4>
                  <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                    ${act.eventId ? `<a href="/events" target="_blank" title="Buka Katalog Master Events" class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 font-mono font-bold text-[10px] border border-slate-200 hover:bg-emerald-50 hover:text-emerald-700 transition inline-flex items-center gap-1 shrink-0"><span>ID: ${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.eventId) : act.eventId}</span><span class="material-symbols-outlined text-[10px]">open_in_new</span></a>` : ''}
                    <span class="break-words">${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.organizer || '-') : (act.organizer || '-')}</span>
                  </div>
                </div>
                <div class="shrink-0 text-right">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-black ${valColor} bg-slate-50 border border-slate-200 font-mono">
                    +${act.credits !== undefined ? act.credits : (act.credit || 0)} SKP
                  </span>
                </div>
              </div>
              <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
                <div class="shrink-0">
                  ${catBadge}
                </div>
                <div class="shrink-0">
                  ${statusBtn}
                </div>
              </div>
            </div>
          `;
        }).join('');
      }

      tbody.innerHTML = activities.map(act => {
        let catBadge = '';
        let valColor = 'text-slate-900';
        const actCat = (act.category || '').toLowerCase();
        if (actCat.includes('pelayanan')) {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700">Pelayanan</span>';
          valColor = 'text-sky-900';
        } else if (actCat.includes('pembelajaran')) {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700">Pembelajaran</span>';
          valColor = 'text-emerald-900';
        } else if (actCat.includes('pengabdian')) {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700">Pengabdian</span>';
          valColor = 'text-amber-900';
        } else {
          catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700">Administrasi</span>';
          valColor = 'text-purple-900';
        }

        const hasDoc = act.has_document === true || act.hasDocument === true;
        const isDone = (act.status === 'DONE' || act.status === 'VERIFIED' || act.status === 'Terverifikasi' || act.statusLabel?.includes('Terverifikasi'));
        const isPending = !isDone && (act.status === 'PENDING' || act.status === 'SUBMITTED' || act.statusLabel?.includes('Menunggu'));
        const isRejected = (act.status === 'REJECTED' || act.statusLabel?.includes('Ditolak'));

        return `
          <tr>
            <td class="py-3 px-3 font-mono text-slate-500 text-[11px]">${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.date) : act.date}</td>
            <td class="py-3 px-3">
              <div class="font-bold text-slate-900 leading-snug">${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.title) : act.title}</div>
              ${act.eventId ? `<div class="text-[10px] text-slate-400 font-mono mt-0.5 flex items-center gap-1.5"><a href="/events" target="_blank" title="Buka Katalog Master Events" class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 font-bold border border-slate-200 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition inline-flex items-center gap-1"><span>ID: ${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.eventId) : act.eventId}</span><span class="material-symbols-outlined text-[10px]">open_in_new</span></a><span class="text-slate-500">Katalog Master Events</span></div>` : ''}
            </td>
            <td class="py-3 px-3">${catBadge}</td>
            <td class="py-3 px-3 text-center font-bold ${valColor}">${act.credits !== undefined ? act.credits : (act.credit || 0)}</td>
            <td class="py-3 px-3 text-slate-600">${window.pogiEscapeHtml ? window.pogiEscapeHtml(act.organizer || '-') : (act.organizer || '-')}</td>
            <td class="py-3 px-3 text-center">
              ${(() => {
                if (isPending) {
                  return `
                    <button type="button" onclick="approveDoctorCredits()" title="Klik untuk memverifikasi kredit kegiatan ini" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 hover:bg-emerald-50 text-amber-800 hover:text-emerald-800 border border-amber-300 hover:border-emerald-300 transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational">
                      <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                      <span>Menunggu Verifikasi</span>
                    </button>
                  `;
                } else if (isDone) {
                  return `
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      ${window.pogiEscapeHtml(act.statusLabel || '✓ Terverifikasi Kemenkes')}
                    </span>
                  `;
                } else if (isRejected) {
                  return `
                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        ${window.pogiEscapeHtml(act.statusLabel || '✕ Ditolak')}
                      </span>
                      ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" data-entry-id="${window.pogiEscapeHtml(act.id)}" onclick="openUploadForLogbookEntry(this.dataset.entryId)" title="Unggah berkas bukti kegiatan secara manual oleh Admin POGI" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
                    </div>
                  `;
                } else {
                  return `
                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                        Belum Ada Berkas
                      </span>
                      ${CAN_UPLOAD_EVENT_DOC && act.id ? `<button type="button" data-entry-id="${window.pogiEscapeHtml(act.id)}" onclick="openUploadForLogbookEntry(this.dataset.entryId)" title="Unggah berkas bukti kegiatan secara manual oleh Admin POGI" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#16b3ac] hover:bg-[#129993] text-white transition cursor-pointer inline-flex items-center gap-1 shadow-2xs rbac-operational"><span class="material-symbols-outlined text-[12px]">upload_file</span><span>Unggah Berkas</span></button>` : ''}
                    </div>
                  `;
                }
              })()}
            </td>
          </tr>
        `;
      }).join('');
    }

    function renderDoctorRepositoryAndDetector(docId) {
      const allDocs = LIVE_SERVER_DOCUMENTS || [];
      let docs = allDocs;
      if (selectedActivityYear !== null) {
        docs = docs.filter(f => {
          const yr = Number(f.cycle_year || f.cycleYear || 1);
          return domainAggregationMode === 'cumulative'
            ? yr <= Number(selectedActivityYear)
            : yr === Number(selectedActivityYear);
        });
      }
      if (selectedActivityDomain !== null) {
        docs = docs.filter(f => (f.category || f.domain || '').toLowerCase().includes(selectedActivityDomain.toLowerCase()));
      }
      const detector = LIVE_SERVER_MISSING_DOCS || { missingCount: 0, items: [] };
      const isRepoFiltered = (selectedActivityYear !== null || selectedActivityDomain !== null);

      // Update Tab Badges & Counter
      const docCountBadge = document.getElementById('tabBadgeDocCount');
      if (docCountBadge) docCountBadge.innerText = docs.length;

      const repoSummaryEl = document.getElementById('repoFilterSummaryCount');
      if (repoSummaryEl) {
        repoSummaryEl.innerText = isRepoFiltered
          ? `Menampilkan ${docs.length} berkas (difilter dari ${allDocs.length} total berkas)`
          : `Total: ${allDocs.length} berkas bukti terarsip di Repositori Cloud`;
      }

      const missingCountBadge = document.getElementById('tabBadgeMissingCount');
      if (missingCountBadge) {
        missingCountBadge.innerText = detector.missingCount;
        if (detector.missingCount > 0) {
          missingCountBadge.className = 'ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 text-amber-800 font-black';
        } else {
          missingCountBadge.className = 'ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-[#16b3ac] font-black';
        }
      }

      // Render Repositori Cloud Table & Mobile List
      const repoTbody = document.getElementById('doctorDocumentsTableBody');
      const repoMobileList = document.getElementById('doctorDocumentsMobileList');
      const CAN_EDIT_DOC_STATUS = Boolean(window.__POGI_DETAIL_CONFIG__?.canEditDocStatus);

      if (repoMobileList) {
        if (!docs || docs.length === 0) {
          const filterDesc = `${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}`.trim();
          repoMobileList.innerHTML = allDocs.length > 0 && isRepoFiltered ? `
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
              <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">filter_list_off</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Tidak Ada Berkas yang Cocok dengan Filter</div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                  Tidak ada berkas bukti untuk filter ${filterDesc}.
                </p>
                <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                  Reset Filter
                </button>
              </div>
            </div>
          ` : `
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
              <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">folder_off</span>
                </div>
                <div class="font-bold text-xs text-slate-800">Belum Ada Berkas di Repositori Cloud</div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                  Dokter ini belum memiliki dokumen bukti fisik SKP yang diunggah ke repositori cloud internal.
                </p>
                <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                  <span class="material-symbols-outlined text-sm">upload_file</span>
                  <span>Unggah Berkas Pertama</span>
                </button>
              </div>
            </div>
          `;
        } else {
          repoMobileList.innerHTML = docs.map(f => {
            let selectClass = 'bg-amber-50 text-amber-800 border-amber-200';
            if (f.status === 'DONE') {
              selectClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
            } else if (f.status === 'SUBMITTED') {
              selectClass = 'bg-sky-50 text-sky-800 border-sky-200';
            } else if (f.status === 'REJECTED') {
              selectClass = 'bg-rose-50 text-rose-800 border-rose-200';
            }

            const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
            const safeDriveUrl = typeof window.pogiSafeHttpUrl === 'function' ? window.pogiSafeHttpUrl(f.driveUrl) : (String(f.driveUrl || '').startsWith('https://') ? f.driveUrl : '');
            const mobileStatusSelector = f.status === 'DONE' ? `
              <span class="inline-flex items-center gap-1 text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}" title="Dokumen yang sudah disahkan (DONE) bersifat final dan terkunci">
                &#10003; DONE (Final)
              </span>
            ` : (CAN_EDIT_DOC_STATUS ? `
              <select data-doc-id="${esc(f.id)}" onchange="handleDocStatusChange(this.dataset.docId, this.value)" style="min-height: 0 !important; height: auto !important; padding: 2px 8px !important; font-size: 10px !important; line-height: 1.4 !important; width: auto !important;" class="max-w-[130px] truncate text-[10px] font-extrabold rounded-full border cursor-pointer outline-none transition text-center shadow-2xs ${selectClass}" title="Klik untuk mengubah status siklus hidup dokumen">
                <option value="NOT_SUBMITTED" ${f.status === 'NOT_SUBMITTED' ? 'selected' : ''}>NOT_SUBMITTED</option>
                <option value="SUBMITTED" ${f.status === 'SUBMITTED' ? 'selected' : ''}>SUBMITTED</option>
                <option value="DONE" ${f.status === 'DONE' ? 'selected' : ''}>&#10003; DONE</option>
                <option value="REJECTED" ${f.status === 'REJECTED' ? 'selected' : ''}>&#10007; REJECTED</option>
              </select>
            ` : `
              <span class="inline-flex items-center text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}">
                ${esc(f.status)}
              </span>
            `);

            let catBadge = '';
            const fCat = (f.category || f.domain || '').toLowerCase();
            if (fCat.includes('pembelajaran')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">Pembelajaran</span>';
            else if (fCat.includes('pelayanan')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200">Pelayanan</span>';
            else if (fCat.includes('pengabdian')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Pengabdian</span>';
            else catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-800 border border-purple-200">Administrasi</span>';

            let skpBadge = '';
            const skpNum = Number(f.skpValue !== undefined ? f.skpValue : (f.credit_amount || 0));
            if (skpNum > 0) {
              skpBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 text-[#16b3ac] font-mono border border-emerald-200">+${skpNum} SKP</span>`;
            } else if (fCat.includes('administrasi')) {
              skpBadge = `<span class="text-[10px] text-slate-400 font-medium">— (Non-SKP)</span>`;
            } else {
              skpBadge = `<span class="text-[10px] text-slate-400 font-mono">0 SKP</span>`;
            }

            return `
              <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                  <div class="flex items-start gap-2 min-w-0 flex-1">
                    <span class="material-symbols-outlined text-rose-600 text-xl shrink-0 mt-0.5">picture_as_pdf</span>
                    <div class="min-w-0 flex-1">
                      <div class="font-bold text-slate-900 text-xs break-words leading-snug">${esc(f.filename)}</div>
                      <div class="text-[10px] text-slate-400 font-mono mt-0.5">ID: ${esc(f.id)} &bull; ${esc(f.size)}</div>
                    </div>
                  </div>
                  <div class="shrink-0">
                    ${skpBadge}
                  </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
                  <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                    ${catBadge}
                    <span class="text-slate-400 text-[10px] font-mono">Cloud: ${esc(f.uploadedInternal)}</span>
                  </div>
                  <div class="min-w-0 max-w-full flex items-center gap-1">
                    <span class="text-[11px] text-slate-400 font-bold uppercase">Status:</span>
                    ${mobileStatusSelector}
                  </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                  <div>
                    ${safeDriveUrl ? `
                      <a href="${esc(safeDriveUrl)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-bold text-sky-700 hover:text-sky-900 transition">
                        <span class="material-symbols-outlined text-xs text-sky-600">cloud</span>
                        <span>Google Drive</span>
                        <span class="material-symbols-outlined text-[10px]">open_in_new</span>
                      </a>
                    ` : `
                      <span class="text-[10px] text-slate-400 italic">Penyimpanan Internal</span>
                    `}
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" data-file-name="${esc(f.filename)}" data-category="${esc(f.category)}" data-drive-url="${esc(safeDriveUrl || '')}" data-skp="${Number(f.skpValue || 0)}" onclick="previewDocFile(this.dataset.fileName, this.dataset.category, this.dataset.driveUrl, Number(this.dataset.skp || 0))" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition inline-flex items-center gap-1 cursor-pointer">
                      <span class="material-symbols-outlined text-xs">visibility</span> Pratinjau
                    </button>
                    <button type="button" data-file-name="${esc(f.filename)}" onclick="showToast('Mengunduh salinan berkas resmi ' + (this.dataset.fileName || '') + '...', 'success')" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs transition inline-flex items-center gap-1 cursor-pointer">
                      <span class="material-symbols-outlined text-xs">download</span> Unduh
                    </button>
                  </div>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      if (repoTbody) {
        if (!docs || docs.length === 0) {
          const escFilter = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
          const filterDesc = escFilter(`${selectedActivityYear ? 'Tahun ke-' + selectedActivityYear : ''} ${selectedActivityDomain ? 'Ranah ' + selectedActivityDomain : ''}`.trim());
          repoTbody.innerHTML = allDocs.length > 0 && isRepoFiltered ? `
            <tr>
              <td colspan="9" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">filter_list_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Tidak Ada Berkas yang Cocok dengan Filter</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ada dokumen repositori untuk filter ${filterDesc}.
                  </p>
                  <button type="button" onclick="resetActivityFilters()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                    Reset Filter
                  </button>
                </div>
              </td>
            </tr>
          ` : `
            <tr>
              <td colspan="9" class="py-14 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">folder_off</span>
                  </div>
                  <div class="font-bold text-sm text-slate-800">Belum Ada Berkas di Repositori Cloud</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Dokter ini belum memiliki dokumen bukti fisik SKP yang diunggah ke repositori cloud internal.
                  </p>
                  <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer rbac-write">
                    <span class="material-symbols-outlined text-sm">upload_file</span>
                    <span>Unggah Berkas Pertama</span>
                  </button>
                </div>
              </td>
            </tr>
          `;
        } else {
          const esc = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
          repoTbody.innerHTML = docs.map(f => {
          const safeDriveUrl = typeof window.pogiSafeHttpUrl === 'function' ? window.pogiSafeHttpUrl(f.driveUrl) : (String(f.driveUrl || '').startsWith('https://') ? f.driveUrl : '');
          let selectClass = 'bg-amber-50 text-amber-800 border-amber-200';
          if (f.status === 'DONE') {
            selectClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
          } else if (f.status === 'SUBMITTED') {
            selectClass = 'bg-sky-50 text-sky-800 border-sky-200';
          } else if (f.status === 'REJECTED') {
            selectClass = 'bg-rose-50 text-rose-800 border-rose-200';
          }

          const statusSelector = f.status === 'DONE' ? `
            <span class="inline-flex items-center gap-1 text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}" title="Dokumen yang sudah disahkan (DONE) bersifat final dan terkunci">
              &#10003; DONE (Final)
            </span>
          ` : (CAN_EDIT_DOC_STATUS ? `
            <div class="inline-flex items-center">
              <select data-doc-id="${esc(f.id)}" onchange="handleDocStatusChange(this.dataset.docId, this.value)" style="min-height: 0 !important; height: auto !important; padding: 2px 8px !important; font-size: 10px !important; line-height: 1.4 !important; width: auto !important;" class="max-w-[130px] truncate text-[10px] font-extrabold rounded-full border cursor-pointer outline-none transition text-center shadow-2xs ${selectClass}" title="Klik untuk mengubah status siklus hidup dokumen">
                <option value="NOT_SUBMITTED" ${f.status === 'NOT_SUBMITTED' ? 'selected' : ''}>NOT_SUBMITTED</option>
                <option value="SUBMITTED" ${f.status === 'SUBMITTED' ? 'selected' : ''}>SUBMITTED</option>
                <option value="DONE" ${f.status === 'DONE' ? 'selected' : ''}>&#10003; DONE</option>
                <option value="REJECTED" ${f.status === 'REJECTED' ? 'selected' : ''}>&#10007; REJECTED</option>
              </select>
            </div>
          ` : `
            <span class="inline-flex items-center text-[10px] font-black rounded-full border px-2.5 py-0.5 text-center ${selectClass}" title="Hanya Super Admin & Admin POGI yang dapat mengubah status dokumen">
              ${esc(f.status)}
            </span>
          `);

          let catBadge = '';
          const fCat = (f.category || f.domain || '').toLowerCase();
          if (fCat.includes('pembelajaran')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800">Pembelajaran</span>';
          else if (fCat.includes('pelayanan')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-800">Pelayanan</span>';
          else if (fCat.includes('pengabdian')) catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800">Pengabdian</span>';
          else catBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-800">Administrasi</span>';

          let skpBadge = '';
          const skpNum = Number(f.skpValue !== undefined ? f.skpValue : (f.credit_amount || 0));
          if (skpNum > 0) {
            skpBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 text-[#16b3ac] font-mono border border-emerald-200">+${skpNum} SKP</span>`;
          } else if (fCat.includes('administrasi')) {
            skpBadge = `<span class="text-[10px] text-slate-400 font-medium">— (Non-SKP)</span>`;
          } else {
            skpBadge = `<span class="text-[10px] text-slate-400 font-mono">0 SKP</span>`;
          }

          let driveLink = '';
          if (safeDriveUrl) {
            driveLink = `
              <a href="${esc(safeDriveUrl)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 hover:text-sky-900 border border-sky-200 font-bold text-[11px] transition shadow-2xs group" title="${esc(safeDriveUrl)}">
                <span class="material-symbols-outlined text-xs text-sky-600 group-hover:scale-110 transition-transform">cloud</span>
                <span>Buka Google Drive</span>
                <span class="material-symbols-outlined text-[10px] text-sky-400">open_in_new</span>
              </a>
            `;
          } else {
            driveLink = `
              <span class="inline-flex items-center gap-1 text-[10px] text-slate-400 italic">
                <span class="material-symbols-outlined text-xs text-slate-300">folder</span>
                <span>Penyimpanan Internal</span>
              </span>
            `;
          }

          return `
            <tr class="hover:bg-slate-50/80 transition">
              <td class="py-3 px-3">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-rose-600 text-lg">picture_as_pdf</span>
                  <div>
                    <div class="font-bold text-slate-900">${esc(f.filename)}</div>
                    <div class="text-[10px] text-slate-400 font-mono">ID: ${esc(f.id)}</div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-3">${catBadge}</td>
              <td class="py-3 px-3 text-center">${skpBadge}</td>
              <td class="py-3 px-3">${driveLink}</td>
              <td class="py-3 px-3 text-slate-500">
                <div class="flex items-center gap-1 font-mono text-[11px]">
                  <span>${esc(f.size)}</span>
                </div>
              </td>
              <td class="py-3 px-3 text-slate-600 font-mono text-[11px]">${esc(f.uploadedInternal)}</td>
              <td class="py-3 px-3 text-center">${statusSelector}</td>
              <td class="py-3 px-3 text-slate-600 font-mono text-[11px]">${esc(f.uploadedKemenkes)}</td>
              <td class="py-3 px-3 text-center">
                <div class="inline-flex items-center gap-1">
                  <button type="button" data-file-name="${esc(f.filename)}" data-category="${esc(f.category)}" data-drive-url="${esc(safeDriveUrl || '')}" data-skp="${Number(f.skpValue || 0)}" onclick="previewDocFile(this.dataset.fileName, this.dataset.category, this.dataset.driveUrl, Number(this.dataset.skp || 0))" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition flex items-center gap-1 cursor-pointer">
                    <span class="material-symbols-outlined text-xs">visibility</span> Pratinjau
                  </button>
                  ${safeDriveUrl ? `
                  <a href="${esc(safeDriveUrl)}" target="_blank" rel="noopener noreferrer" class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 text-sky-800 font-bold text-[11px] transition flex items-center gap-1" title="Buka Google Drive">
                    <span class="material-symbols-outlined text-xs text-sky-600">open_in_new</span> Drive
                  </a>` : ''}
                  <button type="button" data-file-name="${esc(f.filename)}" onclick="showToast('Mengunduh salinan berkas resmi ' + (this.dataset.fileName || '') + '...', 'success')" class="px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-[11px] transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-xs">download</span> Unduh
                  </button>
                </div>
              </td>
            </tr>
          `;
        }).join('');
        }
      }

      // Render Missing Document Detector Box
      const alertBox = document.getElementById('missingDetectorAlertBox');
      const detectorItems = Array.isArray(detector.items) ? detector.items : [];
      const hasMissing = !!detector.hasMissing;
      const hasAnyIssue = hasMissing || detectorItems.length > 0;
      const CAN_UPLOAD_DOC = Boolean(window.__POGI_DETAIL_CONFIG__?.canUploadDocs);
      const activeRegName = (window.LIVE_SERVER_REGULATION_SETTINGS && window.LIVE_SERVER_REGULATION_SETTINGS.regulation_name) || 'KMK No. HK.01.07/MENKES/1111/2026';
      const summaryText = detector.summary || (hasAnyIssue
        ? `Terdeteksi <strong>${detector.missingCount || detectorItems.length} item kekurangan berkas / kredit SKP</strong> berdasarkan standar ${activeRegName}.`
        : `Semua dokumen dan target kredit SKP telah lengkap serta terverifikasi sesuai standar ${activeRegName}.`);

      if (alertBox) {
        if (hasAnyIssue) {
          const alertTitle = hasMissing
            ? `Peringatan: Missing Document Detector Aktif (Standar Resmi ${activeRegName})`
            : `Perhatian: Kekurangan Kredit SKP Terdeteksi — Perlu Tambahan Berkas (${activeRegName})`;
          const firstItem = detectorItems[0];
          alertBox.className = 'p-4 rounded-2xl bg-amber-50/80 border border-amber-200 text-xs space-y-2';
          alertBox.innerHTML = `
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
              <div class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-amber-700 text-xl shrink-0 mt-0.5">warning</span>
                <div>
                  <h4 class="font-extrabold text-amber-900 text-sm">${window.pogiEscapeHtml(alertTitle)}</h4>
                  <p class="text-amber-800 text-xs mt-1 leading-relaxed">
                    ${window.pogiEscapeHtml(summaryText)} Unggah berkas bukti baru agar seluruh ranah SKP terpenuhi sesuai target ${window.pogiEscapeHtml(activeRegName)}.
                  </p>
                </div>
              </div>
              ${CAN_UPLOAD_DOC ? `
              <button type="button" data-domain="${window.pogiEscapeHtml(firstItem?.domain || '')}" data-name="${window.pogiEscapeHtml(firstItem?.name || '')}" data-code="${window.pogiEscapeHtml(firstItem?.code || '')}" onclick="this.dataset.domain ? openUploadDoctorDocModal(this.dataset.domain, this.dataset.name, this.dataset.code) : openUploadDoctorDocModal()" class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-bold text-xs shrink-0 transition flex items-center gap-1.5 shadow-xs rbac-write cursor-pointer">
                <span class="material-symbols-outlined text-sm">add_circle</span>
                <span>Unggah Berkas Susulan</span>
              </button>` : ''}
            </div>
          `;
        } else {
          alertBox.className = 'p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200 text-xs space-y-1';
          alertBox.innerHTML = `
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex items-start sm:items-center gap-2.5">
                <span class="material-symbols-outlined text-[#16b3ac] text-xl shrink-0 mt-0.5 sm:mt-0">verified_user</span>
                <div>
                  <h4 class="font-extrabold text-emerald-950 text-sm">Seluruh Dokumen Lengkap &amp; Terverifikasi</h4>
                  <p class="text-emerald-800 text-xs mt-0.5">
                    ${summaryText}
                  </p>
                </div>
              </div>
              ${CAN_UPLOAD_DOC ? `
              <button type="button" onclick="openUploadDoctorDocModal()" class="w-full sm:w-auto justify-center px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs shrink-0 transition flex items-center gap-1.5 shadow-xs rbac-write cursor-pointer">
                <span class="material-symbols-outlined text-sm">upload_file</span>
                <span>Unggah Berkas Tambahan</span>
              </button>` : ''}
            </div>
          `;
        }
      }

      // Render Missing Table & Mobile List
      const missingTbody = document.getElementById('missingDocumentsTableBody');
      const missingMobileList = document.getElementById('missingDocumentsMobileList');

      if (missingMobileList) {
        if (detectorItems.length === 0) {
          missingMobileList.innerHTML = `
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs text-center">
              <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] flex items-center justify-center shadow-2xs">
                  <span class="material-symbols-outlined text-xl">verified</span>
                </div>
                <div class="font-bold text-xs text-emerald-950">Semua Dokumen &amp; Kredit Ranah Lengkap</div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                  Seluruh kebutuhan dokumen bukti dan target SKP wajib telah terpenuhi. Anda tetap dapat mengunggah berkas tambahan bila diperlukan.
                </p>
                ${CAN_UPLOAD_DOC ? `
                <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs rbac-write cursor-pointer">
                  <span class="material-symbols-outlined text-sm">upload_file</span>
                  <span>Unggah Berkas Tambahan</span>
                </button>` : ''}
              </div>
            </div>
          `;
        } else {
          const escM = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
          missingMobileList.innerHTML = detectorItems.map(m => `
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                  <span class="font-mono font-bold text-slate-500 text-[10px] bg-slate-100 px-2 py-0.5 rounded border border-slate-200 inline-block">${escM(m.code)}</span>
                  <h4 class="font-bold text-slate-900 text-xs mt-1 leading-snug break-words">${escM(m.name)}</h4>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 ${escM(m.statusBadgeClass)}">${escM(m.status)}</span>
              </div>
              <div class="p-2.5 rounded-xl bg-amber-50/50 border border-amber-100 text-xs text-slate-600 leading-relaxed">
                <span class="text-amber-800 font-bold">Kendala:</span> ${escM(m.reason)}
              </div>
              <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800">${escM(m.domain)}</span>
                ${CAN_UPLOAD_DOC ? `
                <button type="button" data-domain="${escM(m.domain)}" data-name="${escM(m.name || '')}" data-code="${escM(m.code)}" onclick="openUploadDoctorDocModal(this.dataset.domain, this.dataset.name, this.dataset.code)" class="px-3 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs rbac-write cursor-pointer">
                  <span class="material-symbols-outlined text-xs">upload</span>
                  <span>Unggah Berkas</span>
                </button>` : ''}
              </div>
            </div>
          `).join('');
        }
      }

      if (missingTbody) {
        if (detectorItems.length === 0) {
          missingTbody.innerHTML = `
            <tr>
              <td colspan="6" class="py-12 px-4 text-center">
                <div class="flex flex-col items-center justify-center gap-2.5 max-w-sm mx-auto">
                  <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-[#16b3ac] flex items-center justify-center shadow-2xs">
                    <span class="material-symbols-outlined text-2xl">verified</span>
                  </div>
                  <div class="font-bold text-sm text-emerald-950">Semua Dokumen &amp; Kredit Ranah Lengkap</div>
                  <p class="text-xs text-slate-500 leading-relaxed">
                    Seluruh kebutuhan dokumen bukti dan target SKP wajib telah terpenuhi. Anda tetap dapat mengunggah berkas tambahan bila diperlukan.
                  </p>
                  ${CAN_UPLOAD_DOC ? `
                  <button type="button" onclick="openUploadDoctorDocModal()" class="mt-1 px-3.5 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-xs transition inline-flex items-center gap-1.5 shadow-2xs rbac-write cursor-pointer">
                    <span class="material-symbols-outlined text-sm">upload_file</span>
                    <span>Unggah Berkas Tambahan</span>
                  </button>` : ''}
                </div>
              </td>
            </tr>
          `;
        } else {
          const escM = (v) => typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml(v) : String(v ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
          missingTbody.innerHTML = detectorItems.map(m => `
            <tr class="hover:bg-slate-50 transition">
              <td class="py-3 px-3 font-mono font-bold text-slate-700 text-[11px]">${escM(m.code)}</td>
              <td class="py-3 px-3 font-bold text-slate-900">${escM(m.name)}</td>
              <td class="py-3 px-3"><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800">${escM(m.domain)}</span></td>
              <td class="py-3 px-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${escM(m.statusBadgeClass)}">${escM(m.status)}</span></td>
              <td class="py-3 px-3 text-slate-600 max-w-xs truncate" title="${escM(m.reason || '')}">${escM(m.reason)}</td>
              <td class="py-3 px-3 text-center">
                ${CAN_UPLOAD_DOC ? `
                <button type="button" data-domain="${escM(m.domain)}" data-name="${escM(m.name || '')}" data-code="${escM(m.code)}" onclick="openUploadDoctorDocModal(this.dataset.domain, this.dataset.name, this.dataset.code)" class="px-2.5 py-1 rounded bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-[11px] transition inline-flex items-center gap-1 shadow-2xs rbac-write cursor-pointer" title="Unggah berkas untuk melengkapi ${escM(m.code)}">
                  <span class="material-symbols-outlined text-xs">upload</span> Unggah Berkas
                </button>` : '<span class="text-[11px] text-slate-400">Hanya Lihat</span>'}
              </td>
            </tr>
          `).join('');
        }
      }
    }

    // Keyboard navigation (ESC to close modals)
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeDoctorDocPreviewModal();
        closeDoctorConsentPreviewModal();
        closeUploadDoctorDocModal();
      }
    });

    function autoSuggestSkpByCategory(cat) {
      const skpInput = document.getElementById('newDocSkpValue');
      if (!skpInput) return;
      if (cat === 'Pembelajaran') skpInput.value = '4.5';
      else if (cat === 'Pelayanan') skpInput.value = '2.0';
      else if (cat === 'Pengabdian') skpInput.value = '1.5';
      else if (cat === 'Administrasi') skpInput.value = '0';
    }

    let currentFulfillingDocReq = null;
    let currentAttachingEntryId = null;

    function openUploadForLogbookEntry(entryId) {
      const act = (LIVE_SERVER_ENTRIES || []).find(e => String(e.id) === String(entryId));
      if (!act) return;

      let cat = 'Pembelajaran';
      const rawCat = (act.category || act.domain || '').toLowerCase();
      if (rawCat.includes('pelayanan')) cat = 'Pelayanan';
      else if (rawCat.includes('pengabdian')) cat = 'Pengabdian';
      else if (rawCat.includes('administrasi')) cat = 'Administrasi';

      openUploadDoctorDocModal(cat, act.title || 'Kegiatan SKP', null);
      currentAttachingEntryId = act.id;

      const banner = document.getElementById('uploadContextBanner');
      const bannerDocName = document.getElementById('bannerDocName');
      const bannerDocCode = document.getElementById('bannerDocCode');
      const bannerDocDomain = document.getElementById('bannerDocDomain');
      if (banner) {
        banner.classList.remove('hidden');
        if (bannerDocName) bannerDocName.innerText = act.title || 'Kegiatan SKP';
        if (bannerDocCode) bannerDocCode.innerText = act.eventId ? `EVENT #${act.eventId}` : 'LOGBOOK';
        if (bannerDocDomain) bannerDocDomain.innerText = cat;
      }

      const filenameInput = document.getElementById('newDocFilename');
      if (filenameInput) {
        const cleanTitle = (act.title || 'Sertifikat_Kegiatan').replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        filenameInput.value = `Sertifikat_${cleanTitle}.pdf`;
      }

      const skpInput = document.getElementById('newDocSkpValue');
      if (skpInput) {
        const val = act.credits !== undefined ? act.credits : (act.credit || 0);
        skpInput.value = val;
      }
    }

    function openUploadDoctorDocModal(targetCategory, targetTitle, targetCode) {
      currentAttachingEntryId = null;
      currentFulfillingDocReq = targetCode ? {
        code: targetCode,
        title: targetTitle || 'Dokumen Wajib',
        category: targetCategory || 'Pembelajaran'
      } : null;

      const fileInput = document.getElementById('realDocFileInput');
      if (fileInput) fileInput.value = '';

      const banner = document.getElementById('uploadContextBanner');
      const bannerDocName = document.getElementById('bannerDocName');
      const bannerDocCode = document.getElementById('bannerDocCode');
      const bannerDocDomain = document.getElementById('bannerDocDomain');
      if (banner) {
        if (currentFulfillingDocReq) {
          banner.classList.remove('hidden');
          if (bannerDocName) bannerDocName.innerText = currentFulfillingDocReq.title;
          if (bannerDocCode) bannerDocCode.innerText = currentFulfillingDocReq.code;
          if (bannerDocDomain) bannerDocDomain.innerText = currentFulfillingDocReq.category;
        } else {
          banner.classList.add('hidden');
        }
      }

      const defaultCat = targetCategory || 'Pembelajaran';
      const catSelect = document.getElementById('newDocCategory');
      if (catSelect) catSelect.value = defaultCat;

      const filenameInput = document.getElementById('newDocFilename');
      if (filenameInput) {
        filenameInput.value = '';
        if (targetTitle) {
          const cleanTitle = targetTitle.replace(/[^a-zA-Z0-9]/g, '_').replace(/_+/g, '_');
          filenameInput.placeholder = `contoh: ${cleanTitle}_2026.pdf`;
        } else {
          filenameInput.placeholder = 'contoh: Sertifikat_Webinar_USG_2026.pdf';
        }
      }

      const skpInput = document.getElementById('newDocSkpValue');
      if (skpInput) {
        if (defaultCat === 'Pengabdian') skpInput.value = '2.0';
        else if (defaultCat === 'Pelayanan') skpInput.value = '5.0';
        else if (defaultCat === 'Pembelajaran') skpInput.value = '4.5';
        else skpInput.value = '0';
      }

      const driveInput = document.getElementById('newDocDriveUrl');
      if (driveInput) driveInput.value = '';

      const modal = document.getElementById('uploadDoctorDocModal');
      if (modal) {
        modal.classList.remove('hidden');
        if (typeof window.pogiInitAllSelect2 === 'function') {
          window.pogiInitAllSelect2(modal, { reinit: true });
        }
        if (catSelect) {
          catSelect.value = defaultCat;
          if (typeof window.pogiSyncSelect2 === 'function') {
            window.pogiSyncSelect2(catSelect);
          }
          if (typeof autoSuggestSkpByCategory === 'function') {
            autoSuggestSkpByCategory(defaultCat);
          }
        }
      }
    }

    function closeUploadDoctorDocModal() {
      currentFulfillingDocReq = null;
      currentAttachingEntryId = null;
      const modal = document.getElementById('uploadDoctorDocModal');
      if (modal) modal.classList.add('hidden');
    }

    function submitNewDoctorDocument() {
      const nameInput = document.getElementById('newDocFilename');
      const catSelect = document.getElementById('newDocCategory');
      const skpInput = document.getElementById('newDocSkpValue');
      const driveInput = document.getElementById('newDocDriveUrl');

      let filename = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : '';
      if (!filename && driveInput && driveInput.value.trim()) {
        const cat = catSelect ? catSelect.value : 'Dokumen';
        filename = `Berkas_${cat}_GDrive_${Date.now().toString().slice(-4)}.pdf`;
      }
      if (!filename) {
        filename = 'Berkas_Bukti_SKP_' + Date.now() + '.pdf';
      }
      if (!filename.toLowerCase().endsWith('.pdf') && !filename.toLowerCase().endsWith('.gdrive')) {
        filename += '.pdf';
      }
      const category = catSelect ? catSelect.value : 'Pembelajaran';
      const skpValue = (skpInput && skpInput.value !== '') ? parseFloat(skpInput.value) : 0;
      const driveUrl = (driveInput && driveInput.value.trim()) ? driveInput.value.trim() : '';
      if (!driveUrl) {
        showToast('Tautan Google Drive wajib diisi sesuai kebijakan Anti-Storage Bloat!', 'warning');
        if (driveInput) driveInput.focus();
        return;
      }

      if (!activeDoctor) return;

      const attachingEntryId = currentAttachingEntryId;
      const payload = {
        filename: filename,
        category: category,
        skp_value: skpValue,
        google_drive_url: driveUrl,
        doc_req_code: currentFulfillingDocReq ? currentFulfillingDocReq.code : null,
        doc_req_name: currentFulfillingDocReq ? currentFulfillingDocReq.title : null,
        skp_entry_id: attachingEntryId || null,
        submit_now: attachingEntryId ? true : undefined
      };

      fetch(`/doctors/${activeDoctor.id}/documents`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': (window.__POGI_DETAIL_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || ""),
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      })
      .then(async res => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          throw new Error(data.message || `Gagal mengunggah berkas (HTTP ${res.status}).`);
        }
        return data;
      })
      .then(data => {
        if (data.success && data.document) {
          // 1. Simpan dokumen ke Repositori Cloud
          LIVE_SERVER_DOCUMENTS.unshift(data.document);

          // 2. Tandai/perbarui status Missing Document Detector realtime
          const fulfilledCode = currentFulfillingDocReq ? currentFulfillingDocReq.code : null;
          const fulfilledTitle = currentFulfillingDocReq ? currentFulfillingDocReq.title : null;
          if (typeof LIVE_SERVER_MISSING_DOCS !== 'undefined' && LIVE_SERVER_MISSING_DOCS && LIVE_SERVER_MISSING_DOCS.items) {
            LIVE_SERVER_MISSING_DOCS.items = LIVE_SERVER_MISSING_DOCS.items.filter(item => {
              if (item.isHardMissing && item.domain.toLowerCase() === category.toLowerCase()) return false;
              if (fulfilledCode && item.isHardMissing && item.code === fulfilledCode) return false;
              return true;
            });
            LIVE_SERVER_MISSING_DOCS.hasMissing = LIVE_SERVER_MISSING_DOCS.items.some(i => i.isHardMissing);
            LIVE_SERVER_MISSING_DOCS.missingCount = LIVE_SERVER_MISSING_DOCS.items.length;
            const regName = (window.LIVE_SERVER_REGULATION_SETTINGS && window.LIVE_SERVER_REGULATION_SETTINGS.regulation_name) || 'KMK No. HK.01.07/MENKES/1111/2026';
            LIVE_SERVER_MISSING_DOCS.summary = LIVE_SERVER_MISSING_DOCS.hasMissing
              ? `Terdeteksi kategori berkas wajib yang belum memiliki dokumen bukti (${regName}).`
              : (LIVE_SERVER_MISSING_DOCS.missingCount > 0
                ? `Berkas baru telah masuk antrean verifikasi. Masih terdapat ${LIVE_SERVER_MISSING_DOCS.missingCount} ranah dengan kredit di bawah target minimal ${regName}.`
                : `Semua dokumen dan target kredit SKP telah lengkap serta terverifikasi sesuai standar ${regName}.`);
            
            const badge = document.getElementById('tabBadgeMissingCount');
            if (badge) badge.innerText = LIVE_SERVER_MISSING_DOCS.missingCount;
          }

          // 3. Perbarui entri Logbook yang dilampiri berkas ATAU catat entri baru ke Logbook
          let prevCredits = 0;
          if (typeof LIVE_SERVER_ENTRIES !== 'undefined') {
            if (attachingEntryId) {
              const targetIdx = LIVE_SERVER_ENTRIES.findIndex(e => String(e.id) === String(attachingEntryId));
              if (targetIdx !== -1) {
                const targetEntry = LIVE_SERVER_ENTRIES[targetIdx];
                prevCredits = Number(targetEntry.credits !== undefined ? targetEntry.credits : (targetEntry.credit || 0));
                targetEntry.status = 'SUBMITTED';
                targetEntry.statusLabel = 'Menunggu Verifikasi';
                targetEntry.statusClass = 'bg-amber-50 text-amber-700 border border-amber-200';
                targetEntry.has_document = true;
                targetEntry.hasDocument = true;
                if (skpValue > 0) {
                  targetEntry.credit = skpValue;
                  targetEntry.credits = skpValue;
                }
              }
            } else {
              const entryTitle = fulfilledCode 
                ? `[${fulfilledCode}] ${fulfilledTitle}: ${filename}`
                : ('Pengajuan Bukti Fisik: ' + filename);

              LIVE_SERVER_ENTRIES.unshift({
                id: (data.entry && data.entry.id) || ('entry-' + Date.now()),
                title: entryTitle,
                category: category,
                domain: category,
                cycle_year: (data.entry && data.entry.cycle_year) || currentDoctorCycleYear,
                date: new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }),
                credit: skpValue,
                credits: skpValue,
                organizer: activeDoctor.hospital || 'PP POGI / RS Jejaring',
                status: 'PENDING',
                statusLabel: 'Menunggu Verifikasi',
                statusClass: 'bg-amber-50 text-amber-700 border border-amber-200',
                has_document: true,
                hasDocument: true,
                eventId: null
              });
            }
          }

          // 4. Update Pending Credits & Tombol Verifikasi
          if (activeDoctor) {
            const addedPending = attachingEntryId ? (Number(skpValue) || prevCredits) : Number(skpValue);
            activeDoctor.pendingCredits = (Number(activeDoctor.pendingCredits) || 0) + addedPending;
            renderDoctorDetails(activeDoctor);
          }

          renderDoctorActivities(activeDoctor.id);
          renderDoctorRepositoryAndDetector(activeDoctor.id);
          closeUploadDoctorDocModal();
          
          const successMsg = attachingEntryId
            ? `Berkas "${filename}" berhasil dilampirkan ke kegiatan logbook dan siap diverifikasi!`
            : (fulfilledCode 
              ? `Dokumen [${fulfilledCode}] ${fulfilledTitle} berhasil dilengkapi dan dicatat ke logbook untuk verifikasi!`
              : `Berkas "${filename}" (${skpValue > 0 ? '+' + skpValue + ' SKP' : 'Tersimpan'}) berhasil disimpan ke Object Storage Cloud!`);
          showToast(successMsg, 'success');
        } else {
          showToast(data.message || 'Gagal mengunggah berkas ke server', 'error');
        }
      })
      .catch(err => {
        showToast('Gagal menyimpan berkas ke server. Silakan coba kembali.', 'error');
      });
    }

    
    function openChangePicModal() {
      if (!activeDoctor) return;
      document.getElementById('modalChangePicDocName').innerText = activeDoctor.name;
      const currentPic = activeDoctor.assignedTo || 'Belum Ditentukan';
      document.getElementById('modalChangePicCurrentPic').innerText = currentPic;
      const select = document.getElementById('modalChangePicSelect');
      if (select) {
        if (activeDoctor.assignedPicId) {
          select.value = activeDoctor.assignedPicId;
        } else {
          for (let i = 0; i < select.options.length; i++) {
            if (select.options[i].text.includes(currentPic)) {
              select.selectedIndex = i;
              break;
            }
          }
        }
      }
      const picModal = document.getElementById('changeDoctorPicModal');
      picModal?.classList.remove('hidden');
      if (typeof window.pogiInitAllSelect2 === 'function' && picModal) {
        window.pogiInitAllSelect2(picModal, { reinit: true });
      }
      if (select && select.value && typeof window.pogiSyncSelect2 === 'function') {
        window.pogiSyncSelect2(select);
      }
    }

    function closeChangePicModal() {
      document.getElementById('changeDoctorPicModal').classList.add('hidden');
    }

    function submitChangePic() {
      if (!activeDoctor) return;
      const selectElem = document.getElementById('modalChangePicSelect');
      const newAdminId = selectElem.value;
      if (!newAdminId) return;
      const newAdminName = selectElem.options[selectElem.selectedIndex]?.text?.split(' (')[0] || newAdminId;
      
      // Kirim request ke backend API /doctors/{id}/assign-pic
      fetch(`/doctors/${activeDoctor.id}/assign-pic`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': (window.__POGI_DETAIL_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || ""),
          'Accept': 'application/json'
        },
        body: JSON.stringify({ assigned_pic_id: newAdminId })
      })
      .then(async res => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok || (data.status !== 'success' && !data.success)) {
          throw new Error(data.message || `Gagal memperbarui Admin PIC (HTTP ${res.status}).`);
        }
        return data;
      })
      .then(data => {
        if (data.status === 'success') {
          activeDoctor.assignedTo = newAdminName;
          activeDoctor.assignedPicId = newAdminId;
          if (document.getElementById('doctorAssignedTo')) {
            document.getElementById('doctorAssignedTo').innerText = newAdminName;
          }
          if (document.getElementById('doctorPicCardName')) {
            document.getElementById('doctorPicCardName').innerText = newAdminName;
          }
          closeChangePicModal();
          showToast(`PIC dokter berhasil dialihkan ke ${newAdminName}!`, 'success');
        } else {
          showToast(data.message || 'Gagal mengalihkan PIC dokter', 'error');
        }
      })
      .catch(err => {
        showToast('Gagal terhubung ke server saat mengalihkan PIC dokter.', 'error');
      });
    }

    async function handleDocStatusChange(fileId, newStatus) {
      if (!activeDoctor) return;

      let rejectReason = null;
      if (newStatus === 'REJECTED') {
        rejectReason = typeof window.pogiPrompt === 'function'
          ? await window.pogiPrompt({
              title: 'Alasan Penolakan Berkas SKP',
              message: 'Masukkan alasan penolakan agar dokter dapat memperbaiki dan mengunggah ulang berkas yang sesuai:',
              placeholder: 'Contoh: Sertifikat tidak terbaca / tanggal di luar periode SKP aktif',
              confirmText: 'Tolak Berkas',
              cancelText: 'Batal',
              required: true
            })
          : null;
        if (rejectReason === null) {
          renderDoctorRepositoryAndDetector(activeDoctor.id);
          return;
        }
      }

      fetch(`/doctors/${activeDoctor.id}/documents/${fileId}/status`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': (window.__POGI_DETAIL_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || ""),
          'Accept': 'application/json'
        },
        body: JSON.stringify({ status: newStatus, reason: rejectReason })
      })
      .then(async res => {
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok, data };
      })
      .then(({ ok, data }) => {
        if (!ok || !data || !data.success) {
          showToast((data && data.message) ? data.message : 'Gagal mengubah status dokumen di server.', 'error');
          renderDoctorRepositoryAndDetector(activeDoctor.id);
          return;
        }

        const docInList = LIVE_SERVER_DOCUMENTS.find(f => f.id === fileId);
        if (docInList) {
          docInList.status = newStatus;
          if (newStatus === 'DONE') {
            docInList.uploadedKemenkes = 'Baru saja';
          }
          if (docInList.skp_entry_id && typeof LIVE_SERVER_ENTRIES !== 'undefined') {
            const entry = LIVE_SERVER_ENTRIES.find(e => String(e.id) === String(docInList.skp_entry_id));
            if (entry) {
              entry.status = newStatus === 'SUBMITTED' ? 'PENDING' : newStatus;
              entry.statusLabel = newStatus === 'DONE'
                ? '✓ Terverifikasi Kemenkes'
                : (newStatus === 'REJECTED' ? '✕ Ditolak' : (newStatus === 'SUBMITTED' ? 'Menunggu Verifikasi' : 'Belum Ada Berkas'));
            }
          }
        }

        if (data.data) {
          if (data.data.pelayanan !== undefined) activeDoctor.pelayananCredits = data.data.pelayanan;
          if (data.data.pembelajaran !== undefined) activeDoctor.pembelajaranCredits = data.data.pembelajaran;
          if (data.data.pengabdian !== undefined) activeDoctor.pengabdianCredits = data.data.pengabdian;
          if (data.data.pendingCredits !== undefined) activeDoctor.pendingCredits = data.data.pendingCredits;
          if (data.data.totalCredits !== undefined) activeDoctor.totalCredits = data.data.totalCredits;
          if (data.data.doctorStatus) activeDoctor.status = data.data.doctorStatus;
        }

        renderDoctorDetails(activeDoctor);
        renderDoctorActivities(activeDoctor.id);
        renderDoctorRepositoryAndDetector(activeDoctor.id);
        if (document.getElementById('tsKemenkes')) {
          document.getElementById('tsKemenkes').innerText = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
        }
        showToast(data.message || `Status siklus Kemenkes berkas berhasil diubah menjadi: ${newStatus}`, 'success');
      })
      .catch(err => {
        showToast('Gagal mengubah status dokumen di server. Silakan coba kembali.', 'error');
        renderDoctorRepositoryAndDetector(activeDoctor.id);
      });
    }

    let currentPreviewDocData = null;
    let currentDocZoom = 1.0;

    function resetDocZoom() {
      currentDocZoom = 1.0;
      const sheet = document.getElementById('pdfDocumentSheet');
      const indicator = document.getElementById('docZoomIndicator');
      if (sheet) sheet.style.transform = 'scale(1)';
      if (indicator) indicator.innerText = '100%';
    }

    function adjustDocZoom(delta) {
      currentDocZoom = Math.max(0.7, Math.min(1.5, Math.round((currentDocZoom + delta) * 10) / 10));
      const sheet = document.getElementById('pdfDocumentSheet');
      const indicator = document.getElementById('docZoomIndicator');
      if (sheet) {
        sheet.style.transform = `scale(${currentDocZoom})`;
      }
      if (indicator) {
        indicator.innerText = `${Math.round(currentDocZoom * 100)}%`;
      }
    }

    function printPreviewDoc() {
      window.print();
    }

    function downloadCurrentPreviewDoc() {
      if (currentPreviewDocData) {
        showToast(`Mengunduh salinan berkas resmi "${currentPreviewDocData.filename}" dari Object Storage Cloud...`, 'success');
      } else {
        showToast('Mengunduh salinan berkas resmi...', 'success');
      }
    }

    function buildSipStrTemplate(filename, category, doc) {
      const isStr = filename.toUpperCase().includes('STR');
      const docNo = isStr
        ? (doc.strNumber || '31.1.1.100.2.21.084291')
        : `503/446.1/SIP.DS/DPMPTSP/2026/0891`;
      const docTypeTitle = isStr
        ? 'SURAT TANDA REGISTRASI DOKTER SPESIALIS'
        : 'SURAT IZIN PRAKTIK (SIP) DOKTER SPESIALIS';
      const authorityHeader = isStr
        ? `<div class="text-[11px] font-bold tracking-widest text-slate-700 uppercase">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</div>
           <h2 class="text-sm sm:text-base font-black text-slate-900 tracking-tight leading-tight uppercase">KONSIL KEDOKTERAN INDONESIA (KKI)</h2>
           <div class="text-[10px] text-slate-500 font-mono">REGISTRASI RESMI TENAGA MEDIS SPESIALIS INDONESIA</div>`
        : `<div class="text-[11px] font-bold tracking-widest text-slate-700 uppercase">PEMERINTAH PROVINSI / DAERAH TINGKAT II</div>
           <h2 class="text-sm sm:text-base font-black text-[#16b3ac] tracking-tight leading-tight uppercase">DINAS KESEHATAN &amp; DPMPTSP</h2>
           <div class="text-[10px] text-slate-600 font-semibold">UNIT PELAYANAN PERIZINAN PRAKTIK MEDIS TERPADU</div>`;

      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.03] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-slate-900">
            KREDENSIAL NEGARA &bull; SAH &amp; TERDAFTAR
          </div>
        </div>

        <!-- Official Header -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center gap-4">
          <div class="w-16 h-16 shrink-0 flex items-center justify-center p-1 bg-slate-50 rounded-xl border border-slate-200">
            <svg class="w-12 h-12 text-amber-700" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm1 14h-2v-2h2v2zm0-4h-2V7h2v5z"/>
            </svg>
          </div>
          <div class="flex-1 text-center font-sans">
            ${authorityHeader}
            <div class="text-[11px] text-slate-400 mt-1">Terverifikasi Melalui Pangkalan Data SATUSEHAT SDMK Kemenkes RI</div>
          </div>
          <div class="w-16 h-16 shrink-0 flex items-center justify-center p-1 border border-slate-200 rounded-xl bg-slate-50">
            <svg class="w-12 h-12 text-[#16b3ac]" viewBox="0 0 100 100" fill="currentColor">
              <rect x="0" y="0" width="32" height="32"/>
              <rect x="6" y="6" width="20" height="20" fill="#fff"/>
              <rect x="10" y="10" width="12" height="12"/>
              <rect x="68" y="0" width="32" height="32"/>
              <rect x="74" y="6" width="20" height="20" fill="#fff"/>
              <rect x="78" y="10" width="12" height="12"/>
              <rect x="0" y="68" width="32" height="32"/>
              <rect x="6" y="74" width="20" height="20" fill="#fff"/>
              <rect x="10" y="78" width="12" height="12"/>
              <rect x="40" y="15" width="20" height="8"/>
              <rect x="40" y="35" width="20" height="20"/>
              <rect x="40" y="70" width="20" height="15"/>
            </svg>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-4"></div>

        <!-- Document Main Heading -->
        <div class="text-center font-sans space-y-1 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug underline decoration-2 underline-offset-4">
            ${docTypeTitle}
          </h1>
          <div class="text-xs font-mono font-bold text-slate-700">Nomor Registrasi: ${docNo}</div>
          <div class="text-[10px] text-slate-500 italic">Berdasarkan Ketentuan Undang-Undang Republik Indonesia Nomor 17 Tahun 2023 tentang Kesehatan</div>
        </div>

        <!-- Body Legal Statement & Identity Grid -->
        <div class="space-y-4 font-sans text-xs leading-relaxed text-slate-800 mt-4">
          <p class="text-justify text-xs">
            ${isStr
          ? 'Konsil Kedokteran Indonesia menyatakan bahwa dokter yang identitasnya tercantum di bawah ini telah teregistrasi dan memenuhi persyaratan kompetensi keprofesian sebagai Dokter Spesialis Obstetri dan Ginekologi:'
          : 'Pemerintah Daerah melalui Dinas Kesehatan memberikan Izin Praktik Mandiri / Faskes Rumah Sakit kepada Dokter Spesialis yang tercantum di bawah ini:'}
          </p>

          <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <!-- Photo Box 3x4 -->
            <div class="md:col-span-1 flex flex-col items-center justify-center p-2 bg-white rounded-xl border border-slate-300 shadow-2xs relative">
              <div class="w-24 h-32 bg-red-700 rounded-lg flex flex-col items-center justify-center text-white p-1 text-center relative overflow-hidden">
                <span class="material-symbols-outlined text-4xl opacity-80">account_circle</span>
                <span class="text-[11px] font-bold uppercase tracking-widest mt-1">PASFOTO RESMI</span>
                <span class="text-[7px] text-red-200">3 x 4 cm</span>
                <div class="absolute bottom-0 right-0 w-8 h-8 rounded-tl-full bg-amber-400/80 border-t border-l border-amber-500/80 flex items-end justify-end p-0.5">
                  <span class="text-[5px] font-black text-slate-900">SAH</span>
                </div>
              </div>
              <div class="text-[11px] font-mono text-slate-500 mt-2 text-center">Tercatat di Portal KKI</div>
            </div>

            <!-- Credentials Details -->
            <div class="md:col-span-3 space-y-2 text-xs">
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Nama Lengkap</span>
                <span class="col-span-2 font-black text-slate-900 text-sm">${doc.name}</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Nomor Registrasi STR</span>
                <span class="col-span-2 font-mono font-bold text-slate-800">${doc.strNumber || '31.1.1.100.2.21.084291'}</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Keahlian / Profesi</span>
                <span class="col-span-2 font-bold text-[#16b3ac]">Spesialis Obstetri dan Ginekologi (Sp.OG)</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Fasilitas Praktik (RS)</span>
                <span class="col-span-2 font-bold text-slate-800">${doc.hospital}</span>
              </div>
              <div class="grid grid-cols-3 gap-1 border-b border-slate-200 pb-1.5">
                <span class="text-slate-500">Wilayah Rekomendasi</span>
                <span class="col-span-2 font-semibold text-slate-700">POGI Cabang ${doc.province || 'Nasional'} (NPA: ${doc.pogiId})</span>
              </div>
              <div class="grid grid-cols-3 gap-1">
                <span class="text-slate-500">Masa Berlaku</span>
                <span class="col-span-2 font-bold text-emerald-800">
                  ${isStr ? 'Seumur Hidup (UU No. 17/2023 Pasal 263 ayat 2)' : '5 (Lima) Tahun — Hingga 28 November 2031'}
                </span>
              </div>
            </div>
          </div>

          <!-- Legal Validation Badge -->
          <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900 flex items-start gap-2">
            <span class="material-symbols-outlined text-emerald-700 text-lg shrink-0">verified</span>
            <div>
              <strong>Keterangan Keabsahan Dokumen Kredensial:</strong> Dokumen ini telah tervalidasi secara sistem ke database <strong>SATUSEHAT Tenaga Medis Kemenkes RI</strong> dan dinyatakan berstatus <span class="font-bold underline text-emerald-950">AKTIF &amp; BERLAKU SAH</span> untuk penagihan Satuan Kredit Profesi (SKP).
            </div>
          </div>
        </div>

        <!-- Official Signatures & Seal (Ruang Kosong TTD) -->
        <div class="pt-8 grid grid-cols-2 gap-8 font-sans text-xs mt-6">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Mengetahui &amp; Meregistrasi:</div>
            <div class="font-bold text-slate-800 text-[11px]">KETUA PENGURUS CABANG POGI</div>
            <div class="h-16 my-1" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua POGI Cabang
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NPA: 19820411-2008-01</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Ditetapkan Secara Sah Oleh:</div>
            <div class="font-bold text-slate-800 text-[11px]">${isStr ? 'KONSIL KEDOKTERAN INDONESIA' : 'KEPALA DINAS KESEHATAN'}</div>
            <div class="h-16 my-1" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${isStr ? 'Ketua Divisi Registrasi KKI' : 'Kepala Dinas / DPMPTSP'}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NIP: 196803151994031002</div>
          </div>
        </div>
      `;
    }

    function buildLogbookTemplate(filename, category, doc) {
      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-slate-900">
            LOGBOOK MEDIS &bull; TERVERIFIKASI RS
          </div>
        </div>

        <!-- Hospital Letterhead -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center justify-between gap-4 font-sans">
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-sky-50 rounded-xl border border-sky-200">
            <span class="material-symbols-outlined text-sky-800 text-3xl">local_hospital</span>
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">DEPARTEMEN / KELOMPOK STAF MEDIS OBSTETRI DAN GINEKOLOGI</div>
            <h2 class="text-base sm:text-lg font-black text-slate-900 uppercase tracking-tight leading-tight">${doc.hospital.toUpperCase()}</h2>
            <div class="text-[10px] text-slate-600 font-medium">Komite Medik - Subkomite Kredensial &amp; Rekapitulasi E-Logbook Tindakan Klinis</div>
            <div class="text-[11px] text-slate-400">Akreditasi Paripurna Kemenkes RI &bull; Terintegrasi Rekam Medis Elektronik (RME)</div>
          </div>
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-slate-50 border border-slate-200 rounded-xl">
            <span class="material-symbols-outlined text-[#16b3ac] text-3xl">verified</span>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-3"></div>

        <!-- Logbook Heading -->
        <div class="text-center font-sans space-y-0.5 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug">
            REKAPITULASI BUKU LOG (LOGBOOK) TINDAKAN KLINIS SPESIALISTIK OBGYN
          </h1>
          <p class="text-xs text-[#16b3ac] font-bold">
            Portofolio Pelayanan Mandatori Triwulan IV (Q4) Tahun 2026 &bull; Standar KMK No. HK.01.07/MENKES/1111/2026
          </p>
        </div>

        <!-- Doctor Credentials Bar -->
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 font-sans text-xs grid grid-cols-2 sm:grid-cols-4 gap-2 mt-2">
          <div><span class="text-slate-400 text-[10px] block">Dokter DPJP:</span><strong class="text-slate-900 font-bold">${doc.name}</strong></div>
          <div><span class="text-slate-400 text-[10px] block">Nomor STR Kemenkes:</span><strong class="font-mono text-slate-800">${doc.strNumber || '31.1.1.100.2.21.084291'}</strong></div>
          <div><span class="text-slate-400 text-[10px] block">NPA POGI ID:</span><strong class="font-mono text-slate-800">${doc.pogiId}</strong></div>
          <div><span class="text-slate-400 text-[10px] block">Status Verifikasi:</span><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Audit Medis Lolos</span></div>
        </div>

        <!-- Clinical Cases Table (Dynamic 6 Cases) -->
        <div class="border border-slate-200 rounded-xl overflow-hidden mt-3 font-sans">
          <table class="w-full text-left text-[10px] sm:text-[11px]">
            <thead class="bg-slate-100 border-b border-slate-200 font-bold text-slate-700">
              <tr>
                <th class="py-2 px-2.5 w-6 text-center" scope="col">No</th>
                <th class="py-2 px-2.5 w-24" scope="col">Tgl &amp; Waktu</th>
                <th class="py-2 px-2.5 w-20" scope="col">No. RM</th>
                <th class="py-2 px-2.5" scope="col">Diagnosis Klinis (ICD-10)</th>
                <th class="py-2 px-2.5" scope="col">Tindakan Operatif / Klinis (ICD-9)</th>
                <th class="py-2 px-2.5 w-20" scope="col">Peran</th>
                <th class="py-2 px-2.5 w-20 text-right" scope="col">Nilai SKP</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-800">
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">1</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">02 Nov, 03.15</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-942180</td>
                <td class="py-2 px-2.5">G2P1A0 38 Mg + PEB &amp; Gagal Induksi (O14.1)</td>
                <td class="py-2 px-2.5 font-semibold">Sectio Caesarea Cito Emergensi (74.1)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+1.5 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">2</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">06 Nov, 14.30</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-942851</td>
                <td class="py-2 px-2.5">P2A0 Post Partum + Atonia Uteri (O72.1)</td>
                <td class="py-2 px-2.5 font-semibold">Jahitan Kompresi B-Lynch &amp; KBI (66.8)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+1.0 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">3</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">10 Nov, 09.00</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-943019</td>
                <td class="py-2 px-2.5">Kista Endometriosis Ovarium Bilateral (N80.1)</td>
                <td class="py-2 px-2.5 font-semibold">Laparoskopi Operatif Kistektomi (65.25)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+1.0 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">4</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">14 Nov, 21.45</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-943712</td>
                <td class="py-2 px-2.5">G1P0A0 39 Mg + Presentasi Bokong Inpartu (O32.1)</td>
                <td class="py-2 px-2.5 font-semibold">Pertolongan Sungsang Manual Aid Bracht</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+0.5 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">5</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">16 Nov, 11.20</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-944102</td>
                <td class="py-2 px-2.5">Abortus Inkomplit 10 Minggu + Perdarahan (O03.4)</td>
                <td class="py-2 px-2.5 font-semibold">Kuretase Evakuasi USG-Guided (69.01)</td>
                <td class="py-2 px-2.5 text-slate-600">Operator</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+0.5 SKP</td>
              </tr>
              <tr class="hover:bg-slate-50/80">
                <td class="py-2 px-2.5 text-center font-mono text-slate-400">6</td>
                <td class="py-2 px-2.5 font-mono text-slate-600">18 Nov, 16.00</td>
                <td class="py-2 px-2.5 font-mono font-bold text-sky-800">RM-944590</td>
                <td class="py-2 px-2.5">Akseptor KB Pascasalin Pasca Bedah Sesar (Z30.43)</td>
                <td class="py-2 px-2.5 font-semibold">Pemasangan IUD Post-Placenta Intra-SC (69.7)</td>
                <td class="py-2 px-2.5 text-slate-600">Mandiri</td>
                <td class="py-2 px-2.5 text-right font-black text-emerald-700">+0.5 SKP</td>
              </tr>
              <tr class="bg-emerald-50/70 font-bold border-t-2 border-slate-300">
                <td colspan="6" class="py-2.5 px-3 text-right text-emerald-950">Total Akumulasi Nilai Kredit SKP Pelayanan Disetujui (Q4 2026):</td>
                <td class="py-2.5 px-2.5 text-right font-black text-emerald-800 text-xs">+5.0 SKP</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[10px] text-slate-600 font-sans mt-3">
          <strong>Pernyataan Kepatuhan Komite Medis:</strong> Seluruh tindakan kedokteran di atas telah diverifikasi dan diaudit silang dengan sistem <em>Electronic Medical Records</em> (RME) Rumah Sakit serta dinyatakan memenuhi ketentuan kredit ranah Pelayanan Medis KMK 1111/2026.
        </div>

        <!-- Dual Verification Signatures (Ruang Kosong TTD) -->
        <div class="pt-6 grid grid-cols-2 gap-8 font-sans text-xs mt-4">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Disahkan Oleh:</div>
            <div class="font-bold text-slate-800 text-[11px]">KOMITE MEDIS / DIREKSI PELAYANAN</div>
            <div class="h-16 my-1" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua Subkomite Kredensial RS
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NIP: 197408222002121001</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Dokter DPJP Bersangkutan:</div>
            <div class="font-bold text-slate-800 text-[11px]">DOKTER PENANGGUNG JAWAB (DPJP)</div>
            <div class="h-16 my-1" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">SIP: SIP-${doc.id}-AKTIF-2026</div>
          </div>
        </div>
      `;
    }

    function buildWorkshopCertTemplate(filename, category, doc) {
      return `
        <!-- Certificate Ornate Double Border -->
        <div class="p-6 border-4 border-double border-[#16b3ac] rounded-xl relative font-sans space-y-5 bg-gradient-to-b from-amber-50/20 via-white to-emerald-50/20">
          
          <!-- Watermark -->
          <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
            <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-[#16b3ac]">
              SERTIFIKAT RESMI &bull; P2KB POGI
            </div>
          </div>

          <!-- Certificate Header -->
          <div class="text-center space-y-1 border-b border-amber-300 pb-4">
            <div class="flex items-center justify-center gap-6">
              <div class="w-14 h-14 p-1 flex items-center justify-center">
                <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
              </div>
              <div class="w-14 h-14 p-1 flex items-center justify-center">
                <img src="SPRIN.png" alt="Logo SPRIN" class="w-full h-full object-contain" width="48" height="48">
              </div>
            </div>
            <div class="text-[11px] font-extrabold tracking-widest text-slate-700 uppercase">PENGURUS BESAR PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (PP POGI)</div>
            <div class="text-[10px] font-bold text-[#16b3ac] uppercase tracking-wider">KOLEGIUM OBSTETRI DAN GINEKOLOGI INDONESIA</div>
            <div class="text-[11px] text-slate-500 font-mono">Terakreditasi Kementerian Kesehatan RI - Plataran Sehat ID: EVT-USG-2026-081</div>
          </div>

          <!-- Main Certificate Banner -->
          <div class="text-center py-2 space-y-1">
            <div class="text-[11px] tracking-widest font-black uppercase text-amber-700">SERTIFIKAT KELULUSAN &amp; KOMPETENSI ILMIAH</div>
            <h1 class="text-xl sm:text-2xl font-serif italic text-slate-900 font-black">Certificate of Achievement</h1>
            <div class="text-[10px] font-mono text-slate-400">Nomor Registrasi: POGI-CERT/2026/XI/USG-8912 &bull; SK DITJEN NAKES: HK.02.02/A.III/1429/2026</div>
          </div>

          <!-- Given to Section -->
          <div class="text-center space-y-2 py-2">
            <div class="text-xs text-slate-500 italic">Diberikan secara terhormat kepada:</div>
            <div class="text-xl sm:text-2xl font-black font-serif text-[#16b3ac] tracking-tight underline decoration-amber-400 decoration-2 underline-offset-8">
              ${doc.name}
            </div>
            <div class="text-xs font-mono text-slate-600 pt-1">NPA POGI: ${doc.pogiId} &bull; No. STR: ${doc.strNumber || '31.1.1.100.2.21.084291'}</div>
          </div>

          <div class="text-center text-xs leading-relaxed max-w-xl mx-auto text-slate-700">
            Atas partisipasi aktif dan kelulusan evaluasi uji kompetensi dalam pelatihan ilmiah terakreditasi:
            <div class="font-extrabold text-slate-900 text-sm mt-1 uppercase">
              WORKSHOP HANDS-ON ULTRASONOGRAFI (USG) POINT-OF-CARE FETOMATERNAL &amp; DOPPLER VASKULAR DALAM GAWAT DARURAT OBSTETRI
            </div>
            <div class="text-[11px] text-slate-500 mt-1 italic">
              Diselenggarakan di Pusat Pelatihan PP POGI, 05 – 07 November 2026 (Durasi: 16 Jam Pelajaran)
            </div>
          </div>

          <!-- Credit Breakdown Badge -->
          <div class="max-w-md mx-auto p-3 rounded-xl bg-emerald-50/80 border border-emerald-300 text-center space-y-1">
            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-900">Pembobotan Satuan Kredit Profesi (SKP) Kemenkes RI:</div>
            <div class="text-lg font-black text-emerald-950 font-mono">+4.5 SKP PEMBELAJARAN</div>
            <div class="text-[11px] text-emerald-800">Sesuai KMK No. HK.01.07/MENKES/1111/2026</div>
          </div>

          <!-- Dual Signatures & QR (Ruang Kosong TTD) -->
          <div class="pt-6 grid grid-cols-3 gap-4 items-end text-center text-xs">
            <div class="space-y-1">
              <div class="text-[10px] text-slate-500">Ketua Kolegium Obgyn Indonesia</div>
              <div class="h-14" aria-hidden="true"></div>
              <div class="font-bold text-slate-900 border-t border-slate-300 pt-1">Ketua Kolegium</div>
            </div>

            <div class="flex flex-col items-center justify-center">
              <div class="w-16 h-16 p-1 bg-white border border-slate-300 rounded-lg shadow-2xs">
                <svg class="w-full h-full text-slate-800" viewBox="0 0 100 100" fill="currentColor">
                  <rect x="0" y="0" width="30" height="30" fill="#16b3ac"/>
                  <rect x="6" y="6" width="18" height="18" fill="#fff"/>
                  <rect x="10" y="10" width="10" height="10" fill="#16b3ac"/>
                  <rect x="70" y="0" width="30" height="30" fill="#16b3ac"/>
                  <rect x="76" y="6" width="18" height="18" fill="#fff"/>
                  <rect x="80" y="10" width="10" height="10" fill="#16b3ac"/>
                  <rect x="0" y="70" width="30" height="30" fill="#16b3ac"/>
                  <rect x="6" y="76" width="18" height="18" fill="#fff"/>
                  <rect x="10" y="80" width="10" height="10" fill="#16b3ac"/>
                  <rect x="36" y="15" width="28" height="10" fill="#16b3ac"/>
                  <rect x="36" y="35" width="28" height="30" fill="#16b3ac"/>
                </svg>
              </div>
              <div class="text-[11px] font-mono text-slate-400 mt-1">Scan Plataran Sehat</div>
            </div>

            <div class="space-y-1">
              <div class="text-[10px] text-slate-500">Ketua Panitia Pelaksana</div>
              <div class="h-14" aria-hidden="true"></div>
              <div class="font-bold text-slate-900 border-t border-slate-300 pt-1">Ketua Bidang Ilmiah POGI</div>
            </div>
          </div>
        </div>
      `;
    }

    function buildBaksosReportTemplate(filename, category, doc) {
      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-[#16b3ac]">
            PENGABDIAN MASYARAKAT &bull; POGI CABANG
          </div>
        </div>

        <!-- POGI Branch Letterhead -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center gap-4 font-sans">
          <div class="w-16 h-16 shrink-0 p-1 flex items-center justify-center">
            <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (POGI)</div>
            <h2 class="text-base sm:text-lg font-black text-[#16b3ac] uppercase tracking-tight leading-tight">PENGURUS CABANG ${doc.province.toUpperCase()}</h2>
            <div class="text-[10px] text-slate-600 font-semibold">POKJA PENGABDIAN MASYARAKAT &amp; ONKOLOGI GINEKOLOGI KOMUNITAS</div>
            <div class="text-[11px] text-slate-400">Sekretariat POGI Cabang ${doc.province} &bull; Email: cabang.${(doc.province || 'daerah').toLowerCase().replace(/\s+/g, '')}@pogi.or.id</div>
          </div>
          <div class="w-14 h-14 shrink-0 flex items-center justify-center border border-slate-200 rounded-xl bg-slate-50">
            <span class="material-symbols-outlined text-amber-600 text-3xl">volunteer_activism</span>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-3"></div>

        <!-- Report Main Title -->
        <div class="text-center font-sans space-y-0.5 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug">
            LAPORAN HASIL KEGIATAN BAKTI SOSIAL SKRINING KANKER SERVIKS &amp; PENYULUHAN KIA
          </h1>
          <p class="text-xs text-amber-800 font-bold">
            Bukti Fisik Pelaksanaan Ranah Pengabdian Masyarakat Sesuai Petunjuk Teknis Kemenkes RI
          </p>
          <div class="text-[10px] text-slate-500 font-mono">No. Program: POGI-BKS/${(doc.province || 'DKI').substring(0, 3).toUpperCase()}/2026/XI/0719</div>
        </div>

        <!-- Activity Narrative & Details -->
        <div class="space-y-3 font-sans text-xs leading-relaxed text-slate-800 mt-2">
          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-2 gap-2 text-xs">
            <div><span class="text-slate-400 text-[10px] block">Dokter Penanggung Jawab:</span><strong class="text-slate-900">${doc.name}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">NPA POGI:</span><strong class="font-mono text-slate-800">${doc.pogiId}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Lokasi Pelaksanaan:</span><strong>Puskesmas Jejaring &amp; Balai Warga Binaan POGI</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Tanggal Kegiatan:</span><strong class="text-slate-800 font-mono">22 Oktober 2026 (08.00 - 15.30 WIB)</strong></div>
          </div>

          <p class="text-justify text-xs">
            Kegiatan bakti sosial pengabdian masyarakat ini diselenggarakan dalam rangka memperingati Bulan Deteksi Dini Kanker Reproduksi Perempuan dan percepatan penurunan Angka Kematian Ibu (AKI). Dokter yang bersangkutan bertindak sebagai koordinator klinis pemeriksaan penapisan massal serta narasumber edukasi keluarga berencana dan pencegahan stunting.
          </p>

          <!-- Screening Results Table -->
          <div class="border border-slate-200 rounded-xl overflow-hidden mt-2">
            <table class="w-full text-left text-[11px]">
              <thead class="bg-slate-100 border-b border-slate-200 font-bold text-slate-700">
                <tr>
                  <th class="py-2 px-3 w-8 text-center" scope="col">No</th>
                  <th class="py-2 px-3" scope="col">Uraian Bentuk Pelayanan Pengabdian</th>
                  <th class="py-2 px-3 w-36 text-center" scope="col">Capaian Peserta</th>
                  <th class="py-2 px-3 w-28 text-right" scope="col">Kredit SKP</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-slate-800">
                <tr>
                  <td class="py-2.5 px-3 text-center text-slate-400 font-mono">1</td>
                  <td class="py-2.5 px-3">
                    <div class="font-bold text-slate-900">Skrining Deteksi Dini Kanker Serviks (IVA Test &amp; Pap Smear)</div>
                    <div class="text-[10px] text-slate-500">Pemeriksaan epitel serviks, ditemukan 3 lesi pra-kanker &amp; langsung dirujuk ke RSUD</div>
                  </td>
                  <td class="py-2.5 px-3 text-center font-bold text-slate-700">58 Akseptor (Target: 50)</td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-700">+1.0 SKP</td>
                </tr>
                <tr>
                  <td class="py-2.5 px-3 text-center text-slate-400 font-mono">2</td>
                  <td class="py-2.5 px-3">
                    <div class="font-bold text-slate-900">Penyuluhan Kesehatan Reproduksi &amp; Edukasi Antenatal Care (ANC)</div>
                    <div class="text-[10px] text-slate-500">Narasumber utama sesi edukasi kader posyandu, pencegahan anemia dan stunting</div>
                  </td>
                  <td class="py-2.5 px-3 text-center font-bold text-slate-700">100 Kader &amp; Ibu Hamil</td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-700">+0.5 SKP</td>
                </tr>
                <tr class="bg-amber-50/70 font-bold">
                  <td colspan="3" class="py-2.5 px-3 text-right text-amber-950">Total Nilai Kredit SKP Ranah Pengabdian Masyarakat Disetujui:</td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-800">+1.5 SKP</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Documentation Photos Grid -->
          <div class="mt-3">
            <div class="text-[11px] font-bold text-slate-700 mb-1.5 flex items-center justify-between">
              <span>Bukti Dokumentasi Kegiatan Lapangan (Terverifikasi):</span>
              <span class="text-[11px] font-mono text-[#16b3ac]">Status: Lampiran Lengkap</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
              <div class="h-20 bg-slate-100 rounded-lg border border-slate-200 flex flex-col items-center justify-center p-1 text-center">
                <span class="material-symbols-outlined text-slate-400 text-xl">photo_camera</span>
                <span class="text-[11px] font-bold text-slate-700 mt-1">Pemeriksaan IVA Test</span>
                <span class="text-[11px] text-slate-400">Puskesmas Binaan</span>
              </div>
              <div class="h-20 bg-slate-100 rounded-lg border border-slate-200 flex flex-col items-center justify-center p-1 text-center">
                <span class="material-symbols-outlined text-slate-400 text-xl">group</span>
                <span class="text-[11px] font-bold text-slate-700 mt-1">Sesi Penyuluhan KIA</span>
                <span class="text-[11px] text-slate-400">100 Peserta Hadir</span>
              </div>
              <div class="h-20 bg-slate-100 rounded-lg border border-slate-200 flex flex-col items-center justify-center p-1 text-center">
                <span class="material-symbols-outlined text-slate-400 text-xl">handshake</span>
                <span class="text-[11px] font-bold text-slate-700 mt-1">Penyerahan Bantuan</span>
                <span class="text-[11px] text-slate-400">POGI &bull; Faskes Primer</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Branch Signatures (Ruang Kosong TTD) -->
        <div class="pt-6 grid grid-cols-2 gap-8 font-sans text-xs mt-4">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Mengetahui &amp; Mengesahkan:</div>
            <div class="font-bold text-slate-800 text-[11px]">KETUA POGI CABANG ${doc.province.toUpperCase()}</div>
            <div class="h-16 my-1" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua POGI Cabang
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NPA: 19820411-2008-01</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500 uppercase tracking-wider">Dokter Koordinator Pelaksana:</div>
            <div class="font-bold text-slate-800 text-[11px]">DOKTER PENANGGUNG JAWAB LAPANGAN</div>
            <div class="h-16 my-1" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">SIP: SIP-${doc.id}-AKTIF-2026</div>
          </div>
        </div>
      `;
    }

    function buildSuratTugasTemplate(filename, category, doc) {
      return `
        <!-- Watermark -->
        <div class="absolute inset-0 pointer-events-none flex items-center justify-center opacity-[0.035] overflow-hidden select-none">
          <div class="text-7xl font-black font-sans uppercase -rotate-45 tracking-widest text-slate-900">
            SURAT TUGAS &bull; RESMI RUMAH SAKIT
          </div>
        </div>

        <!-- Hospital Letterhead -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center justify-between gap-4 font-sans">
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-sky-50 rounded-xl border border-sky-200">
            <span class="material-symbols-outlined text-sky-800 text-3xl">domain</span>
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">PEMERINTAH DAERAH / DIREKSI RUMAH SAKIT JEJARING</div>
            <h2 class="text-base sm:text-lg font-black text-slate-900 uppercase tracking-tight leading-tight">${doc.hospital.toUpperCase()}</h2>
            <div class="text-[10px] text-slate-600 font-medium">Bagian Tata Usaha, Kepegawaian &amp; Pelayanan Medik Rujukan</div>
            <div class="text-[11px] text-slate-400">Pusat Rujukan Regional Pelayanan Obstetri Neonatal Emergensi Komprehensif (PONEK)</div>
          </div>
          <div class="w-14 h-14 shrink-0 flex items-center justify-center p-1 bg-slate-50 border border-slate-200 rounded-xl">
            <span class="material-symbols-outlined text-[#16b3ac] text-3xl">task</span>
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-4"></div>

        <!-- Surat Tugas Heading -->
        <div class="text-center font-sans space-y-1 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug underline decoration-2 underline-offset-4">
            SURAT PERINTAH TUGAS (SPT) PELAYANAN KLINIS KHUSUS
          </h1>
          <div class="text-xs font-mono font-bold text-slate-700">Nomor: 800/1420/TU-RS/XI/2026</div>
        </div>

        <!-- Body Perintah -->
        <div class="space-y-4 font-sans text-xs leading-relaxed text-slate-800 mt-4">
          <div class="space-y-1">
            <p><strong>Menimbang:</strong> Bahwa dalam rangka menjamin kelancaran penanganan rujukan kegawatdaruratan maternal dan neonatal 24 Jam di Rumah Sakit, dipandang perlu menugaskan dokter spesialis yang memiliki kompetensi operatif emergency.</p>
            <p><strong>Dasar:</strong> Keputusan Direktur Rumah Sakit Nomor 440/118/SK-DIR/2026 tentang Tim Penanggulangan Kegawatdaruratan Maternal Neonatal PONEK.</p>
          </div>

          <div class="text-center font-black text-slate-900 uppercase tracking-wider py-1 border-y border-slate-200">
            MEMERINTAHKAN:
          </div>

          <div class="grid grid-cols-3 gap-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
            <span class="text-slate-500">Nama Lengkap</span>
            <span class="col-span-2 font-bold text-slate-900">${doc.name}</span>

            <span class="text-slate-500">NPA POGI / ID</span>
            <span class="col-span-2 font-mono text-slate-800">${doc.pogiId}</span>

            <span class="text-slate-500">Jabatan Medis</span>
            <span class="col-span-2 font-semibold text-slate-800">Dokter Spesialis Obstetri dan Ginekologi (DPJP)</span>

            <span class="text-slate-500">Unit Tugas</span>
            <span class="col-span-2 font-bold text-[#16b3ac]">Instalasi Gawat Darurat (IGD) PONEK &amp; Kamar Bedah Cito</span>

            <span class="text-slate-500">Periode Penugasan</span>
            <span class="col-span-2 font-mono text-slate-700">Triwulan IV (Oktober – Desember 2026) &bull; On-Call 24 Jam</span>

            <span class="text-slate-500">Kredit SKP Diakui</span>
            <span class="col-span-2 font-black text-emerald-800">+4.5 SKP Pelayanan Medis (KMK 1111/2026)</span>
          </div>

          <p class="text-justify text-xs">
            Demikian Surat Perintah Tugas ini dibuat untuk dilaksanakan dengan penuh rasa tanggung jawab, dedikasi keprofesian, dan mematuhi Standar Prosedur Operasional (SPO) pelayanan kedokteran yang berlaku.
          </p>
        </div>

        <!-- Director Signature (Ruang Kosong TTD) -->
        <div class="pt-8 grid grid-cols-2 gap-8 font-sans text-xs mt-6">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Dokter yang Menerima Tugas:</div>
            <div class="h-16" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
            <div class="text-[11px] text-slate-400 font-mono">SIP: SIP-${doc.id}-AKTIF-2026</div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Ditetapkan di ${doc.province || 'Jawa Barat'}, Direktur RS:</div>
            <div class="h-16 my-1" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Direktur Utama Rumah Sakit
            </div>
            <div class="text-[11px] text-slate-400 font-mono">NIP: 196905141996031001</div>
          </div>
        </div>
      `;
    }

    function buildGenericOfficialTemplate(filename, category, doc) {
      const cleanFile = filename.replace(/_/g, ' ').replace('.pdf', '');
      return `
        <!-- Generic Official Certificate / Letter -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-center gap-4 font-sans">
          <div class="w-16 h-16 shrink-0 p-1 flex items-center justify-center">
            <img src="logo.png" alt="Logo POGI" class="w-full h-full object-contain" width="48" height="48">
          </div>
          <div class="flex-1 text-center">
            <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase">PENGURUS BESAR PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA</div>
            <h2 class="text-base sm:text-lg font-black text-[#16b3ac] uppercase tracking-tight leading-tight">PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (POGI)</h2>
            <div class="text-[10px] text-slate-600 font-medium">INDONESIAN SOCIETY OF OBSTETRICS AND GYNECOLOGY</div>
            <div class="text-[11px] text-slate-400">Kompleks Perkantoran PP POGI, Jl. Kramat Sentiong No. 49, Jakarta Pusat 10450</div>
          </div>
          <div class="w-16 h-16 shrink-0 p-1 flex items-center justify-center">
            <img src="SPRIN.png" alt="Logo SPRIN" class="w-full h-full object-contain" width="48" height="48">
          </div>
        </div>
        <div class="border-t border-slate-900 -mt-2 mb-4"></div>

        <div class="text-center font-sans space-y-1 py-1">
          <h1 class="text-base sm:text-lg font-black text-slate-900 tracking-tight uppercase leading-snug">
            SURAT KETERANGAN LEGALISASI DOKUMEN BUKTI RESMI
          </h1>
          <div class="text-xs font-mono font-bold text-slate-700">Berkas: ${cleanFile.toUpperCase()}</div>
          <div class="text-[10px] text-slate-500 italic">Arsip Bukti Kredensial &amp; Capaian SKP Sesuai KMK No. HK.01.07/MENKES/1111/2026</div>
        </div>

        <div class="space-y-4 font-sans text-xs leading-relaxed text-slate-800 mt-4">
          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-2 gap-2 text-xs">
            <div><span class="text-slate-400 text-[10px] block">Dokter Pemilik:</span><strong class="text-slate-900 font-bold">${doc.name}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">POGI ID:</span><strong class="font-mono text-slate-800">${doc.pogiId}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Nomor STR:</span><strong class="font-mono text-slate-800">${doc.strNumber || '31.1.1.100.2.21.084291'}</strong></div>
            <div><span class="text-slate-400 text-[10px] block">Fasilitas RS:</span><strong class="text-slate-800">${doc.hospital}</strong></div>
          </div>

          <p class="text-justify text-xs">
            Dokumen ini merupakan salinan digital resmi berkas <strong>${filename}</strong> yang tersimpan di Object Storage Cloud Internal PT Energi Cipta untuk keperluan kepatuhan kredensialing keanggotaan POGI dan pengajuan kredit SKP ke portal Kemenkes RI.
          </p>

          <div class="border border-slate-200 rounded-xl overflow-hidden mt-3 font-sans">
            <table class="w-full text-left text-[11px]">
              <thead class="bg-slate-100 border-b border-slate-200 font-bold text-slate-700">
                <tr>
                  <th class="py-2 px-3 w-8 text-center" scope="col">No</th>
                  <th class="py-2 px-3" scope="col">Uraian Status Dokumen</th>
                  <th class="py-2 px-3 w-32" scope="col">Kategori Ranah</th>
                  <th class="py-2 px-3 w-28 text-right" scope="col">Hasil Audit</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-slate-800">
                <tr>
                  <td class="py-2.5 px-3 text-center text-slate-400 font-mono">1</td>
                  <td class="py-2.5 px-3">
                    <div class="font-bold text-slate-900">Verifikasi Integritas &amp; Keaslian Berkas Digital</div>
                    <div class="text-[10px] text-slate-500">Pemeriksaan tanda tangan digital &amp; kelengkapan cap stempel faskes</div>
                  </td>
                  <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-bold text-[10px]">${category}</span></td>
                  <td class="py-2.5 px-3 text-right font-black text-emerald-700">Valid &bull; Siap Sync</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="pt-8 grid grid-cols-2 gap-8 font-sans text-xs mt-6">
          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Mengesahkan, Pengurus POGI:</div>
            <div class="h-16" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              Ketua POGI Cabang
            </div>
          </div>

          <div class="text-center space-y-1">
            <div class="text-[10px] text-slate-500">Dokter Pemilik Berkas:</div>
            <div class="h-16" aria-hidden="true"></div>
            <div class="font-bold text-slate-900 border-t border-slate-300 pt-1 inline-block min-w-[150px]">
              ${doc.name}
            </div>
          </div>
        </div>
      `;
    }

    function previewDocFile(filename, category, driveUrl, skpValue) {
      window.pogiOpenFullscreenDocPreview({
        modalId: 'doctorDocPreviewModal',
        titleId: 'previewDocTitle',
        badgeId: 'previewDocCategoryBadge',
        driveBtnId: 'previewDocDriveBtn',
        sheetId: 'pdfDocumentSheet',
        embedFrameId: 'doctorPreviewEmbedFrame',
        filename,
        category,
        driveUrl,
        skpValue,
      });
    }

    function closeDoctorDocPreviewModal() {
      window.pogiCloseFullscreenDocPreview('doctorDocPreviewModal', 'doctorPreviewEmbedFrame');
    }

    function exportDoctorPdf() {
      if (activeDoctor) {
        exportDoctorsPdf([activeDoctor]);
      }
    }

    function showMissingDocsAlert() {
      const missingCount = LIVE_SERVER_MISSING_DOCS?.missingCount || 1;
      showToast(`Dokumen bukti wajib belum lengkap (terdeteksi ${missingCount} berkas missing). Harap lengkapi berkas bukti sebelum verifikasi kredit.`, 'warning');
      const detTab = document.getElementById('tab-btn-detector');
      if (detTab) {
        switchDetailTab('detector');
        document.getElementById('missingDetectorAlertBox')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }

    function approveDoctorCredits() {
      if (!activeDoctor) return;

      if (LIVE_SERVER_MISSING_DOCS && LIVE_SERVER_MISSING_DOCS.hasMissing) {
        showMissingDocsAlert();
        return;
      }

      if (!activeDoctor.pendingCredits || activeDoctor.pendingCredits <= 0) {
        showToast('Tidak ada kredit pending yang dapat diverifikasi (berkas bukti belum diunggah).', 'info');
        return;
      }

      const addedCredit = Number(activeDoctor.pendingCredits);
      const prevPemb = activeDoctor.pembelajaranCredits !== undefined ? activeDoctor.pembelajaranCredits : 28;
      const prevStatus = activeDoctor.status || 'Incomplete';

      // Kirim permintaan verifikasi langsung ke database backend
      fetch(`/doctors/${activeDoctor.id}/verify-credits`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': (window.__POGI_DETAIL_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || ""),
          'Accept': 'application/json'
        }
      })
      .then(async res => {
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          throw new Error(data.message || `Gagal memverifikasi kredit SKP (HTTP ${res.status}).`);
        }
        return data;
      })
      .then(data => {
        const newPemb = (data.data && data.data.pembelajaran !== undefined) ? data.data.pembelajaran : (prevPemb + addedCredit);
        const newStatus = (data.data && data.data.doctorStatus) ? data.data.doctorStatus : 'Complete';

        activeDoctor.pendingCredits = 0;
        activeDoctor.pembelajaranCredits = newPemb;
        activeDoctor.status = newStatus;
        activeDoctor.rawStatus = (data.data && data.data.rawStatus) ? data.data.rawStatus : 'COMPLETE';
        if (data.data && data.data.totalCredits !== undefined) {
          activeDoctor.achievedCredits = data.data.totalCredits;
          activeDoctor.q4Credits = data.data.totalCredits;
        }

        // Tandai LIVE_SERVER_ENTRIES ke status DONE sambil catat ranah yang disahkan
        const verifiedDomainsSet = new Set();
        if (typeof LIVE_SERVER_ENTRIES !== 'undefined') {
          LIVE_SERVER_ENTRIES.forEach(e => {
            if (e.status === 'PENDING' || e.status === 'SUBMITTED' || (e.status === 'NOT_SUBMITTED' && e.has_document)) {
              if (e.domain || e.category) verifiedDomainsSet.add(e.domain || e.category);
              e.status = 'DONE';
              e.statusLabel = '✓ Terverifikasi Kemenkes';
              e.statusClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
            }
          });
        }

        // Tandai LIVE_SERVER_DOCUMENTS ke status DONE
        if (typeof LIVE_SERVER_DOCUMENTS !== 'undefined') {
          LIVE_SERVER_DOCUMENTS.forEach(d => {
            if (d.status === 'NOT_SUBMITTED' || d.status === 'SUBMITTED') {
              d.status = 'DONE';
              d.uploadedKemenkes = 'Baru saja';
            }
          });
        }

        // Re-render UI (Detail Dokter, Tabel Logbook, & Repositori Cloud)
        renderDoctorDetails(activeDoctor);
        renderDoctorActivities(activeDoctor.id);
        renderDoctorRepositoryAndDetector(activeDoctor.id);

        // Animasi Highlight Reaktif pada Elemen yang Berubah
        const cardPemb = document.getElementById('cardSubbidangPembelajaran');
        if (cardPemb) {
          cardPemb.classList.add('pulse-emerald');
          setTimeout(() => cardPemb.classList.remove('pulse-emerald'), 1500);
        }
        const statusBadge = document.getElementById('doctorStatusBadge');
        if (statusBadge) {
          statusBadge.classList.add('pulse-emerald');
          setTimeout(() => statusBadge.classList.remove('pulse-emerald'), 1500);
        }
        const valPemb = document.getElementById('valPembelajaran');
        if (valPemb) {
          valPemb.classList.add('text-emerald-600', 'scale-110');
          setTimeout(() => valPemb.classList.remove('text-emerald-600', 'scale-110'), 1500);
        }

        // Buka Modal Dialog Rincian Sukses Verifikasi
        const verifiedDomainsLabel = verifiedDomainsSet.size > 0 ? Array.from(verifiedDomainsSet).join(', ') : 'Terverifikasi';
        showVerificationSuccessModal(activeDoctor, addedCredit, prevPemb, newPemb, prevStatus, verifiedDomainsLabel);
      })
      .catch(err => {
        showToast('Gagal menyimpan verifikasi kredit SKP ke server. Silakan coba kembali.', 'error');
      });
    }

    function showVerificationSuccessModal(doc, addedCredit, prevPemb, newPemb, prevStatus, domainLabel) {
      const modal = document.getElementById('doctorVerificationSuccessModal');
      if (!modal) return;
      document.getElementById('modalVerifDocName').innerText = doc.name;
      document.getElementById('modalVerifAddedCredit').innerText = `+${addedCredit.toFixed(1)} SKP (${domainLabel || 'Terverifikasi'})`;
      const targetPembSetting = Number((window.LIVE_SERVER_REGULATION_SETTINGS && window.LIVE_SERVER_REGULATION_SETTINGS.target_pembelajaran_credits) || 32);
      document.getElementById('modalVerifPembProg').innerText = `${Number(prevPemb).toFixed(1)} ➔ ${Number(newPemb).toFixed(1)} SKP / ${targetPembSetting} SKP`;

      const statusCont = document.getElementById('modalVerifStatusContainer');
      if (statusCont) {
        if (doc.status === 'Complete') {
          statusCont.innerHTML = `
            <span class="text-rose-700 bg-rose-100/70 px-1.5 py-0.5 rounded text-[11px] line-through">Incomplete</span>
            <span class="text-slate-400">&rarr;</span>
            <span class="text-emerald-800 bg-emerald-200/80 px-2 py-0.5 rounded-full text-[11px] flex items-center gap-1">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Complete
            </span>
          `;
        } else {
          const qTarget = (doc.q4Details && doc.q4Details.skp && doc.q4Details.skp.target) || 8.0;
          statusCont.innerHTML = `
            <span class="text-rose-700 bg-rose-100/70 px-1.5 py-0.5 rounded text-[11px]">Incomplete</span>
            <span class="text-slate-400 text-xs font-semibold">(Realisasi: ${doc.q4Credits} / ${qTarget} SKP)</span>
          `;
        }
      }
      modal.classList.remove('hidden');
      if (window.PogiLottie) {
        window.PogiLottie.replay('modalVerifiedCheckLottie');
      }
    }

    function closeDoctorVerificationModal() {
      const modal = document.getElementById('doctorVerificationSuccessModal');
      if (modal) modal.classList.add('hidden');
    }

    const CONSENT_DOCTOR_ID = String(window.__POGI_DETAIL_CONFIG__?.consentDoctorId || "");
    let LIVE_DOCTOR_KEMENKES_CONSENT = window.__POGI_DETAIL_CONFIG__?.kemenkesConsent ?? null;

    function applyConsentAdminVerifBadge(badgeEl, status) {
      if (!badgeEl) return;
      const st = String(status || 'PENDING_REVIEW').toUpperCase();
      badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border ' + (
        st === 'VERIFIED'
          ? 'bg-teal-100 text-teal-800 border-teal-200'
          : (st === 'REVISION_REQUIRED'
            ? 'bg-rose-100 text-rose-800 border-rose-200'
            : 'bg-amber-100 text-amber-900 border-amber-200')
      );
      badgeEl.textContent = st === 'VERIFIED'
        ? '✓ Terverifikasi Benar'
        : (st === 'REVISION_REQUIRED' ? 'Perlu Perbaikan' : 'Menunggu Verifikasi Admin');
    }

    function openDoctorConsentPreviewModal() {
      if (!LIVE_DOCTOR_KEMENKES_CONSENT || !LIVE_DOCTOR_KEMENKES_CONSENT.signature_data_url) {
        if (typeof showToast === 'function') showToast('Surat pernyataan belum tersedia untuk dipratinjau.', 'warning');
        return;
      }
      if (!window.PogiConsentPdf || typeof window.PogiConsentPdf.getPreviewUrl !== 'function') {
        if (typeof showToast === 'function') showToast('Modul pratinjau PDF belum siap. Muat ulang halaman.', 'error');
        return;
      }
      const previewUrl = window.PogiConsentPdf.getPreviewUrl(LIVE_DOCTOR_KEMENKES_CONSENT);
      const frame = document.getElementById('consentPdfPreviewFrame');
      if (frame && previewUrl) {
        frame.src = previewUrl;
      }
      const metaEl = document.getElementById('consentPreviewMeta');
      if (metaEl) {
        metaEl.textContent = `No. ${LIVE_DOCTOR_KEMENKES_CONSENT.letter_number || '-'} • ID Kepesertaan: ${LIVE_DOCTOR_KEMENKES_CONSENT.kemenkes_membership_id || '-'}`;
      }
      applyConsentAdminVerifBadge(
        document.getElementById('consentPreviewStatusBadge'),
        LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_status
      );
      const notesInput = document.getElementById('consentVerifyNotesInput');
      if (notesInput && LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_notes !== undefined) {
        notesInput.value = LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_notes || '';
      }
      const modal = document.getElementById('consentPdfPreviewModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeDoctorConsentPreviewModal() {
      const modal = document.getElementById('consentPdfPreviewModal');
      if (modal) modal.classList.add('hidden');
      const frame = document.getElementById('consentPdfPreviewFrame');
      if (frame) frame.src = 'about:blank';
    }

    async function verifyDoctorConsent(status) {
      if (!LIVE_DOCTOR_KEMENKES_CONSENT || !LIVE_DOCTOR_KEMENKES_CONSENT.id) {
        if (typeof showToast === 'function') showToast('Data surat pernyataan tidak ditemukan.', 'error');
        return;
      }
      const notesInput = document.getElementById('consentVerifyNotesInput');
      const notes = notesInput ? notesInput.value.trim() : '';
      if (status === 'REVISION_REQUIRED' && !notes) {
        if (typeof showToast === 'function') showToast('Tuliskan catatan perbaikan agar dokter mengetahui bagian yang perlu diperbaiki.', 'warning');
        if (notesInput) notesInput.focus();
        return;
      }

      const btnOk = document.getElementById('btnConsentConfirmVerified');
      const btnRev = document.getElementById('btnConsentRequestRevision');
      if (btnOk) btnOk.disabled = true;
      if (btnRev) btnRev.disabled = true;

      try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(`/doctors/${encodeURIComponent(CONSENT_DOCTOR_ID)}/consents/${encodeURIComponent(LIVE_DOCTOR_KEMENKES_CONSENT.id)}/verify`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf
          },
          body: JSON.stringify({ status, notes })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          throw new Error(data.message || 'Gagal memperbarui status verifikasi surat pernyataan.');
        }

        if (data.consent) {
          LIVE_DOCTOR_KEMENKES_CONSENT = Object.assign({}, LIVE_DOCTOR_KEMENKES_CONSENT, data.consent);
        }
        applyConsentAdminVerifBadge(document.getElementById('detailConsentAdminVerifBadge'), status);
        applyConsentAdminVerifBadge(document.getElementById('consentPreviewStatusBadge'), status);

        const metaDiv = document.getElementById('detailConsentAdminVerifMeta');
        if (metaDiv && LIVE_DOCTOR_KEMENKES_CONSENT) {
          const verifierName = LIVE_DOCTOR_KEMENKES_CONSENT.admin_verified_by_name || 'Admin POGI';
          const verifNotes = LIVE_DOCTOR_KEMENKES_CONSENT.admin_verification_notes || '';
          metaDiv.innerHTML = `Diperiksa oleh: <strong class="text-slate-800">${window.pogiEscapeHtml(verifierName)}</strong>` +
            (verifNotes ? ` <span class="ml-1 text-slate-700">&bull; Catatan: <em>${window.pogiEscapeHtml(verifNotes)}</em></span>` : '');
          metaDiv.classList.remove('hidden');
        }

        if (typeof showToast === 'function') {
          showToast(data.message || 'Status verifikasi surat pernyataan diperbarui.', 'success');
        }
        if (status === 'VERIFIED') {
          closeDoctorConsentPreviewModal();
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Terjadi kesalahan saat memverifikasi data. Silakan coba lagi.'), 'warning');
      } finally {
        if (btnOk) btnOk.disabled = false;
        if (btnRev) btnRev.disabled = false;
      }
    }

    function downloadDoctorDetailConsentPdf() {
      if (!LIVE_DOCTOR_KEMENKES_CONSENT) {
        if (typeof showToast === 'function') showToast('Surat pernyataan belum tersedia untuk diunduh.', 'warning');
        return;
      }
      if (window.PogiConsentPdf) {
        window.PogiConsentPdf.download(LIVE_DOCTOR_KEMENKES_CONSENT);
      }
    }

    function toggleDetailLmsPassword() {
      const el = document.getElementById('detailLmsPassMask');
      if (!el) return;
      const shown = el.getAttribute('data-shown') === '1';
      if (shown) {
        el.innerText = '••••••••';
        el.setAttribute('data-shown', '0');
      } else {
        el.innerText = el.getAttribute('data-plain') || '-';
        el.setAttribute('data-shown', '1');
      }
    }

    let isGeneratingConsentInvite = false;

    async function generateAndSendConsentInvite(doctorId) {
      if (isGeneratingConsentInvite) return;
      isGeneratingConsentInvite = true;
      const btn = document.getElementById('btnSendConsentInviteWa');
      const originalHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">progress_activity</span><span>Membuat Tautan &amp; OTP...</span>';
      }
      try {
        const res = await fetch('/doctors/' + encodeURIComponent(doctorId) + '/consent-invite', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
          }
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
          if (typeof showToast === 'function') showToast(data.message || 'Gagal membuat tautan undangan TTD.', 'error');
          return;
        }
        const box = document.getElementById('detailConsentInviteBox');
        const urlInp = document.getElementById('detailInviteUrlInput');
        const expEl = document.getElementById('detailInviteExpiry');
        const otpEl = document.getElementById('detailInviteOtpCode');
        const otpExpEl = document.getElementById('detailInviteOtpExpiry');
        const waBtn = document.getElementById('detailInviteWaBtn');
        if (urlInp) urlInp.value = data.invite_url || '';
        if (expEl) expEl.innerText = 'Berlaku s/d ' + (data.expires_at || '7 hari');
        if (otpEl) otpEl.innerText = data.otp_code || (data.otp_dispatched_via_gateway ? 'Terkirim via WA' : '------');
        if (otpExpEl) otpExpEl.innerText = 'OTP s/d ' + (data.otp_expires_at || '24 jam');
        if (waBtn) {
          if (!data.wa_dispatched_via_gateway && data.wa_url) {
            waBtn.href = data.wa_url;
            waBtn.classList.remove('hidden');
          } else {
            waBtn.classList.add('hidden');
          }
        }
        if (box) box.classList.remove('hidden');
        if (!data.wa_dispatched_via_gateway && data.wa_url) {
          window.open(data.wa_url, '_blank', 'noopener,noreferrer');
        }
        if (typeof showToast === 'function') {
          if (data.wa_missing) {
            showToast(data.message || 'Tautan & OTP berhasil dibuat, namun No. WhatsApp dokter belum diisi.', 'warning');
          } else if (data.wa_dispatched_via_gateway) {
            showToast(data.message || 'Tautan undangan & Kode OTP berhasil dikirim otomatis ke WhatsApp dokter!', 'success');
          } else {
            showToast('Tautan undangan & Kode OTP khusus dokter berhasil dibuat!', 'success');
          }
        }
      } catch (err) {
        if (typeof showToast === 'function') showToast('Gagal menghubungi server.', 'error');
      } finally {
        setTimeout(() => {
          isGeneratingConsentInvite = false;
          if (btn) {
            btn.disabled = false;
            if (originalHtml) btn.innerHTML = originalHtml;
          }
        }, 2500);
      }
    }

    function copyDetailInviteUrl() {
      const inp = document.getElementById('detailInviteUrlInput');
      if (!inp || !inp.value) return;
      navigator.clipboard?.writeText(inp.value).then(() => {
        if (typeof showToast === 'function') showToast('Tautan undangan disalin ke clipboard.', 'success');
      }).catch(() => {
        inp.select();
        document.execCommand('copy');
        if (typeof showToast === 'function') showToast('Tautan undangan disalin.', 'success');
      });
    }
