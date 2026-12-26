let picChatActiveThreadId = null;
let picChatActiveStatus = 'OPEN';
let picChatPollTimer = null;
let picChatPollInFlight = false;
let picChatLastRenderKey = '';
let picChatLastThreadsRenderKey = '';
let picChatThreadsLoadedOnce = false;
let picChatPendingFile = null;
let picChatCachedThreads = [];
let guidedSelectedTopic = null;
let guidedSelectedService = null;

function formatChatFileSize(bytes) {
  const b = Number(bytes || 0);
  if (b < 1024) return `${b} B`;
  if (b < 1024 * 1024) return `${(b / 1024).toFixed(1)} KB`;
  return `${(b / (1024 * 1024)).toFixed(2)} MB`;
}

function onPicChatFileSelected(input) {
  const file = input && input.files && input.files[0] ? input.files[0] : null;
  if (!file) {
    clearPicChatAttachment();
    return;
  }
  const maxBytes = 5 * 1024 * 1024;
  const allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
  if (file.size > maxBytes) {
    if (typeof showToast === 'function') showToast('Ukuran lampiran maksimal 5 MB.', 'warning');
    clearPicChatAttachment();
    return;
  }
  if (file.type && !allowed.includes(file.type)) {
    if (typeof showToast === 'function') showToast('Format lampiran hanya mendukung PDF, JPG, PNG, atau WEBP.', 'warning');
    clearPicChatAttachment();
    return;
  }
  picChatPendingFile = file;
  const wrap = document.getElementById('picChatAttachmentPreview');
  const nameEl = document.getElementById('picChatAttachmentName');
  const sizeEl = document.getElementById('picChatAttachmentSize');
  const iconEl = document.getElementById('picChatAttachmentIcon');
  if (nameEl) nameEl.textContent = file.name;
  if (sizeEl) sizeEl.textContent = formatChatFileSize(file.size);
  if (iconEl) iconEl.textContent = file.type && file.type.startsWith('image/') ? 'image' : 'picture_as_pdf';
  if (wrap) {
    wrap.classList.remove('hidden');
    wrap.classList.add('flex');
  }
}

function clearPicChatAttachment() {
  picChatPendingFile = null;
  const input = document.getElementById('picChatFileInput');
  if (input) input.value = '';
  const wrap = document.getElementById('picChatAttachmentPreview');
  if (wrap) {
    wrap.classList.add('hidden');
    wrap.classList.remove('flex');
  }
}

function renderChatAttachmentHtml(att, isMine) {
  if (!att || !att.url) return '';
  const safeUrl = escChatHtml(att.url);
  const safeName = escChatHtml(att.name || 'Lampiran');
  const sizeLabel = att.size ? formatChatFileSize(att.size) : '';
  if (att.is_image) {
    return `
      <a href="${safeUrl}" target="_blank" rel="noopener noreferrer" class="block mt-1.5 rounded-xl overflow-hidden border ${isMine ? 'border-white/30' : 'border-slate-200'} bg-black/5">
        <img src="${safeUrl}" alt="${safeName}" loading="lazy" class="max-h-48 w-auto max-w-full object-cover block" />
      </a>
    `;
  }
  return `
    <a href="${safeUrl}" target="_blank" rel="noopener noreferrer" class="mt-1.5 px-2.5 py-2 rounded-xl flex items-center gap-2 border transition ${isMine ? 'bg-white/15 hover:bg-white/25 border-white/30 text-white' : 'bg-slate-50 hover:bg-teal-50/70 border-slate-200 text-slate-800'}">
      <span class="material-symbols-outlined text-lg shrink-0 ${isMine ? 'text-white' : 'text-rose-600'}" aria-hidden="true">picture_as_pdf</span>
      <div class="min-w-0 flex-1">
        <div class="text-[11px] font-bold truncate">${safeName}</div>
        ${sizeLabel ? `<div class="text-[9px] font-mono ${isMine ? 'text-teal-50/90' : 'text-slate-400'}">${sizeLabel}</div>` : ''}
      </div>
      <span class="material-symbols-outlined text-sm shrink-0 opacity-80" aria-hidden="true">open_in_new</span>
    </a>
  `;
}

