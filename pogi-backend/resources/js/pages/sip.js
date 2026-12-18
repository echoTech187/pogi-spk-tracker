
function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getCsrfToken() {
  const el = document.querySelector('meta[name="csrf-token"]');
  return el ? el.getAttribute('content') : '';
}

function switchSipTab(tab) {
  const isApps = tab === 'applications';
  document.getElementById('sipTabApplications').classList.toggle('hidden', !isApps);
  document.getElementById('sipTabPriority').classList.toggle('hidden', isApps);

  const btnA = document.getElementById('tabBtnApps');
  const btnP = document.getElementById('tabBtnPriority');
  btnA.className = isApps
    ? 'px-2 sm:px-3 py-2.5 border-b-2 border-[#16b3ac] text-[#0f766e] transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-extrabold'
    : 'px-2 sm:px-3 py-2.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-semibold';
  btnP.className = !isApps
    ? 'px-2 sm:px-3 py-2.5 border-b-2 border-[#16b3ac] text-[#0f766e] transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-extrabold'
    : 'px-2 sm:px-3 py-2.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition flex flex-col sm:flex-row items-center justify-center gap-0.5 sm:gap-1.5 cursor-pointer font-semibold';
}

function filterByStage(stage) {
  switchSipTab('applications');
  document.getElementById('sipStageFilter').value = stage;
  document.querySelectorAll('.stage-pipeline-card').forEach(btn => {
    const active = btn.getAttribute('data-stage-card') === stage;
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-[#16b3ac]', active);
    btn.classList.toggle('bg-emerald-50/70', active);
  });
  renderSipTable();
}

function getFilteredApps() {
  const q = (document.getElementById('sipSearchInput')?.value || '').trim().toLowerCase();
  const stage = document.getElementById('sipStageFilter')?.value || 'ALL';
  const type = document.getElementById('sipTypeFilter')?.value || 'ALL';
  const branch = document.getElementById('sipBranchFilter')?.value || 'ALL';

  return SIP_APPS.filter(a => {
    if (stage !== 'ALL' && a.stage !== stage) return false;
    if (type !== 'ALL' && a.application_type !== type) return false;
    if (branch !== 'ALL' && String(a.branch_id || '') !== String(branch)) return false;
    if (q) {
      const hay = `${a.application_code} ${a.doctor_name} ${a.branch} ${a.facility_name} ${a.recommendation_letter_number || ''} ${a.dinkes_submission_number || ''} ${a.issued_sip_number || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function renderSipTable() {
  const tbody = document.getElementById('sipTableBody');
  const mobileWrap = document.getElementById('sipMobileCards');
  const rows = getFilteredApps();

  if (rows.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" class="py-10 px-4 text-center text-slate-400">
          <div class="font-bold text-xs text-slate-600">Tidak ada permohonan SIP sesuai filter</div>
          <div class="text-[11px] mt-1">Ubah filter pencarian atau klik "Ajukan Pengurusan SIP" untuk menambah data baru.</div>
        </td>
      </tr>
    `;
    if (mobileWrap) {
      mobileWrap.innerHTML = `
        <div class="p-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 text-center text-xs text-slate-500">
          Tidak ada permohonan SIP sesuai filter.
        </div>
      `;
    }
    return;
  }

  tbody.innerHTML = rows.map(a => {
    const meta = STAGE_META[a.stage] || STAGE_META.PENGAJUAN;
    const skpOk = a.skp_verified || a.skp_status === 'COMPLETE';
    const docNums = [
      a.recommendation_letter_number ? `Rek: ${escapeHtml(a.recommendation_letter_number)}` : '',
      a.dinkes_submission_number ? `PTSP: ${escapeHtml(a.dinkes_submission_number)}` : '',
      a.issued_sip_number ? `SIP: ${escapeHtml(a.issued_sip_number)}` : '',
    ].filter(Boolean).join('<br>') || '<span class="text-slate-400">Menunggu Verifikasi</span>';

    const recBtn = (a.recommendation_letter_number && a.stage !== 'REVISI_DITOLAK' && a.stage !== 'DIBATALKAN')
      ? `<button type="button" onclick="exportSuratRekomendasiPdf('${escapeHtml(a.id)}')" class="h-[34px] px-3 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-bold text-[11px] transition cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap" title="Cetak Surat Rekomendasi POGI (PDF)"><span class="material-symbols-outlined text-[15px] leading-none" aria-hidden="true">description</span><span>Surat Rek.</span></button>`
      : '';
    const actionBtn = CAN_MANAGE_SIP
      ? `<div class="inline-flex items-center justify-end gap-1.5">${recBtn}<button type="button" onclick="openAdvanceSipModal('${escapeHtml(a.id)}')" class="h-[34px] px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#16b3ac] border border-emerald-200 font-bold text-[11px] transition cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap">Proses Tahap</button></div>`
      : `<div class="inline-flex items-center justify-end gap-1.5">${recBtn}<a href="/doctor-detail?id=${encodeURIComponent(a.doctor_id)}" class="h-[34px] px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap">Detail SKP</a></div>`;

    return `
      <tr class="hover:bg-slate-50/70 transition align-top">
        <td class="py-3 px-3 whitespace-nowrap">
          <a href="/sip/${encodeURIComponent(a.id)}" class="font-mono font-extrabold text-[#0f766e] hover:text-[#16b3ac] hover:underline transition">${escapeHtml(a.application_code)}</a>
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mt-0.5">${escapeHtml(a.application_type)}</div>
          <div class="text-[10px] text-slate-400 mt-0.5">Diajukan ${escapeHtml(a.submitted_at)}</div>
        </td>
        <td class="py-3 px-3">
          <a href="/doctor-detail?id=${encodeURIComponent(a.doctor_id)}" class="font-bold text-slate-900 hover:text-[#16b3ac] transition">${escapeHtml(a.doctor_name)}</a>
          <div class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(a.branch)} &bull; ${escapeHtml(a.facility_name)}</div>
        </td>
        <td class="py-3 px-3">
          <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap ${skpOk ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'}">
            ${skpOk ? 'SKP Memenuhi' : 'Perlu Cek SKP'} (${Number(a.total_skp).toFixed(1)})
          </div>
          <div class="text-[10px] text-slate-500 mt-1">${a.documents_complete ? 'Berkas Fisik Lengkap' : 'Berkas Sedang Dicek'}</div>
        </td>
        <td class="py-3 px-3">
          <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border whitespace-nowrap ${meta.badge}">
            ${meta.step > 0 ? `Tahap ${meta.step}/5: ` : ''}${escapeHtml(meta.short)}
          </span>
          <div class="text-[10px] text-slate-400 mt-1 max-w-[240px] line-clamp-2 leading-snug" title="${escapeHtml(a.notes || '')}">${escapeHtml(a.notes || '-')}</div>
        </td>
        <td class="py-3 px-3 font-mono text-[11px] text-slate-700">${docNums}</td>
        <td class="py-3 px-3 text-right whitespace-nowrap">${actionBtn}</td>
      </tr>
    `;
  }).join('');

  if (mobileWrap) {
    mobileWrap.innerHTML = rows.map(a => {
      const meta = STAGE_META[a.stage] || STAGE_META.PENGAJUAN;
      const skpOk = a.skp_verified || a.skp_status === 'COMPLETE';
      const recBtn = (a.recommendation_letter_number && a.stage !== 'REVISI_DITOLAK' && a.stage !== 'DIBATALKAN')
        ? `<button type="button" onclick="exportSuratRekomendasiPdf('${escapeHtml(a.id)}')" class="flex-1 py-2 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 font-bold text-xs cursor-pointer">Cetak Surat Rek.</button>`
        : '';
      const mainBtn = CAN_MANAGE_SIP
        ? `<button type="button" onclick="openAdvanceSipModal('${escapeHtml(a.id)}')" class="flex-1 py-2 rounded-xl bg-[#16b3ac] text-white font-bold text-xs cursor-pointer">Proses Tahap SIP</button>`
        : `<a href="/doctor-detail?id=${encodeURIComponent(a.doctor_id)}" class="flex-1 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs text-center">Detail SKP Dokter</a>`;
      const actionBtn = `<div class="flex items-center gap-2">${recBtn}${mainBtn}</div>`;

      return `
        <div class="p-4 rounded-2xl border border-slate-200/90 bg-white space-y-2.5 text-xs">
          <div class="flex items-center justify-between gap-2 flex-wrap">
            <a href="/sip/${encodeURIComponent(a.id)}" class="font-mono font-extrabold text-[#0f766e] hover:underline text-xs">${escapeHtml(a.application_code)}</a>
            <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold border whitespace-nowrap ${meta.badge}">
              ${meta.step > 0 ? `T${meta.step}/5: ` : ''}${escapeHtml(meta.short)}
            </span>
          </div>
          <div class="min-w-0 space-y-0.5">
            <a href="/doctor-detail?id=${encodeURIComponent(a.doctor_id)}" class="font-bold text-slate-900 hover:text-[#16b3ac] text-sm block break-words leading-snug">${escapeHtml(a.doctor_name)}</a>
            <div class="text-[11px] text-slate-500 break-words leading-snug">${escapeHtml(a.branch)} &bull; ${escapeHtml(a.facility_name)}</div>
          </div>
          <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
            <span class="px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-700">${escapeHtml(a.application_type)}</span>
            <span class="px-2 py-0.5 rounded-full font-bold border whitespace-nowrap ${skpOk ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'}">
              ${skpOk ? 'SKP Memenuhi' : 'Perlu Cek SKP'} (${Number(a.total_skp).toFixed(1)})
            </span>
          </div>
          <div class="text-[11px] text-slate-500 break-words leading-relaxed">${escapeHtml(a.notes || '-')}</div>
          ${actionBtn}
        </div>
      `;
    }).join('');
  }
}

function renderPriorityTable() {
  const tbody = document.getElementById('priorityTableBody');
  const mobileWrap = document.getElementById('priorityMobileCards');
  const q = (document.getElementById('prioritySearchInput')?.value || '').trim().toLowerCase();
  const rows = PRIORITY_DOCS.filter(d => !q || `${d.name} ${d.branch} ${d.institution} ${d.sip_number}`.toLowerCase().includes(q));

  if (rows.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="6" class="py-10 px-4 text-center text-slate-400">Seluruh masa berlaku SIP dokter dalam cakupan dalam kondisi aktif (&gt; 6 bulan).</td>
      </tr>
    `;
    if (mobileWrap) {
      mobileWrap.innerHTML = `
        <div class="p-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 text-center text-xs text-slate-500">
          Seluruh masa berlaku SIP dokter aktif (&gt; 6 bulan).
        </div>
      `;
    }
    return;
  }

  tbody.innerHTML = rows.map(d => {
    const isExpired = d.sip_status === 'EXPIRED';
    const badge = isExpired
      ? `<span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-black">EXPIRED / BELUM ADA</span>`
      : `<span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black">SISA ${d.days_left} HARI</span>`;

    const slotBadge = d.target_practice_sip_id
      ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[9px] font-bold">${escapeHtml(d.slot_label || 'SIP Tambahan')}</span>`
      : `<span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-bold">SIP Utama</span>`;
    const action = CAN_CREATE_SIP
      ? `<button type="button" onclick="openCreateSipModal('${escapeHtml(d.id)}', '${escapeHtml(d.target_practice_sip_id || 'PRIMARY')}')" class="px-3 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white font-bold text-[11px] transition cursor-pointer">Ajukan Perpanjangan</button>`
      : `<a href="/doctor-detail?id=${encodeURIComponent(d.id)}" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-bold text-[11px]">Lihat Profil</a>`;

    return `
      <tr class="hover:bg-slate-50/70 transition">
        <td class="py-3 px-4 font-bold text-slate-900">
          <a href="/doctor-detail?id=${encodeURIComponent(d.id)}" class="hover:text-[#16b3ac]">${escapeHtml(d.name)}</a>
          ${slotBadge}
          <div class="text-[10px] text-slate-400 font-mono">NPA: ${escapeHtml(d.npa_pogi)}</div>
        </td>
        <td class="py-3 px-4 text-slate-600">
          <div class="font-semibold text-slate-800">${escapeHtml(d.branch)}</div>
          <div class="text-[11px] text-slate-500">${escapeHtml(d.institution)}</div>
        </td>
        <td class="py-3 px-4 font-mono text-slate-700">${escapeHtml(d.sip_number)}</td>
        <td class="py-3 px-4">
          <div class="font-mono font-bold text-slate-800">${escapeHtml(d.sip_expiry_label)}</div>
          <div class="mt-1">${badge}</div>
        </td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${d.skp_status === 'COMPLETE' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200'}">
            ${escapeHtml(d.skp_status)} (${Number(d.total_skp).toFixed(1)} SKP)
          </span>
        </td>
        <td class="py-3 px-4 text-right whitespace-nowrap">${action}</td>
      </tr>
    `;
  }).join('');

  if (mobileWrap) {
    mobileWrap.innerHTML = rows.map(d => {
      const isExpired = d.sip_status === 'EXPIRED';
      const badge = isExpired
        ? `<span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-black">EXPIRED / BELUM ADA</span>`
        : `<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black">SISA ${d.days_left} HARI</span>`;
      const action = CAN_CREATE_SIP
        ? `<button type="button" onclick="openCreateSipModal('${escapeHtml(d.id)}', '${escapeHtml(d.target_practice_sip_id || 'PRIMARY')}')" class="w-full py-2 rounded-xl bg-[#16b3ac] text-white font-bold text-xs cursor-pointer">Ajukan Perpanjangan</button>`
        : `<a href="/doctor-detail?id=${encodeURIComponent(d.id)}" class="block w-full py-2 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs text-center">Lihat Profil</a>`;

      return `
        <div class="p-4 rounded-2xl border border-slate-200/90 bg-white space-y-2.5 text-xs">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <a href="/doctor-detail?id=${encodeURIComponent(d.id)}" class="font-bold text-slate-900 hover:text-[#16b3ac] block break-words leading-snug">${escapeHtml(d.name)}</a>
              <div class="text-[11px] text-slate-500">${escapeHtml(d.slot_label || 'SIP Utama')} &bull; ${escapeHtml(d.branch)} &bull; ${escapeHtml(d.institution)}</div>
            </div>
            ${badge}
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
            <span class="font-mono">SIP: ${escapeHtml(d.sip_number)}</span>
            <span class="font-mono font-bold">${escapeHtml(d.sip_expiry_label)}</span>
          </div>
          ${action}
        </div>
      `;
    }).join('');
  }
}

function openCreateSipModal(preselectDoctorId = '', preselectTargetSip = 'PRIMARY') {
  const modal = document.getElementById('createSipModal');
  const select = document.getElementById('createSipDoctorId');
  const instSelect = document.getElementById('createSipInstitutionId');
  const facInput = document.getElementById('createSipFacility');
  if (instSelect) instSelect.value = '';
  if (facInput) facInput.value = '';
  if (preselectDoctorId) {
    select.value = preselectDoctorId;
    document.getElementById('createSipType').value = 'PERPANJANGAN';
  }
  onCreateDoctorChange(preselectTargetSip);
  modal.classList.remove('hidden');
}

function closeCreateSipModal() {
  document.getElementById('createSipModal').classList.add('hidden');
}

function onCreateDoctorChange(preferredTarget = 'PRIMARY') {
  const select = document.getElementById('createSipDoctorId');
  const opt = select.options[select.selectedIndex];
  const facInput = document.getElementById('createSipFacility');
  const targetSel = document.getElementById('createSipTargetSip');
  const hint = document.getElementById('createSipSkpHint');

  if (!opt || !opt.value) {
    hint.textContent = '';
    if (targetSel) {
      targetSel.innerHTML = `<option value="PRIMARY">SIP Utama (Faskes Utama Dokter)</option><option value="NEW_ADDITIONAL">+ SIP Praktik Tambahan Baru (SIP-2 / SIP-3)</option>`;
    }
    return;
  }

  const docObj = DOCTOR_OPTIONS.find(d => d.id === opt.value);
  if (targetSel && docObj) {
    const extraOpts = (docObj.additional_sips || []).map((ex, idx) =>
      `<option value="${escapeHtml(ex.id)}" data-facility="${escapeHtml(ex.facility_name)}" data-inst-id="${escapeHtml(ex.institution_id || '')}">SIP-${idx + 2} (Tambahan) — ${escapeHtml(ex.facility_name)} (${escapeHtml(ex.sip_number)})</option>`
    ).join('');
    targetSel.innerHTML = `
      <option value="PRIMARY" data-facility="${escapeHtml(docObj.institution)}" data-inst-id="${escapeHtml(docObj.primary_institution_id || '')}">SIP Utama — ${escapeHtml(docObj.institution)} (${escapeHtml(docObj.sip_number)})</option>
      ${extraOpts}
      <option value="NEW_ADDITIONAL" data-facility="" data-inst-id="">+ SIP Praktik Tambahan Baru (SIP-2 / SIP-3)</option>
    `;
    targetSel.value = preferredTarget || 'PRIMARY';
    onCreateTargetSipChange();
  } else if (!facInput.value) {
    facInput.value = opt.getAttribute('data-facility') || '';
  }

  const skp = opt.getAttribute('data-skp') || '0';
  const status = opt.getAttribute('data-status') || 'INCOMPLETE';
  hint.textContent = `Status SKP saat ini: ${status} (${Number(skp).toFixed(1)} dari 160 SKP KMK 1111/2026).`;
}

function onCreateTargetSipChange() {
  const targetSel = document.getElementById('createSipTargetSip');
  const instSelect = document.getElementById('createSipInstitutionId');
  const facInput = document.getElementById('createSipFacility');
  const typeSel = document.getElementById('createSipType');
  if (!targetSel) return;

  const selectedOpt = targetSel.options[targetSel.selectedIndex];
  if (!selectedOpt) return;
  const instId = selectedOpt.getAttribute('data-inst-id') || '';
  const fac = selectedOpt.getAttribute('data-facility') || '';
  if (instSelect) instSelect.value = instId;
  if (facInput) facInput.value = fac;
  if (targetSel.value === 'NEW_ADDITIONAL' && typeSel) {
    typeSel.value = 'BARU';
  }
}

function onCreateInstitutionSelectChange() {
  const instSelect = document.getElementById('createSipInstitutionId');
  const facInput = document.getElementById('createSipFacility');
  if (!instSelect || !facInput) return;
  const opt = instSelect.options[instSelect.selectedIndex];
  const instName = opt ? (opt.getAttribute('data-name') || '') : '';
  if (instName) {
    facInput.value = instName;
  }
}

async function submitCreateSip(e) {
  e.preventDefault();
  const btn = document.getElementById('createSipSubmitBtn');
  btn.disabled = true;
  const targetSipVal = document.getElementById('createSipTargetSip')?.value || 'PRIMARY';
  try {
    const res = await fetch(window.__POGI_SIP_CONFIG__?.storeUrl || '/sip/applications', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({
        doctor_id: document.getElementById('createSipDoctorId').value,
        application_type: document.getElementById('createSipType').value,
        target_practice_sip_id: targetSipVal || null,
        institution_id: document.getElementById('createSipInstitutionId')?.value || null,
        facility_name: document.getElementById('createSipFacility').value,
        notes: document.getElementById('createSipNotes').value,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      showToast(data.message || 'Gagal menyimpan pengajuan SIP. Periksa isian lalu coba lagi.', 'warning');
      return;
    }
    window.location.reload();
  } catch (err) {
    showToast('Terjadi kendala koneksi saat menyimpan pengajuan SIP. Silakan coba lagi.', 'warning');
  } finally {
    btn.disabled = false;
  }
}

function openAdvanceSipModal(appId) {
  const app = SIP_APPS.find(item => item.id === appId);
  if (!app) return;

  document.getElementById('advAppId').value = app.id;
  document.getElementById('advanceModalTitle').textContent = `Proses Permohonan ${app.application_code}`;
  document.getElementById('advanceModalSubtitle').textContent = `${app.doctor_name} • ${app.branch}`;
  document.getElementById('advStage').value = app.stage;
  document.getElementById('advSkpVerified').checked = Boolean(app.skp_verified);
  document.getElementById('advDocsComplete').checked = Boolean(app.documents_complete);
  document.getElementById('advRecNumber').value = app.recommendation_letter_number || '';
  document.getElementById('advDinkesNumber').value = app.dinkes_submission_number || '';
  document.getElementById('advIssuedSipNumber').value = app.issued_sip_number || app.current_sip_number || '';
  document.getElementById('advIssuedSipExpiry').value = app.issued_sip_expiry_date || '';
  document.getElementById('advNotes').value = app.notes || '';
  const rolloverWrap = document.getElementById('advRolloverWrap');
  const rolloverChk = document.getElementById('advStartNewCycle');
  const isSecondary = Boolean(app.target_practice_sip_id);
  if (rolloverWrap) rolloverWrap.classList.toggle('hidden', app.application_type !== 'PERPANJANGAN');
  if (rolloverChk) rolloverChk.checked = (app.application_type === 'PERPANJANGAN' && !isSecondary);
  toggleStageFields();
  document.getElementById('advanceSipModal').classList.remove('hidden');
}

function closeAdvanceSipModal() {
  document.getElementById('advanceSipModal').classList.add('hidden');
}

function toggleStageFields() {
  const stage = document.getElementById('advStage').value;
  const issuedBox = document.getElementById('advIssuedFields');
  issuedBox.classList.toggle('hidden', stage !== 'SIP_TERBIT');
}

async function submitAdvanceSip(e) {
  e.preventDefault();
  const appId = document.getElementById('advAppId').value;
  const stage = document.getElementById('advStage').value;
  const btn = document.getElementById('advSubmitBtn');
  btn.disabled = true;

  try {
    const res = await fetch(`/sip/applications/${encodeURIComponent(appId)}/stage`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: JSON.stringify({
        stage,
        skp_verified: document.getElementById('advSkpVerified').checked,
        documents_complete: document.getElementById('advDocsComplete').checked,
        recommendation_letter_number: document.getElementById('advRecNumber').value,
        dinkes_submission_number: document.getElementById('advDinkesNumber').value,
        issued_sip_number: stage === 'SIP_TERBIT' ? document.getElementById('advIssuedSipNumber').value : null,
        issued_sip_expiry_date: stage === 'SIP_TERBIT' ? document.getElementById('advIssuedSipExpiry').value : null,
        start_new_cycle: document.getElementById('advStartNewCycle')?.checked ?? true,
        notes: document.getElementById('advNotes').value,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      showToast(data.message || 'Gagal memperbarui tahap pengurusan SIP.', 'warning');
      return;
    }
    window.location.reload();
  } catch (err) {
    showToast('Terjadi kendala koneksi saat memperbarui tahap SIP. Silakan coba lagi.', 'warning');
  } finally {
    btn.disabled = false;
  }
}

function exportSuratRekomendasiPdf(appId) {
  const app = SIP_APPS.find(item => item.id === appId);
  if (!app) return;
  if (!window.jspdf || !window.jspdf.jsPDF) {
    if (typeof showToast === 'function') showToast('Generator PDF sedang disiapkan, silakan coba sesaat lagi.', 'warning');
    return;
  }
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
  const margin = 20;
  let y = 22;

  // Kop Resmi POGI
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(13);
  doc.setTextColor(15, 118, 110);
  doc.text('PERKUMPULAN OBSTETRI DAN GINEKOLOGI INDONESIA (POGI)', 105, y, { align: 'center' });
  y += 6;
  doc.setFontSize(10);
  doc.setTextColor(51, 65, 85);
  doc.text(String(app.branch || 'PENGURUS PUSAT POGI').toUpperCase(), 105, y, { align: 'center' });
  y += 4;
  doc.setDrawColor(22, 179, 172);
  doc.setLineWidth(0.7);
  doc.line(margin, y, 210 - margin, y);
  y += 10;

  // Judul & Nomor Surat
  doc.setFontSize(12);
  doc.setTextColor(15, 23, 42);
  doc.text('SURAT REKOMENDASI PENGURUSAN SURAT IZIN PRAKTIK (SIP)', 105, y, { align: 'center' });
  y += 6;
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(10);
  doc.text(`Nomor: ${app.recommendation_letter_number || app.application_code}`, 105, y, { align: 'center' });
  y += 12;

  // Pembuka
  const intro = 'Dengan ini Pengurus Perkumpulan Obstetri dan Ginekologi Indonesia (POGI) menerangkan bahwa anggota berikut telah memenuhi syarat etika profesi serta kecukupan Satuan Kredit Profesi (SKP) sesuai KMK RI No. HK.01.07/MENKES/1111/2026:';
  const introLines = doc.splitTextToSize(intro, 170);
  doc.text(introLines, margin, y);
  y += introLines.length * 5.2 + 4;

  const rows = [
    ['Nama Lengkap & Gelar', String(app.doctor_name || '-')],
    ['Nomor Pokok Anggota (NPA)', String(app.npa_pogi || '-')],
    ['Nomor STR Aktif / Seumur Hidup', String(app.str_number || '-')],
    ['Jenis Permohonan SIP', `${app.application_type || '-'} (${app.application_code || '-'})`],
    ['Cabang POGI', String(app.branch || '-')],
    ['Faskes / RS Tujuan Praktik', String(app.facility_name || '-')],
    ['Capaian & Status SKP', `${Number(app.total_skp || 0).toFixed(1)} SKP (${app.skp_status || 'COMPLETE'})`],
  ];

  rows.forEach(([label, val]) => {
    doc.setFont('helvetica', 'bold');
    doc.text(label, margin, y);
    doc.setFont('helvetica', 'normal');
    const wrapped = doc.splitTextToSize(`: ${val}`, 105);
    doc.text(wrapped, margin + 62, y);
    y += Math.max(6.5, wrapped.length * 5.2);
  });

  y += 6;
  const closing = 'Surat Rekomendasi ini diterbitkan sebagai syarat kelengkapan pengurusan Surat Izin Praktik (SIP) pada Dinas Kesehatan / PTSP setempat dan berlaku sebagaimana mestinya sesuai PP No. 28 Tahun 2024.';
  const closingLines = doc.splitTextToSize(closing, 170);
  doc.text(closingLines, margin, y);
  y += closingLines.length * 5.2 + 16;

  // Tanda tangan POGI
  doc.text(`Ditetapkan pada tanggal: ${app.recommendation_issued_at || new Date().toLocaleDateString('id-ID')}`, 125, y);
  y += 6;
  doc.setFont('helvetica', 'bold');
  doc.text(`${app.branch || 'Pengurus Pusat POGI'}`, 125, y);
  y += 22;
  doc.text(String(app.handler_name || 'Ketua / Verifikator POGI'), 125, y);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(8);
  doc.setTextColor(100, 116, 139);
  doc.text('Dokumen diterbitkan secara elektronik oleh POGI SKP Tracker.', margin, 282);

  doc.save(`Surat-Rekomendasi-POGI-${String(app.application_code || 'SIP')}.pdf`);
}

function exportSipPdf() {
  if (typeof PogiPdfExporter === 'undefined') {
    window.print();
    return;
  }
  const rows = getFilteredApps().map(a => [
    a.application_code,
    a.doctor_name,
    a.branch,
    a.application_type,
    (STAGE_META[a.stage] && STAGE_META[a.stage].short) ? STAGE_META[a.stage].short : a.stage,
    a.recommendation_letter_number || '-',
    a.issued_sip_number || a.dinkes_submission_number || '-',
  ]);
  const sipMetrics = window.__POGI_SIP_CONFIG__?.metrics || {};
  PogiPdfExporter.printDocument({
    title: 'Rekapitulasi Pengurusan & Pemantauan SIP Dokter Sp.OG',
    subtitle: 'Alur Resmi Rekomendasi POGI & Dinkes / PTSP',
    orientation: 'landscape',
    summaryStats: [
      { label: 'Total Dokter', value: String(sipMetrics.total_doctors ?? 0) },
      { label: 'SIP Aktif', value: String(sipMetrics.sip_aktif ?? 0), type: 'success' },
      { label: 'Akan Habis (<=6 Bln)', value: String(sipMetrics.sip_akan_habis ?? 0), type: 'warning' },
      { label: 'Expired', value: String(sipMetrics.sip_expired ?? 0), type: 'danger' },
    ],
    columns: ['Kode', 'Nama Dokter Sp.OG', 'Cabang POGI', 'Jenis', 'Tahap Alur', 'No. Rekomendasi POGI', 'No. PTSP / SIP Terbit'],
    rows,
    footerNote: 'Dokumen resmi tata kelola pengurusan SIP PP POGI — terintegrasi kecukupan 160 SKP.',
  });
}

document.addEventListener('DOMContentLoaded', () => {
  renderSipTable();
  renderPriorityTable();
  const params = new URLSearchParams(window.location.search);
  const appId = params.get('application');
  if (appId && typeof openAdvanceSipModal === 'function') {
    setTimeout(() => openAdvanceSipModal(appId), 80);
  }
});
