    function switchProfileTab(tab) {
      const isPwd = tab === 'password';
      const paneProf = document.getElementById('paneProfile');
      const panePwd = document.getElementById('panePassword');
      const btnProf = document.getElementById('tabBtnProfile');
      const btnPwd = document.getElementById('tabBtnPassword');

      if (paneProf) paneProf.classList.toggle('hidden', isPwd);
      if (panePwd) panePwd.classList.toggle('hidden', !isPwd);

      if (btnProf) {
        btnProf.className = 'py-2 px-4 rounded-xl transition flex items-center gap-1.5 cursor-pointer ' +
          (!isPwd ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900');
      }
      if (btnPwd) {
        btnPwd.className = 'py-2 px-4 rounded-xl transition flex items-center gap-1.5 cursor-pointer ' +
          (isPwd ? 'bg-white text-slate-900 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900');
      }
    }

    function togglePwdField(inputId, btn) {
      const input = document.getElementById(inputId);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      const icon = btn?.querySelector('.material-symbols-outlined');
      if (icon) icon.innerText = show ? 'visibility_off' : 'visibility';
      if (btn) btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Lihat password');
    }

    ['profileUpdateForm', 'profilePasswordForm'].forEach((formId) => {
      const form = document.getElementById(formId);
      if (!form) return;
      form.addEventListener('submit', () => {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && !submitBtn.disabled) {
          submitBtn.disabled = true;
          submitBtn.classList.add('opacity-70', 'cursor-wait');
        }
      });
    });