function showMobileChatDetailView() {
  if (window.__POGI_PIC_CHAT_CONFIG__?.isDoctor) return;
  const listPanel = document.getElementById('picChatListPanel');
  const detailPanel = document.getElementById('picChatDetailPanel');
  if (listPanel) {
    listPanel.classList.add('hidden');
    listPanel.classList.add('md:flex');
  }
  if (detailPanel) {
    detailPanel.classList.remove('hidden');
    detailPanel.classList.add('flex');
  }
}

function backToPicChatListMobile() {
  if (window.__POGI_PIC_CHAT_CONFIG__?.isDoctor) return;
  const listPanel = document.getElementById('picChatListPanel');
  const detailPanel = document.getElementById('picChatDetailPanel');
  if (listPanel) {
    listPanel.classList.remove('hidden');
  }
  if (detailPanel) {
    detailPanel.classList.add('hidden');
    detailPanel.classList.remove('flex');
  }
}

function getContactInitials(name) {
  const parts = String(name || 'DR').replace(/^(dr\.|prof\.|drg\.)\s*/i, '').trim().split(/\s+/).filter(Boolean);
  return ((parts[0]?.[0] || 'D') + (parts[1]?.[0] || parts[0]?.[1] || 'R')).toUpperCase();
}

function renderPicChatThreadItems(threads, force = false) {
  const listEl = document.getElementById('picChatThreadList');
  if (!listEl) return;
  const searchQ = (document.getElementById('picChatSearchInput')?.value || '').trim().toLowerCase();
  const threadsKey = `${picChatActiveThreadId || ''}|${searchQ}|${(threads || []).map((t) => `${t.id}:${t.status}:${t.unread_count}:${t.last_message_at}`).join(',')}`;
  if (!force && picChatThreadsLoadedOnce && threadsKey === picChatLastThreadsRenderKey) {
    return;
  }
  picChatLastThreadsRenderKey = threadsKey;
  if (!threads || threads.length === 0) {
    listEl.innerHTML = `
      <div class="py-8 px-4 text-center flex flex-col items-center justify-center gap-2.5">
        <div class="w-11 h-11 rounded-2xl bg-teal-50 border border-teal-200/80 text-[#16b3ac] flex items-center justify-center">
          <span class="material-symbols-outlined text-2xl" aria-hidden="true">forum</span>
        </div>
        <div class="text-xs font-bold text-slate-800">Belum ada sesi konsultasi</div>
        <p class="text-[11px] text-slate-500 max-w-xs">Mulai percakapan baru dengan memilih topik dan keperluan konsultasi.</p>
        <button type="button" onclick="openGuidedChatModal()" class="mt-1 px-3.5 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-2xs cursor-pointer transition">
          <span class="material-symbols-outlined text-sm" aria-hidden="true">add_comment</span>
          <span>Mulai Konsultasi</span>
        </button>
      </div>
    `;
    return;
  }

  listEl.innerHTML = threads.map((t) => {
    const isActive = String(t.id) === String(picChatActiveThreadId);
    const statusBadge = t.status === 'RESOLVED'
      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
      : (t.status === 'IN_PROGRESS' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-amber-50 text-amber-800 border-amber-200');
    const unreadDot = t.unread_count > 0
      ? `<span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white">${t.unread_count}</span>`
      : '';
    const initials = getContactInitials(t.doctor_name);
    return `
      <button type="button" onclick="openPicChatThread('${escChatHtml(t.id)}')" class="w-full text-left p-3 rounded-2xl border transition cursor-pointer flex items-start gap-3 ${isActive ? 'bg-teal-50/90 border-[#16b3ac] shadow-2xs' : 'bg-white border-slate-200/80 hover:border-teal-300'}">
        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#16b3ac] to-[#0f766e] text-white font-black text-xs flex items-center justify-center shrink-0 shadow-2xs">${escChatHtml(initials)}</div>
        <div class="min-w-0 flex-1">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-900 break-words leading-snug">${escChatHtml(t.doctor_name)}</span>
            <div class="flex items-center gap-1 shrink-0">
              ${unreadDot}
              <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border ${statusBadge}">${escChatHtml(t.status)}</span>
            </div>
          </div>
          <div class="text-[11px] font-semibold text-[#0f766e] break-words leading-snug mt-0.5">${escChatHtml(t.topic_label)} &bull; ${escChatHtml(t.service_label)}</div>
          <div class="text-[10px] text-slate-500 mt-1 break-words leading-snug">
            ${escChatHtml(t.branch_name)} &bull; <span class="font-mono">${escChatHtml(t.ticket_code)}</span>
          </div>
          <div class="text-[10px] text-slate-400 mt-0.5 font-mono">
            ${escChatHtml(t.last_message_at)}
          </div>
        </div>
      </button>
    `;
  }).join('');
}

function filterPicChatThreads() {
  const q = (document.getElementById('picChatSearchInput')?.value || '').trim().toLowerCase();
  if (!q) {
    renderPicChatThreadItems(picChatCachedThreads);
    return;
  }
  const filtered = picChatCachedThreads.filter((t) =>
    `${t.doctor_name} ${t.ticket_code} ${t.topic_label} ${t.service_label} ${t.branch_name}`.toLowerCase().includes(q)
  );
  renderPicChatThreadItems(filtered);
}

function escChatHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getPicChatCsrf() {
  return window.__POGI_PIC_CHAT_CONFIG__?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function renderPicChatListSkeleton(count = 3) {
  return Array.from({ length: count }).map(() => `
    <div class="p-3 rounded-2xl bg-white/80 border border-slate-200/80 flex items-start gap-3" aria-hidden="true">
      <div class="pogi-skeleton w-10 h-10 rounded-full shrink-0"></div>
      <div class="flex-1 space-y-2 min-w-0">
        <div class="flex items-center justify-between gap-2">
          <div class="pogi-skeleton h-3.5 w-3/5 rounded-md"></div>
          <div class="pogi-skeleton h-4 w-12 rounded-full"></div>
        </div>
        <div class="pogi-skeleton h-3 w-4/5 rounded-md"></div>
        <div class="pogi-skeleton h-2.5 w-2/3 rounded-md"></div>
      </div>
    </div>
  `).join('');
}

function renderPicChatMessagesSkeleton() {
  return `
    <div class="space-y-3 py-2" aria-hidden="true">
      <div class="flex justify-start">
        <div class="w-full max-w-sm p-3.5 rounded-2xl rounded-tl-sm bg-white border border-slate-200/80 space-y-2">
          <div class="pogi-skeleton h-2.5 w-28 rounded-md"></div>
          <div class="pogi-skeleton h-3 w-full rounded-md"></div>
          <div class="pogi-skeleton h-3 w-4/5 rounded-md"></div>
        </div>
      </div>
      <div class="flex justify-end">
        <div class="w-full max-w-xs p-3.5 rounded-2xl rounded-tr-sm bg-teal-50/70 border border-teal-200/60 space-y-2">
          <div class="pogi-skeleton h-2.5 w-24 rounded-md"></div>
          <div class="pogi-skeleton h-3 w-full rounded-md"></div>
          <div class="pogi-skeleton h-3 w-2/3 rounded-md"></div>
        </div>
      </div>
      <div class="flex justify-start">
        <div class="w-full max-w-xs p-3.5 rounded-2xl rounded-tl-sm bg-white border border-slate-200/80 space-y-2">
          <div class="pogi-skeleton h-2.5 w-32 rounded-md"></div>
          <div class="pogi-skeleton h-3 w-5/6 rounded-md"></div>
        </div>
      </div>
    </div>
  `;
}

function setPicChatHeaderLoading(isLoading) {
  const skel = document.getElementById('picChatHeaderSkeleton');
  const content = document.getElementById('picChatHeaderContent');
  if (skel) skel.classList.toggle('hidden', !isLoading);
  if (content) {
    content.classList.toggle('hidden', isLoading);
    content.classList.toggle('flex', !isLoading);
  }
}

async function loadPicChatThreads(silent = false) {
  const listEl = document.getElementById('picChatThreadList');
  const badgeEl = document.getElementById('picChatUnreadBadge');
  const statusFilter = document.getElementById('picChatStatusFilter')?.value || '';
  const baseUrl = window.__POGI_PIC_CHAT_CONFIG__?.threadsUrl || '/chat/threads';
  const url = statusFilter ? `${baseUrl}?status=${encodeURIComponent(statusFilter)}` : baseUrl;

  if (listEl && !silent && !picChatThreadsLoadedOnce) {
    listEl.setAttribute('aria-busy', 'true');
    listEl.innerHTML = renderPicChatListSkeleton(3);
  }

  try {
    const res = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store', skipGlobalLoading: true });
    const data = await res.json();
    if (!res.ok || !data.success) throw new Error(data.message || 'Gagal memuat percakapan.');

    const threads = data.threads || [];
    picChatCachedThreads = threads;
    const unreadTotal = Number(data.unread_total || 0);
    if (badgeEl) {
      badgeEl.textContent = `${unreadTotal} baru`;
      badgeEl.classList.toggle('hidden', unreadTotal <= 0);
    }

    if (listEl) listEl.setAttribute('aria-busy', 'false');
    filterPicChatThreads();
    picChatThreadsLoadedOnce = true;

    // Untuk Dokter: chat langsung 1 arah ke PIC terkait — otomatis buka thread terbaru
    const isDoctorView = Boolean(window.__POGI_PIC_CHAT_CONFIG__?.isDoctor);
    if (isDoctorView && !picChatActiveThreadId && threads.length > 0) {
      openPicChatThread(threads[0].id);
    }
  } catch (err) {
    if (listEl && !silent && !picChatThreadsLoadedOnce) {
      listEl.setAttribute('aria-busy', 'false');
      listEl.innerHTML = '<div class="p-4 text-center text-xs text-rose-600">Gagal memuat daftar konsultasi.</div>';
    }
  }
}

async function openPicChatThread(threadId, silent = false) {
  picChatActiveThreadId = threadId;
  if (!silent) {
    showMobileChatDetailView();
  }
  const emptyEl = document.getElementById('picChatEmptyState');
  const activeEl = document.getElementById('picChatActivePane');
  if (emptyEl) emptyEl.classList.add('hidden');
  if (activeEl) activeEl.classList.remove('hidden');

  if (!silent) {
    picChatLastRenderKey = '';
    setPicChatHeaderLoading(true);
    const box = document.getElementById('picChatMessagesBox');
    if (box) box.innerHTML = renderPicChatMessagesSkeleton();
  }

  try {
    const res = await fetch(`/chat/threads/${encodeURIComponent(threadId)}/messages`, {
      headers: { Accept: 'application/json' },
      cache: 'no-store',
      skipGlobalLoading: true
    });
    const data = await res.json();
    if (!res.ok || !data.success) throw new Error(data.message || 'Gagal memuat pesan.');

    const t = data.thread;
    picChatActiveStatus = t.status;
    const elTicket = document.getElementById('chatHeaderTicket');
    const elStatus = document.getElementById('chatHeaderStatus');
    const elTopic = document.getElementById('chatHeaderTopic');
    const elDoctor = document.getElementById('chatHeaderDoctor');
    const elMeta = document.getElementById('chatHeaderMeta');
    const elResolve = document.getElementById('chatResolveBtn');

    const isDoctor = Boolean(window.__POGI_PIC_CHAT_CONFIG__?.isDoctor);
    if (elTicket) elTicket.textContent = t.ticket_code;
    if (elStatus) elStatus.textContent = t.status;
    if (elTopic) elTopic.textContent = `${t.topic_label} • ${t.service_label}`;
    if (elDoctor) {
      elDoctor.textContent = isDoctor
        ? `${t.pic_name || 'Admin PIC POGI'} (Admin PIC Pendamping)`
        : `${t.doctor_name} (STR: ${t.doctor_str || '-'})`;
    }
    if (elMeta) {
      elMeta.textContent = isDoctor
        ? `${t.branch_name} • Dokter: ${t.doctor_name}`
        : `${t.branch_name} • PIC: ${t.pic_name} • Status SKP: ${t.doctor_skp_status || '-'}`;
    }
    if (elResolve) {
      elResolve.classList.toggle('hidden', isDoctor || !t.can_reply);
      elResolve.textContent = t.status === 'RESOLVED' ? 'Buka Kembali' : 'Tandai Selesai';
    }
    const switcher = document.getElementById('doctorThreadSwitcher');
    if (switcher && isDoctor) switcher.value = String(threadId);
    setPicChatHeaderLoading(false);

    const box = document.getElementById('picChatMessagesBox');
    const messages = data.messages || [];
    const renderKey = `${threadId}:${messages.length}:${messages[messages.length - 1]?.id || ''}`;
    if (box && (!silent || renderKey !== picChatLastRenderKey)) {
      const wasNearBottom = !silent || (box.scrollHeight - box.scrollTop - box.clientHeight) < 120;
      picChatLastRenderKey = renderKey;
      box.innerHTML = messages.map((m) => {
        if (m.sender_role === 'SYSTEM') {
          return `
            <div class="px-3.5 py-2.5 rounded-2xl bg-slate-50/95 border border-slate-200/80 text-[11px] text-slate-600 space-y-1">
              <div class="font-extrabold text-slate-800 flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-[#16b3ac]" aria-hidden="true">info</span>
                <span>${escChatHtml(m.sender_name)}</span>
              </div>
              <div class="whitespace-pre-line break-words leading-relaxed">${escChatHtml(String(m.body || '').trim())}</div>
            </div>
          `;
        }
        const isMine = (isDoctor && m.sender_role === 'DOKTER') || (!isDoctor && m.sender_role === 'PIC');
        const bodyClean = String(m.body || '').trim();
        const attHtml = renderChatAttachmentHtml(m.attachment, isMine);
        return `
          <div class="flex ${isMine ? 'justify-end' : 'justify-start'}">
            <div class="max-w-[80%] px-3.5 py-2.5 rounded-2xl text-xs shadow-2xs space-y-1 ${isMine ? 'bg-[#16b3ac] text-white rounded-tr-sm' : 'bg-white border border-slate-200/90 text-slate-800 rounded-tl-sm'}">
              <div class="flex items-center justify-between gap-3">
                <span class="text-[10px] font-extrabold ${isMine ? 'text-teal-50' : 'text-[#0f766e]'}">${escChatHtml(m.sender_name)}</span>
              </div>
              ${bodyClean ? `<div class="whitespace-pre-line break-words leading-relaxed">${escChatHtml(bodyClean)}</div>` : ''}
              ${attHtml}
              <div class="text-[10px] text-right pt-0.5 ${isMine ? 'text-teal-50/90' : 'text-slate-400'}">${escChatHtml(m.created_at)}</div>
            </div>
          </div>
        `;
      }).join('');
      if (wasNearBottom) box.scrollTop = box.scrollHeight;
    }

    if (!silent) loadPicChatThreads(true);
  } catch (err) {
    setPicChatHeaderLoading(false);
    if (!silent && typeof showToast === 'function') {
      showToast(window.pogiFormatError ? window.pogiFormatError(err, 'Gagal memuat percakapan.') : 'Gagal memuat percakapan.', 'error');
    }
  }
}

const PIC_QUICK_REPLY_TEMPLATES = {
  salam: 'Selamat pagi/siang, Dok. Terima kasih telah menghubungi saya selaku Admin PIC pendamping Anda. Saat ini berkas Anda sedang saya periksa dan akan segera saya kabari perkembangannya di chat ini.',
  verified: 'Terima kasih, Dok. Berkas & kredit SKP Anda sudah saya verifikasi dan saldo SKP telah diperbarui pada sistem. Silakan cek kembali di menu Ringkasan SKP Saya.',
  kelengkapan: 'Mohon izin, Dok. Untuk kelengkapan verifikasi, silakan kirimkan dokumen pendukung (PDF/foto, maks. 5 MB) langsung melalui tombol lampiran di chat ini atau unggah lewat menu Berkas & Bukti SKP. Terima kasih.'
};

function syncPicQuickReplyButtons() {
  const input = document.getElementById('picChatReplyInput');
  const currentVal = (input?.value || '').trim();
  const buttons = document.querySelectorAll('#picQuickReplyGroup .pic-quick-reply-btn');
  buttons.forEach((btn) => {
    const key = btn.getAttribute('data-quick-reply-key') || '';
    const template = PIC_QUICK_REPLY_TEMPLATES[key] || '';
    const isActive = Boolean(template) && currentVal === template;
    btn.disabled = isActive;
    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    btn.classList.toggle('bg-teal-50', isActive);
    btn.classList.toggle('border-[#16b3ac]', isActive);
    btn.classList.toggle('text-[#0f766e]', isActive);
    btn.classList.toggle('cursor-not-allowed', isActive);
    btn.classList.toggle('opacity-75', isActive);
    btn.classList.toggle('bg-white', !isActive);
    btn.classList.toggle('border-slate-200/90', !isActive);
    btn.classList.toggle('text-slate-700', !isActive);
    btn.classList.toggle('cursor-pointer', !isActive);
  });
}

function insertPicQuickReply(keyOrText) {
  const input = document.getElementById('picChatReplyInput');
  if (!input) return;
  const text = PIC_QUICK_REPLY_TEMPLATES[keyOrText] || String(keyOrText || '');
  if (!text) return;
  if (input.value.trim() === text) return;
  input.value = text;
  syncPicQuickReplyButtons();
  input.focus();
}

async function submitPicChatReply(e) {
  e.preventDefault();
  if (!picChatActiveThreadId) return;
  const input = document.getElementById('picChatReplyInput');
  const body = (input?.value || '').trim();
  const file = picChatPendingFile;
  if (!body && !file) return;

  const btn = document.getElementById('picChatSendBtn');
  const origBtnHtml = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.classList.add('opacity-80', 'cursor-wait');
    btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin" aria-hidden="true">progress_activity</span><span>Mengirim...</span>';
  }
  try {
    let fetchOpts;
    if (file) {
      const fd = new FormData();
      fd.append('body', body);
      fd.append('attachment', file);
      fetchOpts = {
        method: 'POST',
        skipGlobalLoading: true,
        headers: {
          Accept: 'application/json',
          'X-CSRF-TOKEN': getPicChatCsrf()
        },
        body: fd
      };
    } else {
      fetchOpts = {
        method: 'POST',
        skipGlobalLoading: true,
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': getPicChatCsrf()
        },
        body: JSON.stringify({ body })
      };
    }

    const res = await fetch(`/chat/threads/${encodeURIComponent(picChatActiveThreadId)}/messages`, fetchOpts);
    const data = await res.json().catch(() => ({}));
    if (res.ok && data.success) {
      if (input) input.value = '';
      syncPicQuickReplyButtons();
      clearPicChatAttachment();
      await openPicChatThread(picChatActiveThreadId, true);
      const box = document.getElementById('picChatMessagesBox');
      if (box) box.scrollTop = box.scrollHeight;
      loadPicChatThreads(true);
    } else if (typeof showToast === 'function') {
      showToast(data.message || 'Gagal mengirim pesan.', 'error');
    }
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.classList.remove('opacity-80', 'cursor-wait');
      if (origBtnHtml) btn.innerHTML = origBtnHtml;
    }
  }
}

