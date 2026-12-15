    function openPortalDocPreviewModal(btn) {
      if (!btn) return;
      window.pogiOpenFullscreenDocPreview({
        modalId: 'portalDocPreviewModal',
        titleId: 'portalPreviewDocTitle',
        badgeId: 'portalPreviewDocBadge',
        driveBtnId: 'portalPreviewDocDriveBtn',
        sheetId: 'portalPreviewDocSheet',
        embedFrameId: 'portalPreviewEmbedFrame',
        filename: btn.dataset.fileName || 'Dokumen SKP',
        category: btn.dataset.domain || 'Pembelajaran',
        driveUrl: btn.dataset.driveUrl || '',
        skpValue: Number(btn.dataset.credit || 0),
      });
    }

    function closePortalDocPreviewModal() {
      window.pogiCloseFullscreenDocPreview('portalDocPreviewModal', 'portalPreviewEmbedFrame');
    }

    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closePortalDocPreviewModal();
    });

    function onPortalEntrySelectChange() {
      const sel = document.getElementById('portalDocEntryId');
      if (!sel) return;
      const opt = sel.options[sel.selectedIndex];
      if (!opt || !opt.value) return;
      const nameInput = document.getElementById('portalDocName');
      const catSel = document.getElementById('portalDocCategory');
      const credInput = document.getElementById('portalDocCredits');
      if (nameInput && !nameInput.value.trim()) {
        nameInput.value = 'Sertifikat_' + String(opt.dataset.title || 'Kegiatan').replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_+|_+$/g, '') + '.pdf';
      }
      if (catSel && opt.dataset.category) catSel.value = opt.dataset.category;
      if (credInput && opt.dataset.credits) credInput.value = opt.dataset.credits;
    }
    let editingPortalDocId = null;

    function openPortalUploadModal() {
      editingPortalDocId = null;
      const titleEl = document.getElementById('portalUploadModalTitle');
      const submitBtn = document.getElementById('portalDocSubmitBtn');
      const entryWrap = document.getElementById('portalDocEntryId')?.closest('div');
      if (titleEl) titleEl.innerText = 'Unggah Bukti SKP Mandiri';
      if (submitBtn) submitBtn.innerText = 'Kirim Berkas';
      if (entryWrap) entryWrap.classList.remove('hidden');
      document.getElementById('portalDocName').value = '';
      document.getElementById('portalDocDriveUrl').value = '';
      if (document.getElementById('portalDocEntryId')) document.getElementById('portalDocEntryId').value = '';
      document.getElementById('portalDocSubmitNow').checked = true;
      document.getElementById('portalUploadModal')?.classList.remove('hidden');
    }

    function openPortalEditDocModal(btn) {
      editingPortalDocId = btn.dataset.docId || null;
      if (!editingPortalDocId) return;
      const titleEl = document.getElementById('portalUploadModalTitle');
      const submitBtn = document.getElementById('portalDocSubmitBtn');
      const entryWrap = document.getElementById('portalDocEntryId')?.closest('div');
      if (titleEl) titleEl.innerText = 'Perbarui Bukti SKP Mandiri';
      if (submitBtn) submitBtn.innerText = 'Simpan Perubahan';
      if (entryWrap) entryWrap.classList.add('hidden');

      const domMap = { PELAYANAN: 'Pelayanan', PENGABDIAN: 'Pengabdian', ADMINISTRASI: 'Administrasi', PEMBELAJARAN: 'Pembelajaran' };
      document.getElementById('portalDocName').value = btn.dataset.fileName || '';
      document.getElementById('portalDocCategory').value = domMap[String(btn.dataset.domain || 'PEMBELAJARAN').toUpperCase()] || 'Pembelajaran';
      document.getElementById('portalDocCredits').value = btn.dataset.credit || '2';
      document.getElementById('portalDocDriveUrl').value = btn.dataset.driveUrl || '';
      const st = String(btn.dataset.status || '').toUpperCase();
      document.getElementById('portalDocSubmitNow').checked = (st === 'REJECTED' || st === 'NOT_SUBMITTED' || st === 'SUBMITTED' || st === 'PENDING');
      document.getElementById('portalUploadModal')?.classList.remove('hidden');
    }

    function closePortalUploadModal() {
      editingPortalDocId = null;
      document.getElementById('portalUploadModal')?.classList.add('hidden');
    }

    let portalUploadMode = 'file';

    function setPortalUploadMode(mode) {
      portalUploadMode = mode === 'drive' ? 'drive' : 'file';
      const fileWrap = document.getElementById('portalUploadFileWrap');
      const driveWrap = document.getElementById('portalUploadDriveWrap');
      const fileBtn = document.getElementById('portalUploadModeFileBtn');
      const driveBtn = document.getElementById('portalUploadModeDriveBtn');
      if (fileWrap) fileWrap.classList.toggle('hidden', portalUploadMode !== 'file');
      if (driveWrap) driveWrap.classList.toggle('hidden', portalUploadMode !== 'drive');
      if (fileBtn) {
        fileBtn.className = portalUploadMode === 'file'
          ? 'py-2 px-2.5 rounded-lg bg-white text-[#0f766e] shadow-2xs flex items-center justify-center gap-1.5 cursor-pointer'
          : 'py-2 px-2.5 rounded-lg text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5 cursor-pointer';
      }
      if (driveBtn) {
        driveBtn.className = portalUploadMode === 'drive'
          ? 'py-2 px-2.5 rounded-lg bg-white text-[#0f766e] shadow-2xs flex items-center justify-center gap-1.5 cursor-pointer'
          : 'py-2 px-2.5 rounded-lg text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5 cursor-pointer';
      }
    }

    function onPortalDocCategoryChange() {
      const cat = document.getElementById('portalDocCategory')?.value || '';
      const wrap = document.getElementById('portalServicePeriodWrap');
      if (wrap) wrap.classList.toggle('hidden', cat !== 'Pelayanan');
    }

    function onPortalDocFileChange(input) {
      const f = input?.files?.[0];
      const nameEl = document.getElementById('portalDocName');
      if (f && nameEl && !nameEl.value.trim()) {
        nameEl.value = f.name;
      }
    }

    async function submitPortalDocument() {
      const filename = (document.getElementById('portalDocName')?.value || '').trim();
      const driveUrl = (document.getElementById('portalDocDriveUrl')?.value || '').trim();
      const fileInput = document.getElementById('portalDocFile');
      const selectedFile = fileInput?.files?.[0] || null;
      const certNumber = (document.getElementById('portalDocCertNumber')?.value || '').trim();
      const serviceStart = (document.getElementById('portalDocServiceStart')?.value || '').trim();
      const serviceEnd = (document.getElementById('portalDocServiceEnd')?.value || '').trim();
      const skpEntryId = (document.getElementById('portalDocEntryId')?.value || '').trim() || null;
      const catLabel = document.getElementById('portalDocCategory')?.value || 'Pembelajaran';
      const credits = parseFloat(document.getElementById('portalDocCredits')?.value || '0') || 0;
      const submitNow = Boolean(document.getElementById('portalDocSubmitNow')?.checked);

      if (!filename) {
        if (typeof showToast === 'function') showToast('Nama dokumen / sertifikat wajib diisi.', 'warning');
        return;
      }
      if (!editingPortalDocId && portalUploadMode === 'file' && !selectedFile) {
        if (typeof showToast === 'function') showToast('Pilih file PDF atau foto sertifikat terlebih dahulu, atau beralih ke tab Link Google Drive.', 'warning');
        return;
      }
      if ((editingPortalDocId || portalUploadMode === 'drive') && !driveUrl) {
        if (typeof showToast === 'function') showToast('Tautan Google Drive wajib diisi.', 'warning');
        return;
      }

      const csrfToken = window.__POGI_PORTAL_DOCS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "";
      const submitBtn = document.getElementById('portalDocSubmitBtn');
      if (submitBtn && submitBtn.disabled) return;
      if (submitBtn) submitBtn.disabled = true;
      try {
        if (editingPortalDocId) {
          const domUpper = catLabel.toUpperCase() === 'ADMINISTRASI' ? 'PEMBELAJARAN' : catLabel.toUpperCase();
          const res = await fetch(`/doctors/${encodeURIComponent(window.__POGI_PORTAL_DOCS_CONFIG__?.doctorId || "")}/documents/${encodeURIComponent(editingPortalDocId)}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({
              file_name: filename.toLowerCase().endsWith('.pdf') ? filename : (filename + '.pdf'),
              domain: domUpper,
              credit_amount: credits,
              google_drive_url: driveUrl,
              submit_now: submitNow
            })
          });
          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) window.location.href = (window.__POGI_PORTAL_DOCS_CONFIG__?.documentsUrl || "/portal/documents");
          else if (typeof showToast === 'function') showToast(data.message || 'Gagal memperbarui berkas.', 'error');
          return;
        }

        let res;
        if (portalUploadMode === 'file' && selectedFile) {
          const fd = new FormData();
          fd.append('filename', filename);
          fd.append('category', catLabel);
          fd.append('skp_value', String(credits));
          fd.append('document_file', selectedFile);
          if (certNumber) fd.append('certificate_number', certNumber);
          if (serviceStart) fd.append('service_period_start', serviceStart);
          if (serviceEnd) fd.append('service_period_end', serviceEnd);
          if (skpEntryId) fd.append('skp_entry_id', skpEntryId);
          fd.append('submit_now', submitNow ? '1' : '0');
          res = await fetch((window.__POGI_PORTAL_DOCS_CONFIG__?.uploadDocUrl || ""), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: fd
          });
        } else {
          res = await fetch((window.__POGI_PORTAL_DOCS_CONFIG__?.uploadDocUrl || ""), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({
              filename: filename.toLowerCase().endsWith('.pdf') ? filename : (filename + '.pdf'),
              category: catLabel,
              skp_value: credits,
              google_drive_url: driveUrl,
              certificate_number: certNumber || null,
              service_period_start: serviceStart || null,
              service_period_end: serviceEnd || null,
              skp_entry_id: skpEntryId,
              submit_now: submitNow
            })
          });
        }
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) window.location.href = (window.__POGI_PORTAL_DOCS_CONFIG__?.documentsUrl || "/portal/documents");
        else if (typeof showToast === 'function') showToast(data.message || 'Gagal mengunggah.', 'error');
      } catch (err) {
        if (typeof showToast === 'function') showToast(window.pogiFormatError ? window.pogiFormatError(err, 'Gagal menghubungi server.') : 'Gagal menghubungi server.', 'error');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    }

    async function deletePortalDocument(docId, fileName) {
      const ok = typeof window.pogiConfirm === 'function'
        ? await window.pogiConfirm({
            title: 'Hapus Berkas SKP?',
            message: `Yakin ingin menghapus "${fileName || 'berkas ini'}"? Entri kegiatan akan dikembalikan ke status Belum Diajukan jika belum memiliki berkas lain.`,
            confirmText: 'Ya, Hapus Berkas',
            cancelText: 'Batal',
            danger: true
          })
        : false;
      if (!ok) return;

      const submitBtn = document.getElementById('portalDocSubmitBtn');
      if (submitBtn && submitBtn.disabled) return;
      if (submitBtn) submitBtn.disabled = true;
      try {
        const res = await fetch(`/doctors/${encodeURIComponent(window.__POGI_PORTAL_DOCS_CONFIG__?.doctorId || "")}/documents/${encodeURIComponent(docId)}`, {
          method: 'DELETE',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': (window.__POGI_PORTAL_DOCS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "") }
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) window.location.href = (window.__POGI_PORTAL_DOCS_CONFIG__?.documentsUrl || "/portal/documents");
        else if (typeof showToast === 'function') showToast(data.message || 'Gagal menghapus berkas.', 'error');
      } catch (err) {
        if (typeof showToast === 'function') showToast(window.pogiFormatError ? window.pogiFormatError(err, 'Gagal menghapus berkas.') : 'Gagal menghapus berkas.', 'error');
      }
    }
    function filterPortalDocuments() {
      const dom = document.getElementById('portalDocDomainFilter')?.value || '';
      const st = document.getElementById('portalDocStatusFilter')?.value || '';
      const q = (document.getElementById('portalDocSearch')?.value || '').trim().toLowerCase();

      document.querySelectorAll('.portal-doc-row, .portal-doc-card').forEach(row => {
        const rDom = row.getAttribute('data-domain') || '';
        const rSt = row.getAttribute('data-status') || '';
        const rName = row.getAttribute('data-name') || '';
        const show = (!dom || rDom === dom) && (!st || rSt === st) && (!q || rName.includes(q));
        row.classList.toggle('hidden', !show);
      });
    }
