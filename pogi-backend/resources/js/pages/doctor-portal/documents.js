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

    async function submitPortalDocument() {
      const filename = (document.getElementById('portalDocName')?.value || '').trim();
      const driveUrl = (document.getElementById('portalDocDriveUrl')?.value || '').trim();
      const skpEntryId = (document.getElementById('portalDocEntryId')?.value || '').trim() || null;
      const catLabel = document.getElementById('portalDocCategory')?.value || 'Pembelajaran';
      const credits = parseFloat(document.getElementById('portalDocCredits')?.value || '0') || 0;
      const submitNow = Boolean(document.getElementById('portalDocSubmitNow')?.checked);
      if (!filename || !driveUrl) { if (typeof showToast === 'function') showToast('Nama dokumen & tautan Drive wajib diisi.', 'warning'); return; }

      const submitBtn = document.getElementById('portalDocSubmitBtn');
      if (submitBtn && submitBtn.disabled) return;
      if (submitBtn) submitBtn.disabled = true;
      try {
        if (editingPortalDocId) {
          const domUpper = catLabel.toUpperCase() === 'ADMINISTRASI' ? 'PEMBELAJARAN' : catLabel.toUpperCase();
          const res = await fetch(`/doctors/${encodeURIComponent(window.__POGI_PORTAL_DOCS_CONFIG__?.doctorId || "")}/documents/${encodeURIComponent(editingPortalDocId)}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': (window.__POGI_PORTAL_DOCS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "") },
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

        const res = await fetch((window.__POGI_PORTAL_DOCS_CONFIG__?.uploadDocUrl || ""), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': (window.__POGI_PORTAL_DOCS_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "") },
          body: JSON.stringify({
            filename: filename.toLowerCase().endsWith('.pdf') ? filename : (filename + '.pdf'),
            category: catLabel,
            skp_value: credits,
            google_drive_url: driveUrl,
            skp_entry_id: skpEntryId,
            submit_now: submitNow
          })
        });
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