async function togglePicChatStatus() {
  if (!picChatActiveThreadId) return;
  const nextStatus = picChatActiveStatus === 'RESOLVED' ? 'OPEN' : 'RESOLVED';
  const res = await fetch(`/chat/threads/${encodeURIComponent(picChatActiveThreadId)}/status`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': getPicChatCsrf()
    },
    body: JSON.stringify({ status: nextStatus })
  });
  const data = await res.json().catch(() => ({}));
  if (res.ok && data.success) {
    if (typeof showToast === 'function') showToast(data.message || 'Status diperbarui.', 'success');
    await openPicChatThread(picChatActiveThreadId);
  }
}

// Guided Pre-Chat Triage Modal
function openGuidedChatModal() {
  guidedSelectedTopic = null;
  guidedSelectedService = null;
  renderGuidedTopics();
  document.getElementById('guidedStep1')?.classList.remove('hidden');
  document.getElementById('guidedStep2')?.classList.add('hidden');
  document.getElementById('guidedStep3')?.classList.add('hidden');
  document.getElementById('guidedSubmitBtn')?.classList.add('hidden');
  const msgEl = document.getElementById('guidedInitialMessage');
  if (msgEl) msgEl.value = '';

  if (typeof window.PogiDrawer !== 'undefined' && typeof window.PogiDrawer.open === 'function') {
    window.PogiDrawer.open('guidedChatModal');
  } else {
    document.getElementById('guidedChatModal')?.classList.remove('hidden');
  }
}

