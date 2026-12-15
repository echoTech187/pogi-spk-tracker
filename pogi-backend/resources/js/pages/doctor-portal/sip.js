function openPortalSipModal() {
  if (typeof window.PogiDrawer !== 'undefined' && typeof window.PogiDrawer.open === 'function') {
    window.PogiDrawer.open('portalSipModal');
  } else {
    document.getElementById('portalSipModal')?.classList.remove('hidden');
  }
}

function closePortalSipModal() {
  if (typeof window.PogiDrawer !== 'undefined' && typeof window.PogiDrawer.close === 'function') {
    window.PogiDrawer.close('portalSipModal');
  } else {
    document.getElementById('portalSipModal')?.classList.add('hidden');
  }
}

async function submitPortalSipApplication() {
  const btn = document.getElementById('portalSipSubmitBtn');
  if (btn && btn.disabled) return;
  if (btn) btn.disabled = true;

  const cfg = window.__POGI_PORTAL_SIP_CONFIG__ || {};
  const csrfToken = cfg.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';

  try {
    const res = await fetch(cfg.storeUrl || '/portal/sip-applications', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({
        application_type: document.getElementById('portalSipType')?.value || 'PERPANJANGAN',
        target_practice_slot: document.getElementById('portalSipSlot')?.value || 'PRIMARY',
        target_institution_id: document.getElementById('portalSipInstitution')?.value || null,
        notes: (document.getElementById('portalSipNotes')?.value || '').trim() || null
      })
    });
    const data = await res.json().catch(() => ({}));
    if (res.ok && data.success) {
      if (typeof showToast === 'function') showToast(data.message || 'Pengajuan SIP berhasil dikirim!', 'success');
      window.location.href = cfg.sipPageUrl || '/portal/sip';
    } else {
      if (typeof showToast === 'function') showToast(data.message || 'Gagal mengajukan SIP.', 'error');
    }
  } catch (err) {
    if (typeof showToast === 'function') {
      showToast(window.pogiFormatError ? window.pogiFormatError(err, 'Gagal menghubungi server.') : 'Gagal menghubungi server.', 'error');
    }
  } finally {
    if (btn) btn.disabled = false;
  }
}
