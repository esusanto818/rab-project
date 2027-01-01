let evmActivePid = 0, curScurveFreq = 'weekly';
function setDashScurveFreq(f) { curScurveFreq = f; openEvmSub('scurve'); }
function selectEvmRow(pid) {
  evmActivePid = parseInt(pid, 10) || 0;
  document.querySelectorAll('#evm_tbody tr[data-evmpid]').forEach(tr => {
    const on = parseInt(tr.getAttribute('data-evmpid'), 10) === evmActivePid;
    tr.style.backgroundColor = on ? 'rgba(56,189,248,0.14)' : '';
    tr.style.outline = on ? '1px solid rgba(56,189,248,0.45)' : '';
  });
  openEvmSub(curEvmSub);
}
function renderDashScurveSvg(s) {
  if (!s || !s.length) return '<div class="text-xs py-4 text-center" style="color:var(--text-sub);">Belum ada data Kurva-S.</div>';
  const w = 960, h = 250, pL = 44, pR = 24, pT = 26, pB = 34, pW = w - pL - pR, pH = h - pT - pB, n = s.length, st = n > 1 ? pW / (n - 1) : 0;
  let g = '', xA = '', tL = '';
  [0, 20, 40, 60, 80, 100].forEach(p => {
    const y = (pT + pH - (p / 100) * pH).toFixed(1);
    g += `<line x1="${pL}" y1="${y}" x2="${w-pR}" y2="${y}" stroke="rgba(148,163,184,0.18)" stroke-dasharray="${p?'3,3':''}"/><text x="${pL-8}" y="${Number(y)+4}" text-anchor="end" fill="#94a3b8" font-size="11" font-family="monospace">${p}%</text>`;
  });
  s.forEach((d, i) => {
    const x = (pL + i * st).toFixed(1);
    if (i % Math.max(1, Math.ceil(n / 8)) === 0 || i === n - 1) xA += `<text x="${x}" y="${h-10}" text-anchor="middle" fill="#94a3b8" font-size="10" font-family="monospace">${esc(d.period)}</text>`;
    if (d.is_today || d.is_current) tL = `<line x1="${x}" y1="${pT}" x2="${x}" y2="${h-pB}" stroke="#f87171" stroke-width="1.5" stroke-dasharray="4,3"/><text x="${x}" y="${pT-7}" text-anchor="middle" fill="#f87171" font-size="11" font-weight="bold">Hari Ini</text>`;
  });
  const line = (k, c, dsh, sk) => {
    let pts = [], dots = '';
    s.forEach((d, i) => {
      if (sk && d[k] == null) return;
      const v = Math.min(100, Math.max(0, Number(d[k] || 0))), x = (pL + i * st).toFixed(1), y = (pT + pH - (v / 100) * pH).toFixed(1);
      pts.push(`${x},${y}`); dots += `<circle cx="${x}" cy="${y}" r="3.5" fill="${c}" stroke="#0f172a" stroke-width="1.2"><title>${esc(d.period)}: ${v.toFixed(2)}%</title></circle>`;
    });
    return (pts.length ? `<polyline fill="none" stroke="${c}" stroke-width="2.2" ${dsh?'stroke-dasharray="6,4"':''} points="${pts.join(' ')}"/>` : '') + dots;
  };
  return `<div class="p-4 rounded-xl mb-4 border" style="background:var(--bg-inner);border-color:var(--border-soft);"><div class="flex flex-wrap justify-between text-xs mb-3"><div class="flex gap-4"><span><b style="color:#38bdf8;">---</b> Rencana Kumulatif (%)</span><span><b style="color:#34d399;">&mdash;</b> Realisasi Fisik (%)</span><span><b style="color:#fbbf24;">&mdash;</b> Serapan Biaya (%)</span></div><span class="text-[11px]" style="color:var(--text-sub);">Arahkan kursor ke titik grafik untuk detail</span></div><svg viewBox="0 0 ${w} ${h}" class="w-full h-56 overflow-visible">${g}${xA}${tL}${line('plan_cum','#38bdf8',1,0)}${line('actual_cum','#34d399',0,1)}${line('cost_cum_pct','#fbbf24',0,0)}</svg></div>`;
}
function renderDashScurveCard(r) {
  const s = (r.data && r.data.series) || [], lbl = curScurveFreq === 'monthly' ? 'Kurva-S Bulanan' : 'Kurva-S Mingguan';
  const rows = s.map((x, i) => {
    const dev = x.actual_cum != null ? (Number(x.actual_cum) - Number(x.plan_cum || 0)) : null;
    const dStr = dev != null ? `${dev >= 0 ? '+' : ''}${dev.toFixed(2)}%` : '-', dCol = dev == null ? 'var(--text-sub)' : (dev >= 0 ? '#34d399' : '#f87171');
    const now = (x.is_today || x.is_current) ? ' <span class="text-[10px] font-bold" style="color:#f87171;">(Kini)</span>' : '';
    return `<tr class="hover:bg-[#4a4960]/40 transition"><td class="py-2.5 px-3 text-center" style="color:var(--text-sub);">${i+1}</td><td class="py-2.5 px-3"><b>${esc(x.period)}</b>${now}</td><td class="py-2.5 px-3 text-right">${Number(x.plan_period||0).toFixed(2)}%</td><td class="py-2.5 px-3 text-right font-bold" style="color:#38bdf8;">${Number(x.plan_cum||0).toFixed(2)}%</td><td class="py-2.5 px-3 text-right font-bold" style="color:#34d399;">${x.actual_cum!=null?Number(x.actual_cum).toFixed(2)+'%':'-'}</td><td class="py-2.5 px-3 text-right font-bold" style="color:${dCol};">${dStr}</td><td class="py-2.5 px-3 text-right font-bold" style="color:#fbbf24;">${Number(x.cost_cum_pct||0).toFixed(2)}%</td></tr>`;
  }).join('');
  return `<div class="flex justify-between items-center mb-3"><h3 class="text-base font-bold font-rajdhani uppercase" style="color:var(--accent);">📈 ${lbl}: ${esc(r.data?.project?.name||'')}</h3><div class="flex gap-1.5 text-xs"><button type="button" onclick="setDashScurveFreq('weekly')" class="${curScurveFreq==='weekly'?'btn-accent font-bold':'border opacity-75'} px-3 py-1 rounded">Mingguan</button><button type="button" onclick="setDashScurveFreq('monthly')" class="${curScurveFreq==='monthly'?'btn-accent font-bold':'border opacity-75'} px-3 py-1 rounded">Bulanan</button></div></div>${renderDashScurveSvg(s)}<div class="overflow-x-auto max-h-80"><table class="w-full text-sm dash-table"><thead><tr><th class="py-2.5 px-3 text-center">No</th><th class="py-2.5 px-3 text-left">Periode</th><th class="py-2.5 px-3 text-right">Renc. Periode</th><th class="py-2.5 px-3 text-right">Renc. Kumulatif</th><th class="py-2.5 px-3 text-right">Realisasi Fisik</th><th class="py-2.5 px-3 text-right">Deviasi</th><th class="py-2.5 px-3 text-right">Serapan Biaya</th></tr></thead><tbody class="divide-y font-mono">${rows}</tbody></table></div>`;
}