function closeGuidedChatModal() {
  if (typeof window.PogiDrawer !== 'undefined' && typeof window.PogiDrawer.close === 'function') {
    window.PogiDrawer.close('guidedChatModal');
  } else {
    document.getElementById('guidedChatModal')?.classList.add('hidden');
  }
}

function renderGuidedTopics() {
  const container = document.getElementById('guidedTopicOptions');
  const topics = window.__POGI_PIC_CHAT_CONFIG__?.topics || [];
  if (!container) return;
  container.innerHTML = topics.map((t) => `
    <button type="button" onclick="selectGuidedTopic('${escChatHtml(t.code)}')" class="w-full text-left p-3 rounded-xl bg-white border border-slate-200 hover:border-[#16b3ac] hover:bg-teal-50/50 transition flex items-start gap-3 cursor-pointer">
      <span class="material-symbols-outlined text-[#16b3ac] text-xl mt-0.5">${escChatHtml(t.icon || 'help')}</span>
      <div>
        <div class="font-extrabold text-slate-900">${escChatHtml(t.label)}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">${escChatHtml(t.subtitle || '')}</div>
      </div>
    </button>
  `).join('');
}

function selectGuidedTopic(topicCode) {
  const topics = window.__POGI_PIC_CHAT_CONFIG__?.topics || [];
  guidedSelectedTopic = topics.find((t) => t.code === topicCode) || null;
  if (!guidedSelectedTopic) return;

  const svcEl = document.getElementById('guidedServiceOptions');
  if (svcEl) {
    svcEl.innerHTML = (guidedSelectedTopic.services || []).map((s) => `
      <button type="button" onclick="selectGuidedService('${escChatHtml(s.code)}')" class="w-full text-left p-3 rounded-xl bg-white border border-slate-200 hover:border-[#16b3ac] hover:bg-teal-50/50 transition font-bold text-slate-800 flex items-center justify-between gap-2 cursor-pointer">
        <span>${escChatHtml(s.label)}</span>
        <span class="material-symbols-outlined text-slate-400 text-base">chevron_right</span>
      </button>
    `).join('');
  }
  document.getElementById('guidedStep1')?.classList.add('hidden');
  document.getElementById('guidedStep2')?.classList.remove('hidden');
  document.getElementById('guidedStep3')?.classList.add('hidden');
  document.getElementById('guidedSubmitBtn')?.classList.add('hidden');
}

