
  // Signature Pad state
  let sigCanvas = null;
  let sigCtx = null;
  let sigDrawing = false;
  let sigHasInk = false;

  function initSignaturePad() {
    sigCanvas = document.getElementById('consentSignatureCanvas');
    if (!sigCanvas) return;

    const resizeCanvas = () => {
      const ratio = Math.max(window.devicePixelRatio || 1, 1);
      const rect = sigCanvas.getBoundingClientRect();
      if (rect.width === 0) return;
      const existingData = sigHasInk ? sigCanvas.toDataURL('image/png') : null;
      sigCanvas.width = Math.floor(rect.width * ratio);
      sigCanvas.height = Math.floor(rect.height * ratio);
      sigCtx = sigCanvas.getContext('2d');
      sigCtx.scale(ratio, ratio);
      sigCtx.lineWidth = 2.2;
      sigCtx.lineCap = 'round';
      sigCtx.lineJoin = 'round';
      sigCtx.strokeStyle = '#0f172a';
      if (existingData) {
        const img = new Image();
        img.onload = () => sigCtx.drawImage(img, 0, 0, rect.width, rect.height);
        img.src = existingData;
      }
    };

    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    const getPos = (e) => {
      const rect = sigCanvas.getBoundingClientRect();
      return { x: e.clientX - rect.left, y: e.clientY - rect.top };
    };

    const startDraw = (e) => {
      if (!sigCtx) resizeCanvas();
      sigDrawing = true;
      const p = getPos(e);
      sigCtx.beginPath();
      sigCtx.moveTo(p.x, p.y);
      if (sigCanvas.setPointerCapture && e.pointerId !== undefined) {
        try { sigCanvas.setPointerCapture(e.pointerId); } catch (err) {}
      }
    };

    const moveDraw = (e) => {
      if (!sigDrawing || !sigCtx) return;
      const p = getPos(e);
      sigCtx.lineTo(p.x, p.y);
      sigCtx.stroke();
      if (!sigHasInk) {
        sigHasInk = true;
        const hint = document.getElementById('signaturePlaceholderHint');
        const stat = document.getElementById('signatureStatusText');
        if (hint) hint.classList.add('hidden');
        if (stat) {
          stat.innerText = '✓ Tanda tangan terisi';
          stat.className = 'font-bold text-emerald-700';
        }
      }
    };

    const endDraw = () => {
      if (!sigDrawing) return;
      sigDrawing = false;
      if (sigCtx) sigCtx.closePath();
    };

    sigCanvas.addEventListener('pointerdown', startDraw);
    sigCanvas.addEventListener('pointermove', moveDraw);
    sigCanvas.addEventListener('pointerup', endDraw);
    sigCanvas.addEventListener('pointercancel', endDraw);
  }

  function clearSignaturePad() {
    if (!sigCanvas || !sigCtx) return;
    const rect = sigCanvas.getBoundingClientRect();
    sigCtx.clearRect(0, 0, rect.width || sigCanvas.width, rect.height || sigCanvas.height);
    sigHasInk = false;
    const hint = document.getElementById('signaturePlaceholderHint');
    const stat = document.getElementById('signatureStatusText');
    if (hint) hint.classList.remove('hidden');
    if (stat) {
      stat.innerText = 'Belum ada tanda tangan';
      stat.className = 'font-semibold text-amber-700';
    }
  }

  function refreshLetterPreview() {
    const mId = document.getElementById('consentMembershipId')?.value?.trim() || '(belum diisi)';
    const bp = document.getElementById('consentBirthPlace')?.value?.trim() || '';
    const bd = document.getElementById('consentBirthDate')?.value || '';
    const addr = document.getElementById('consentAddress')?.value?.trim() || '-';
    const vu = document.getElementById('consentValidUntil')?.value || '-';

    const mEl = document.getElementById('prevMembershipId');
    const bEl = document.getElementById('prevBirthInfo');
    const aEl = document.getElementById('prevAddress');
    const vEl = document.getElementById('prevValidUntil');
    if (mEl) mEl.innerText = mId;
    if (bEl) bEl.innerText = [bp, bd].filter(Boolean).join(', ') || '-';
    if (aEl) aEl.innerText = addr;
    if (vEl) vEl.innerText = vu;
  }

  function goToConsentStep(stepNum) {
    if (stepNum === 2 && !LIVE_ACTIVE_CONSENT) {
      if (typeof showToast === 'function') {
        showToast('Silakan lengkapi formulir dan tanda tangani Surat Pernyataan pada Langkah 1 terlebih dahulu.', 'warning');
      }
      return;
    }

    const p1 = document.getElementById('consentStep1Panel');
    const p2 = document.getElementById('consentStep2Panel');
    const t1 = document.getElementById('stepTab1');
    const t2 = document.getElementById('stepTab2');

    if (stepNum === 2) {
      if (p1) p1.classList.add('hidden');
      if (p2) p2.classList.remove('hidden');
      if (t1) t1.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-slate-50 border-slate-200';
      if (t2) t2.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-teal-50/70 border-[#16b3ac] ring-2 ring-[#16b3ac]/15';
      const u2 = document.getElementById('step2Username');
      if (u2 && LIVE_ACTIVE_CONSENT?.kemenkes_membership_id) {
        u2.value = LIVE_ACTIVE_CONSENT.kemenkes_membership_id;
      }
    } else {
      if (p2) p2.classList.add('hidden');
      if (p1) p1.classList.remove('hidden');
      if (t2) t2.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-slate-50 border-slate-200';
      if (t1) t1.className = 'p-3 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer bg-teal-50/70 border-[#16b3ac] ring-2 ring-[#16b3ac]/15';
    }
  }

  async function submitConsentStep1(e) {
    e.preventDefault();
    if (!sigHasInk || !sigCanvas) {
      if (typeof showToast === 'function') showToast('Mohon bubuhkan tanda tangan Anda pada kotak Signature Pad.', 'warning');
      return;
    }

    const btn = document.getElementById('btnConsentStep1Submit');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span>Menyimpan Persetujuan...</span>';
    }

    const payload = {
      kemenkes_membership_id: document.getElementById('consentMembershipId')?.value?.trim() || '',
      birth_place: document.getElementById('consentBirthPlace')?.value?.trim() || '',
      birth_date: document.getElementById('consentBirthDate')?.value || '',
      address: document.getElementById('consentAddress')?.value?.trim() || '',
      purpose: document.getElementById('consentPurpose')?.value?.trim() || '',
      valid_until: document.getElementById('consentValidUntil')?.value || '',
      signed_location: document.getElementById('consentLocation')?.value?.trim() || 'Jakarta',
      signature_data_url: sigCanvas.toDataURL('image/png'),
    };

    try {
      const res = await fetch((window.__POGI_CONSENT_CONFIG__?.signUrl || "/portal/consent/sign"), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menyimpan persetujuan.', 'warning');
        return;
      }

      LIVE_ACTIVE_CONSENT = data.consent;
      const badge = document.getElementById('consentHeaderBadge');
      if (badge) {
        badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200';
        badge.textContent = '\u2713 Aktif (No. ' + String(data.consent.letter_number || '-') + ')';
      }
      const b1 = document.getElementById('stepBadge1');
      if (b1) {
        b1.className = 'w-7 h-7 rounded-full text-xs font-black flex items-center justify-center shrink-0 bg-emerald-600 text-white';
        b1.innerText = '✓';
      }
      const noEl = document.getElementById('step2LetterNumber');
      if (noEl) noEl.innerText = data.consent.letter_number || '-';

      if (typeof showToast === 'function') showToast(data.message || 'Persetujuan tersimpan! Lanjutkan mengisi kata sandi Kemenkes.', 'success');
      goToConsentStep(2);
    } catch (err) {
      if (typeof showToast === 'function') showToast('Terjadi kesalahan jaringan saat menyimpan persetujuan.', 'warning');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  async function submitConsentCredentials(e) {
    e.preventDefault();
    const btn = document.getElementById('btnConsentCredentialsSubmit');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span>Menyimpan Terenkripsi...</span>';
    }

    const payload = {
      plataran_sehat_username: document.getElementById('step2Username')?.value?.trim() || '',
      plataran_sehat_password: document.getElementById('step2Password')?.value || '',
    };

    try {
      const res = await fetch((window.__POGI_CONSENT_CONFIG__?.credentialsUrl || "/portal/consent/credentials"), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal menyimpan kata sandi.', 'warning');
        return;
      }

      const b2 = document.getElementById('stepBadge2');
      if (b2) {
        b2.className = 'w-7 h-7 rounded-full text-xs font-black flex items-center justify-center shrink-0 bg-emerald-600 text-white';
        b2.innerText = '✓';
      }
      if (typeof showToast === 'function') showToast(data.message || 'Kata sandi terenkripsi tersimpan!', 'success');
      setTimeout(() => { window.location.href = (window.__POGI_CONSENT_CONFIG__?.consentUrl || "/portal/consent"); }, 900);
    } catch (err) {
      if (typeof showToast === 'function') showToast('Gagal menghubungi server.', 'warning');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  async function revokeConsentRequest() {
    const ok = await window.pogiConfirm({
      title: 'Cabut Persetujuan Akses Kemenkes?',
      message: 'Persetujuan akses ID Kemenkes akan dicabut dan kata sandi tersimpan akan dihapus permanen dari sistem.',
      confirmText: 'Cabut Persetujuan',
      cancelText: 'Batal',
      danger: true,
    });
    if (!ok) {
      return;
    }
    try {
      const res = await fetch((window.__POGI_CONSENT_CONFIG__?.revokeUrl || "/portal/consent/revoke"), {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
      });
      const data = await res.json();
      if (res.ok && data.success) {
        if (typeof showToast === 'function') showToast(data.message, 'success');
        setTimeout(() => window.location.reload(), 700);
      } else {
        if (typeof showToast === 'function') showToast(data.message || 'Gagal mencabut persetujuan.', 'warning');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Gagal menghubungi server.', 'warning');
    }
  }

  function openPortalConsentPreviewModal() {
    if (!LIVE_ACTIVE_CONSENT || !LIVE_ACTIVE_CONSENT.signature_data_url) {
      if (typeof showToast === 'function') showToast('Belum ada surat pernyataan yang ditandatangani.', 'warning');
      return;
    }
    if (!window.PogiConsentPdf || typeof window.PogiConsentPdf.getPreviewUrl !== 'function') {
      if (typeof showToast === 'function') showToast('Modul pratinjau PDF belum siap.', 'error');
      return;
    }
    const previewUrl = window.PogiConsentPdf.getPreviewUrl(LIVE_ACTIVE_CONSENT);
    const frame = document.getElementById('portalConsentPdfFrame');
    if (frame && previewUrl) {
      frame.src = previewUrl;
    }
    const meta = document.getElementById('portalConsentPreviewMeta');
    if (meta) {
      meta.textContent = `No. ${LIVE_ACTIVE_CONSENT.letter_number || '-'} • ID Kepesertaan: ${LIVE_ACTIVE_CONSENT.kemenkes_membership_id || '-'}`;
    }
    const modal = document.getElementById('portalConsentPdfPreviewModal');
    if (modal) modal.classList.remove('hidden');
  }

  function closePortalConsentPreviewModal() {
    const modal = document.getElementById('portalConsentPdfPreviewModal');
    if (modal) modal.classList.add('hidden');
    const frame = document.getElementById('portalConsentPdfFrame');
    if (frame) frame.src = 'about:blank';
  }

  function downloadActiveConsentPdf() {
    if (!LIVE_ACTIVE_CONSENT) {
      if (typeof showToast === 'function') showToast('Belum ada surat pernyataan yang ditandatangani.', 'warning');
      return;
    }
    if (window.PogiConsentPdf) {
      window.PogiConsentPdf.download(LIVE_ACTIVE_CONSENT);
    }
  }

  function toggleStep2PasswordVisibility() {
    const input = document.getElementById('step2Password');
    const icon = document.getElementById('step2PasswordEyeIcon');
    if (!input) return;
    if (input.type === 'password') {
      input.type = 'text';
      if (icon) icon.innerText = 'visibility_off';
    } else {
      input.type = 'password';
      if (icon) icon.innerText = 'visibility';
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    initSignaturePad();
    refreshLetterPreview();
  });
