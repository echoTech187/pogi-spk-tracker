    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let INV_CONSENT_OBJ = window.__POGI_CONSENT_INVITE_CONFIG__?.activeConsent ?? null;
    let invCanvas = null, invCtx = null, invDrawing = false, invHasInk = false;

    function showInvBanner(msg, type = 'success') {
      const el = document.getElementById('invToastBanner');
      if (!el) return;
      el.className = 'p-3.5 rounded-2xl text-xs font-bold ' + (type === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-700');
      el.innerText = msg;
      el.classList.remove('hidden');
      if (type === 'error' && typeof el.scrollIntoView === 'function') {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }

    function extractInvErrorMessage(data, fallback) {
      if (data && typeof data.message === 'string' && data.message.trim() !== '') {
        if (data.errors && typeof data.errors === 'object') {
          const firstKey = Object.keys(data.errors)[0];
          const firstErr = firstKey && Array.isArray(data.errors[firstKey]) ? data.errors[firstKey][0] : null;
          if (firstErr) return firstErr;
        }
        return data.message;
      }
      return fallback;
    }

    async function submitInviteVerification(e) {
      e.preventDefault();
      const errEl = document.getElementById('inviteVerifyError');
      const val = (document.getElementById('inviteOtpInput')?.value || '').replace(/\D+/g, '').trim();
      const btn = document.getElementById('btnVerifyInviteSubmit');
      if (errEl) errEl.classList.add('hidden');
      if (val.length !== 6) {
        if (errEl) {
          errEl.innerText = 'Masukkan 6 digit angka Kode OTP dari pesan WhatsApp.';
          errEl.classList.remove('hidden');
        }
        return;
      }
      if (btn) btn.disabled = true;

      try {
        const res = await fetch((window.__POGI_CONSENT_INVITE_CONFIG__?.verifyUrl || ""), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: JSON.stringify({ otp_code: val })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          window.location.reload();
        } else {
          if (typeof data.remaining_attempts === 'number') {
            const remEl = document.getElementById('otpRemainingLabel');
            if (remEl) remEl.innerText = String(data.remaining_attempts);
          }
          if (errEl) { errEl.innerText = data.message || 'Kode OTP tidak sesuai.'; errEl.classList.remove('hidden'); }
          if (res.status === 423 || res.status === 410 || res.status === 403) {
            setTimeout(() => window.location.reload(), 1600);
          }
        }
      } catch (err) {
        if (errEl) { errEl.innerText = 'Gagal menghubungi server.'; errEl.classList.remove('hidden'); }
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    function initInvSigPad() {
      invCanvas = document.getElementById('invSignatureCanvas');
      if (!invCanvas) return;
      const resize = () => {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        const r = invCanvas.getBoundingClientRect();
        if (!r.width) return;
        const existingData = invHasInk ? invCanvas.toDataURL('image/png') : null;
        invCanvas.width = Math.floor(r.width * ratio);
        invCanvas.height = Math.floor(r.height * ratio);
        invCtx = invCanvas.getContext('2d');
        invCtx.setTransform(ratio, 0, 0, ratio, 0, 0);
        invCtx.lineWidth = 2.2;
        invCtx.lineCap = 'round';
        invCtx.lineJoin = 'round';
        invCtx.strokeStyle = '#0f172a';
        if (existingData) {
          const img = new Image();
          img.onload = () => invCtx.drawImage(img, 0, 0, r.width, r.height);
          img.src = existingData;
        }
      };
      resize();
      window.addEventListener('resize', resize);
      const pos = (e) => { const r = invCanvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };
      invCanvas.addEventListener('pointerdown', (e) => {
        if (!invCtx) resize();
        invDrawing = true;
        const p = pos(e);
        invCtx.beginPath();
        invCtx.moveTo(p.x, p.y);
      });
      invCanvas.addEventListener('pointermove', (e) => {
        if (!invDrawing || !invCtx) return;
        const p = pos(e);
        invCtx.lineTo(p.x, p.y);
        invCtx.stroke();
        if (!invHasInk) {
          invHasInk = true;
          document.getElementById('invSigHint')?.classList.add('hidden');
        }
      });
      ['pointerup', 'pointercancel'].forEach(ev => invCanvas.addEventListener(ev, () => { invDrawing = false; }));
    }

    function clearInvSignaturePad() {
      if (!invCanvas) invCanvas = document.getElementById('invSignatureCanvas');
      if (!invCanvas) return;
      if (!invCtx) invCtx = invCanvas.getContext('2d');
      if (invCtx) {
        invCtx.save();
        invCtx.setTransform(1, 0, 0, 1, 0, 0);
        invCtx.clearRect(0, 0, invCanvas.width, invCanvas.height);
        invCtx.restore();
      }
      invHasInk = false;
      document.getElementById('invSigHint')?.classList.remove('hidden');
    }

    async function submitInviteStep1(e) {
      e.preventDefault();
      if (!invHasInk || !invCanvas) {
        showInvBanner('Mohon bubuhkan tanda tangan Anda pada kotak Signature Pad terlebih dahulu.', 'error');
        return;
      }
      const btn = document.getElementById('btnInvStep1Submit');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch((window.__POGI_CONSENT_INVITE_CONFIG__?.signUrl || ""), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: JSON.stringify({
            kemenkes_membership_id: document.getElementById('invMembershipId')?.value?.trim() || '',
            birth_place: document.getElementById('invBirthPlace')?.value?.trim() || '',
            birth_date: document.getElementById('invBirthDate')?.value || '',
            address: document.getElementById('invAddress')?.value?.trim() || '',
            purpose: document.getElementById('invPurpose')?.value?.trim() || '',
            valid_until: document.getElementById('invValidUntil')?.value || '',
            signed_location: document.getElementById('invLocation')?.value?.trim() || 'Jakarta',
            signature_data_url: invCanvas.toDataURL('image/png'),
          })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          showInvBanner(extractInvErrorMessage(data, `Gagal menyimpan surat pernyataan (HTTP ${res.status}).`), 'error');
          return;
        }
        INV_CONSENT_OBJ = data.consent;
        const letterEl = document.getElementById('invLetterNo');
        if (letterEl) letterEl.innerText = data.consent?.letter_number || '-';
        const userEl = document.getElementById('invStep2Username');
        if (userEl) userEl.value = data.consent?.kemenkes_membership_id || '';
        document.getElementById('invStep1Panel')?.classList.add('hidden');
        document.getElementById('invStep2Panel')?.classList.remove('hidden');
        if (window.PogiLottie) {
          window.PogiLottie.replay('invStep2VerifiedLottie');
        }
        const badge1 = document.getElementById('invStepBadge1');
        if (badge1) {
          badge1.className = 'w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-black flex items-center justify-center shrink-0';
          badge1.innerText = '✓';
        }
        const tab2 = document.getElementById('invStepTab2');
        if (tab2) tab2.className = 'p-3 rounded-xl border bg-teal-50/70 border-[#16b3ac] flex items-center gap-3';
        const badge2 = document.getElementById('invStepBadge2');
        if (badge2) badge2.className = 'w-7 h-7 rounded-full bg-[#16b3ac] text-white text-xs font-black flex items-center justify-center shrink-0';
        showInvBanner('Surat Pernyataan tersimpan! Silakan lanjutkan mengisi kata sandi Kemenkes pada Langkah 2.', 'success');
      } catch (err) {
        showInvBanner('Terjadi kesalahan jaringan saat menyimpan surat pernyataan.', 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    async function submitInviteStep2(e) {
      e.preventDefault();
      const btn = document.getElementById('btnInvStep2Submit');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch((window.__POGI_CONSENT_INVITE_CONFIG__?.credentialsUrl || ""), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
          body: JSON.stringify({
            plataran_sehat_username: document.getElementById('invStep2Username')?.value?.trim() || '',
            plataran_sehat_password: document.getElementById('invStep2Password')?.value || '',
          })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
          showInvBanner(extractInvErrorMessage(data, `Gagal menyimpan kata sandi (HTTP ${res.status}).`), 'error');
          return;
        }
        showInvBanner(data.message || 'Akun aktif! Mengalihkan ke Portal Mandiri Dokter...', 'success');
        setTimeout(() => { window.location.href = data.redirect_url || '/portal/skp'; }, 900);
      } catch (err) {
        showInvBanner('Gagal menghubungi server.', 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    function openInvConsentPreviewModal() {
      if (!INV_CONSENT_OBJ || !INV_CONSENT_OBJ.signature_data_url) return;
      if (!window.PogiConsentPdf || typeof window.PogiConsentPdf.getPreviewUrl !== 'function') return;
      const previewUrl = window.PogiConsentPdf.getPreviewUrl(INV_CONSENT_OBJ);
      const frame = document.getElementById('invConsentPdfFrame');
      if (frame && previewUrl) {
        frame.src = previewUrl;
      }
      const meta = document.getElementById('invConsentPreviewMeta');
      if (meta) {
        meta.textContent = `No. ${INV_CONSENT_OBJ.letter_number || '-'} • ID Kepesertaan: ${INV_CONSENT_OBJ.kemenkes_membership_id || '-'}`;
      }
      const modal = document.getElementById('invConsentPdfPreviewModal');
      if (modal) modal.classList.remove('hidden');
    }

    function closeInvConsentPreviewModal() {
      const modal = document.getElementById('invConsentPdfPreviewModal');
      if (modal) modal.classList.add('hidden');
      const frame = document.getElementById('invConsentPdfFrame');
      if (frame) frame.src = 'about:blank';
    }

    function downloadInvConsentPdf() {
      if (INV_CONSENT_OBJ && window.PogiConsentPdf) {
        window.PogiConsentPdf.download(INV_CONSENT_OBJ);
      }
    }

    window.submitInviteVerification = submitInviteVerification;
    window.clearInvSignaturePad = clearInvSignaturePad;
    window.submitInviteStep1 = submitInviteStep1;
    window.submitInviteStep2 = submitInviteStep2;
    window.openInvConsentPreviewModal = openInvConsentPreviewModal;
    window.closeInvConsentPreviewModal = closeInvConsentPreviewModal;
    window.downloadInvConsentPdf = downloadInvConsentPdf;

    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeInvConsentPreviewModal();
    });

    if (window.__POGI_CONSENT_INVITE_CONFIG__?.showSignPad) {
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initInvSigPad);
      } else {
        initInvSigPad();
      }
    }