function selectGuidedService(serviceCode) {
  if (!guidedSelectedTopic) return;
  guidedSelectedService = (guidedSelectedTopic.services || []).find((s) => s.code === serviceCode) || null;
  if (!guidedSelectedService) return;

  const sumEl = document.getElementById('guidedSelectedSummary');
  const helpEl = document.getElementById('guidedSelfHelpText');
  if (sumEl) sumEl.textContent = `${guidedSelectedTopic.label} — ${guidedSelectedService.label}`;
  if (helpEl) helpEl.textContent = guidedSelectedService.self_help || '';

  document.getElementById('guidedStep2')?.classList.add('hidden');
  document.getElementById('guidedStep3')?.classList.remove('hidden');
  document.getElementById('guidedSubmitBtn')?.classList.remove('hidden');
}

function backToGuidedStep1() {
  document.getElementById('guidedStep1')?.classList.remove('hidden');
  document.getElementById('guidedStep2')?.classList.add('hidden');
  document.getElementById('guidedStep3')?.classList.add('hidden');
  document.getElementById('guidedSubmitBtn')?.classList.add('hidden');
}

function backToGuidedStep2() {
  document.getElementById('guidedStep2')?.classList.remove('hidden');
  document.getElementById('guidedStep3')?.classList.add('hidden');
  document.getElementById('guidedSubmitBtn')?.classList.add('hidden');
}

