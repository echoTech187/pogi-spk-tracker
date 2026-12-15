
    document.addEventListener('DOMContentLoaded', () => {
      initReportCharts();
      renderMonthView(currentSelectedMonthIndex);
    });

    function toggleMonthPickerModal(show) {
      const modal = document.getElementById('monthPickerModal');
      if (modal) {
        if (show === false) modal.classList.add('hidden');
        else modal.classList.toggle('hidden');
      }
    }

    function openArchiveModal(show) {
      const modal = document.getElementById('archiveModal');
      if (modal) {
        if (show === false) modal.classList.add('hidden');
        else modal.classList.toggle('hidden');
      }
    }

    function selectMonth(idx) {
      currentSelectedMonthIndex = idx;
      renderMonthView(idx);
      toggleMonthPickerModal(false);
      if (typeof showToast === 'function') {
        showToast('Memuat laporan bulanan: ' + monthlyData[idx].name, 'info');
      }
    }

    function changeMonthStep(delta) {
      let newIdx = currentSelectedMonthIndex + delta;
      if (newIdx < 0) newIdx = 0;
      if (newIdx > 11) newIdx = 11;
      selectMonth(newIdx);
    }

    function renderMonthView(idx) {
      const data = monthlyData[idx] || {};
      const tDocs = Number(data.total_doctors || 0);
      const targetVal = Number(data.target || 0);
      const realVal = Number(data.real || 0);
      const compVal = Number(data.complete || 0);
      const pendingSkpVal = Number(data.pending_skp || 0);
      const pendingDocsVal = Number(data.pending_doctors || 0);

      const realPct = targetVal > 0 ? Math.round((realVal / targetVal) * 100) : 0;
      const compPct = tDocs > 0 ? Math.round((compVal / tDocs) * 100) : 0;

      // Update Card 1 (Target)
      const elMonthLabel = document.getElementById('currentMonthLabel');
      if (elMonthLabel) elMonthLabel.innerText = data.name || '';
      
      const elTargetVal = document.getElementById('cardTargetValue');
      if (elTargetVal) elTargetVal.innerText = targetVal.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const elTargetSub = document.getElementById('cardTargetSubtitle');
      const perDocMonthlyTarget = tDocs > 0
        ? (targetVal / tDocs)
        : (Number(window.ACTIVE_REGULATION_SETTINGS?.target_total_credits || 160) / Math.max(1, Number(window.ACTIVE_REGULATION_SETTINGS?.cycle_years || 5) * 12));
      if (elTargetSub) elTargetSub.innerHTML = `${tDocs} dokter &times; ${perDocMonthlyTarget.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} SKP`;

      // Update Card 2 (Realisasi)
      const elRealVal = document.getElementById('cardRealValue');
      if (elRealVal) elRealVal.innerText = realVal.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const elRealSub = document.getElementById('cardRealSubtitle');
      if (elRealSub) {
        if (realPct >= 100) {
          elRealSub.innerHTML = `<span class="text-emerald-700 font-bold">${realPct}%</span> dari target (melampaui)`;
        } else {
          elRealSub.innerHTML = `<span class="text-slate-600 font-bold">${realPct}%</span> dari target`;
        }
      }

      // Update Card 3 (Complete)
      const elCompVal = document.getElementById('cardCompleteValue');
      if (elCompVal) elCompVal.innerText = `${compVal} Dokter`;
      const elCompSub = document.getElementById('cardCompleteSubtitle');
      if (elCompSub) elCompSub.innerHTML = `<span class="text-sky-800 font-bold">${compPct}%</span> dari ${tDocs} dokter aktif`;

      // Update Card 4 (Pending)
      const elPendingVal = document.getElementById('cardPendingValue');
      if (elPendingVal) elPendingVal.innerText = `${pendingSkpVal.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} SKP`;
      const elPendingSub = document.getElementById('cardPendingSubtitle');
      if (elPendingSub) elPendingSub.innerText = `${pendingDocsVal} dokter pending kurasi Kemenkes`;

      // Update Month Picker Buttons
      for (let i = 0; i < 12; i++) {
        const btn = document.getElementById('mbtn-' + i);
        if (btn) {
          if (i === idx) {
            btn.className = 'py-3 rounded-2xl bg-[#16b3ac] text-white font-extrabold shadow-sm transition cursor-pointer text-center';
          } else {
            btn.className = 'py-3 rounded-2xl border border-slate-200 hover:border-emerald-600 hover:bg-emerald-50 hover:text-[#16b3ac] transition cursor-pointer text-center';
          }
        }
      }

      // Update Chart 2 (Target vs Realization by SKP type)
      const pengVal = Number(data.peng || 0);
      const pelVal = Number(data.pel || 0);
      const pembVal = Number(data.pemb || 0);
      const targetPeng = Number(data.target_peng || 0);
      const targetPel = Number(data.target_pel || 0);
      const targetPemb = Number(data.target_pemb || 0);

      const pctPeng = targetPeng > 0 ? Math.round((pengVal / targetPeng) * 100) : 0;
      const pctPel = targetPel > 0 ? Math.round((pelVal / targetPel) * 100) : 0;
      const pctPemb = targetPemb > 0 ? Math.round((pembVal / targetPemb) * 100) : 0;

      const elChartTypeSub = document.getElementById('chartTypeSubtitle');
      if (elChartTypeSub) {
        elChartTypeSub.innerHTML = `Pengabdian ${pctPeng}% &middot; Pelayanan ${pctPel}% &middot; Pembelajaran ${pctPemb}%`;
      }

      if (chartTypeInstance) {
        chartTypeInstance.data.datasets[0].data = [pengVal, pelVal, pembVal];
        chartTypeInstance.data.datasets[1].data = [targetPeng, targetPel, targetPemb];
        chartTypeInstance.update();
      }

      // Update Chart 3 (Donut)
      const elDonutCenter = document.getElementById('donutCenterValue');
      if (elDonutCenter) {
        elDonutCenter.innerText = realVal.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
      }

      if (chartDonutInstance) {
        const totalCredits = pelVal + pengVal + pembVal;
        if (totalCredits <= 0) {
          chartDonutInstance.data.datasets[0].data = [1];
          chartDonutInstance.data.datasets[0].backgroundColor = ['#e2e8f0'];
        } else {
          chartDonutInstance.data.datasets[0].data = [pelVal, pengVal, pembVal];
          chartDonutInstance.data.datasets[0].backgroundColor = ['#0284c7', '#d97706', '#16b3ac'];
        }
        chartDonutInstance.update();
      }

      // Update Chart 4 (Stacked Status by Domain)
      if (chartStatusInstance) {
        const sb = data.status_breakdown || {
          PEMBELAJARAN: { DONE: 0, NOT_SUBMITTED: 0, SUBMITTED: 0, REJECTED: 0 },
          PELAYANAN: { DONE: 0, NOT_SUBMITTED: 0, SUBMITTED: 0, REJECTED: 0 },
          PENGABDIAN: { DONE: 0, NOT_SUBMITTED: 0, SUBMITTED: 0, REJECTED: 0 }
        };
        chartStatusInstance.data.datasets[0].data = [sb.PENGABDIAN?.DONE || 0, sb.PELAYANAN?.DONE || 0, sb.PEMBELAJARAN?.DONE || 0];
        chartStatusInstance.data.datasets[1].data = [sb.PENGABDIAN?.NOT_SUBMITTED || 0, sb.PELAYANAN?.NOT_SUBMITTED || 0, sb.PEMBELAJARAN?.NOT_SUBMITTED || 0];
        chartStatusInstance.data.datasets[2].data = [sb.PENGABDIAN?.SUBMITTED || 0, sb.PELAYANAN?.SUBMITTED || 0, sb.PEMBELAJARAN?.SUBMITTED || 0];
        chartStatusInstance.data.datasets[3].data = [sb.PENGABDIAN?.REJECTED || 0, sb.PELAYANAN?.REJECTED || 0, sb.PEMBELAJARAN?.REJECTED || 0];
        chartStatusInstance.update();
      }
    }

    function initReportCharts() {
      const activeData = monthlyData[currentSelectedMonthIndex] || monthlyData[monthlyData.length - 1] || {};
      const curPeng = Number(activeData.peng || 0);
      const curPel = Number(activeData.pel || 0);
      const curPemb = Number(activeData.pemb || 0);
      const curTargetPeng = Number(activeData.target_peng || 0);
      const curTargetPel = Number(activeData.target_pel || 0);
      const curTargetPemb = Number(activeData.target_pemb || 0);
      const curTotal = curPeng + curPel + curPemb;

      // 1. Chart Month
      const ctxMonth = document.getElementById('chartMonth').getContext('2d');
      chartMonthInstance = new Chart(ctxMonth, {
        type: 'bar',
        data: {
          labels: monthlyData.map(d => d.short),
          datasets: [
            {
              label: 'Realisasi',
              data: monthlyData.map(d => d.real),
              backgroundColor: '#16b3ac',
              hoverBackgroundColor: '#129993',
              borderRadius: 4
            },
            {
              label: 'Target',
              data: monthlyData.map(d => d.target),
              backgroundColor: '#cbd5e1',
              borderRadius: 4
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, color: '#64748b', font: { size: 11 } } }
          },
          scales: {
            y: { beginAtZero: true, suggestedMax: 10, ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { color: '#f1f5f9' }, border: { dash: [4, 4] } },
            x: { ticks: { color: '#64748b', font: { size: 10 } }, grid: { display: false } }
          }
        }
      });

      // 2. Chart Type
      const ctxType = document.getElementById('chartTypeHorizontal').getContext('2d');
      chartTypeInstance = new Chart(ctxType, {
        type: 'bar',
        data: {
          labels: ['Pengabdian', 'Pelayanan', 'Pembelajaran'],
          datasets: [
            { label: 'Realisasi', data: [curPeng, curPel, curPemb], backgroundColor: ['#d97706', '#0284c7', '#16b3ac'], borderRadius: 4 },
            { label: 'Target', data: [curTargetPeng, curTargetPel, curTargetPemb], backgroundColor: '#cbd5e1', borderRadius: 4 }
          ]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, color: '#64748b', font: { size: 11 } } } },
          scales: {
            x: { beginAtZero: true, suggestedMax: 5, ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { color: '#f1f5f9' }, border: { dash: [4, 4] } },
            y: { ticks: { color: '#334155', font: { size: 11, weight: '500' } }, grid: { display: false } }
          }
        }
      });

      // 3. Chart Donut
      const ctxDonut = document.getElementById('chartDonut').getContext('2d');
      chartDonutInstance = new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
          labels: ['Pelayanan', 'Pengabdian', 'Pembelajaran'],
          datasets: [{
            data: curTotal <= 0 ? [1] : [curPel, curPeng, curPemb],
            backgroundColor: curTotal <= 0 ? ['#e2e8f0'] : ['#0284c7', '#d97706', '#16b3ac'],
            borderWidth: 2,
            borderColor: '#ffffff'
          }]
        },
        options: {
          cutout: '72%',
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', color: '#64748b', font: { size: 11 } } }
          }
        }
      });

      // 4. Chart Status
      const sb = activeData.status_breakdown || {
        PEMBELAJARAN: { DONE: 0, NOT_SUBMITTED: 0, SUBMITTED: 0, REJECTED: 0 },
        PELAYANAN: { DONE: 0, NOT_SUBMITTED: 0, SUBMITTED: 0, REJECTED: 0 },
        PENGABDIAN: { DONE: 0, NOT_SUBMITTED: 0, SUBMITTED: 0, REJECTED: 0 }
      };
      const ctxStatus = document.getElementById('chartStatusHorizontal').getContext('2d');
      chartStatusInstance = new Chart(ctxStatus, {
        type: 'bar',
        data: {
          labels: ['Pengabdian', 'Pelayanan', 'Pembelajaran'],
          datasets: [
            { label: 'Disahkan', data: [sb.PENGABDIAN?.DONE || 0, sb.PELAYANAN?.DONE || 0, sb.PEMBELAJARAN?.DONE || 0], backgroundColor: '#16b3ac', stack: 'status' },
            { label: 'Belum Diajukan', data: [sb.PENGABDIAN?.NOT_SUBMITTED || 0, sb.PELAYANAN?.NOT_SUBMITTED || 0, sb.PEMBELAJARAN?.NOT_SUBMITTED || 0], backgroundColor: '#94a3b8', stack: 'status' },
            { label: 'Menunggu Verifikasi', data: [sb.PENGABDIAN?.SUBMITTED || 0, sb.PELAYANAN?.SUBMITTED || 0, sb.PEMBELAJARAN?.SUBMITTED || 0], backgroundColor: '#0ea5e9', stack: 'status' },
            { label: 'Ditolak', data: [sb.PENGABDIAN?.REJECTED || 0, sb.PELAYANAN?.REJECTED || 0, sb.PEMBELAJARAN?.REJECTED || 0], backgroundColor: '#ef4444', stack: 'status' }
          ]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'bottom', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'rectRounded', color: '#64748b', font: { size: 10 } } } },
          scales: {
            x: { stacked: true, beginAtZero: true, suggestedMax: 5, ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { color: '#f1f5f9' }, border: { dash: [4, 4] } },
            y: { stacked: true, ticks: { color: '#334155', font: { size: 11, weight: '500' } }, grid: { display: false } }
          }
        }
      });
    }

    function downloadReportPdf() {
      if (typeof printOnePogiMonthlyReportPdf === 'function') {
        printOnePogiMonthlyReportPdf(monthlyData[currentSelectedMonthIndex].name);
      } else {
        window.print();
      }
    }

    function downloadCurrentMonthSkpReport() {
      const currentMonth = (monthlyData && monthlyData[currentSelectedMonthIndex])
        ? monthlyData[currentSelectedMonthIndex].name
        : (window.__POGI_REPORTS_CONFIG__?.currentMonthName || 'Desember 2026');
      if (typeof printOfficialSkpReportPdf === 'function') {
        printOfficialSkpReportPdf(currentMonth);
      }
    }
