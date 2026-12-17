    let leafletMap = null;
    let geoJsonLayer = null;
    const provinceLayerMap = {};

    document.addEventListener('DOMContentLoaded', () => {
      initRecentActivities();
      initTopProvincesList();
      initInteractiveIndonesiaMap();

      const currentUser = (typeof PogiStore !== 'undefined') ? PogiStore.getCurrentUser() : null;
      if (currentUser && currentUser.role === 'ADMIN_CABANG' && currentUser.branch && currentUser.branch !== 'Nasional') {
        const bLow = currentUser.branch.toLowerCase();
        let sKey = 'jabar';
        if (bLow.includes('dki') || bLow.includes('jakarta')) sKey = 'dki';
        else if (bLow.includes('timur')) sKey = 'jatim';
        const orgBtn = document.getElementById('headerOrgScopeBtn');
        if (orgBtn) orgBtn.setAttribute('disabled', 'true');
      }
    });

    function initRecentActivities() {
      const container = document.getElementById('recentActivityList');
      if (!container || container.children.length > 0) return; // Already rendered server-side

      const acts = (POGI_SERVER_DATA && POGI_SERVER_DATA.recentActivities && POGI_SERVER_DATA.recentActivities.length)
        ? POGI_SERVER_DATA.recentActivities.slice(0, 3)
        : [];
      if (acts.length > 0) {
        const esc = typeof window.pogiEscapeHtml === 'function' ? window.pogiEscapeHtml : (v) => String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        container.innerHTML = acts.map(a => `
          <div class="p-3.5 rounded-2xl bg-white/85 border border-white/95 shadow-2xs flex items-start gap-3 text-xs">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#16b3ac] to-[#0d9488] text-white flex items-center justify-center shrink-0 shadow-xs ring-2 ring-white mt-0.5">
              <span class="material-symbols-outlined text-base">task_alt</span>
            </div>
            <div class="min-w-0 flex-1 space-y-1">
              <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5">
                <span class="font-extrabold text-slate-900 leading-snug">${esc(a.action)}</span>
                <span class="text-[10px] text-slate-400 font-semibold whitespace-nowrap shrink-0">${esc(a.timestamp)}</span>
              </div>
              <div class="text-[11px] font-semibold text-[#0f766e] truncate">${esc(a.actor)}</div>
              <div class="text-[11px] text-slate-600 break-words leading-relaxed">${esc(a.details)}</div>
            </div>
          </div>
        `).join('');
      }
    }

    function initTopProvincesList() {
      const container = document.getElementById('topProvincesList');
      if (!container || container.children.length > 0) return; // Already rendered server-side

      const topList = (POGI_SERVER_DATA && POGI_SERVER_DATA.topProvinces && POGI_SERVER_DATA.topProvinces.length)
        ? POGI_SERVER_DATA.topProvinces
        : [];

      container.innerHTML = topList.map(item => {
        const rate = item.completionRate || 0;
        let dotColor = 'bg-[#dc2626]';
        let badgeColor = 'bg-red-50 text-red-700 border-red-200';

        if (rate >= 85) {
          dotColor = 'bg-[#16a34a]';
          badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (rate >= 50) {
          dotColor = 'bg-[#eab308]';
          badgeColor = 'bg-amber-50 text-amber-800 border-amber-200';
        }

        return `
          <div role="button" tabindex="0" class="flex items-center justify-between py-1.5 px-2.5 rounded-xl hover:bg-slate-50 transition cursor-pointer border border-transparent hover:border-slate-200"
               data-branch-id="${window.pogiEscapeHtml(item.id || '')}"
               data-province-name="${window.pogiEscapeHtml(item.name)}"
               onmouseenter="highlightMapProvince(this.dataset.provinceName)"
               onmouseleave="resetMapProvince(this.dataset.provinceName)"
               onclick="openProvinceHospitalsModal(this.dataset.provinceName, this.dataset.branchId)">
            <div class="flex items-center gap-2 min-w-0">
              <span class="w-2.5 h-2.5 rounded-full ${dotColor} shrink-0 shadow-2xs"></span>
              <span class="font-bold text-slate-800 break-words leading-snug text-xs">${window.pogiEscapeHtml(item.name)}</span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <span class="text-[10px] text-slate-400 font-semibold">${item.doctors} Dokter</span>
              <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold border ${badgeColor}">
                ${rate.toFixed(0)}%
              </span>
            </div>
          </div>
        `;
      }).join('');
    }

    const branchMarkerMap = {};

    function initInteractiveIndonesiaMap() {
      const mapContainer = document.getElementById('interactiveIndonesiaMap');
      if (!mapContainer || typeof L === 'undefined' || typeof INDONESIA_38_GEOJSON === 'undefined') return;

      leafletMap = L.map('interactiveIndonesiaMap', {
        center: [-2.5, 118.0],
        zoom: 4.8,
        minZoom: 3.5,
        maxZoom: 7,
        zoomSnap: 0.05,
        zoomDelta: 0.25,
        zoomControl: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
        dragging: true,
        attributionControl: false
      });

      // Base Indonesia Map (neutral soft slate, because multiple POGI branches can exist in one province)
      geoJsonLayer = L.geoJSON(INDONESIA_38_GEOJSON, {
        interactive: false,
        style: function() {
          return {
            fillColor: '#e2e8f0',
            weight: 1,
            opacity: 1,
            color: '#ffffff',
            fillOpacity: 0.9
          };
        }
      }).addTo(leafletMap);

      const BRANCH_COORDS = {
        'POGI-11': [5.5483, 95.3238],     // Aceh (Banda Aceh)
        'POGI-12': [3.5952, 98.6722],     // Sumatera Utara (Medan)
        'POGI-13': [-0.9471, 100.4172],   // Sumatera Barat (Padang)
        'POGI-14': [0.5071, 101.4478],    // Riau (Pekanbaru)
        'POGI-21': [1.0456, 104.0305],    // Kepulauan Riau (Batam)
        'POGI-15': [-1.6101, 103.6131],   // Jambi
        'POGI-16': [-2.9761, 104.7754],   // Sumatera Selatan (Palembang)
        'POGI-17': [-3.7928, 102.2608],   // Bengkulu
        'POGI-18': [-5.4292, 105.2610],   // Lampung (Bandar Lampung)
        'POGI-19': [-2.1316, 106.1169],   // Bangka Belitung (Pangkalpinang)
        'POGI-36': [-6.1994, 106.6317],   // Banten (Tangerang)
        'POGI-31': [-6.2088, 106.8456],   // Jakarta
        'POGI-32': [-6.9175, 107.6191],   // Jawa Barat (Bandung)
        'POGI-BMS': [-7.4243, 109.2302],  // Banyumas (Purwokerto)
        'POGI-33': [-6.9667, 110.4167],   // Semarang
        'POGI-SLO': [-7.5755, 110.8243],  // Surakarta (Solo)
        'POGI-34': [-7.7956, 110.3695],   // Yogyakarta
        'POGI-35': [-7.2575, 112.7521],   // Surabaya
        'POGI-MLG': [-7.9666, 112.6326],  // Malang
        'POGI-51': [-8.6705, 115.2126],   // Bali (Denpasar)
        'POGI-52': [-8.5833, 116.1167],   // NTB (Mataram)
        'POGI-53': [-10.1772, 123.6070],  // NTT (Kupang)
        'POGI-61': [-0.0263, 109.3425],   // Kalimantan Barat (Pontianak)
        'POGI-62': [-2.2161, 113.9135],   // Kalimantan Tengah (Palangka Raya)
        'POGI-63': [-3.3194, 114.5908],   // Kalimantan Selatan (Banjarmasin)
        'POGI-64': [-1.2379, 116.8529],   // Kalimantan Timur (Balikpapan)
        'POGI-65': [3.3000, 117.6333],    // Kalimantan Utara (Tarakan)
        'POGI-71': [1.4748, 124.8421],    // Sulawesi Utara (Manado)
        'POGI-75': [0.5435, 123.0568],    // Gorontalo
        'POGI-72': [-0.8917, 119.8707],   // Sulawesi Tengah (Palu)
        'POGI-MKS': [-5.1477, 119.4327],  // Makassar
        'POGI-74': [-3.9985, 122.5129],   // Sulawesi Tenggara (Kendari)
        'POGI-81': [-3.6954, 128.1814],   // Maluku (Ambon)
        'POGI-82': [0.7893, 127.3658],    // Maluku Utara (Ternate)
        'POGI-91': [-0.8833, 131.2667],   // Papua Barat (Sorong)
        'POGI-92': [-2.5916, 140.6690]    // Papua (Jayapura)
      };

      const BRANCH_NAME_FALLBACK_COORDS = {
        'aceh': [5.5483, 95.3238],
        'sumatera utara': [3.5952, 98.6722],
        'sumatera barat': [-0.9471, 100.4172],
        'riau': [0.5071, 101.4478],
        'kepulauan riau': [1.0456, 104.0305],
        'jambi': [-1.6101, 103.6131],
        'sumatera selatan': [-2.9761, 104.7754],
        'bengkulu': [-3.7928, 102.2608],
        'lampung': [-5.4292, 105.2610],
        'bangka belitung': [-2.1316, 106.1169],
        'banten': [-6.1994, 106.6317],
        'jakarta': [-6.2088, 106.8456],
        'jawa barat': [-6.9175, 107.6191],
        'banyumas': [-7.4243, 109.2302],
        'semarang': [-6.9667, 110.4167],
        'surakarta': [-7.5755, 110.8243],
        'yogyakarta': [-7.7956, 110.3695],
        'surabaya': [-7.2575, 112.7521],
        'malang': [-7.9666, 112.6326],
        'bali': [-8.6705, 115.2126],
        'ntb': [-8.5833, 116.1167],
        'ntt': [-10.1772, 123.6070],
        'kalimantan barat': [-0.0263, 109.3425],
        'kalimantan tengah': [-2.2161, 113.9135],
        'kalimantan selatan': [-3.3194, 114.5908],
        'kalimantan timur': [-1.2379, 116.8529],
        'kalimantan utara': [3.3000, 117.6333],
        'sulawesi utara': [1.4748, 124.8421],
        'gorontalo': [0.5435, 123.0568],
        'sulawesi tengah': [-0.8917, 119.8707],
        'makassar': [-5.1477, 119.4327],
        'sulawesi tenggara': [-3.9985, 122.5129],
        'maluku': [-3.6954, 128.1814],
        'maluku utara': [0.7893, 127.3658],
        'papua barat': [-0.8833, 131.2667],
        'papua': [-2.5916, 140.6690]
      };

      function getBranchCoords(branch) {
        if (branch.latitude !== null && branch.latitude !== undefined && branch.longitude !== null && branch.longitude !== undefined) {
          const lat = Number(branch.latitude);
          const lng = Number(branch.longitude);
          if (!Number.isNaN(lat) && !Number.isNaN(lng) && (lat !== 0 || lng !== 0)) {
            return [lat, lng];
          }
        }
        if (branch.code && BRANCH_COORDS[branch.code]) return BRANCH_COORDS[branch.code];
        const lower = (branch.name || '').toLowerCase();
        for (const k in BRANCH_NAME_FALLBACK_COORDS) {
          if (lower.includes(k)) return BRANCH_NAME_FALLBACK_COORDS[k];
        }
        return null;
      }

      function getBranchMarkerColor(doctors, rate) {
        if (!doctors || doctors === 0) return '#94a3b8';
        if (rate >= 85) return '#16a34a';
        if (rate >= 50) return '#eab308';
        return '#dc2626';
      }

      const branchList = (POGI_SERVER_DATA && POGI_SERVER_DATA.topBranchesPreview && POGI_SERVER_DATA.topBranchesPreview.length)
        ? POGI_SERVER_DATA.topBranchesPreview
        : [];

      branchList.forEach(b => {
        const coords = getBranchCoords(b);
        if (!coords) return;
        const doctors = Number(b.total || b.doctors || 0);
        const complete = Number(b.complete || 0);
        const incomplete = Math.max(0, doctors - complete);
        const rate = doctors > 0 ? Math.round((complete / doctors) * 1000) / 10 : 0;
        const fillColor = getBranchMarkerColor(doctors, rate);
        const baseRadius = doctors > 0 ? Math.min(13, Math.max(7, 6 + Math.sqrt(doctors))) : 6;

        const marker = L.circleMarker(coords, {
          radius: baseRadius,
          fillColor: fillColor,
          color: '#ffffff',
          weight: 2,
          opacity: 1,
          fillOpacity: 0.95
        }).addTo(leafletMap);

        marker._pogiBaseStyle = { radius: baseRadius, color: '#ffffff', weight: 2, fillOpacity: 0.95 };
        branchMarkerMap[(b.name || '').toLowerCase()] = marker;

        let statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-red-900/90 text-red-200 border border-red-500/50">● Sangat Kurang</span>';
        if (doctors === 0) {
          statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-800 text-slate-300 border border-slate-600">0 Dokter</span>';
        } else if (rate >= 85) {
          statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-emerald-900/90 text-emerald-200 border border-emerald-500/50">● Terpenuhi</span>';
        } else if (rate >= 50) {
          statusBadge = '<span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-amber-900/90 text-amber-200 border border-amber-500/50">● Hampir Memenuhi</span>';
        }

        const chairLine = b.chairName
          ? `<div class="text-[10px] text-emerald-300 font-semibold mb-1">${window.pogiEscapeHtml(b.chairName)}</div>`
          : '';

        marker.bindTooltip(`
          <div class="text-left font-sans p-1">
            <div class="flex items-center justify-between gap-3 mb-0.5">
              <div class="font-black text-white text-xs">${window.pogiEscapeHtml(b.name)}</div>
              ${statusBadge}
            </div>
            ${chairLine}
            <div class="text-[11px] text-slate-200 font-bold">${doctors} Dokter Obgyn</div>
            <div class="text-[10px] text-slate-300 mt-0.5">Target SKP Terpenuhi: <strong class="text-white">${complete} / ${doctors} (${rate.toFixed(0)}%)</strong></div>
            <div class="text-[10px] text-rose-300 font-semibold mt-0.5">Belum Melengkapi SKP: ${incomplete} Dokter</div>
          </div>
        `, { sticky: true });

        marker.on({
          mouseover: function(e) {
            const m = e.target;
            m.setStyle({ weight: 3, color: '#0f172a', fillOpacity: 1 });
            m.setRadius(baseRadius + 4);
            m.bringToFront();
          },
          mouseout: function(e) {
            const m = e.target;
            m.setStyle(m._pogiBaseStyle);
            m.setRadius(baseRadius);
          },
          click: function() {
            openProvinceHospitalsModal(b.name, b.id);
          }
        });
      });

      // Fit map bounds edge-to-edge (Aceh to Papua) using fractional zoomSnap
      const fitIndonesiaBounds = () => {
        if (!leafletMap || !geoJsonLayer) return;
        leafletMap.invalidateSize({ animate: false });
        leafletMap.fitBounds(geoJsonLayer.getBounds(), { padding: [2, 2], animate: false });
      };
      fitIndonesiaBounds();
      setTimeout(fitIndonesiaBounds, 180);

      let mapResizeTimer = null;
      window.addEventListener('resize', () => {
        clearTimeout(mapResizeTimer);
        mapResizeTimer = setTimeout(fitIndonesiaBounds, 150);
      });
    }

    function highlightMapProvince(name) {
      if (!branchMarkerMap) return;
      const key = (name || '').toLowerCase();
      const marker = branchMarkerMap[key];
      if (marker) {
        marker.setStyle({ weight: 3, color: '#0f172a', fillOpacity: 1 });
        marker.setRadius((marker._pogiBaseStyle?.radius || 8) + 5);
        marker.bringToFront();
        marker.openTooltip();
      }
    }

    function resetMapProvince(name) {
      if (!branchMarkerMap) return;
      const key = (name || '').toLowerCase();
      const marker = branchMarkerMap[key];
      if (marker) {
        if (marker._pogiBaseStyle) {
          marker.setStyle(marker._pogiBaseStyle);
          marker.setRadius(marker._pogiBaseStyle.radius);
        }
        marker.closeTooltip();
      }
    }

    const PROVINCE_MODAL_DOCTORS = new Map();

    async function sendProvinceDoctorWa(btnEl, docId) {
      const doc = PROVINCE_MODAL_DOCTORS.get(String(docId));
      if (!doc) return;
      const msg = `Yth. ${doc.name} (${doc.branch}), pengingat pemenuhan 160 SKP Kemenkes (capaian saat ini ${doc.total_credits} SKP).`;
      const origHtml = btnEl ? btnEl.innerHTML : '';
      if (btnEl) {
        btnEl.disabled = true;
        btnEl.innerHTML = '<span>Mengirim...</span>';
      }
      try {
        const res = await fetch((window.__POGI_DASHBOARD_CONFIG__?.followupUrl || "/dashboard/send-follow-up"), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DASHBOARD_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || ""),
            'Accept': 'application/json'
          },
          body: JSON.stringify({
            doctor_id: doc.id,
            target: doc.branch || 'all_incomplete',
            channels: ['whatsapp'],
            message: msg
          })
        });
        const data = await res.json();
        const rec = data.recipients?.[0] || {};
        if (res.ok && data.success && rec.wa_sent_via_gateway) {
          showToast(`Pengingat WhatsApp untuk ${doc.name} berhasil dikirim via gateway!`, 'success');
        } else if (res.ok && data.success && !rec.wa_url) {
          showToast(data.message || `Pengingat untuk ${doc.name} masuk antrean otomatis.`, 'success');
        } else if (rec.wa_url) {
          window.open(rec.wa_url, '_blank', 'noopener,noreferrer');
          showToast(data.message || `Membuka WhatsApp untuk ${doc.name}.`, 'info');
        } else {
          showToast(data.message || 'Gagal mengirim pesan WhatsApp.', 'error');
        }
      } catch (err) {
        showToast('Gagal menghubungi server untuk mengirim WhatsApp.', 'error');
      } finally {
        if (btnEl) {
          btnEl.disabled = false;
          btnEl.innerHTML = origHtml;
        }
      }
    }

    function openFollowUpModal(mode) {
      const m = document.getElementById('fuModal');
      if (m) {
        m.classList.remove('hidden');
        if (mode === 'lowest') {
          const t = document.getElementById('fuTarget');
          if (t) t.value = 'lowest_5';
        }
        const resBox = document.getElementById('fuWaResultBox');
        const resList = document.getElementById('fuWaResultList');
        if (resBox) resBox.classList.add('hidden');
        if (resList) resList.innerHTML = '';
      }
    }

    function closeFollowUpModal() {
      const m = document.getElementById('fuModal');
      if (m) m.classList.add('hidden');
    }

    function escapeFuHtml(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    async function sendFollowUpAction() {
      const targetSelect = document.getElementById('fuTarget');
      const target = targetSelect.value;
      const targetLabel = targetSelect.selectedOptions[0] ? targetSelect.selectedOptions[0].text : target;
      const message = document.getElementById('fuMessage').value;
      const waChecked = document.getElementById('fuChannelWa').checked;
      const emailChecked = document.getElementById('fuChannelEmail').checked;

      const channels = [];
      if (waChecked) channels.push('whatsapp');
      if (emailChecked) channels.push('email');

      if (channels.length === 0) {
        showToast('Pilih minimal satu kanal pengiriman (WhatsApp atau Email).', 'warning');
        return;
      }

      const btn = document.getElementById('btnSendFuSubmit');
      const originalText = btn.innerHTML;
      btn.setAttribute('disabled', 'true');
      btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">refresh</span><span>Menyiapkan Pengingat...</span>';

      try {
        const res = await fetch((window.__POGI_DASHBOARD_CONFIG__?.followupUrl || "/dashboard/send-follow-up"), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': (window.__POGI_DASHBOARD_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || ""),
            'Accept': 'application/json'
          },
          body: JSON.stringify({ target, channels, message })
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const recipients = Array.isArray(data.recipients) ? data.recipients : [];
          if (waChecked && recipients.length > 0) {
            const resBox = document.getElementById('fuWaResultBox');
            const resList = document.getElementById('fuWaResultList');
            const resCount = document.getElementById('fuWaResultCount');
            if (resCount) resCount.innerText = `${recipients.length} Dokter`;
            if (resList) {
              resList.innerHTML = recipients.map(r => {
                let statusBadge = `<span class="shrink-0 px-2 py-1 rounded-lg bg-slate-100 text-slate-500 text-[10px] font-bold">No. WA belum diisi</span>`;
                if (r.wa_sent_via_gateway) {
                  statusBadge = `<span class="shrink-0 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold">Terkirim Otomatis (WA Gateway)</span>`;
                } else if (data.wa_gateway_configured && r.phone && !r.wa_url) {
                  statusBadge = `<span class="shrink-0 px-2.5 py-1 rounded-lg bg-teal-50 text-[#0f766e] border border-teal-200 text-[10px] font-extrabold">Antrean Otomatis (OpenWA)</span>`;
                } else if (r.wa_url) {
                  statusBadge = `<a href="${escapeFuHtml(r.wa_url)}" target="_blank" rel="noopener noreferrer" class="shrink-0 px-2.5 py-1.5 rounded-lg bg-[#16b3ac] hover:bg-[#129993] text-white text-[10px] font-extrabold transition inline-flex items-center gap-1"><span>Buka WhatsApp &rarr;</span></a>`;
                }
                return `
                  <div class="p-2 rounded-xl bg-white border border-emerald-200/80 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                      <p class="font-bold text-slate-800 text-[11px] truncate">${escapeFuHtml(r.name)}</p>
                      <p class="text-[10px] text-slate-500 truncate">${escapeFuHtml(r.branch || '-')} &bull; ${escapeFuHtml(r.phone || 'Belum ada nomor WA')}</p>
                    </div>
                    ${statusBadge}
                  </div>
                `;
              }).join('');
            }
            if (resBox) resBox.classList.remove('hidden');

            const validRecipients = recipients.filter(r => Boolean(r.wa_url));
            if (!data.wa_gateway_configured && recipients.length === 1 && validRecipients.length === 1) {
              window.open(validRecipients[0].wa_url, '_blank', 'noopener,noreferrer');
            }
            const toastType = (emailChecked && data.email_configured === false) ? 'warning' : 'success';
            showToast(data.message || `Riwayat follow-up dicatat & tautan WhatsApp Web/App siap untuk ${recipients.length} dokter (${data.target_label}).`, toastType);
          } else {
            closeFollowUpModal();
            const toastType = (emailChecked && data.email_configured === false) ? 'warning' : 'success';
            showToast(data.message || `Sukses: ${data.recipients_count} notifikasi berhasil dicatat (${data.target_label}).`, toastType);
          }
        } else {
          showToast(data.message || 'Gagal mengirimkan notifikasi follow-up.', 'error');
        }
      } catch (err) {
        showToast('Terjadi kesalahan jaringan saat menyimpan riwayat pengingat.', 'error');
      } finally {
        btn.removeAttribute('disabled');
        btn.innerHTML = originalText;
      }
    }

    function launchKemenkesPortal(doctorId, doctorName) {
      showToast('Membuka Portal Kemenkes & mencatat riwayat kerja...', 'info');

      fetch((window.__POGI_DASHBOARD_CONFIG__?.kemenkesTrackUrl || "/kemenkes/track-access"), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': (window.__POGI_DASHBOARD_CONFIG__?.csrfToken || document.querySelector("meta[name=csrf-token]")?.content || "")
        },
        body: JSON.stringify({
          doctor_id: doctorId || null,
          doctor_name: doctorName || null,
          source: 'dashboard_hero_cta'
        })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          showToast('Sesi Kemenkes tercatat otomatis ke log kinerja admin!', 'success');
          window.open(data.portal_url || 'https://satusehat.kemkes.go.id/sdmk/login', '_blank', 'noopener,noreferrer');
        } else {
          window.open('https://satusehat.kemkes.go.id/sdmk/login', '_blank', 'noopener,noreferrer');
        }
      })
      .catch(() => {
        window.open('https://satusehat.kemkes.go.id/sdmk/login', '_blank', 'noopener,noreferrer');
      });
    }

    function selectOrgScope(scope, labelText) {
      if (scope === 'all') {
        window.location.href = '/dashboard';
      } else {
        window.location.href = '/dashboard?scope=' + encodeURIComponent(scope);
      }
    }

    function setCompletionMetric(mode) {
      const btnPct = document.getElementById('toggleMetricPct');
      const btnNum = document.getElementById('toggleMetricNum');
      if (!btnPct || !btnNum) return;

      if (mode === 'percentage') {
        btnPct.className = 'px-3.5 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition';
        btnNum.className = 'px-3.5 py-1.5 rounded-lg text-slate-500 hover:text-slate-900 font-bold transition';
        document.querySelectorAll('.stat-pct').forEach(el => el.classList.remove('hidden'));
        document.querySelectorAll('.stat-count').forEach(el => {
          el.classList.remove('font-extrabold', 'text-slate-900');
          el.classList.add('font-medium', 'text-slate-400');
        });
      } else {
        btnNum.className = 'px-3.5 py-1.5 rounded-lg bg-white text-slate-900 font-extrabold shadow-2xs transition';
        btnPct.className = 'px-3.5 py-1.5 rounded-lg text-slate-500 hover:text-slate-900 font-bold transition';
        document.querySelectorAll('.stat-pct').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.stat-count').forEach(el => {
          el.classList.remove('font-medium', 'text-slate-400');
          el.classList.add('font-extrabold', 'text-slate-900');
        });
      }
    }

    function escKpiHtml(str) {
      return String(str ?? '').replace(/[&<>"']/g, s => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
      }[s]));
    }

    function filterKpiDrilldownRows(q) {
      const term = (q || '').toLowerCase().trim();
      document.querySelectorAll('#kpiDrilldownModal .kpi-drill-row').forEach(row => {
        const text = (row.getAttribute('data-search') || '').toLowerCase();
        row.classList.toggle('hidden', term !== '' && !text.includes(term));
      });
    }

    function closeKpiDrilldownModal() {
      const m = document.getElementById('kpiDrilldownModal');
      if (m) m.classList.add('hidden');
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeKpiDrilldownModal();
    });

    function openKpiDrilldown(type) {
      const modal = document.getElementById('kpiDrilldownModal');
      const titleEl = document.getElementById('kpiModalTitle');
      const subEl = document.getElementById('kpiModalSubtitle');
      const iconBox = document.getElementById('kpiModalIconBox');
      const iconEl = document.getElementById('kpiModalIcon');
      const bodyEl = document.getElementById('kpiModalBody');
      const footerEl = document.getElementById('kpiModalFooterActions');
      if (!modal || !bodyEl) return;

      const d = POGI_SERVER_DATA || {};
      const totalDocs = Number(d.totalDoctors || 0);
      const targetTot = Number(d.targetTotal || 160);
      const branchSuffix = (d.activeScope && d.activeScope !== 'all') ? '&branch=' + encodeURIComponent(d.activeScopeLabel || '') : '';
      let footerHtml = '<button type="button" onclick="closeKpiDrilldownModal()" class="px-3.5 py-2 text-xs font-bold transition cursor-pointer">Tutup</button>';

      if (type === 'total') {
        titleEl.innerText = `Rincian Total Dokter Sp.OG (${totalDocs} Dokter)`;
        subEl.innerText = `Audit status akun, tahun siklus berjalan, dan cakupan cabang/RS (${d.activeScopeLabel || 'Nasional'})`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0';
        iconEl.innerText = 'group';

        const cy = d.cycleYearCounts || {};
        const branches = Array.isArray(d.topBranchesPreview) ? d.topBranchesPreview : [];
        const insts = Array.isArray(d.topInstitutionsPreview) ? d.topInstitutionsPreview : [];
        const isBranchFiltered = Boolean(d.activeScope && d.activeScope !== 'all');
        const yearBars = [1, 2, 3, 4, 5].map(y => {
          const cnt = Number(cy[y] || 0);
          const w = totalDocs > 0 ? Math.round((cnt / totalDocs) * 100) : 0;
          return `
            <div class="space-y-1">
              <div class="flex items-center justify-between text-[11px] font-bold">
                <span class="text-slate-700">Tahun Siklus ke-${y}</span>
                <span class="text-slate-900">${cnt} Dokter (${w}%)</span>
              </div>
              <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-2 rounded-full ${y >= 4 ? 'bg-amber-500' : 'bg-[#16b3ac]'}" style="width: ${w}%"></div>
              </div>
            </div>
          `;
        }).join('');

        const hierarchySection = isBranchFiltered ? (
          insts.length > 0 ? `
            <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
              <div class="flex items-center justify-between gap-2">
                <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Institusi / RS Jejaring di ${escKpiHtml(d.activeScopeLabel || 'Wilayah Ini')}</h4>
                <span class="text-[10px] font-bold text-slate-500">${insts.length} RS</span>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                ${insts.map(rs => `
                  <div role="button" tabindex="0" data-inst-id="${escKpiHtml(rs.id || '')}" data-branch-suffix="${escKpiHtml(branchSuffix)}" onclick="window.location.href='/doctors' + (this.dataset.instId ? '?institution_id=' + encodeURIComponent(this.dataset.instId) + (this.dataset.branchSuffix || '') : (this.dataset.branchSuffix ? '?' + this.dataset.branchSuffix.slice(1) : ''))"
                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-slate-100 hover:border-emerald-200 cursor-pointer transition">
                    <span class="font-bold text-slate-800 truncate">${escKpiHtml(rs.name)}</span>
                    <span class="text-[11px] font-bold text-[#16b3ac] shrink-0">${rs.total} Dr (${rs.complete} Tuntas)</span>
                  </div>
                `).join('')}
              </div>
            </div>
          ` : ''
        ) : (
          branches.length > 0 ? `
            <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
              <div class="flex items-center justify-between gap-2 flex-wrap">
                <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Sebaran Semua Cabang POGI / Provinsi (${branches.length} Wilayah)</h4>
                <span class="text-[10px] font-medium text-slate-400">Klik cabang untuk filter wilayah</span>
              </div>
              <input type="text" aria-label="Cari nama provinsi atau cabang POGI" oninput="filterKpiDrilldownRows(this.value)" placeholder="Cari nama provinsi atau cabang POGI..."
                class="w-full px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                ${branches.map(b => `
                  <div role="button" tabindex="0" data-search="${escKpiHtml(b.name)}" data-branch-id="${escKpiHtml(b.id || '')}" onclick="this.dataset.branchId ? selectOrgScope(this.dataset.branchId) : (window.location.href='/doctors')"
                    class="kpi-drill-row flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-slate-100 hover:border-emerald-200 cursor-pointer transition">
                    <span class="font-bold text-slate-800 truncate">${escKpiHtml(b.name)}</span>
                    <span class="text-[11px] font-bold ${b.total > 0 ? 'text-[#16b3ac]' : 'text-slate-400'} shrink-0">${b.total} Dr (${b.complete} Tuntas)</span>
                  </div>
                `).join('')}
              </div>
            </div>
          ` : ''
        );

        bodyEl.innerHTML = `
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-center">
              <div class="text-[10px] font-bold text-emerald-700 uppercase">Akun Aktif</div>
              <div class="text-xl font-black text-emerald-900 mt-0.5">${d.activeAccountsCount || 0}</div>
            </div>
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-center">
              <div class="text-[10px] font-bold text-amber-700 uppercase">Nonaktif</div>
              <div class="text-xl font-black text-amber-900 mt-0.5">${d.inactiveAccountsCount || 0}</div>
            </div>
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200/80 text-center">
              <div class="text-[10px] font-bold text-rose-700 uppercase">Diblokir</div>
              <div class="text-xl font-black text-rose-900 mt-0.5">${d.blockAccountsCount || 0}</div>
            </div>
          </div>
          <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
            <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Sebaran Posisi Siklus 5 Tahun</h4>
            ${yearBars}
          </div>
          ${hierarchySection}
        `;
        const doctorsAllHref = branchSuffix ? '/doctors?' + branchSuffix.slice(1) : '/doctors';
        footerHtml += `<a href="${doctorsAllHref}" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition inline-flex items-center gap-1.5"><span>Buka Direktori Dokter</span><span class="material-symbols-outlined text-sm">arrow_forward</span></a>`;
      } else if (type === 'progress') {
        const avgPct = Number(d.avgProgressPct || 0);
        const avgSkp = Number(d.avgTotalSkp || 0);
        const sumSkp = Number(d.sumTotalSkp || 0);
        titleEl.innerText = `Audit Rata-Rata Progres Siklus 5 Tahun (${avgPct}%)`;
        subEl.innerText = `Transparansi rumus perhitungan & distribusi capaian SKP terhadap target ${targetTot} SKP`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-emerald-50 text-[#16b3ac] flex items-center justify-center shrink-0';
        iconEl.innerText = 'trending_up';

        const dist = d.progressDistribution || {};
        const buckets = [
          { key: '0-24', label: '0% – 24% (< 40 SKP)', color: 'bg-rose-500' },
          { key: '25-49', label: '25% – 49% (40 – 79 SKP)', color: 'bg-amber-500' },
          { key: '50-74', label: '50% – 74% (80 – 119 SKP)', color: 'bg-sky-500' },
          { key: '75-99', label: '75% – 99% (120 – 159 SKP)', color: 'bg-teal-500' },
          { key: '100', label: '100%+ (≥ 160 SKP)', color: 'bg-emerald-600' },
        ];
        const bucketHtml = buckets.map(b => {
          const cnt = Number(dist[b.key] || 0);
          const w = totalDocs > 0 ? Math.round((cnt / totalDocs) * 100) : 0;
          return `
            <div class="space-y-1">
              <div class="flex items-center justify-between text-[11px] font-bold">
                <span class="text-slate-700">${b.label}</span>
                <span class="text-slate-900">${cnt} Dokter (${w}%)</span>
              </div>
              <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-2 rounded-full ${b.color}" style="width: ${w}%"></div>
              </div>
            </div>
          `;
        }).join('');

        bodyEl.innerHTML = `
          <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-[11px] text-emerald-950 space-y-1">
            <div class="font-extrabold">Pembuktian Matematis:</div>
            <div>&bull; Total SKP Terakumulasi: <strong>${sumSkp.toLocaleString('id-ID')} SKP</strong> &divide; <strong>${totalDocs} Dokter</strong> = <strong>${avgSkp.toLocaleString('id-ID')} SKP / dokter</strong></div>
            <div>&bull; Persentase Rata-rata: <strong>(${avgSkp.toLocaleString('id-ID')} &divide; ${targetTot} SKP) &times; 100% &approx; ${avgPct}%</strong></div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
              <div class="text-[10px] font-bold text-emerald-700">1. Pembelajaran (20%–40%)</div>
              <div class="text-base font-black text-emerald-950 mt-0.5">${Number(d.avgPembelajaranSkp || 0)} <span class="text-[11px] font-normal text-slate-500">SKP (${Number(d.avgPembelajaranPct || 0)}%)</span></div>
            </div>
            <div class="p-3 rounded-xl bg-sky-50/60 border border-sky-200">
              <div class="text-[10px] font-bold text-sky-700">2. Pelayanan (60%–80%)</div>
              <div class="text-base font-black text-sky-950 mt-0.5">${Number(d.avgPelayananSkp || 0)} <span class="text-[11px] font-normal text-slate-500">SKP (${Number(d.avgPelayananPct || 0)}%)</span></div>
            </div>
            <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200">
              <div class="text-[10px] font-bold text-amber-700">3. Pengabdian (2%–10%)</div>
              <div class="text-base font-black text-amber-950 mt-0.5">${Number(d.avgPengabdianSkp || 0)} <span class="text-[11px] font-normal text-slate-500">SKP (${Number(d.avgPengabdianPct || 0)}%)</span></div>
            </div>
          </div>
          <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
            <h4 class="font-extrabold text-slate-800 uppercase tracking-wider text-[11px]">Distribusi Progres Dokter (Total ${totalDocs} Dokter)</h4>
            ${bucketHtml}
          </div>
        `;
        footerHtml += `<a href="/reports" class="px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-xs font-extrabold transition inline-flex items-center gap-1.5"><span>Buka Laporan</span><span class="material-symbols-outlined text-sm">assessment</span></a>`;
      } else if (type === 'complete') {
        const compCount = Number(d.completeCount || 0);
        const list = Array.isArray(d.completeDoctorsList) ? d.completeDoctorsList : [];
        titleEl.innerText = `Daftar Dokter Status Complete (${compCount} Dokter)`;
        subEl.innerText = `Memenuhi KMK 1111/2026: Pemb 20–40% (≥32), Pel 60–80% (≥96), Peng 2–10% (≥3,2), Total ≥${targetTot} SKP`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0';
        iconEl.innerText = 'check_circle';

        const rowsHtml = list.length > 0 ? list.map(doc => `
          <tr role="button" tabindex="0" class="kpi-drill-row hover:bg-slate-50 cursor-pointer" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
            <td class="py-2.5 px-3">
              <div class="font-bold text-slate-900">${escKpiHtml(doc.name)}</div>
              <div class="text-[11px] text-slate-500">${escKpiHtml(doc.branch)} &bull; Thn ke-${doc.cycleYear}</div>
            </td>
            <td class="py-2.5 px-2 text-right font-mono">${doc.pemb}</td>
            <td class="py-2.5 px-2 text-right font-mono">${doc.pel}</td>
            <td class="py-2.5 px-2 text-right font-mono">${doc.peng}</td>
            <td class="py-2.5 px-3 text-right font-black text-emerald-700 font-mono">${doc.total} SKP</td>
          </tr>
        `).join('') : `<tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada dokter berstatus Tuntas pada scope ini.</td></tr>`;

        const completeCardsHtml = list.length > 0 ? list.map(doc => `
          <div role="button" tabindex="0" class="kpi-drill-row p-3 rounded-2xl bg-white border border-slate-200/90 hover:border-emerald-300 cursor-pointer space-y-2" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="font-bold text-slate-900 text-xs truncate">${escKpiHtml(doc.name)}</div>
                <div class="text-[11px] text-slate-500 mt-0.5 truncate">${escKpiHtml(doc.branch)} &bull; Thn ke-${doc.cycleYear}</div>
              </div>
              <span class="shrink-0 font-mono text-xs font-black text-emerald-700">${doc.total} SKP</span>
            </div>
            <div class="text-[11px] text-slate-600 flex items-center justify-between pt-1.5 border-t border-slate-100">
              <span>Pel ${doc.pel} &bull; Pemb ${doc.pemb} &bull; Peng ${doc.peng}</span>
              <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Tuntas</span>
            </div>
          </div>
        `).join('') : `<div class="p-6 text-center text-xs text-slate-400 bg-white rounded-2xl border border-slate-200">Belum ada dokter berstatus Tuntas pada scope ini.</div>`;

        bodyEl.innerHTML = `
          <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900">
            <strong>Kriteria Audit Tuntas (Complete):</strong> Status berubah menjadi <strong>COMPLETE</strong> hanya jika dokumen terverifikasi seluruhnya (<em>0 pending &amp; 0 berkas belum lengkap</em>) dan ketiga ranah memenuhi komposisi baku Dokter Spesialis tanpa komposisi bebas.
          </div>
          <input type="text" aria-label="Cari nama dokter atau cabang pada daftar Tuntas" oninput="filterKpiDrilldownRows(this.value)" placeholder="Cari nama dokter atau cabang pada daftar Tuntas..."
            class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          <div class="sm:hidden space-y-2">${completeCardsHtml}</div>
          <div class="hidden sm:block rounded-xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500 font-bold">
                <tr>
                  <th class="py-2 px-3" scope="col">Dokter Sp.OG &amp; Cabang</th>
                  <th class="py-2 px-2 text-right" scope="col">Pemb.</th>
                  <th class="py-2 px-2 text-right" scope="col">Pel.</th>
                  <th class="py-2 px-2 text-right" scope="col">Peng.</th>
                  <th class="py-2 px-3 text-right" scope="col">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
            </table>
          </div>
        `;
        footerHtml += `<a href="/doctors?status=Complete${branchSuffix}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition inline-flex items-center gap-1.5"><span>Lihat Semua di Direktori</span><span class="material-symbols-outlined text-sm">arrow_forward</span></a>`;
      } else if (type === 'incomplete') {
        const incCount = Number(d.incompleteCount || 0);
        const tri = d.incompleteTriage || {};
        const list = Array.isArray(d.incompleteDoctorsList) ? d.incompleteDoctorsList : [];
        titleEl.innerText = `Triase & Tindak Lanjut Dokter Incomplete (${incCount} Dokter)`;
        subEl.innerText = `Pemetaan akar penyebab belum Complete & prioritas follow-up segera`;
        iconBox.className = 'w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0';
        iconEl.innerText = 'warning';

        const rowsHtml = list.length > 0 ? list.map(doc => {
          const shortBadges = (doc.shortages || []).map(s => `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escKpiHtml(s)}</span>`).join(' ');
          const pendBadge = doc.pendingItems > 0 ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">${doc.pendingItems} berkas siap verif (+${doc.pendingSkp})</span>` : '';
          return `
            <tr role="button" tabindex="0" class="kpi-drill-row hover:bg-slate-50 cursor-pointer" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
              <td class="py-2.5 px-3">
                <div class="font-bold text-slate-900">${escKpiHtml(doc.name)}</div>
                <div class="text-[10px] text-slate-400">${escKpiHtml(doc.branch)} &bull; <span class="${doc.cycleYear >= 4 ? 'text-amber-700 font-bold' : ''}">Thn ke-${doc.cycleYear}</span></div>
              </td>
              <td class="py-2.5 px-2 text-right font-mono font-bold ${doc.pct >= 75 ? 'text-emerald-700' : 'text-amber-700'}">${doc.total} / ${doc.targetTotal} (${doc.pct}%)</td>
              <td class="py-2.5 px-3">
                <div class="flex flex-wrap gap-1">${pendBadge} ${shortBadges || '<span class="text-[10px] text-slate-400">Menunggu verifikasi/kelengkapan</span>'}</div>
              </td>
            </tr>
          `;
        }).join('') : `<tr><td colspan="3" class="py-8 text-center text-slate-400">Seluruh dokter pada scope ini sudah berstatus Tuntas!</td></tr>`;

        const cardsHtml = list.length ? list.map(doc => {
          const shortBadges = (doc.shortages || []).map(s => `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">${escKpiHtml(s)}</span>`).join(' ');
          const pendBadge = doc.pendingItems > 0 ? `<span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">${doc.pendingItems} berkas siap verif (+${doc.pendingSkp})</span>` : '';
          return `
            <div role="button" tabindex="0" class="kpi-drill-row p-3 rounded-2xl bg-white border border-slate-200/90 hover:border-teal-300 cursor-pointer space-y-2" data-search="${escKpiHtml(doc.name + ' ' + doc.branch + ' ' + doc.province)}" onclick="window.location.href='/doctor-detail?id=${encodeURIComponent(doc.id)}'">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <div class="font-bold text-slate-900 text-xs">${escKpiHtml(doc.name)}</div>
                  <div class="text-[11px] text-slate-400 mt-0.5">${escKpiHtml(doc.branch)} &bull; <span class="${doc.cycleYear >= 4 ? 'text-amber-700 font-bold' : ''}">Thn ke-${doc.cycleYear}</span></div>
                </div>
                <div class="text-right font-mono text-[11px] font-bold shrink-0 ${doc.pct >= 75 ? 'text-emerald-700' : 'text-amber-700'}">
                  ${doc.total} / ${doc.targetTotal}<span class="block text-[10px] opacity-80">(${doc.pct}%)</span>
                </div>
              </div>
              <div class="flex flex-wrap gap-1">${pendBadge} ${shortBadges || '<span class="text-[10px] text-slate-400">Menunggu verifikasi/kelengkapan</span>'}</div>
            </div>
          `;
        }).join('') : `<div class="py-8 text-center text-xs text-slate-400">Seluruh dokter pada scope ini sudah berstatus Complete!</div>`;

        bodyEl.innerHTML = `
          <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
            <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-center">
              <div class="text-[10px] font-bold text-sky-700">Siap Verifikasi</div>
              <div class="text-lg font-black text-sky-950">${tri.waitingVerification || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-center">
              <div class="text-[10px] font-bold text-amber-800">Kritis Thn 4–5</div>
              <div class="text-lg font-black text-amber-950">${tri.criticalYear45 || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-center">
              <div class="text-[10px] font-bold text-rose-700">Kurang Pel.</div>
              <div class="text-lg font-black text-rose-950">${tri.deficitPelayanan || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
              <div class="text-[10px] font-bold text-emerald-700">Kurang Pemb.</div>
              <div class="text-lg font-black text-emerald-950">${tri.deficitPembelajaran || 0}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-center col-span-2 sm:col-span-1">
              <div class="text-[10px] font-bold text-slate-600">Kurang Peng.</div>
              <div class="text-lg font-black text-slate-900">${tri.deficitPengabdian || 0}</div>
            </div>
          </div>
          <input type="text" oninput="filterKpiDrilldownRows(this.value)" placeholder="Cari nama dokter atau cabang pada daftar prioritas Incomplete..."
            class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#16b3ac]" />
          <div class="sm:hidden space-y-2.5">
            ${cardsHtml}
          </div>
          <div class="hidden sm:block rounded-xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500 font-bold">
                <tr>
                  <th class="py-2 px-3" scope="col">Dokter (Urut Prioritas)</th>
                  <th class="py-2 px-2 text-right" scope="col">Capaian</th>
                  <th class="py-2 px-3" scope="col">Kekurangan / Status Verifikasi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
            </table>
          </div>
        `;
        footerHtml += `
          ${(window.rbacCan ? window.rbacCan('btn.dashboard.follow_up') : false) ? `<button type="button" data-rbac="btn.dashboard.follow_up" onclick="closeKpiDrilldownModal(); openFollowUpModal('lowest');" class="px-2.5 sm:px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-[11px] sm:text-xs font-extrabold transition inline-flex items-center gap-1 whitespace-nowrap rbac-operational cursor-pointer">
            <span class="material-symbols-outlined text-sm">notifications_active</span><span>Reminder WA</span>
          </button>` : ''}
          <a href="/doctors?status=Incomplete${branchSuffix}" class="px-3 sm:px-4 py-2 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-[11px] sm:text-xs font-extrabold transition inline-flex items-center gap-1 whitespace-nowrap">
            <span>Incomplete</span><span class="material-symbols-outlined text-sm">arrow_forward</span>
          </a>
        `;
      }

      if (footerEl) footerEl.innerHTML = footerHtml;
      modal.classList.remove('hidden');
    }

    let ACTIVE_PROVINCE_MODAL_STATE = {
      province: null,
      hospitals: [],
      selectedId: null
    };

    function getRsInitials(name) {
      const cleaned = String(name || 'RS').replace(/^(RSUD|RSUP|RSU|RSIA|RSK|RS)\s+/i, '').trim();
      const parts = cleaned.split(/\s+/).filter(Boolean);
      if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
      return String(name || 'RS').substring(0, 2).toUpperCase();
    }

    async function openProvinceHospitalsModal(provinceName, targetId = '') {
      const modal = document.getElementById('provinceHospitalsModal');
      const loadingEl = document.getElementById('provModalLoading');
      const bodyEl = document.getElementById('provModalBody');
      const titleEl = document.getElementById('provModalTitle');
      const subEl = document.getElementById('provModalSubtitle');
      const ratePillEl = document.getElementById('provModalRatePill');
      const searchEl = document.getElementById('provModalRsSearch');
      const dirLink = document.getElementById('provModalDirectoryLink');

      if (!modal) return;
      if (searchEl) searchEl.value = '';
      if (titleEl) titleEl.innerText = provinceName || 'Detail Provinsi';
      if (subEl) subEl.innerText = 'Memuat daftar rumah sakit & dokter binaan...';
      if (ratePillEl) {
        ratePillEl.innerText = 'Memuat...';
        ratePillEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200';
      }
      if (dirLink) dirLink.href = '/doctors';

      if (loadingEl) loadingEl.classList.remove('hidden');
      if (bodyEl) bodyEl.classList.add('hidden');
      modal.classList.remove('hidden');

      try {
        const cleanId = String(targetId || '').trim();
        const isUuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(cleanId);
        const queryParam = isUuid
          ? `branch_id=${encodeURIComponent(cleanId)}`
          : `province_id=${encodeURIComponent(cleanId)}`;
        const res = await fetch(`/dashboard/province-hospitals?${queryParam}`, {
          headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();

        if (!res.ok || !data.success) {
          throw new Error(data.message || 'Gagal memuat data rumah sakit provinsi.');
        }

        ACTIVE_PROVINCE_MODAL_STATE = {
          province: data.province,
          hospitals: Array.isArray(data.hospitals) ? data.hospitals : [],
          selectedId: (Array.isArray(data.hospitals) && data.hospitals.length > 0) ? data.hospitals[0].id : null
        };

        const prov = data.province || {};
        if (titleEl) titleEl.innerText = prov.name || provinceName;
        if (subEl) {
          subEl.innerText = `${prov.branch_name || '-'} • ${prov.total_hospitals || 0} RS/Faskes • ${prov.total_doctors || 0} Dokter (${prov.complete_doctors || 0} Tuntas)`;
        }
        if (dirLink) {
          dirLink.href = prov.branch_id
            ? ('/doctors?branch_id=' + encodeURIComponent(prov.branch_id))
            : (prov.id ? ('/doctors?province_id=' + encodeURIComponent(prov.id)) : '/doctors');
        }

        const rate = Number(prov.completion_rate || 0);
        if (ratePillEl) {
          ratePillEl.innerText = `${rate.toFixed(0)}% Tuntas`;
          if (rate >= 85) {
            ratePillEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200';
          } else if (rate >= 50) {
            ratePillEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200';
          } else {
            ratePillEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200';
          }
        }

        if (loadingEl) loadingEl.classList.add('hidden');
        if (bodyEl) bodyEl.classList.remove('hidden');

        renderProvinceHospitalList();
        selectProvinceHospital(ACTIVE_PROVINCE_MODAL_STATE.selectedId, false);
      } catch (err) {
        if (loadingEl) loadingEl.classList.add('hidden');
        if (typeof showToast === 'function') showToast(pogiFormatError(err, 'Gagal memuat detail provinsi. Silakan coba lagi.'), 'warning');
        closeProvinceHospitalsModal();
      }
    }

    function closeProvinceHospitalsModal() {
      const modal = document.getElementById('provinceHospitalsModal');
      if (modal) modal.classList.add('hidden');
    }

    function renderProvinceHospitalList() {
      const listEl = document.getElementById('provModalHospitalList');
      const countBadge = document.getElementById('provModalRsCountBadge');
      const showingEl = document.getElementById('provModalRsShowing');
      const footerEl = document.getElementById('provModalHospitalFooter');
      const searchQ = (document.getElementById('provModalRsSearch')?.value || '').trim().toLowerCase();

      const allHospitals = ACTIVE_PROVINCE_MODAL_STATE.hospitals || [];
      const filtered = searchQ
        ? allHospitals.filter(h =>
            (h.name || '').toLowerCase().includes(searchQ) ||
            (h.city || '').toLowerCase().includes(searchQ) ||
            (h.code || '').toLowerCase().includes(searchQ) ||
            (h.institution_type || '').toLowerCase().includes(searchQ)
          )
        : allHospitals;

      if (countBadge) countBadge.innerText = `${allHospitals.length} RS`;
      if (showingEl) showingEl.innerText = `Menampilkan 1–${filtered.length} dari ${allHospitals.length} RS`;
      if (footerEl) footerEl.innerText = `Menampilkan ${filtered.length} dari ${allHospitals.length} RS / Faskes`;

      if (!listEl) return;
      if (filtered.length === 0) {
        listEl.innerHTML = `
          <div class="p-6 text-center text-slate-400 text-xs">
            <span class="material-symbols-outlined text-3xl text-slate-300 mb-1">local_hospital</span>
            <p class="font-bold text-slate-600">Tidak ada rumah sakit ditemukan</p>
            <p class="text-[11px] mt-0.5">Coba ubah kata kunci pencarian.</p>
          </div>
        `;
        return;
      }

      listEl.innerHTML = filtered.map(h => {
        const isSel = String(ACTIVE_PROVINCE_MODAL_STATE.selectedId) === String(h.id);
        const rate = Number(h.completion_rate || 0);
        const badgeCircle = h.total_doctors === 0
          ? 'bg-slate-200 text-slate-600'
          : (rate >= 85 ? 'bg-emerald-500 text-white' : (rate >= 50 ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white'));
        const pendingBadge = h.pending_docs_count > 0
          ? `<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-extrabold">Verifikasi ${h.pending_docs_count}</span>`
          : (h.incomplete_doctors > 0
              ? `<span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">Belum Tuntas ${h.incomplete_doctors}</span>`
              : (h.total_doctors > 0
                  ? `<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Semua Tuntas</span>`
                  : `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-bold">Belum Ada Dokter</span>`));
        const summaryMeta = h.total_doctors === 0
          ? 'Belum ada anggota terdata'
          : `${h.total_doctors} Dokter &bull; Rata-rata ${h.avg_skp} SKP`;

        return `
          <button type="button" onclick="selectProvinceHospital('${escapeFuHtml(h.id)}', true)"
            class="w-full text-left p-3 rounded-2xl border transition cursor-pointer flex items-center justify-between gap-2.5 ${isSel ? 'bg-teal-50/70 border-[#16b3ac] ring-1 ring-[#16b3ac]' : 'bg-white border-slate-200/80 hover:border-teal-300 hover:bg-slate-50/70'}">
            <div class="flex items-start gap-2.5 min-w-0 flex-1">
              <div class="w-9 h-9 rounded-full ${isSel ? 'bg-[#16b3ac] text-white' : 'bg-teal-100/80 text-[#0f8b85]'} flex items-center justify-center font-black text-xs shrink-0">
                ${escapeFuHtml(getRsInitials(h.name))}
              </div>
              <div class="min-w-0 flex-1">
                <p class="font-extrabold text-slate-900 text-xs truncate">${escapeFuHtml(h.name)}</p>
                <p class="text-[11px] text-slate-500 truncate mt-0.5">${escapeFuHtml(h.institution_type || 'RS Jejaring')} &bull; ${escapeFuHtml(h.city || '-')}</p>
                <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                  ${pendingBadge}
                  <span class="text-[10px] font-bold text-slate-500">${summaryMeta}</span>
                </div>
              </div>
            </div>
            <div class="w-8 h-8 rounded-full ${badgeCircle} flex items-center justify-center text-[10px] font-black shrink-0 shadow-2xs" title="Persentase ketuntasan">
              ${h.total_doctors === 0 ? '0' : Math.round(rate) + '%'}
            </div>
          </button>
        `;
      }).join('');
    }

    function selectProvinceHospital(instId, openDrawerOnMobile = false) {
      const allHospitals = ACTIVE_PROVINCE_MODAL_STATE.hospitals || [];
      const h = allHospitals.find(x => String(x.id) === String(instId)) || allHospitals[0] || null;
      ACTIVE_PROVINCE_MODAL_STATE.selectedId = h ? h.id : null;
      renderProvinceHospitalList();

      const detailEl = document.getElementById('provModalDetailDrawerBody') || document.getElementById('provModalDetailPanel');
      if (!detailEl) return;

      if (!h) {
        detailEl.innerHTML = `
          <div class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-400">
            <span class="material-symbols-outlined text-4xl text-slate-300 mb-2">local_hospital</span>
            <p class="text-sm font-bold text-slate-600">Belum ada data Rumah Sakit di provinsi ini</p>
            <p class="text-xs mt-1">Tambahkan faskes melalui menu Kelola Data Induk → Fasilitas Kesehatan.</p>
          </div>
        `;
        return;
      }

      const provName = ACTIVE_PROVINCE_MODAL_STATE.province?.name || '';
      const branchName = ACTIVE_PROVINCE_MODAL_STATE.province?.branch_name || '-';
      const rate = Number(h.completion_rate || 0);
      const statusBadge = h.total_doctors === 0
        ? '<span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-extrabold">Belum Ada Dokter</span>'
        : (rate >= 85
            ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold">Terpenuhi (&ge;85%)</span>'
            : '<span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-extrabold">Perlu Percepatan SKP</span>');

      const rateCircleCls = h.total_doctors === 0
        ? 'bg-slate-400 text-white'
        : (rate >= 85 ? 'bg-emerald-500 text-white' : (rate >= 50 ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white'));

      const doctorsHtml = (h.doctors && h.doctors.length > 0)
        ? h.doctors.map(d => {
            PROVINCE_MODAL_DOCTORS.set(String(d.id), d);
            const docInitials = String(d.name || 'DR').replace(/^(dr\.|Prof\.|Dr\.)\s+/ig, '').trim().substring(0, 2).toUpperCase();
            const isComp = Boolean(d.is_complete);
            const waUrl = d.wa_digits
              ? `https://wa.me/${d.wa_digits}?text=${encodeURIComponent(`Yth. ${d.name} (${d.branch}), pengingat pemenuhan 160 SKP Kemenkes (capaian saat ini ${d.total_credits} SKP).`)}`
              : null;
            const waActionHtml = (WA_GATEWAY_CONFIGURED && CAN_SEND_FOLLOWUP && d.wa_digits)
              ? `<button type="button" onclick="sendProvinceDoctorWa(this, '${escapeFuHtml(d.id)}')" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition inline-flex items-center gap-1 cursor-pointer"><span>Kirim WA</span></button>`
              : (waUrl
                  ? `<a href="${escapeFuHtml(waUrl)}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition inline-flex items-center gap-1"><span>WhatsApp</span></a>`
                  : '');

            return `
              <div class="p-3.5 rounded-2xl border border-slate-200/90 hover:border-teal-300 transition bg-slate-50/40 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#16b3ac] text-white font-black text-xs flex items-center justify-center shrink-0">
                      ${escapeFuHtml(docInitials)}
                    </div>
                    <div class="min-w-0">
                      <div class="flex items-center gap-2 flex-wrap">
                        <p class="font-extrabold text-slate-900 text-xs sm:text-sm break-words">${escapeFuHtml(d.name)}</p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold ${isComp ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'}">
                          ${isComp ? 'Terpenuhi (160 SKP)' : 'Belum Terpenuhi'}
                        </span>
                      </div>
                      <p class="text-[11px] text-slate-500 break-words mt-0.5 leading-relaxed">
                        ${escapeFuHtml(d.npa_pogi)} &bull; PIC: ${escapeFuHtml(d.pic_name)} &bull; SIP: ${escapeFuHtml(d.sip_number)}
                      </p>
                    </div>
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0">
                    ${waActionHtml}
                    ${IS_SUPER_ADMIN ? '' : `<a href="/doctor-detail?id=${encodeURIComponent(d.id)}" class="px-3 py-1.5 rounded-xl bg-[#16b3ac] hover:bg-[#129993] text-white text-[11px] font-extrabold transition inline-flex items-center gap-1">
                      <span>Portofolio</span>
                      <span class="material-symbols-outlined text-xs">arrow_forward</span>
                    </a>`}
                  </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Total SKP</span>
                    <span class="font-black text-slate-900">${d.total_credits} / ${d.target_credits}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Pembelajaran</span>
                    <span class="font-extrabold text-teal-700">${d.pembelajaran} / ${d.target_pembelajaran}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Pelayanan</span>
                    <span class="font-extrabold text-slate-800">${d.pelayanan} / ${d.target_pelayanan}</span>
                  </div>
                  <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="text-slate-400 font-semibold block">Pengabdian</span>
                    <span class="font-extrabold text-slate-800">${d.pengabdian} / ${d.target_pengabdian}</span>
                  </div>
                </div>
              </div>
            `;
          }).join('')
        : `
          <div class="p-8 rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 text-center text-slate-400">
            <span class="material-symbols-outlined text-3xl text-slate-300 mb-1">stethoscope</span>
            <p class="text-xs font-bold text-slate-600">Belum ada Dokter Spesialis Obgyn terdaftar di rumah sakit ini</p>
            <p class="text-[11px] mt-0.5">Tambahkan atau pindahkan dokter ke ${escapeFuHtml(h.name)} melalui menu Data Dokter.</p>
          </div>
        `;

      detailEl.innerHTML = `
        <!-- Header RS (Gaya Profil Gambar 2) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
          <div class="flex items-start gap-3 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-[#16b3ac] text-white font-black text-sm flex items-center justify-center shadow-xs shrink-0">
              ${escapeFuHtml(getRsInitials(h.name))}
            </div>
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h4 class="font-black text-slate-900 text-base sm:text-lg leading-tight">${escapeFuHtml(h.name)}</h4>
                ${statusBadge}
              </div>
              <p class="text-xs text-slate-500 mt-1 break-words leading-relaxed">
                <span class="font-mono font-bold text-slate-600">${escapeFuHtml(h.code)}</span>
                &bull; ${escapeFuHtml(branchName)}
                &bull; ${escapeFuHtml(h.institution_type)}${h.hospital_class && h.hospital_class !== '-' ? ' (Kelas ' + escapeFuHtml(h.hospital_class) + ')' : ''}
                &bull; ${escapeFuHtml(h.city)}
              </p>
            </div>
          </div>

          <div class="flex items-center gap-2.5 shrink-0 w-full sm:w-auto">
            <div class="w-full sm:w-auto px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between sm:justify-start gap-2.5">
              <div class="sm:text-right">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Rata-Rata SKP</span>
                <span class="text-sm font-black text-slate-900">${h.avg_skp} / 160 SKP</span>
              </div>
              <div class="w-9 h-9 rounded-full ${rateCircleCls} flex items-center justify-center text-[11px] font-black shadow-2xs">
                ${Math.round(rate)}%
              </div>
            </div>
          </div>
        </div>

        <!-- Bar Ringkasan 5 Metrik (Menyerupai Pill Progress Bar Gambar 2) -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
          <div class="p-3 rounded-2xl bg-[#16b3ac] text-white shadow-2xs">
            <span class="text-[10px] font-bold opacity-90 block">Total Dokter RS</span>
            <span class="text-base font-black">${h.total_doctors} Dokter</span>
          </div>
          <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900">
            <span class="text-[10px] font-bold text-emerald-700 block">Tuntas 160 SKP</span>
            <span class="text-base font-black">${h.complete_doctors} Dokter</span>
          </div>
          <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900">
            <span class="text-[10px] font-bold text-rose-700 block">Belum Tuntas</span>
            <span class="text-base font-black">${h.incomplete_doctors} Dokter</span>
          </div>
          <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900">
            <span class="text-[10px] font-bold text-amber-700 block">Berkas Menunggu</span>
            <span class="text-base font-black">${h.pending_docs_count} Berkas</span>
          </div>
          <a href="${ACTIVE_PROVINCE_MODAL_STATE.province?.branch_id ? '/doctors?branch_id=' + encodeURIComponent(ACTIVE_PROVINCE_MODAL_STATE.province.branch_id) : (ACTIVE_PROVINCE_MODAL_STATE.province?.id ? '/doctors?province_id=' + encodeURIComponent(ACTIVE_PROVINCE_MODAL_STATE.province.id) : '/doctors')}" class="p-3 rounded-2xl bg-slate-50 hover:bg-teal-50 border border-slate-200 hover:border-teal-300 text-slate-700 hover:text-[#16b3ac] transition flex flex-col justify-center col-span-2 sm:col-span-1">
            <span class="text-[10px] font-bold block">Buka Workstation</span>
            <span class="text-xs font-extrabold inline-flex items-center gap-1 mt-0.5">Anggota POGI &rarr;</span>
          </a>
        </div>

        <!-- Daftar Dokter di RS Ini -->
        <div class="space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <h5 class="font-extrabold text-slate-800 text-xs sm:text-sm flex items-center gap-1.5 min-w-0 flex-1">
              <span class="material-symbols-outlined text-base text-[#16b3ac] shrink-0">stethoscope</span>
              <span class="truncate">Daftar Dokter di ${escapeFuHtml(h.name)}</span>
            </h5>
            <span class="text-[11px] font-bold text-slate-500 shrink-0 whitespace-nowrap">${h.doctors ? h.doctors.length : 0} Anggota</span>
          </div>
          <div class="space-y-2.5">
            ${doctorsHtml}
          </div>
        </div>
      `;

      if (openDrawerOnMobile && window.innerWidth < 1024) {
        openProvinceHospitalDetailDrawer(h.name, `${branchName} • ${h.city}`);
      }
    }

    function openProvinceHospitalDetailDrawer(hospitalTitle = 'Detail Rumah Sakit', hospitalSubtitle = 'Daftar dokter binaan di faskes terpilih') {
      const panel = document.getElementById('provModalDetailPanel');
      const backdrop = document.getElementById('provModalDetailBackdrop');
      if (!panel) return;

      const titleEl = document.getElementById('provModalDetailDrawerTitle');
      const subEl = document.getElementById('provModalDetailDrawerSubtitle');
      if (titleEl) titleEl.textContent = hospitalTitle || 'Detail Rumah Sakit';
      if (subEl) subEl.textContent = hospitalSubtitle || 'Daftar dokter binaan di faskes terpilih';

      if (window.PogiDrawer) {
        window.PogiDrawer.openResponsiveDrawer(panel, backdrop, {
          breakpoint: 1024,
          zIndexBackdrop: 10000,
          zIndexDrawer: 10001,
          bodySelector: '#provModalDetailDrawerBody',
          onClose: closeProvinceHospitalDetailDrawer
        });
      }
    }

    function closeProvinceHospitalDetailDrawer() {
      const panel = document.getElementById('provModalDetailPanel');
      const backdrop = document.getElementById('provModalDetailBackdrop');
      if (window.PogiDrawer) {
        window.PogiDrawer.closeResponsiveDrawer(panel, backdrop);
      }
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const panel = document.getElementById('provModalDetailPanel');
        if (window.innerWidth < 1024 && panel && panel.classList.contains('pogi-drawer-active')) {
          closeProvinceHospitalDetailDrawer();
          return;
        }
        closeProvinceHospitalsModal();
      }
    });