async function submitGuidedChatThread() {
  if (!guidedSelectedTopic || !guidedSelectedService) {
    if (typeof showToast === 'function') showToast('Mohon pilih jenis keperluan dan layanan terlebih dahulu.', 'warning');
    return;
  }
  const msg = (document.getElementById('guidedInitialMessage')?.value || '').trim();
  if (msg.length < 5) {
    if (typeof showToast === 'function') showToast('Mohon tuliskan detail singkat pertanyaan Anda (minimal 5 karakter).', 'warning');
    return;
  }

  const btn = document.getElementById('guidedSubmitBtn');
  if (btn) btn.disabled = true;
  try {
    const res = await fetch(window.__POGI_PIC_CHAT_CONFIG__?.storeThreadUrl || '/chat/threads', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': getPicChatCsrf()
      },
      body: JSON.stringify({
        topic_code: guidedSelectedTopic.code,
        service_code: guidedSelectedService.code,
        message: msg
      })
    });
    const data = await res.json().catch(() => ({}));
    if (res.ok && data.success) {
      if (typeof showToast === 'function') showToast(data.message || 'Konsultasi berhasil dikirim ke Admin PIC.', 'success');
      closeGuidedChatModal();
      await loadPicChatThreads();
      if (data.data?.id) await openPicChatThread(data.data.id);
    } else if (typeof showToast === 'function') {
      showToast(data.message || 'Gagal memulai sesi konsultasi.', 'error');
    }
  } finally {
    if (btn) btn.disabled = false;
  }
}

async function pollPicChatNow() {
  if (picChatPollInFlight || document.visibilityState !== 'visible') return;
  picChatPollInFlight = true;
  try {
    const tasks = [loadPicChatThreads(true)];
    if (picChatActiveThreadId) {
      tasks.push(openPicChatThread(picChatActiveThreadId, true));
    }
    await Promise.all(tasks);
  } finally {
    picChatPollInFlight = false;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  loadPicChatThreads();
  const params = new URLSearchParams(window.location.search);
  const openId = params.get('thread');
  if (openId) openPicChatThread(openId);

  picChatPollTimer = window.setInterval(pollPicChatNow, 2500);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') pollPicChatNow();
  });
  window.addEventListener('focus', pollPicChatNow);
});
