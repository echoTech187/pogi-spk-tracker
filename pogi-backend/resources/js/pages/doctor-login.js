    function formatStrInput(el) {
      if (!el) return;
      const raw = el.value || '';
      // Hanya auto-format jika isian berupa angka/titik STR (bukan email, username huruf, atau nomor HP 0/628/+62)
      if (/[a-zA-Z@+]/.test(raw) || raw.startsWith('0') || /^628\d*/.test(raw)) {
        return;
      }
      const digits = raw.replace(/\D/g, '').slice(0, 16);
      if (!digits) return;
      const groups = [2, 1, 1, 3, 1, 2, 6];
      const parts = [];
      let idx = 0;
      for (const len of groups) {
        if (idx >= digits.length) break;
        parts.push(digits.slice(idx, idx + len));
        idx += len;
      }
      el.value = parts.join('.');
    }

    function toggleDoctorPassVisibility(btn) {
      const p = document.getElementById('inputDoctorPassword');
      if (!p) return;
      if (p.type === 'password') {
        p.type = 'text';
        if (btn) btn.textContent = 'visibility_off';
      } else {
        p.type = 'password';
        if (btn) btn.textContent = 'visibility';
      }
    }

    document.getElementById('pogiDoctorLoginForm')?.addEventListener('submit', function () {
      const btn = document.getElementById('btnDoctorLoginSubmit');
      const lbl = document.getElementById('btnDoctorLoginSubmitLabel');
      if (btn) btn.disabled = true;
      if (lbl) lbl.textContent = 'Memproses masuk...';
    });
