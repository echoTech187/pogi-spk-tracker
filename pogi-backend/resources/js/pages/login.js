    function togglePassVisibility(btn) {
      const p = document.getElementById('inputPassword');
      if (p) {
        const showing = p.type === 'password';
        p.type = showing ? 'text' : 'password';
        if (btn) btn.textContent = showing ? 'visibility_off' : 'visibility';
      }
    }
    function toggleLoginHelpDisclosure() {
      const box = document.getElementById('loginHelpDisclosure');
      const btn = document.getElementById('loginHelpBtn');
      if (!box) return;
      const isHidden = box.classList.toggle('hidden');
      if (btn) btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    }
    document.getElementById('pogiLoginForm')?.addEventListener('submit', function () {
      const btn = document.getElementById('btnLoginSubmit');
      const lbl = document.getElementById('btnLoginSubmitLabel');
      if (btn) btn.disabled = true;
      if (lbl) lbl.textContent = 'Memproses masuk...';
    });
