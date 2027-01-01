(function () {
'use strict';
var path = window.location.pathname || '';
var marker = path.indexOf('/views/');
var appBase = marker >= 0 ? path.substring(0, marker) : '';
if (!appBase) {
    var scriptSrc = (document.currentScript && document.currentScript.src) || '';
    var scriptPath = scriptSrc.replace(window.location.origin, '');
    var scriptMarker = scriptPath.indexOf('/js/');
    appBase = scriptMarker >= 0 ? scriptPath.substring(0, scriptMarker) : '';
}
var endpoint = appBase + '/php-crud/m.proyekCRD.php';
var mode = window.PROJECT_PRINT_MODE || 'projects';
var projectId = parseInt(window.PROJECT_PRINT_ID, 10) || 0;
var content = document.getElementById('content');
function esc(v) { return String(v == null || v === '' ? '-' : v).replace(/[&<>"']/g, function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }
function date(v) { if (!v) return '-'; var m=String(v).match(/^(\d{4})-(\d{2})-(\d{2})/); return m ? m[3]+'/'+m[2]+'/'+m[1] : esc(v); }
function money(v) { var n=Number(v||0); return n.toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function request(params) {
 return fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:new URLSearchParams(params).toString(),credentials:'same-origin'})
 .then(function(r){if(!r.ok) throw new Error('HTTP '+r.status);return r.json();})
 .then(function(r){if(!r || r.success===false) throw new Error(r && r.message ? r.message : 'Gagal membaca data.');return r;});
}
function projectRows(rows) {
 var html='<table><thead><tr><th>No.</th><th>Nama Proyek</th><th>Klien</th><th>PIC / PM</th><th>Lokasi</th><th>Tgl Mulai</th><th>Tgl Selesai</th><th>Budget</th><th>Nilai Kontrak</th><th>Progress</th><th>Status</th></tr></thead><tbody>';
 if (!rows.length) return '<p>Tidak ada data proyek.</p>';
 rows.forEach(function(p,i){html+='<tr><td>'+(i+1)+'</td><td>'+esc(p.name)+'</td><td>'+esc(p.client_name)+'</td><td>'+esc(p.pic_name)+'</td><td>'+esc(p.location_name||p.location)+'</td><td>'+date(p.start_date)+'</td><td>'+date(p.end_date)+'</td><td>'+esc(p.budget_currency_code||'IDR')+' '+money(p.budget)+'</td><td>Rp '+money(p.contract_value)+'</td><td>'+esc(p.progress||0)+'%</td><td>'+esc(p.status)+'</td></tr>';});
 return html+'</tbody></table>';
}
function taskRows(rows) {
 var html='<table><thead><tr><th>No.</th><th>Nama Task</th><th>Deskripsi Pekerjaan</th><th>Material Task</th><th>Biaya / Jasa</th><th>Estimasi (Max)</th><th>Tgl Mulai</th><th>Tgl Selesai</th><th>Status</th></tr></thead><tbody>';
 if (!rows.length) return '<p>Belum ada task untuk proyek ini.</p>';
 var grandTotal = 0;
 rows.forEach(function(t,i){
  var tot = Number(t.total_max || 0);
  grandTotal += tot;
  html+='<tr><td>'+(i+1)+'</td><td>'+esc(t.task_name)+'</td><td>'+esc(t.description)+'</td><td>'+esc(t.materials)+'</td><td>'+esc(t.expenses)+'</td><td>Rp '+money(tot)+'</td><td>'+date(t.start_date)+'</td><td>'+date(t.end_date)+'</td><td>'+esc(t.status)+'</td></tr>';
 });
 html+='<tr><th colspan="5">Total Estimasi Seluruh Task</th><th>Rp '+money(grandTotal)+'</th><th colspan="3"></th></tr>';
 return html+'</tbody></table>';
}
document.getElementById('btnPrint').onclick=function(){window.print();};
document.getElementById('btnClose').onclick=function(){window.close();};
if (mode === 'tasks') {
 if (!projectId) {content.innerHTML='<p>ID proyek tidak valid.</p>';return;}
 Promise.all([request({task:'read'}),request({task:'read_tasks',project_id:projectId})]).then(function(res){
  var list=res[0].data||[], p={}, tasks=res[1].data||[];
  for (var i=0; i<list.length; i++) { if (parseInt(list[i].id,10)===projectId) { p=list[i]; break; } }
  document.getElementById('title').textContent='Rincian Task Proyek: '+(p.name||'Proyek');
  document.getElementById('subtitle').textContent='Nilai Kontrak: Rp '+money(p.contract_value)+' | Budget: '+esc(p.budget_currency_code||'IDR')+' '+money(p.budget);
  content.innerHTML='<div class="meta"><div><b>Nama Proyek:</b> '+esc(p.name)+'</div><div><b>Klien:</b> '+esc(p.client_name)+'</div><div><b>PIC / PM:</b> '+esc(p.pic_name)+'</div><div><b>Lokasi:</b> '+esc(p.location_name||p.location)+'</div><div><b>Tanggal Mulai:</b> '+date(p.start_date)+'</div><div><b>Tanggal Selesai:</b> '+date(p.end_date)+'</div><div><b>Status:</b> '+esc(p.status)+'</div><div><b>Progress:</b> '+esc(p.progress||0)+'%</div></div><h2>Daftar Task</h2>'+taskRows(tasks);
 }).catch(function(e){content.innerHTML='<p>Gagal memuat data: '+esc(e.message)+'</p>';});
} else {
 request({task:'read'}).then(function(res){var rows=res.data||[];document.getElementById('title').textContent='Daftar Seluruh Proyek';document.getElementById('subtitle').textContent='Jumlah proyek: '+rows.length;content.innerHTML=projectRows(rows);}).catch(function(e){content.innerHTML='<p>Gagal memuat data: '+esc(e.message)+'</p>';});
}
})();
