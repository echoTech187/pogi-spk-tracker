let wSelectedTopic = null;
let wSelectedService = null;

function escWChat(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function openDoctorChatWidget() {
  const panel = document.getElementById('doctorChatWidgetPanel');
  if (!panel) return;
  panel.classList.remove('hidden');
  wChatBackStep1();
  const topics = window.__POGI_CHAT_WIDGET_CONFIG__?.topics || [];
  const wrap = document.getElementById('wChatTopics');
  if (wrap) {
    wrap.innerHTML = topics.map((t) => `
      <button type="button" onclick="wChatPickTopic('${escWChat(t.code)}')" class="w-full text-left p-2.5 rounded-xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-[#16b3ac] transition flex items-center gap-2.5 cursor-pointer">
        <span class="material-symbols-outlined text-[#16b3ac] text-lg">${escWChat(t.icon || 'help')}</span>
        <span class="font-bold text-slate-800">${escWChat(t.label)}</span>
      </button>
    `).join('');
  }
}

function closeDoctorChatWidget() {
  document.getElementById('doctorChatWidgetPanel')?.classList.add('hidden');
}

function wChatBackStep1() {
  wSelectedTopic = null;
  wSelectedService = null;
  document.getElementById('wChatStep1')?.classList.remove('hidden');
  document.getElementById('wChatStep2')?.classList.add('hidden');
  document.getElementById('wChatStep3')?.classList.add('hidden');
}

function wChatBackStep2() {
  wSelectedService = null;
  document.getElementById('wChatStep2')?.classList.remove('hidden');
  document.getElementById('wChatStep3')?.classList.add('hidden');
}

function wChatPickTopic(code) {
  const topics = window.__POGI_CHAT_WIDGET_CONFIG__?.topics || [];
  wSelectedTopic = topics.find((t) => t.code === code) || null;
  if (!wSelectedTopic) return;
  const wrap = document.getElementById('wChatServices');
  if (wrap) {
    wrap.innerHTML = (wSelectedTopic.services || []).map((s) => `
      <button type="button" onclick="wChatPickService('${escWChat(s.code)}')" class="w-full text-left p-2.5 rounded-xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-[#16b3ac] transition font-bold text-slate-800 flex items-center justify-between cursor-pointer">
        <span>${escWChat(s.label)}</span>
        <span class="material-symbols-outlined text-slate-400 text-sm">chevron_right</span>
      </button>
    `).join('');
  }
  document.getElementById('wChatStep1')?.classList.add('hidden');
  document.getElementById('wChatStep2')?.classList.remove('hidden');
  document.getElementById('wChatStep3')?.classList.add('hidden');
}

function wChatPickService(code) {
  if (!wSelectedTopic) return;
  wSelectedService = (wSelectedTopic.services || []).find((s) => s.code === code) || null;
  if (!wSelectedService) return;
  const sum = document.getElementById('wChatSummary');
  const help = document.getElementById('wChatSelfHelp');
  if (sum) sum.textContent = `${wSelectedTopic.label} • ${wSelectedService.label}`;
  if (help) help.textContent = wSelectedService.self_help || '';
  document.getElementById('wChatStep2')?.classList.add('hidden');
  document.getElementById('wChatStep3')?.classList.remove('hidden');
}

async function wChatSendToPic() {
  if (!wSelectedTopic || !wSelectedService) return;
  const msg = (document.getElementById('wChatMsgInput')?.value || '').trim();
  if (msg.length < 5) {
    if (typeof showToast === 'function') showToast('Mohon tuliskan pesan singkat minimal 5 karakter.', 'warning');
    return;
  }
  const btn = document.getElementById('wChatSubmitBtn');
  const origHtml = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.classList.add('opacity-80', 'cursor-wait');
    btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin" aria-hidden="true">progress_activity</span><span>Mengirim...</span>';
  }
  try {
    const cfg = window.__POGI_CHAT_WIDGET_CONFIG__ || {};
    const res = await fetch(cfg.storeThreadUrl || '/chat/threads', {
      method: 'POST',
      skipGlobalLoading: true,
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': cfg.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || ''
      },
      body: JSON.stringify({
        topic_code: wSelectedTopic.code,
        service_code: wSelectedService.code,
        message: msg
      })
    });
    const data = await res.json().catch(() => ({}));
    if (res.ok && data.success) {
      if (typeof showToast === 'function') showToast(data.message || 'Pesan diteruskan ke Admin PIC.', 'success');
      const threadId = data.data?.id ? `?thread=${encodeURIComponent(data.data.id)}` : '';
      window.location.href = (cfg.inboxUrl || '/chat') + threadId;
    } else if (typeof showToast === 'function') {
      showToast(data.message || 'Gagal mengirim pesan.', 'error');
    }
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.classList.remove('opacity-80', 'cursor-wait');
      if (origHtml) btn.innerHTML = origHtml;
    }
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  const badge = document.getElementById('doctorChatWidgetBadge');
  const url = window.__POGI_CHAT_WIDGET_CONFIG__?.threadsUrl;
  if (!badge || !url) return;
  try {
    const res = await fetch(url, { headers: { Accept: 'application/json' } });
    const data = await res.json();
    const unread = Number(data?.unread_total || 0);
    if (unread > 0) {
      badge.textContent = String(unread);
      badge.classList.remove('hidden');
    }
  } catch (_) {}
});
