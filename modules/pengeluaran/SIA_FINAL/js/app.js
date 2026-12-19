const navGroups = [
 {label:"UTAMA",items:[["dashboard","▦","Dashboard"]]},
 {label:"SIKLUS PENGELUARAN",items:[["purchase-requisition","＋","Purchase Requisition"],["purchase-order","▤","Purchase Order"],["receiving","⇩","Penerimaan Barang + QC"],["matching","⇄","Three-Way Matching"],["invoice","▧","Faktur Pembelian"],["payment","↗","Pembayaran Utang"],["approval","✓","Approval Pembayaran"],["purchase-report","▥","Laporan Pembelian"],["debt-report","◷","Laporan Hutang"]]},
 {label:"MASTER DATA",items:[["customers","♙","Pelanggan"],["suppliers","♧","Pemasok"],["items","◇","Item / Bahan"],["employees","♙","Karyawan"],["coa","▤","COA"],["banks","▣","Rekening Bank"]]},
];
const configs = {
 customers:{title:"Master Pelanggan",desc:"Pengelolaan data pelanggan yang digunakan pada siklus pendapatan.",add:"Tambah Pelanggan",fields:[["id","ID Pelanggan","text"],["name","Nama Pelanggan","text"],["type","Jenis Pelanggan","select","Distributor,Ritel,Grosir,Agen"],["phone","Nomor Telepon","text"],["credit","Batas Kredit (Rp)","number"],["status","Status","select","Aktif,Nonaktif"],["address","Alamat","textarea"]],cols:["ID Pelanggan","Nama Pelanggan","Jenis","No. Telepon","Batas Kredit","Status"],keys:["id","name","type","phone","credit","status"],rows:[["PLG-001","PT Distribusi Pangan Nusantara","Distributor","021-8800-4412","250000000","Aktif"],["PLG-002","CV Sinar Mart Ritelindo","Ritel","021-7412-0889","75000000","Aktif"],["PLG-003","UD Grosir Sembako Jaya","Grosir","021-5532-1180","120000000","Aktif"],["PLG-004","Agen Keju & Dairy Bandung","Agen","022-420-7731","60000000","Nonaktif"]]},
 suppliers:{title:"Master Pemasok",desc:"Data pemasok bahan baku dan kemasan yang terhubung ke Purchase Order dan Utang Usaha.",add:"Tambah Pemasok",fields:[["id","ID Pemasok","text"],["name","Nama Pemasok","text"],["type","Kategori Pasokan","select","Susu,Bahan Pembuat Keju,Kemasan,Lainnya"],["phone","Nomor Telepon","text"],["term","Termin Bayar (Hari)","number"],["status","Status","select","Aktif,Nonaktif"],["address","Alamat","textarea"]],cols:["ID Pemasok","Nama Pemasok","Kategori","No. Telepon","Termin Bayar","Status"],keys:["id","name","type","phone","term","status"],rows:[["PMS-001","PT Sumber Susu Nusantara","Susu","0263-512-089","30 Hari","Aktif"],["PMS-002","CV Kultur Pangan Mandiri","Bahan Pembuat Keju","021-801-4432","30 Hari","Aktif"],["PMS-003","PT Kemasan Prima Indonesia","Kemasan","021-503-2211","45 Hari","Aktif"],["PMS-004","PT Agro Dairy Sejahtera","Susu","0341-482-110","14 Hari","Aktif"]]},
 items:{title:"Master Item / Bahan",desc:"Referensi item dan bahan yang digunakan dalam proses pembelian.",add:"Tambah Item",fields:[["id","Kode Item","text"],["name","Nama Item","text"],["category","Kategori","select","Bahan Baku,Kemasan,Barang Jadi"],["unit","Satuan","text"],["stock","Stok Saat Ini","number"],["minimum","Stok Minimum","number"]],cols:["Kode Item","Nama Item","Kategori","Satuan","Stok","Stok Minimum"],keys:["id","name","category","unit","stock","minimum"],rows:[["BB-001","Susu Segar","Bahan Baku","Liter","1200","300"],["BB-002","Kultur Starter","Bahan Baku","Kg","500","100"],["KM-001","Kemasan Foil","Kemasan","Roll","100","25"],["BJ-001","Keju Cheddar","Barang Jadi","Unit","480","80"]]},
 employees:{title:"Master Karyawan",desc:"Data karyawan dan peran pengguna dalam proses bisnis SIA MBR.",add:"Tambah Karyawan",fields:[["id","ID Karyawan","text"],["name","Nama Karyawan","text"],["role","Jabatan","text"],["phone","Nomor Telepon","text"],["status","Status","select","Aktif,Nonaktif"]],cols:["ID Karyawan","Nama Karyawan","Jabatan","No. Telepon","Status"],keys:["id","name","role","phone","status"],rows:[["KRY-001","Andi Pratama","Staff Pembelian","0812-0000-1001","Aktif"],["KRY-002","Siti Rahma","Staff Gudang","0812-0000-1002","Aktif"],["KRY-003","Budi Santoso","Staff Akuntansi","0812-0000-1003","Aktif"]]},
coa:{
    title:"Chart of Accounts (COA)",
    desc:"Daftar akun untuk pencatatan transaksi akuntansi.",
    add:"Tambah Akun",
    fields:[
        ["code","Kode Akun","text"],
        ["name","Nama Akun","text"],
        ["type","Kelompok Akun","select","ASET,LIABILITAS,EKUITAS,PENDAPATAN,BEBAN"],
        ["normal","Saldo Normal","select","DEBIT,KREDIT"],
        ["parent","ID Akun Induk","number"],
        ["status","Status","select","Aktif,Nonaktif"]
    ],
    cols:[
        "Kode Akun",
        "Nama Akun",
        "Kelompok Akun",
        "Saldo Normal",
        "Status"
    ],
    keys:["code","name","type","normal","status"],
    rows:[]
},
 
banks:{
    title:"Rekening Bank",
    desc:"Referensi rekening pembayaran perusahaan.",
    add:"Tambah Rekening",
    fields:[
        ["name","Nama Rekening","text"],
        ["bank","Nama Bank","text"],
        ["number","Nomor Rekening","text"],
        ["owner","Atas Nama","text"],
        ["balance","Saldo Awal","number"],
        ["status","Status","select","Aktif,Nonaktif"]
    ],
   cols:[
    "Nama Rekening",
    "Nama Bank",
    "Nomor Rekening",
    "Atas Nama",
    "Saldo",
    "Status"
],
keys:["name","bank","number","owner","balance","status"],
    rows:[]
},

"purchase-requisition":{
    title:"Purchase Requisition",
    desc:"Permintaan pembelian bahan baku atau kebutuhan operasional sebelum dibuatkan Purchase Order.",
    add:"Buat PR",
    fields:[],
    cols:["No. PR","Tanggal","Pemohon","Departemen","Jumlah Item","Total Qty","Status"],
    keys:["id","date","requester","department","total_items","total_qty","status"],
      rows:[]
      
},
"purchase-order":{
    title:"Purchase Order",
    desc:"Dokumen pemesanan barang kepada pemasok berdasarkan Purchase Requisition.",
    add:"Buat PO",
    fields:[],
    cols:[
        "No. PO",
        "Tanggal",
        "No. PR",
        "Pemasok",
        "Total",
        "Status"
    ],
    keys:[
        "po_number",
        "order_date",
        "pr_number",
        "supplier_name",
        "total",
        "status"
    ],
    rows:[]
},
"receiving":{
    title:"Penerimaan Barang + QC",
    desc:"Pencatatan penerimaan barang dari pemasok dan pemeriksaan kualitas.",
    add:"Buat Penerimaan",
    fields:[],
    cols:[
        "No. Penerimaan",
        "No. PO",
        "Tanggal",
        "Diterima Oleh",
        "Total Qty",
        "Status"
    ],
    keys:[
        "receipt_number",
        "po_number",
        "receipt_date",
        "received_by_name",
        "total_qty",
        "status"
    ],
    rows:[]
},
"invoice":{
    title:"Faktur Pembelian",
    desc:"Pencatatan tagihan pemasok berdasarkan Purchase Order dan barang yang telah diterima.",
    add:"Buat Faktur",
    fields:[],
    cols:[
        "No. Faktur",
        "No. Faktur Pemasok",
        "Pemasok",
        "No. PO",
        "Tanggal",
        "Jatuh Tempo",
        "Total",
        "Status"
    ],
    keys:[
        "invoice_number",
        "supplier_invoice_no",
        "supplier_name",
        "po_number",
        "invoice_date",
        "due_date",
        "total_amount",
        "status"
    ],
    rows:[]
},
"matching":{
    title:"Three-Way Matching",
    desc:"Pencocokan Purchase Order, Penerimaan Barang yang lolos QC, dan Faktur Pemasok.",
    add:"Proses Matching",
    fields:[],
    cols:["No. Faktur","No. PO","No. Penerimaan","Pemeriksa","Tanggal","Hasil","Selisih"],
    keys:["invoice_number","po_number","receipt_number","matched_by_name","matched_at","result","difference_amount"],
    rows:[]
},
"payment":{
    title:"Pembayaran Utang",
    desc:"Pembuatan voucher pembayaran untuk faktur yang sudah terverifikasi.",
    add:"Buat Pembayaran",
    fields:[],
    cols:["No. Voucher","No. Faktur","Pemasok","Tanggal","Rekening","Nominal","Metode","Status"],
    keys:["payment_number","invoice_number","supplier_name","payment_date","account_name","amount","payment_method","status"],
    rows:[]
},
"approval":{
    title:"Approval Pembayaran",
    desc:"Pemeriksaan dan keputusan persetujuan voucher pembayaran utang.",
    add:"",
    fields:[],
    cols:["No. Voucher","No. Faktur","Pemasok","Nominal","Approver","Tanggal","Keputusan"],
    keys:["payment_number","invoice_number","supplier_name","amount","approver_name","payment_date","decision"],
    rows:[]
},
"purchase-report":{
    title:"Laporan Pembelian",
    desc:"Rekap pembelian berdasarkan Purchase Order yang tersimpan di database.",
    add:"",
    fields:[],
    cols:["No. PO","Tanggal","No. PR","Pemasok","Jumlah Item","Total Qty","Subtotal","Pajak","Total","Status"],
    keys:["po_number","order_date","pr_number","supplier_name","total_items","total_qty","subtotal","tax_amount","total_amount","status"],
    rows:[]
},
"debt-report":{
    title:"Laporan Hutang",
    desc:"Daftar saldo utang pemasok dan umur keterlambatan berdasarkan tanggal jatuh tempo.",
    add:"",
    fields:[],
    cols:["No. Faktur","Faktur Pemasok","Pemasok","No. PO","Tanggal Faktur","Jatuh Tempo","Total Faktur","Sisa Utang","Umur Terlambat","Kategori Umur","Status"],
    keys:["invoice_number","supplier_invoice_no","supplier_name","po_number","invoice_date","due_date","total_amount","outstanding_amount","overdue_days","aging_bucket","status"],
    rows:[]
}
};
const defaultData={}; Object.keys(configs).forEach(k=>{defaultData[k]=configs[k].rows.map((r,i)=>Object.fromEntries(configs[k].keys.map((key,j)=>[key,r[j]??""])));});
let data=loadData(), current="dashboard", editing=null, pageRenderVersion=0;
function loadData(){try{const saved=localStorage.getItem("sia-mbr-data");return saved?JSON.parse(saved):structuredClone(defaultData)}catch(e){return JSON.parse(JSON.stringify(defaultData))}}
function saveData(){localStorage.setItem("sia-mbr-data",JSON.stringify(data))}
function rupiah(v){if(v===""||v==null)return "—";let n=Number(String(v).replace(/[^\d.-]/g,""));return Number.isFinite(n)?new Intl.NumberFormat("id-ID").format(n):v}
function esc(v){return String(v??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]))}
function labelFor(id){for(const g of navGroups)for(const i of g.items)if(i[0]===id)return i[2];return "Dashboard"}
function renderNav(){document.getElementById("navigation").innerHTML=navGroups.map(g=>`<div class="nav-group">${g.label}</div>${g.items.map(i=>`<button class="nav-item ${current===i[0]?"active":""}" data-page="${i[0]}"><span class="nav-icon">${i[1]}</span>${i[2]}</button>`).join("")}`).join("");document.querySelectorAll("[data-page]").forEach(b=>b.onclick=()=>go(b.dataset.page))}
function go(page){current=page;document.getElementById("sidebar").classList.remove("open");renderNav();renderPage();document.getElementById("breadcrumb").textContent="Sistem Informasi Akuntansi / "+labelFor(page)}
function heading(title,desc,action=""){return `<div class="page-heading"><div><div class="eyebrow">SISTEM INFORMASI AKUNTANSI · MBR</div><h1>${title}</h1><p>${desc}</p></div>${action?`<button class="btn btn-primary" id="addButton">＋ ${action}</button>`:""}</div>`}
function stat(title,value,note,icon){return `<div class="stat-card"><div class="stat-top">${title}<span class="stat-icon">${icon}</span></div><div class="stat-value">${value}</div><div class="stat-note">${note}</div></div>`}
function dashCard(title,value,note,icon){return `<div class="stat-card dash-card"><div class="stat-top"><b>${title}</b><span class="stat-icon">${icon}</span></div><div class="stat-value">${value}</div><div class="stat-note">${note}</div></div>`}
function dashCharts(){
    const sum=data.dashboardSummary||{};
    const months=sum.monthly||[];
    const pr=sum.pr_status||{diajukan:0,diproses:0,ditolak:0};
    const colors={menunggu:"#6f6de8",disetujui:"#54c5b0",diterima:"#ff9a94"};
    const W=520,H=230,L=46,B=28,T=12,R=8,ph=H-B-T,pw=W-L-R;
    const totals=months.map(m=>m.menunggu+m.disetujui+m.diterima);
    const max=Math.max(...totals,1);
    const step=Math.pow(10,Math.floor(Math.log10(max)));
    const top=Math.ceil(max/step)*step;
    const fmt=v=>v>=1e9?(v/1e9).toFixed(1).replace(/\.0$/,"")+" M":v>=1e6?(v/1e6).toFixed(0)+" jt":v>=1e3?(v/1e3).toFixed(0)+" rb":String(v);
    let grid="";for(let i=0;i<=4;i++){const v=top*i/4,y=T+ph-ph*i/4;grid+=`<line x1="${L}" x2="${W-R}" y1="${y}" y2="${y}" stroke="#e3ecec" stroke-dasharray="3 3"/><text x="${L-6}" y="${y+3}" text-anchor="end" font-size="9" fill="#7a8f90">${fmt(v)}</text>`}
    const bw=pw/Math.max(months.length,1)*0.55;
    let bars="";months.forEach((m,i)=>{const cx=L+pw/months.length*(i+0.5);let y=T+ph;
        for(const k of ["menunggu","disetujui","diterima"]){const h=ph*m[k]/top;if(h>0){y-=h;bars+=`<rect x="${cx-bw/2}" y="${y}" width="${bw}" height="${h}" fill="${colors[k]}"><title>${m.label} · ${k}: Rp ${rupiah(m[k])}</title></rect>`}}
        bars+=`<text x="${cx}" y="${H-10}" text-anchor="middle" font-size="9" fill="#7a8f90">${m.label}</text>`});
    const empty=totals.every(t=>t===0)?`<text x="${W/2}" y="${H/2}" text-anchor="middle" font-size="11" fill="#7a8f90">Belum ada transaksi PO pada 6 bulan terakhir</text>`:"";
    const slices=[["Diajukan",pr.diajukan,"#6f6de8"],["Diproses PO",pr.diproses,"#54c5b0"],["Ditolak",pr.ditolak,"#ff9a94"]];
    const tot=slices.reduce((a,x)=>a+x[1],0);
    let pie="";
    if(tot===0){pie=`<circle cx="80" cy="80" r="70" fill="#eef3f3"/><text x="80" y="84" text-anchor="middle" font-size="10" fill="#7a8f90">Belum ada PR</text>`}
    else{let a=-Math.PI/2;slices.forEach(([n,v,c])=>{if(!v)return;if(v===tot){pie+=`<circle cx="80" cy="80" r="70" fill="${c}"><title>${n}: ${v}</title></circle>`;return}
        const b=a+2*Math.PI*v/tot,x1=80+70*Math.cos(a),y1=80+70*Math.sin(a),x2=80+70*Math.cos(b),y2=80+70*Math.sin(b);
        pie+=`<path d="M80 80L${x1} ${y1}A70 70 0 ${b-a>Math.PI?1:0} 1 ${x2} ${y2}Z" fill="${c}"><title>${n}: ${v}</title></path>`;a=b})}
    const legend=slices.map(([n,v,c])=>`<div class="lg-row"><i style="background:${c}"></i>${n} <b>${v}</b></div>`).join("");
    const legendBar=[["menunggu","Menunggu Approval"],["disetujui","Disetujui / Dikirim"],["diterima","Diterima / Selesai"]].map(([k,n])=>`<span class="lg-row"><i style="background:${colors[k]}"></i>${n}</span>`).join("");
    return `<div class="panel dash-charts">
      <div class="chart-box"><div class="panel-head"><div><h3>Nilai Pembelian Perbulan</h3><p>Total PO per bulan, 6 bulan terakhir (Rp)</p></div></div>
        <svg viewBox="0 0 ${W} ${H}" class="bar-svg" role="img" aria-label="Nilai pembelian per bulan">${grid}${bars}${empty}</svg><div class="lg-inline">${legendBar}</div></div>
      <div class="chart-box pie-box"><div class="panel-head"><div><h3>Status PR</h3><p>Tidak termasuk draft</p></div></div>
        <div class="pie-wrap"><svg viewBox="0 0 160 160" class="pie-svg" role="img" aria-label="Status PR">${pie}</svg><div class="pie-legend">${legend}</div></div></div>
    </div>`;
}
function dashboard(){
    const dc=(data.dashboardSummary&&data.dashboardSummary.cards)||{};
    const pr=data["purchase-requisition"]?.length||0;
    const po=data["purchase-order"]?.length||0;
    const invoices=data.invoice||[];
    const outstanding=invoices.reduce((sum,x)=>sum+Number(x.outstanding_amount||0),0);
    const pending=(data.payment||[]).filter(x=>x.status==="MENUNGGU_APPROVAL").length;
    return `${heading("Dashboard","Ringkasan aktivitas Siklus Pengeluaran PT Mulia Boga Raya Tbk.")}
    <div class="stats dash-stats">
      ${dashCard("PR Diajukan",dc.pr_diajukan||0,"Menunggu diproses menjadi PO","＋")}
      ${dashCard("PO Menunggu Approval",dc.po_menunggu||0,"Perlu keputusan approver","◷")}
      ${dashCard("PO Disetujui",dc.po_disetujui||0,"Siap dikirim ke pemasok","✓")}
      ${dashCard("Pengeluaran Bahan","Rp "+rupiah(dc.pengeluaran_bahan||0),"Nilai PO berjalan (tanpa draft & batal)","↗")}
    </div>
    ${dashCharts()}
    <div class="dashboard-grid"><div>
      <div class="panel"><div class="panel-head"><div><h3>Akses Cepat</h3><p>Pilih modul Siklus Pengeluaran</p></div></div>
        <div class="quick-grid">${[["purchase-requisition","＋","Purchase Requisition","Buat permintaan pembelian"],["purchase-order","▤","Purchase Order","Kelola pesanan pemasok"],["receiving","⇩","Penerimaan Barang + QC","Catat barang dan pemeriksaan mutu"],["matching","⇄","Three-Way Matching","Cocokkan dokumen pembelian"],["payment","↗","Pembayaran Utang","Buat voucher pembayaran"],["debt-report","◷","Laporan Hutang","Pantau saldo dan jatuh tempo"]].map(x=>`<button class="quick-link" data-page="${x[0]}"><span>${x[1]}</span><b>${x[2]}</b><small>${x[3]}</small></button>`).join("")}</div>
      </div>
      <div class="panel"><div class="panel-head"><h3>Alur Siklus Pengeluaran</h3><span class="tag info">9 Modul</span></div><div class="flow-list">${[["1","Purchase Requisition","Pengajuan kebutuhan pembelian"],["2","Purchase Order","Pemesanan kepada pemasok"],["3","Penerimaan Barang + QC","Pemeriksaan barang diterima"],["4","Three-Way Matching","Pencocokan PO, LPB, dan faktur"],["5","Faktur Pembelian","Pencatatan tagihan pemasok"],["6","Pembayaran Utang","Pembuatan voucher pembayaran"],["7","Approval Pembayaran","Persetujuan voucher"],["8","Laporan Pembelian","Rekap transaksi pembelian"],["9","Laporan Hutang","Saldo dan umur utang"]].map(x=>`<div class="flow-row"><div class="flow-number">${x[0]}</div><div><b>${x[1]}</b><small>${x[2]}</small></div></div>`).join("")}</div></div>
    </div><div>
      <div class="panel"><div class="panel-head"><div><h3>Perlu Tindakan</h3><p>Voucher yang menunggu keputusan</p></div><button class="link-btn" data-page="approval">Lihat semua</button></div>${pending?`<div class="flow-row"><div class="flow-number">!</div><div><b>${pending} voucher menunggu persetujuan</b><small>Periksa modul Approval Pembayaran</small></div><span class="tag warning flow-tag">Menunggu</span></div>`:`<div class="empty">Tidak ada voucher yang menunggu persetujuan.</div>`}</div>
      <div class="panel"><div class="panel-head"><h3>Catatan Sistem</h3></div><p class="muted">Data transaksi ditampilkan dari database SIA MBR. Lakukan pencocokan dokumen sebelum faktur dibayarkan.</p></div>
    </div></div>`;
}
function statusTag(v){
    let s = String(v || "");

    const labels = {
        "DRAFT": "Draft",
        "DIBAYAR": "Dibayar",
        "MENUNGGU_APPROVAL": "Menunggu Approval",
        "MENUNGGU_QC": "Menunggu QC",
        "DISETUJUI": "Disetujui",
        "DIKIRIM": "Dikirim",
        "DITERIMA": "Diterima",
        "DITERIMA_SEBAGIAN": "Diterima Sebagian",
        "SEBAGIAN_DITERIMA": "Sebagian Diterima",
        "DITOLAK": "Ditolak",
        "SELESAI": "Selesai",
        "DIBATALKAN": "Dibatalkan",
        "MENUNGGU_MATCHING": "Menunggu Matching",
        "TERVERIFIKASI": "Terverifikasi",
        "SEBAGIAN_DIBAYAR": "Sebagian Dibayar",
        "LUNAS": "Lunas",
        "MENUNGGU": "Menunggu",
        "COCOK": "Cocok",
        "TIDAK_COCOK": "Tidak Cocok",
        "PERLU_REVIEW": "Perlu Review",
        "BELUM_JATUH_TEMPO": "Belum Jatuh Tempo",
        "1-30 HARI": "1–30 Hari",
        "31-60 HARI": "31–60 Hari",
        ">60 HARI": ">60 Hari",
        "TRANSFER": "Transfer",
        "TUNAI": "Tunai",
        "GIRO": "Giro",
        "LAINNYA": "Lainnya"
    };

    let label = labels[s] || s;

    let cls = /ditolak|nonaktif|dibatalkan|tidak cocok/i.test(label)
        ? "danger"
        : /sebagian|menunggu|diajukan|pemeriksaan|draft|perbaikan|perlu review/i.test(label)
        ? "warning"
        : /disetujui|aktif|lolos|diterima|cocok|aman|selesai|terverifikasi|dibayar|lunas/i.test(label)
        ? "success"
        : "info";

    return `<span class="tag ${cls}">${esc(label || "—")}</span>`;
}
function tablePage(key){
    const c=configs[key],rows=data[key]||[],act=c.add;
    const hasRowActions=["purchase-requisition","purchase-order","receiving","matching","approval","payment","customers","suppliers","items","employees","coa","banks"].includes(key);
    return `${heading(c.title,c.desc,act)}${["matching","purchase-report","debt-report"].includes(key)?`<div class="info-banner">ℹ️ ${key==="matching"?"Pastikan PO, penerimaan yang lolos QC, dan faktur berasal dari transaksi yang sama.":key==="purchase-report"?"Laporan dihitung dari transaksi Purchase Order yang tersimpan di database.":"Umur utang dihitung dari tanggal jatuh tempo; saldo lunas tidak dihitung sebagai utang berjalan."}</div>`:""}<div class="panel table-panel"><div class="table-toolbar"><div class="toolbar-left"><input class="search" id="tableSearch" placeholder="Cari data..." /><select class="select" id="statusFilter"><option value="">Semua Status</option><option>Menunggu</option><option>Disetujui</option><option>Ditolak</option><option>Aktif</option><option>Nonaktif</option></select></div><div class="toolbar-right"><button class="btn btn-outline" id="exportCsv">↓ Ekspor CSV</button></div></div><div class="table-wrap"><table><thead><tr>${c.cols.map(x=>`<th>${x}</th>`).join("")}${hasRowActions?"<th>Aksi</th>":""}</tr></thead><tbody id="tableBody">${rows.map((r,i)=>rowHtml(c,r,i,hasRowActions,key)).join("")}</tbody></table></div><div class="table-foot"><span id="rowCount">Menampilkan ${rows.length} data</span><span>Data database · SIA MBR</span></div></div>`;
}
function rowHtml(c,r,i,actions,key){
    const cells=c.keys.map(k=>{
        let value=r[k]??"—";
        if(["amount","price","credit","total","total_amount","outstanding_amount","subtotal","tax_amount","difference_amount","current","d30","d60","d60plus","hpp","material","labor","overhead"].includes(k)){
            value="Rp "+rupiah(value);
        }
        if(k==="status"||k==="qc"||k==="result"||k==="decision"){
            value=statusTag(value);
            return `<td>${value}</td>`;
        }
        const safe=esc(value);
        return `<td>${["name","supplier","id","code","po","order"].includes(k)?`<span class="primary-cell">${safe}</span>`:safe}</td>`;
    }).join("");

    if(!actions) return `<tr data-row="${i}">${cells}</tr>`;

    const isPR=key==="purchase-requisition";
    const isPO=key==="purchase-order";
    const isMaster=["customers","suppliers","items","employees","coa","banks"].includes(key);
    const canEdit=((isPR||isPO)&&r.status==="DRAFT")||isMaster;
    const canDelete=(isPR&&r.status==="DRAFT")||isMaster;
    return `<tr data-row="${i}">${cells}<td><div class="actions">
        ${["purchase-requisition","purchase-order","receiving"].includes(key)?`<button class="mini-btn" data-detail="${i}">Detail</button>`:""}
        ${canEdit?`<button class="mini-btn" data-edit="${i}">Edit</button>`:""}
        ${canDelete?`<button class="mini-btn" data-delete="${i}">Hapus</button>`:""}
        ${isPR&&r.status==="DRAFT"?`<button type="button" class="mini-btn" data-pr-decision="DISETUJUI" data-row-index="${i}">Setujui</button><button type="button" class="mini-btn danger" data-pr-decision="DITOLAK" data-row-index="${i}">Tolak</button>`:""}
        ${key==="matching"&&r.result==="PERLU_REVIEW"?`<button class="mini-btn" data-review="${i}">Konfirmasi Review</button>`:""}
        ${key==="approval"&&r.decision==="MENUNGGU"&&r.approval_id&&r.approver_id?`<button type="button" class="mini-btn approval-action" data-payment-decision="DISETUJUI" data-payment-id="${Number(r.payment_id)}" data-approver-id="${Number(r.approver_id)}">Setujui</button><button type="button" class="mini-btn approval-action danger" data-payment-decision="DITOLAK" data-payment-id="${Number(r.payment_id)}" data-approver-id="${Number(r.approver_id)}">Tolak</button>`:(key==="approval"&&r.status==="MENUNGGU_APPROVAL"?`<span class="tag warning">Approver belum tersedia</span>`:"")}
        ${key==="payment"&&r.status==="DISETUJUI"?`<button class="mini-btn" data-settle="${i}">Tandai Dibayar</button>`:""}
    </div></td></tr>`;
}
async function renderPage(){
    const page=current;
    const renderVersion=++pageRenderVersion;
    // Paint the last available page immediately; refresh live data in the background.
    const el=document.getElementById("content");
    el.innerHTML=page==="dashboard"?dashboard():tablePage(current);
    el.setAttribute("aria-busy","true");

    if(page==="dashboard"){
        try{
            const endpoints=[
                "php/api/purchase_requisitions.php",
                "php/api/purchase_orders.php",
                "php/api/supplier_invoices.php",
                "php/api/payable_payments.php",
                "php/api/dashboard.php"
            ];
            const responses=await Promise.all(endpoints.map(url=>fetch(url)));
            const results=await Promise.all(responses.map(response=>response.json()));
            if(responses.some(response=>!response.ok)||results.some(result=>!result.success)){
                throw new Error("Data ringkasan dashboard gagal dimuat.");
            }
            data["purchase-requisition"]=results[0].data;
            data["purchase-order"]=results[1].data;
            data.invoice=results[2].data;
            data.payment=results[3].data;
            data.dashboardSummary=results[4].data;
        }catch(error){
            console.error(error);
            toast("Gagal mengambil ringkasan terbaru dari database.");
        }
    }

    if(page==="employees"){
        try{
            const response=await fetch("php/api/employees.php");
            const result=await response.json();
            if(!response.ok||!result.success)throw new Error("API karyawan gagal");
            data.employees=result.data.map(r=>({
                employee_id:r.employee_id,id:r.id,name:r.name,
                role:r.role,phone:r.phone,status:r.status
            }));
        }catch(error){
            console.error(error);
            toast("Gagal mengambil data karyawan dari database.");
        }
    }

    if(page==="suppliers"){
        try{
            const response=await fetch("php/api/suppliers.php");
            const result=await response.json();
            if(!response.ok||!result.success)throw new Error("API pemasok gagal");
            data.suppliers=result.data.map(r=>({
                supplier_id:r.supplier_id,id:r.id,name:r.name,
                type:r.type,phone:r.phone,term:r.term,
                status:r.status,address:r.address
            }));
        }catch(error){
            console.error(error);
            toast("Gagal mengambil data pemasok dari database.");
        }
    }

    if(page==="customers"){
        try{
            const response=await fetch("php/api/customers.php");
            const result=await response.json();
            if(!response.ok||!result.success)throw new Error("API pelanggan gagal");
            data.customers=result.data.map(r=>({
                customer_id:r.customer_id,id:r.id,name:r.name,
                type:r.type,phone:r.phone,credit:r.credit,
                status:r.status,address:r.address
            }));
        }catch(error){
            console.error(error);
            toast("Gagal mengambil data pelanggan dari database.");
        }
    }

    if(page==="items"){
        try{
            const response=await fetch("php/api/items.php");
            const result=await response.json();
            if(!response.ok||!result.success)throw new Error(result.message||"API item gagal");
            data.items=result.data.map(r=>({
                item_id:r.item_id,id:r.id,name:r.name,
                category:r.category,unit:r.unit,
                stock:r.stock,minimum:r.minimum
            }));
        }catch(error){
            console.error(error);
            toast("Gagal mengambil data item dari database.");
        }
    }


    if(page==="banks"){
        try{
            const response=await fetch("php/api/banks.php");
            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"API rekening bank gagal");
            }

            data.banks=result.data.map(r=>({
                bank_account_id:r.bank_account_id,
                id:r.bank_account_id,
                name:r.name,
                bank:r.bank,
                number:r.number,
                owner:r.owner,
                balance:r.balance,
                status:r.status
            }));

        }catch(error){
            console.error(error);
            toast("Gagal mengambil data rekening bank dari database.");
        }
    }

    
    if(page==="coa"){
        try{
            const response=await fetch("php/api/coa.php");
            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"API COA gagal");
            }

            data.coa=result.data.map(r=>({
                account_id:r.account_id,
                id:r.account_id,
                code:r.code,
                name:r.name,
                type:r.type,
                normal:r.normal,
                parent:r.parent,
                status:r.status
            }));

        }catch(error){
            console.error(error);
            toast("Gagal mengambil data COA dari database.");
        }
    }
        if(page==="purchase-requisition"){
        try{
            const response=await fetch("php/api/purchase_requisitions.php");
            const result=await response.json();
            const [employeeResponse,itemResponse]=await Promise.all([
    fetch("php/api/employees.php"),
    fetch("php/api/items.php")
]);

const [employeeResult,itemResult]=await Promise.all([
    employeeResponse.json(),
    itemResponse.json()
]);

if(!employeeResponse.ok||!employeeResult.success){
    throw new Error("Gagal mengambil data karyawan.");
}

if(!itemResponse.ok||!itemResult.success){
    throw new Error("Gagal mengambil data item.");
}

data.employees=employeeResult.data;
data.items=itemResult.data;

            if(!response.ok||!result.success){
                throw new Error(result.message||"API Purchase Requisition gagal");
            }

            data["purchase-requisition"]=result.data.map(r=>({
                pr_id:r.pr_id,
                id:r.id,
                date:r.date,
                requester:r.requester,
                department:r.department||"-",
                total_items:r.total_items,
                total_qty:r.total_qty,
                status:r.status
            }));

        }catch(error){
            console.error(error);
            toast("Gagal mengambil data Purchase Requisition dari database.");
        }
    }
    if(page==="purchase-order"){
    try{
        const response=await fetch("php/api/purchase_orders.php");
        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"API Purchase Order gagal");
        }

        data["purchase-order"]=result.data.map(r=>({
            po_id:r.po_id,
            po_number:r.po_number,
            order_date:r.order_date,
            pr_id:r.pr_id,
            pr_number:r.pr_number||"-",
            supplier_id:r.supplier_id,
            supplier_name:r.supplier_name,
            total:r.total,
            status:r.status,
            total_items:r.total_items,
            total_qty:r.total_qty
        }));

    }catch(error){
        console.error(error);
        toast("Gagal mengambil data Purchase Order dari database.");
    }
}
if(page==="receiving"){
    try{
        const response=await fetch("php/api/goods_receipts.php");
        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"API Penerimaan Barang gagal");
        }

        data.receiving=result.data.map(r=>({
            receipt_id:r.receipt_id,
            receipt_number:r.receipt_number,
            po_id:r.po_id,
            po_number:r.po_number,
            receipt_date:r.receipt_date,
            received_by:r.received_by,
            received_by_name:r.received_by_name,
            delivery_note_no:r.delivery_note_no,
            total_qty:r.total_qty,
            status:r.status,
            notes:r.notes
        }));

    }catch(error){
        console.error(error);
        toast("Gagal mengambil data Penerimaan Barang dari database.");
    }
}
if(page==="invoice"){
    try{
        const response=await fetch("php/api/supplier_invoices.php");
        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"API Faktur Pembelian gagal");
        }

        data.invoice=result.data.map(r=>({
            invoice_id:r.invoice_id,
            invoice_number:r.invoice_number,
            supplier_invoice_no:r.supplier_invoice_no,
            supplier_id:r.supplier_id,
            supplier_name:r.supplier_name,
            po_id:r.po_id,
            po_number:r.po_number,
            invoice_date:r.invoice_date,
            due_date:r.due_date,
            subtotal:r.subtotal,
            tax_amount:r.tax_amount,
            total_amount:r.total_amount,
            outstanding_amount:r.outstanding_amount,
            status:r.status
        }));

    }catch(error){
        console.error(error);
        toast("Gagal mengambil data Faktur Pembelian dari database.");
    }
}
if(page==="matching"){
    try{
        const response=await fetch("php/api/three_way_matchings.php"); const result=await response.json();
        if(!response.ok||!result.success) throw new Error(result.message||"API matching gagal");
        data.matching=result.data;
    }catch(error){console.error(error);toast("Gagal mengambil data Three-Way Matching.");}
}
if(page==="payment"||page==="approval"){
    try{
        const response=await fetch("php/api/payable_payments.php"); const result=await response.json();
        if(!response.ok||!result.success) throw new Error(result.message||"API pembayaran gagal");
        data.payment=result.data;
        // Semua voucher yang memiliki data approver ditampilkan di antrean.
        // Status voucher menjadi fallback jika kolom keputusan belum terisi pada data lama.
        data.approval=result.data
            .filter(r=>r.approval_id!==null && r.approval_id!==undefined)
            .map(r=>{
                const decision=String(r.decision||"").trim().toUpperCase();
                return {...r,decision:decision || (r.status==="MENUNGGU_APPROVAL" ? "MENUNGGU" : "")};
            });
    }catch(error){console.error(error);toast("Gagal mengambil data pembayaran.");}
}
if(page==="purchase-report"){
    try{const response=await fetch("php/api/purchase_report.php");const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||"API laporan pembelian gagal");data["purchase-report"]=result.data;}
    catch(error){console.error(error);toast("Gagal mengambil laporan pembelian.");}
}
if(page==="debt-report"){
    try{const response=await fetch("php/api/debt_report.php");const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||"API laporan hutang gagal");data["debt-report"]=result.data;}
    catch(error){console.error(error);toast("Gagal mengambil laporan hutang.");}
}

if(renderVersion!==pageRenderVersion || current!==page) return;
    if(renderVersion!==pageRenderVersion)return;
    el.innerHTML=page==="dashboard"?dashboard():tablePage(page);
    el.removeAttribute("aria-busy");

    document.querySelectorAll("[data-page]").forEach(b=>b.onclick=()=>go(b.dataset.page));

    let add=document.getElementById("addButton");

if(add)add.onclick=()=>{
    if(page==="purchase-requisition"){
        openPurchaseRequisitionForm();
    }else if(page==="purchase-order"){
        openPurchaseOrderForm();
    }else if(page==="receiving"){
    openGoodsReceiptForm();
}else if(page==="invoice"){
    openSupplierInvoiceForm();
}else if(page==="matching"){
    openThreeWayMatchingForm();
}else if(page==="payment"){
    openPaymentForm();
}else{
    openForm(current);
}
};
    let search=document.getElementById("tableSearch");
    if(search)search.oninput=filterTable;

    let filter=document.getElementById("statusFilter");
    if(filter)filter.onchange=filterTable;

    let csv=document.getElementById("exportCsv");
    if(csv)csv.onclick=exportCSV;

   document.querySelectorAll("[data-detail]").forEach(b=>
     b.onclick=()=>{
        const index=Number(b.dataset.detail);

        if(page==="purchase-requisition"){
            showPurchaseRequisitionDetail(index);
        }else if(page==="purchase-order"){
            showPurchaseOrderDetail(index);
        }else if(page==="receiving"){
            showGoodsReceiptDetail(index);
        }
    }
);

   document.querySelectorAll("[data-edit]").forEach(b=>
    b.onclick=()=>{
        const index=Number(b.dataset.edit);

        if(page==="purchase-requisition"){
            openPurchaseRequisitionForm(index);
        }else if(page==="purchase-order"){
            openPurchaseOrderForm(index);
        }else{
            openForm(current,index);
        }
    }
);
    document.querySelectorAll("[data-delete]").forEach(b=>
        b.onclick=()=>deleteRow(current,Number(b.dataset.delete))
    );

    document.querySelectorAll("[data-review]").forEach(b=>b.onclick=()=>openMatchingReview(Number(b.dataset.review)));
    document.querySelectorAll("[data-settle]").forEach(b=>b.onclick=()=>settlePayment(Number(b.dataset.settle)));
}
function filterTable(){let q=document.getElementById("tableSearch").value.toLowerCase(),s=document.getElementById("statusFilter").value;let visible=0;document.querySelectorAll("#tableBody tr").forEach(tr=>{let show=tr.textContent.toLowerCase().includes(q)&&(!s||tr.textContent.includes(s));tr.style.display=show?"":"none";if(show)visible++});document.getElementById("rowCount").textContent=`Menampilkan ${visible} data`}
async function openPurchaseRequisitionForm(index=null){
    let employees=[];
    let items=[];
    let existing=null;
    try{
        const [employeeResponse,itemResponse]=await Promise.all([
            fetch("php/api/employees.php"),
            fetch("php/api/items.php")
        ]);

        const [employeeResult,itemResult]=await Promise.all([
            employeeResponse.json(),
            itemResponse.json()
        ]);

        if(!employeeResponse.ok||!employeeResult.success){
            throw new Error("Gagal mengambil data karyawan.");
        }

        if(!itemResponse.ok||!itemResult.success){
            throw new Error("Gagal mengambil data item.");
        }

        employees=employeeResult.data.filter(employee=>employee.status==="Aktif");
        items=itemResult.data;
        if(!employees.length) throw new Error("Belum ada karyawan aktif untuk membuat Purchase Requisition.");
        if(!items.length) throw new Error("Belum ada item aktif untuk Purchase Requisition.");
if(index!==null){
    const prId=data["purchase-requisition"][index].pr_id;

    const detailResponse=await fetch(
        `php/api/purchase_requisitions_detail.php?pr_id=${prId}`
    );

    const detailResult=await detailResponse.json();

    if(!detailResponse.ok||!detailResult.success){
        throw new Error(detailResult.message||"Gagal mengambil detail PR.");
    }

    existing=detailResult.data;

    if(existing.status!=="DRAFT"){
        throw new Error("Hanya PR berstatus DRAFT yang dapat diedit.");
    }
}
    }catch(error){
        alert(error.message);
        return;
    }

    const today=new Date().toISOString().split("T")[0];
const prNumber=existing?existing.pr_number:"PR-"+today.replaceAll("-","")+"-"+String(Date.now()).slice(-4);
const requestDate=existing?existing.request_date:today;

    document.getElementById("formFields").innerHTML=`
        <div class="field">
            <label>Nomor PR</label>
            <input name="pr_number" value="${prNumber}" readonly required>
        </div>

        <div class="field">
            <label>Tanggal Permintaan</label>
            <input name="request_date" type="date" value="${requestDate}" required>
        </div>

        <div class="field">
            <label>Pemohon</label>
            <select name="requested_by" required>
                <option value="">Pilih Karyawan</option>
                ${employees.map(e=>`<option value="${e.employee_id}" ${existing && Number(existing.requested_by)===Number(e.employee_id)?"selected":""}>${esc(e.name)} - ${esc(e.id)}</option>`).join("")}
            </select>
        </div>

        <div class="field">
            <label>Departemen</label>
            <input name="department" value="${existing?esc(existing.department||""):""}" placeholder="Contoh: Produksi">
        </div>

        <div class="field full">
            <label>Alasan Permintaan</label>
            <textarea name="purpose" placeholder="Jelaskan tujuan pembelian">${existing?esc(existing.purpose||""):""}</textarea>
        </div>

        <div class="field full">
            <label>Daftar Barang</label>
            <div id="prItems"></div>
            <button type="button" class="btn btn-light" id="addPrItem">+ Tambah Barang</button>
        </div>
    `;

    function addPrItem(){
        const container=document.getElementById("prItems");
        const row=document.createElement("div");
        row.className="pr-item-row";
        row.style.cssText="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:7px;margin-bottom:9px;align-items:end;";

        row.innerHTML=`
            <div class="field">
                <label>Item</label>
                <select class="pr-item" required>
                    <option value="">Pilih Item</option>
                    ${items.map(item=>`<option value="${item.item_id}">${esc(item.name)} (${esc(item.unit)})</option>`).join("")}
                </select>
            </div>
            <div class="field">
                <label>Jumlah</label>
                <input class="pr-qty" type="number" min="0.001" step="0.001" required>
            </div>
            <div class="field">
                <label>Tanggal Dibutuhkan</label>
                <input class="pr-date" type="date">
            </div>
            <button type="button" class="btn btn-light remove-pr-item">×</button>
        `;

        row.querySelector(".remove-pr-item").onclick=()=>{
            if(container.children.length>1)row.remove();
            else alert("Minimal harus ada satu barang.");
        };

        container.appendChild(row);
    }

    if(existing && existing.details.length>0){

    const container=document.getElementById("prItems");

    existing.details.forEach(detail=>{
        addPrItem();

        const row=container.lastElementChild;

        row.querySelector(".pr-item").value=detail.item_id;
        row.querySelector(".pr-qty").value=detail.quantity;
        row.querySelector(".pr-date").value=detail.needed_date||"";
    });

}else{
    addPrItem();
}

  

    document.getElementById("modalBackdrop").classList.add("show");

    document.getElementById("dataForm").onsubmit=async e=>{
        e.preventDefault();

        const form=e.target;
        const details=[...document.querySelectorAll("#prItems .pr-item-row")].map(row=>({
            item_id:row.querySelector(".pr-item")?.value?.trim()||"",
            quantity:row.querySelector(".pr-qty")?.value?.trim()||"",
            needed_date:row.querySelector(".pr-date")?.value||""
        })).filter(detail=>detail.item_id!==""&&detail.quantity!==""&&Number(detail.quantity)>0);

        if(details.some(d=>!d.item_id||!d.quantity||Number(d.quantity)<=0)){
            alert("Pastikan semua barang dan jumlah sudah diisi dengan benar.");
            return;
        }

        const payload={
    ...(existing?{pr_id:existing.pr_id}:{}),
    pr_number:form.querySelector("[name=\"pr_number\"]")?.value?.trim()||"",
    request_date:form.querySelector("[name=\"request_date\"]")?.value||"",
    requested_by:form.querySelector("[name=\"requested_by\"]")?.value||"",
    department:form.elements.department.value,
    purpose:form.elements.purpose.value,
    details:details
};

        try{
           const response=await fetch(
    existing
        ? "php/api/purchase_requisitions_update.php"
        : "php/api/purchase_requisitions_create.php",
{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify(payload)
            });

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal menyimpan PR.");
            }

            closeModal();
            await renderPage();
            toast(existing
    ? "Purchase Requisition berhasil diperbarui."
    : "Purchase Requisition berhasil disimpan."
);

        }catch(error){
            alert(error.message);
        }
    };
}
async function openPurchaseOrderForm(index=null){
    let existing=null;
    let prs=[];
    let suppliers=[];
    let employees=[];
    let items=[];

    try{
        const requests=[
            fetch("php/api/purchase_requisitions.php"),
            fetch("php/api/suppliers.php"),
            fetch("php/api/employees.php"),
            fetch("php/api/items.php")
        ];

        if(index!==null){
            const poRow=data["purchase-order"]?.[index];
            if(!poRow?.po_id) throw new Error("Purchase Order tidak ditemukan.");
            requests.push(fetch(`php/api/purchase_orders_detail.php?po_id=${poRow.po_id}`));
        }

        const responses=await Promise.all(requests);
        const results=await Promise.all(responses.map(response=>response.json()));

        if(responses.some(response=>!response.ok) || results.some(result=>!result.success)){
            throw new Error(results.find(result=>!result.success)?.message || "Gagal mengambil data referensi PO.");
        }

        const allPRs=results[0].data;
        suppliers=results[1].data.filter(row=>row.status==="Aktif");
        employees=results[2].data.filter(row=>row.status==="Aktif");
        items=results[3].data;

        if(index!==null){
            existing=results[4].data;
            if(existing.status!=="DRAFT"){
                throw new Error("PO hanya dapat diedit saat statusnya masih DRAFT dan belum memiliki penerimaan atau faktur.");
            }
            prs=allPRs.filter(pr=>Number(pr.pr_id)===Number(existing.pr_id));
            if(!prs.length) throw new Error("Purchase Requisition sumber PO tidak ditemukan.");
        }else{
            prs=allPRs.filter(pr=>pr.status==="DISETUJUI");
            if(!prs.length) throw new Error("Belum ada PR yang disetujui Manajer untuk dibuatkan Purchase Order.");
        }

        if(!suppliers.length) throw new Error("Belum ada pemasok aktif.");
        if(!employees.length) throw new Error("Belum ada karyawan aktif.");
        if(!items.length) throw new Error("Belum ada item aktif.");
    }catch(error){
        alert(error.message);
        return;
    }

    const today=new Date().toISOString().slice(0,10);
    const poNumber=existing?.po_number || "PO-"+today.replaceAll("-","")+"-"+String(Date.now()).slice(-4);
    const selectedPR=existing ? prs[0] : null;

    document.getElementById("modalTitle").textContent=existing?"Edit Purchase Order":"Buat Purchase Order";
    document.getElementById("modalDescription").textContent=existing
        ?"Perubahan hanya dapat dilakukan sebelum penerimaan barang dan faktur dibuat."
        :"Buat pesanan pembelian berdasarkan Purchase Requisition.";

    document.getElementById("formFields").innerHTML=`
        <div class="field">
            <label>Nomor PO</label>
            <input name="po_number" value="${esc(poNumber)}" readonly required>
        </div>
        <div class="field">
            <label>Tanggal Pemesanan</label>
            <input name="order_date" type="date" value="${esc(existing?.order_date || today)}" required>
        </div>
        <div class="field full">
            <label>Referensi Purchase Requisition</label>
            ${existing
                ? `<input value="${esc(selectedPR.id)} - ${esc(selectedPR.requester)}" readonly><input type="hidden" name="pr_id" value="${Number(existing.pr_id)}">`
                : `<select name="pr_id" id="poPr" required><option value="">Pilih PR</option>${prs.map(pr=>`<option value="${pr.pr_id}">${esc(pr.id)} - ${esc(pr.requester)}</option>`).join("")}</select>`}
        </div>
        <div class="field">
            <label>Pemasok</label>
            <select name="supplier_id" required><option value="">Pilih Pemasok</option>${suppliers.map(row=>`<option value="${row.supplier_id}" ${existing && Number(existing.supplier_id)===Number(row.supplier_id)?"selected":""}>${esc(row.id)} - ${esc(row.name)}</option>`).join("")}</select>
        </div>
        <div class="field">
            <label>Estimasi Kedatangan</label>
            <input name="expected_date" type="date" value="${esc(existing?.expected_date || "")}">
        </div>
        <div class="field">
            <label>Dibuat Oleh</label>
            <select name="created_by" required><option value="">Pilih Karyawan</option>${employees.map(row=>`<option value="${row.employee_id}" ${existing && Number(existing.created_by)===Number(row.employee_id)?"selected":""}>${esc(row.name)}</option>`).join("")}</select>
        </div>
        <div class="field full">
            <label>Daftar Barang Pesanan</label>
            <div id="poItems"></div>
        </div>
        <div class="field">
            <label>Subtotal (Rp)</label>
            <input id="poSubtotal" value="0" readonly>
        </div>
        <div class="field">
            <label>Pajak (Rp)</label>
            <input name="tax_amount" id="poTax" type="number" min="0" step="0.01" value="${Number(existing?.tax_amount || 0)}">
        </div>
        <div class="field full">
            <label>Total Pembelian (Rp)</label>
            <input id="poTotal" value="0" readonly>
        </div>
        <div class="field full">
            <label>Catatan</label>
            <textarea name="notes" placeholder="Catatan pemesanan">${esc(existing?.notes || "")}</textarea>
        </div>
    `;

    const form=document.getElementById("dataForm");
    const itemContainer=document.getElementById("poItems");

    function updatePOTotal(){
        let subtotal=0;
        itemContainer.querySelectorAll(".po-item-row").forEach(row=>{
            const quantity=Number(row.querySelector(".po-qty").value)||0;
            const price=Number(row.querySelector(".po-price").value)||0;
            const lineTotal=quantity*price;
            row.querySelector(".po-line-total").value=lineTotal.toFixed(2);
            subtotal+=lineTotal;
        });
        const tax=Number(form.elements.tax_amount.value)||0;
        document.getElementById("poSubtotal").value=subtotal.toFixed(2);
        document.getElementById("poTotal").value=(subtotal+tax).toFixed(2);
    }

    function renderPOItems(details){
        itemContainer.innerHTML="";
        details.forEach(detail=>{
            const item=items.find(row=>Number(row.item_id)===Number(detail.item_id));
            if(!item) throw new Error("Item pada PR/PO tidak ditemukan atau sudah tidak aktif.");
            const row=document.createElement("div");
            row.className="po-item-row";
            row.dataset.itemId=detail.item_id;
            row.style.cssText="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:8px;margin-bottom:10px;";
            const unitPrice=detail.unit_price!==undefined?Number(detail.unit_price):(Number(item.standard_cost)||0);
            row.innerHTML=`
                <div class="field"><label>Nama Barang</label><input value="${esc(item.name)} (${esc(item.unit)})" readonly></div>
                <div class="field"><label>Jumlah</label><input class="po-qty" type="number" min="0.001" step="0.001" value="${Number(detail.quantity)}" required></div>
                <div class="field"><label>Harga Satuan</label><input class="po-price" type="number" min="0" step="0.01" value="${unitPrice}" required></div>
                <div class="field"><label>Total</label><input class="po-line-total" value="0" readonly></div>`;
            itemContainer.appendChild(row);
            row.querySelector(".po-qty").oninput=updatePOTotal;
            row.querySelector(".po-price").oninput=updatePOTotal;
        });
        updatePOTotal();
    }

    async function loadPODetails(){
        const prId=form.elements.pr_id.value;
        itemContainer.innerHTML="";
        if(!prId){ updatePOTotal(); return; }
        itemContainer.innerHTML="<p>Memuat barang PR...</p>";
        try{
            const response=await fetch(`php/api/purchase_requisitions_detail.php?pr_id=${prId}`);
            const result=await response.json();
            if(!response.ok||!result.success) throw new Error(result.message||"Gagal mengambil barang PR.");
            renderPOItems(result.data.details||[]);
        }catch(error){
            itemContainer.innerHTML="";
            alert(error.message);
        }
    }

    if(!existing){
        document.getElementById("poPr").onchange=loadPODetails;
        if(prs.length){
            document.getElementById("poPr").value=prs[0].pr_id;
            await loadPODetails();
        }
    }else{
        renderPOItems(existing.details||[]);
    }

    document.getElementById("poTax").oninput=updatePOTotal;
    const submitButton=form.querySelector('button[type="submit"]');
    submitButton.style.display="";
    submitButton.textContent=existing?"Simpan Perubahan":"Simpan PO";
    document.getElementById("cancelModal").textContent="Batal";

    form.onsubmit=async e=>{
        e.preventDefault();
        const details=[...itemContainer.querySelectorAll(".po-item-row")].map(row=>({
            item_id:Number(row.dataset.itemId),
            quantity:Number(row.querySelector(".po-qty").value),
            unit_price:Number(row.querySelector(".po-price").value)
        }));
        const tax=Number(form.elements.tax_amount.value);
        if(!details.length||details.some(d=>!d.item_id||!Number.isFinite(d.quantity)||d.quantity<=0||!Number.isFinite(d.unit_price)||d.unit_price<0)){
            alert("Periksa kembali barang, jumlah, dan harga satuan.");
            return;
        }
        if(!Number.isFinite(tax)||tax<0){ alert("Pajak tidak boleh negatif."); return; }
        const payload={
            ...(existing?{po_id:Number(existing.po_id)}:{}),
            po_number:form.elements.po_number.value,
            pr_id:Number(form.elements.pr_id.value),
            supplier_id:Number(form.elements.supplier_id.value),
            order_date:form.elements.order_date.value,
            expected_date:form.elements.expected_date.value,
            created_by:Number(form.elements.created_by.value),
            tax_amount:tax,
            notes:form.elements.notes.value,
            details
        };
        try{
            const response=await fetch(existing?"php/api/purchase_orders_update.php":"php/api/purchase_orders_create.php",{
                method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)
            });
            const result=await response.json();
            if(!response.ok||!result.success) throw new Error(result.message||"Gagal menyimpan PO.");
            closeModal();
            await renderPage();
            toast(existing?"Purchase Order berhasil diperbarui.":"Purchase Order berhasil disimpan.");
        }catch(error){ alert(error.message); }
    };

    document.getElementById("modalBackdrop").classList.add("show");
}

async function openGoodsReceiptForm(){

    let purchaseOrders=[];
    let employees=[];

    try{
        const responses=await Promise.all([
            fetch("php/api/purchase_orders.php"),
            fetch("php/api/employees.php")
        ]);

        const results=await Promise.all(
            responses.map(response=>response.json())
        );

        if(responses.some(response=>!response.ok)||
           results.some(result=>!result.success)){
            throw new Error("Gagal mengambil data PO atau karyawan.");
        }

        purchaseOrders=results[0].data.filter(po=>
            ["DRAFT","DISETUJUI","DIKIRIM","SEBAGIAN_DITERIMA"].includes(po.status)
        );

        employees=results[1].data.filter(e=>e.status==="Aktif");

        if(!purchaseOrders.length){
            throw new Error("Belum ada Purchase Order yang bisa diterima.");
        }

        if(!employees.length){
            throw new Error("Belum ada karyawan aktif.");
        }

    }catch(error){
        alert(error.message);
        return;
    }

    const now=new Date();
    const today=[
        now.getFullYear(),
        String(now.getMonth()+1).padStart(2,"0"),
        String(now.getDate()).padStart(2,"0")
    ].join("-");

    const receiptNumber="GR-"+today.replaceAll("-","")+"-"+String(Date.now()).slice(-4);

    document.getElementById("modalTitle").textContent="Buat Penerimaan Barang";

    document.getElementById("modalDescription").textContent=
        "Catat barang yang diterima dan lakukan pemeriksaan kualitas (QC).";

    document.getElementById("formFields").innerHTML=`

        <div class="field">
            <label>Nomor Penerimaan</label>
            <input name="receipt_number" value="${receiptNumber}" readonly required>
        </div>

        <div class="field">
            <label>Tanggal Penerimaan</label>
            <input name="receipt_date" type="date" value="${today}" required>
        </div>

        <div class="field full">
            <label>Purchase Order</label>
            <select name="po_id" id="grPO" required>
                <option value="">Pilih Purchase Order</option>
                ${purchaseOrders.map(po=>`
                    <option value="${po.po_id}">
                        ${esc(po.po_number)} - ${esc(po.supplier_name)}
                    </option>
                `).join("")}
            </select>
        </div>

        <div class="field">
            <label>Nomor Surat Jalan</label>
            <input name="delivery_note_no" placeholder="Nomor surat jalan">
        </div>

        <div class="field">
            <label>Diterima Oleh</label>
            <select name="received_by" required>
                <option value="">Pilih penerima</option>
                ${employees.map(e=>`
                    <option value="${e.employee_id}">${esc(e.name)}</option>
                `).join("")}
            </select>
        </div>

        <div class="field full">
            <label>Diperiksa Oleh (QC)</label>
            <select name="inspected_by" required>
                <option value="">Pilih pemeriksa QC</option>
                ${employees.map(e=>`
                    <option value="${e.employee_id}">${esc(e.name)}</option>
                `).join("")}
            </select>
        </div>

        <div class="field full">
            <label>Daftar Barang dan Pemeriksaan QC</label>
            <div id="grItems">
                <p>Pilih Purchase Order terlebih dahulu.</p>
            </div>
        </div>

        <div class="field full">
            <label>Catatan Penerimaan</label>
            <textarea name="notes" placeholder="Catatan tambahan"></textarea>
        </div>
    `;

    const form=document.getElementById("dataForm");
    const itemContainer=document.getElementById("grItems");

    async function loadReceiptItems(){

        const poId=document.getElementById("grPO").value;

        if(!poId){
            itemContainer.innerHTML="<p>Pilih Purchase Order terlebih dahulu.</p>";
            return;
        }

        itemContainer.innerHTML="<p>Memuat barang PO...</p>";

        try{

            const response=await fetch(
                `php/api/purchase_orders_detail.php?po_id=${poId}`
            );

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal mengambil detail PO.");
            }

            const details=result.data.details||[];

            if(!details.length){
                itemContainer.innerHTML="<p>PO tidak memiliki rincian barang.</p>";
                return;
            }

            itemContainer.innerHTML=details.map(d=>{

                const remaining=
                    Number(d.quantity)-Number(d.received_quantity);

                return `
                    <div class="gr-item-row"
                        data-po-detail-id="${d.po_detail_id}"
                        style="border:1px solid #ddd;padding:12px;margin-bottom:12px;border-radius:8px;">

                        <strong>${esc(d.item_name)}</strong>
                        <p>Kode: ${esc(d.item_code)} | Satuan: ${esc(d.unit)}</p>

                        <p>Jumlah pesanan: ${Number(d.quantity).toFixed(3)}
                        | Sisa: ${remaining.toFixed(3)}</p>

                        <div class="field">
                            <label>Jumlah Diterima</label>
                            <input class="gr-received" type="number"
                                min="0" step="0.001" value="0">
                        </div>

                        <div class="field">
                            <label>Jumlah Lolos QC</label>
                            <input class="gr-accepted" type="number"
                                min="0" step="0.001" value="0">
                        </div>

                        <div class="field">
                            <label>Jumlah Ditolak QC</label>
                            <input class="gr-rejected" type="number"
                                min="0" step="0.001" value="0">
                        </div>

                        <div class="field">
                            <label>Catatan QC</label>
                            <input class="gr-notes" placeholder="Catatan pemeriksaan">
                        </div>

                    </div>
                `;
            }).join("");

        }catch(error){
            itemContainer.innerHTML="";
            alert(error.message);
        }
    }

    document.getElementById("grPO").onchange=loadReceiptItems;

    const submitButton=form.querySelector('button[type="submit"]');

    submitButton.style.display="";
    submitButton.textContent="Simpan Penerimaan";

    document.getElementById("cancelModal").textContent="Batal";

    form.onsubmit=async e=>{

        e.preventDefault();

        const details=[...document.querySelectorAll(".gr-item-row")]
            .map(row=>({
                po_detail_id:Number(row.dataset.poDetailId),
                quantity_received:Number(row.querySelector(".gr-received").value),
                quantity_accepted:Number(row.querySelector(".gr-accepted").value),
                quantity_rejected:Number(row.querySelector(".gr-rejected").value),
                notes:row.querySelector(".gr-notes").value
            }))
            .filter(d=>d.quantity_received>0);

        if(!details.length){
            alert("Masukkan jumlah barang yang diterima.");
            return;
        }

        for(const d of details){

            if(
                !Number.isFinite(d.quantity_received)||
                !Number.isFinite(d.quantity_accepted)||
                !Number.isFinite(d.quantity_rejected)||
                d.quantity_received<=0||
                d.quantity_accepted<0||
                d.quantity_rejected<0||
                Math.abs(d.quantity_accepted+d.quantity_rejected-d.quantity_received)>0.001
            ){
                alert("Periksa jumlah diterima, lolos QC, dan ditolak. Total lolos dan ditolak harus sama dengan jumlah diterima.");
                return;
            }
        }

        const payload={
            receipt_number:form.elements.receipt_number.value,
            receipt_date:form.elements.receipt_date.value,
            po_id:Number(form.elements.po_id.value),
            received_by:Number(form.elements.received_by.value),
            inspected_by:Number(form.elements.inspected_by.value),
            delivery_note_no:form.elements.delivery_note_no.value,
            notes:form.elements.notes.value,
            details:details
        };

        try{

            const response=await fetch("php/api/goods_receipts_create.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify(payload)
            });

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal menyimpan penerimaan.");
            }

            closeModal();
            await renderPage();

            toast("Penerimaan Barang dan QC berhasil disimpan.");

        }catch(error){
            alert(error.message);
        }
    };

    document.getElementById("modalBackdrop").classList.add("show");
}

function openForm(key,index=null){
    const c=configs[key];
    editing=index;

    document.getElementById("modalTitle").textContent=index===null?c.add:"Edit Data";
    document.getElementById("modalDescription").textContent="Isi informasi sesuai dokumen transaksi SIA MBR.";

    let obj=index===null?{}:data[key][index];

    document.getElementById("formFields").innerHTML=c.fields.map(f=>{
        let [name,label,type,opts]=f;
        let val=obj[name]??"";
        let readonly=key==="items"&&index!==null&&name==="stock"?'readonly title="Stok dikelola melalui mutasi persediaan"':"";

        let control=type==="select"
            ?`<select name="${name}">${opts.split(",").map(o=>`<option ${val===o?"selected":""}>${o}</option>`).join("")}</select>`
            :type==="textarea"
                ?`<textarea name="${name}">${esc(val)}</textarea>`
                :`<input name="${name}" type="${type}" value="${esc(val)}" ${type==="number"?'min="0"':''} ${readonly}>`;

        return `<div class="field ${type==="textarea"?"full":""}"><label>${label}</label>${control}</div>`;
    }).join("");
    const submitButton=document.querySelector(
    '#dataForm button[type="submit"]'
);

if(submitButton){
    submitButton.style.display="";
    submitButton.textContent=index===null?"Simpan Data":"Simpan Perubahan";
}

document.getElementById("cancelModal").textContent="Batal";

document.getElementById("modalBackdrop").classList.add("show");

    document.getElementById("dataForm").onsubmit=async e=>{
        e.preventDefault();

        let fd=new FormData(e.target);
        let obj={};
        c.fields.forEach(f=>obj[f[0]]=fd.get(f[0])||"");
    

      
        if(key==="coa"){
            try{
                const isNew=index===null;

                if(!isNew){
                    obj.account_id=data.coa[index].account_id;
                }

                const response=await fetch(
                    isNew
                        ?"php/api/coa_create.php"
                        :"php/api/coa_update.php",
                    {
                        method:"POST",
                        headers:{"Content-Type":"application/json"},
                        body:JSON.stringify(obj)
                    }
                );

                const result=await response.json();

                if(!response.ok||!result.success){
                    throw new Error(result.message||"Gagal menyimpan akun COA.");
                }

                closeModal();
                await renderPage();
                toast(isNew
                    ?"Akun COA berhasil ditambahkan."
                    :"Akun COA berhasil diperbarui."
                );

            }catch(error){
                alert(error.message);
            }

            return;
        }

if(key==="banks"){
    try{
        const isNew=index===null;

        if(!isNew){
            obj.bank_account_id=data.banks[index].bank_account_id;
        }

        const response=await fetch(
            isNew?"php/api/banks_create.php":"php/api/banks_update.php",
            {
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify(obj)
            }
        );

        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"Gagal menyimpan rekening bank.");
        }

        closeModal();
        await renderPage();

        toast(isNew
            ?"Rekening bank berhasil ditambahkan."
            :"Rekening bank berhasil diperbarui."
        );

    }catch(error){
        alert(error.message);
    }

    return;
}

        if(key==="items"){
            try{
                const isNew=index===null;

                if(!isNew){
                    obj.item_id=data.items[index].item_id;
                }

                const response=await fetch(
                    isNew?"php/api/items_create.php":"php/api/items_update.php",
                    {
                        method:"POST",
                        headers:{"Content-Type":"application/json"},
                        body:JSON.stringify(obj)
                    }
                );

                const result=await response.json();

                if(!response.ok||!result.success){
                    throw new Error(result.message||"Gagal menyimpan item.");
                }

                closeModal();
                await renderPage();
                toast(isNew?"Item berhasil ditambahkan ke database.":"Item berhasil diperbarui di database.");
            }catch(error){
                alert(error.message);
            }
            return;
        }

        if(key==="customers"&&index===null){
            try{
                const response=await fetch("php/api/customers_create.php",{
                    method:"POST",
                    headers:{"Content-Type":"application/json"},
                    body:JSON.stringify(obj)
                });
                const result=await response.json();
                if(!response.ok||!result.success)throw new Error(result.message||"Gagal menambahkan pelanggan.");
                closeModal();
                await renderPage();
                toast("Pelanggan berhasil ditambahkan ke database.");
            }catch(error){alert(error.message);}
            return;
        }

        if(key==="suppliers"&&index===null){
            try{
                const response=await fetch("php/api/suppliers_create.php",{
                    method:"POST",
                    headers:{"Content-Type":"application/json"},
                    body:JSON.stringify(obj)
                });
                const result=await response.json();
                if(!response.ok||!result.success)throw new Error(result.message||"Gagal menambahkan pemasok.");
                closeModal();
                await renderPage();
                toast("Pemasok berhasil ditambahkan ke database.");
            }catch(error){alert(error.message);}
            return;
        }

        if(key==="employees"&&index===null){
            try{
                const response=await fetch("php/api/employees_create.php",{
                    method:"POST",
                    headers:{"Content-Type":"application/json"},
                    body:JSON.stringify(obj)
                });
                const result=await response.json();
                if(!response.ok||!result.success)throw new Error(result.message||"Gagal menambahkan karyawan.");
                closeModal();
                await renderPage();
                toast("Karyawan berhasil ditambahkan ke database.");
            }catch(error){alert(error.message);}
            return;
        }

        if(key==="customers"&&index!==null){
            obj.customer_id=data.customers[index].customer_id;
            try{
                const response=await fetch("php/api/customers_update.php",{
                    method:"POST",
                    headers:{"Content-Type":"application/json"},
                    body:JSON.stringify(obj)
                });
                const result=await response.json();
                if(!response.ok||!result.success)throw new Error(result.message||"Gagal mengedit pelanggan.");
                closeModal();
                await renderPage();
                toast("Pelanggan berhasil diperbarui di database.");
            }catch(error){alert(error.message);}
            return;
        }

        if(key==="suppliers"&&index!==null){
            obj.supplier_id=data.suppliers[index].supplier_id;
            try{
                const response=await fetch("php/api/suppliers_update.php",{
                    method:"POST",
                    headers:{"Content-Type":"application/json"},
                    body:JSON.stringify(obj)
                });
                const result=await response.json();
                if(!response.ok||!result.success)throw new Error(result.message||"Gagal mengedit pemasok.");
                closeModal();
                await renderPage();
                toast("Pemasok berhasil diperbarui di database.");
            }catch(error){alert(error.message);}
            return;
        }

        if(key==="employees"&&index!==null){
            obj.employee_id=data.employees[index].employee_id;
            try{
                const response=await fetch("php/api/employees_update.php",{
                    method:"POST",
                    headers:{"Content-Type":"application/json"},
                    body:JSON.stringify(obj)
                });
                const result=await response.json();
                if(!response.ok||!result.success)throw new Error(result.message||"Gagal mengedit karyawan.");
                closeModal();
                await renderPage();
                toast("Karyawan berhasil diperbarui di database.");
            }catch(error){alert(error.message);}
            return;
        }

        if(index===null)data[key].unshift(obj);
        else data[key][index]=obj;

        saveData();
        closeModal();
        renderPage();
        toast(index===null?"Data berhasil ditambahkan.":"Data berhasil diperbarui.");
    };
}

async function openSupplierInvoiceForm(){

    let purchaseOrders=[];
    let employees=[];

    try{
        const responses=await Promise.all([
            fetch("php/api/supplier_invoices_po.php"),
            fetch("php/api/employees.php")
        ]);

        const results=await Promise.all(
            responses.map(response=>response.json())
        );

        if(responses.some(response=>!response.ok)||
           results.some(result=>!result.success)){
            throw new Error("Gagal mengambil data PO atau karyawan.");
        }

        purchaseOrders=results[0].data;
        employees=results[1].data.filter(e=>e.status==="Aktif");

        if(!purchaseOrders.length){
            throw new Error("Belum ada Purchase Order dengan barang diterima yang belum ditagihkan. Buat PO baru dan catat penerimaannya terlebih dahulu.");
        }

        if(!employees.length){
            throw new Error("Belum ada karyawan aktif.");
        }

    }catch(error){
        alert(error.message);
        return;
    }

    const now=new Date();

    const today=[
        now.getFullYear(),
        String(now.getMonth()+1).padStart(2,"0"),
        String(now.getDate()).padStart(2,"0")
    ].join("-");

    const invoiceNumber="INV-"+today.replaceAll("-","")+"-"+String(Date.now()).slice(-4);

    document.getElementById("modalTitle").textContent="Buat Faktur Pembelian";

    document.getElementById("modalDescription").textContent=
        "Catat faktur pemasok berdasarkan barang yang telah diterima dan lolos QC.";

    document.getElementById("formFields").innerHTML=`

        <div class="field">
            <label>Nomor Faktur Internal</label>
            <input name="invoice_number" value="${invoiceNumber}" readonly required>
        </div>

        <div class="field">
            <label>Nomor Faktur Pemasok</label>
            <input name="supplier_invoice_no" placeholder="Nomor faktur dari pemasok" required>
        </div>

        <div class="field">
            <label>Tanggal Faktur</label>
            <input name="invoice_date" type="date" value="${today}" required>
        </div>

        <div class="field">
            <label>Jatuh Tempo</label>
            <input name="due_date" type="date" required>
        </div>

        <div class="field full">
            <label>Purchase Order</label>
            <select name="po_id" id="invoicePO" required>
                <option value="">Pilih Purchase Order</option>
                ${purchaseOrders.map(po=>`
                    <option value="${po.po_id}">
                        ${esc(po.po_number)} - ${esc(po.supplier_name)}
                    </option>
                `).join("")}
            </select>
        </div>

        <div class="field full">
            <label>Dibuat Oleh</label>
            <select name="created_by" required>
                <option value="">Pilih karyawan</option>
                ${employees.map(e=>`
                    <option value="${e.employee_id}">${esc(e.name)}</option>
                `).join("")}
            </select>
        </div>

        <div class="field full">
            <label>Daftar Barang yang Ditagihkan</label>
            <div id="invoiceItems">
                <p>Pilih Purchase Order terlebih dahulu.</p>
            </div>
        </div>

        <div class="field">
            <label>Pajak (Rp)</label>
            <input name="tax_amount" id="invoiceTax" type="number" min="0" step="0.01" value="0" required>
        </div>

        <div class="field">
            <label>Subtotal (Rp)</label>
            <input id="invoiceSubtotal" value="0" readonly>
        </div>

        <div class="field full">
            <label>Total Faktur (Rp)</label>
            <input id="invoiceTotal" value="0" readonly>
        </div>
    `;

    const form=document.getElementById("dataForm");
    const itemContainer=document.getElementById("invoiceItems");

    function calculateInvoice(){

        let subtotal=0;

        document.querySelectorAll(".invoice-item-row").forEach(row=>{

            const quantity=Number(row.querySelector(".invoice-quantity").value);
            const price=Number(row.querySelector(".invoice-price").value);

            subtotal+=quantity*price;
        });

        const tax=Number(form.elements.tax_amount.value)||0;

        document.getElementById("invoiceSubtotal").value=
            subtotal.toLocaleString("id-ID");

        document.getElementById("invoiceTotal").value=
            (subtotal+tax).toLocaleString("id-ID");

    }

    async function loadInvoiceItems(){

        const poId=document.getElementById("invoicePO").value;

        if(!poId){
            itemContainer.innerHTML="<p>Pilih Purchase Order terlebih dahulu.</p>";
            calculateInvoice();
            return;
        }

        itemContainer.innerHTML="<p>Memuat detail barang...</p>";

        try{

            const response=await fetch(
                `php/api/supplier_invoices_po_detail.php?po_id=${poId}`
            );

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal mengambil detail PO.");
            }

            const details=result.data.details||[];

            if(!details.length){
                itemContainer.innerHTML="<p>Tidak ada barang yang tersisa untuk ditagihkan.</p>";
                calculateInvoice();
                return;
            }

            itemContainer.innerHTML=details.map(d=>`

                <div class="invoice-item-row"
                    data-po-detail-id="${d.po_detail_id}"
                    data-unit-price="${Number(d.unit_price)}"
                    style="border:1px solid #ddd;padding:12px;margin-bottom:12px;border-radius:8px;">

                    <strong>${esc(d.item_name)}</strong>

                    <p>
                        Kode: ${esc(d.item_code)}
                        | Satuan: ${esc(d.unit)}
                    </p>

                    <p>
                        Jumlah diterima dan lolos QC:
                        ${Number(d.received_quantity).toFixed(3)}
                    </p>

                    <p>
                        Belum ditagihkan:
                        ${Number(d.remaining_quantity).toFixed(3)}
                    </p>

                    <p>Harga satuan pada PO: Rp ${Number(d.unit_price).toLocaleString("id-ID")}</p>

                    <div class="field">
                        <label>Harga Satuan pada Faktur (Rp)</label>
                        <input class="invoice-price" type="number" min="0" step="0.01" value="${Number(d.unit_price)}" required>
                        <small>Gunakan harga pada faktur pemasok. Jika berbeda dari PO, hasil matching akan masuk Perlu Review.</small>
                    </div>

                    <div class="field">
                        <label>Jumlah Ditagihkan</label>
                        <input
                            class="invoice-quantity"
                            type="number"
                            min="0.001"
                            max="${Number(d.remaining_quantity)}"
                            step="0.001"
                            value="${Number(d.remaining_quantity)}"
                            required
                        >
                    </div>

                </div>

            `).join("");

            document.querySelectorAll(".invoice-quantity, .invoice-price").forEach(input=>{
                input.addEventListener("input",calculateInvoice);
            });

            calculateInvoice();

        }catch(error){
            itemContainer.innerHTML="";
            alert(error.message);
        }
    }

    document.getElementById("invoicePO").onchange=loadInvoiceItems;

    document.getElementById("invoiceTax").addEventListener(
        "input",
        calculateInvoice
    );

    const submitButton=form.querySelector('button[type="submit"]');

    submitButton.style.display="";
    submitButton.textContent="Simpan Faktur";

    document.getElementById("cancelModal").textContent="Batal";

    form.onsubmit=async e=>{

        e.preventDefault();

        const details=[...document.querySelectorAll(".invoice-item-row")]
            .map(row=>({
                po_detail_id:Number(row.dataset.poDetailId),
                quantity:Number(row.querySelector(".invoice-quantity").value),
                unit_price:Number(row.querySelector(".invoice-price").value)
            }))
            .filter(d=>d.quantity>0);

        if(!details.length){
            alert("Pilih barang yang akan ditagihkan.");
            return;
        }

        for(const d of details){

            const row=document.querySelector(
                `.invoice-item-row[data-po-detail-id="${d.po_detail_id}"]`
            );

            const max=Number(row.querySelector(".invoice-quantity").max);

            if(
                !Number.isFinite(d.quantity)||
                d.quantity<=0||
                d.quantity>max
            ){
                alert("Jumlah tagihan tidak boleh melebihi sisa barang yang belum ditagihkan.");
                return;
            }
        }

        const tax=Number(form.elements.tax_amount.value);

        if(!Number.isFinite(tax)||tax<0){
            alert("Jumlah pajak tidak valid.");
            return;
        }

        const payload={
            invoice_number:form.elements.invoice_number.value,
            supplier_invoice_no:form.elements.supplier_invoice_no.value.trim(),
            po_id:Number(form.elements.po_id.value),
            invoice_date:form.elements.invoice_date.value,
            due_date:form.elements.due_date.value,
            created_by:Number(form.elements.created_by.value),
            tax_amount:tax,
            details:details
        };

        try{

            const response=await fetch("php/api/supplier_invoices_create.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify(payload)
            });

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal menyimpan faktur.");
            }

            closeModal();
            await renderPage();

            toast("Faktur Pembelian berhasil disimpan.");

        }catch(error){
            alert(error.message);
        }
    };

    document.getElementById("modalBackdrop").classList.add("show");
}

async function openThreeWayMatchingForm(){
    try{
        const response=await fetch("php/api/three_way_matching_options.php");
        const result=await response.json();
        if(!response.ok||!result.success) throw new Error(result.message||"Gagal mengambil opsi matching.");
        const {invoices,receipts,employees}=result.data;
        if(!invoices.length) throw new Error("Belum ada faktur yang menunggu matching.");
        if(!receipts.length) throw new Error("Belum ada penerimaan barang yang selesai QC.");
        if(!employees.length) throw new Error("Belum ada karyawan aktif.");
        document.getElementById("modalTitle").textContent="Proses Three-Way Matching";
        document.getElementById("modalDescription").textContent="Pilih faktur dan penerimaan dari PO yang sama untuk mencocokkan dokumen.";
        document.getElementById("formFields").innerHTML=`
          <div class="field full"><label>Faktur Pembelian</label><select name="invoice_id" id="matchingInvoice" required><option value="">Pilih Faktur</option>${invoices.map(x=>`<option value="${x.invoice_id}" data-po="${x.po_id}">${esc(x.invoice_number)} · ${esc(x.supplier_name)} · ${esc(x.po_number)}</option>`).join("")}</select></div>
          <div class="field full"><label>Penerimaan Barang (LPB)</label><select name="receipt_id" id="matchingReceipt" required><option value="">Pilih Penerimaan</option>${receipts.map(x=>`<option value="${x.receipt_id}" data-po="${x.po_id}">${esc(x.receipt_number)} · ${esc(x.po_number)} · ${esc(x.receipt_date)}</option>`).join("")}</select><small>Pilih LPB dari PO yang sama dengan faktur.</small></div>
          <div class="field"><label>Diperiksa Oleh</label><select name="matched_by" required><option value="">Pilih Karyawan</option>${employees.map(x=>`<option value="${x.employee_id}">${esc(x.employee_name)}</option>`).join("")}</select></div>
          <div class="field full"><label>Catatan</label><textarea name="notes" placeholder="Catatan hasil pencocokan (opsional)"></textarea></div>`;
        const form=document.getElementById("dataForm");
        const invoiceSelect=document.getElementById("matchingInvoice");
        const receiptSelect=document.getElementById("matchingReceipt");
        function filterMatchingReceipts(){
            const selected=invoiceSelect.selectedOptions[0];
            const poId=selected?.dataset.po||"";
            const eligible=receipts.filter(row=>String(row.po_id)===String(poId));
            receiptSelect.innerHTML=`<option value="">Pilih Penerimaan</option>${eligible.map(row=>`<option value="${row.receipt_id}">${esc(row.receipt_number)} · ${esc(row.po_number)} · ${esc(row.receipt_date)}</option>`).join("")}`;
        }
        invoiceSelect.onchange=filterMatchingReceipts;
        const submit=form.querySelector('button[type="submit"]'); submit.style.display=""; submit.textContent="Proses Matching";
        document.getElementById("cancelModal").textContent="Batal";
        form.onsubmit=async e=>{
            e.preventDefault();
            const payload={invoice_id:Number(form.elements.invoice_id.value),receipt_id:Number(form.elements.receipt_id.value),matched_by:Number(form.elements.matched_by.value),notes:form.elements.notes.value};
            try{
                const res=await fetch("php/api/three_way_matching_create.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)});
                const out=await res.json(); if(!res.ok||!out.success) throw new Error(out.message||"Matching gagal diproses.");
                closeModal(); await renderPage();
                toast("Matching selesai: "+(out.data.result==="COCOK"?"COCOK":out.data.result==="PERLU_REVIEW"?"PERLU REVIEW":"TIDAK COCOK"));
            }catch(error){alert(error.message);}
        };
        document.getElementById("modalBackdrop").classList.add("show");
    }catch(error){alert(error.message);}
}


async function openMatchingReview(index){
    const row=data.matching?.[index];
    if(!row) return;
    try{
        const response=await fetch("php/api/employees.php");
        const result=await response.json();
        if(!response.ok||!result.success) throw new Error(result.message||"Gagal mengambil data karyawan.");
        const employees=result.data.filter(employee=>employee.status==="Aktif");
        if(!employees.length) throw new Error("Belum ada karyawan aktif untuk meninjau hasil matching.");

        document.getElementById("modalTitle").textContent="Review Selisih Matching";
        document.getElementById("modalDescription").textContent=
            `Faktur ${row.invoice_number} memiliki selisih Rp ${rupiah(row.difference_amount)}. Persetujuan berarti selisih sudah diperiksa dan dapat diterima.`;
        document.getElementById("formFields").innerHTML=`
          <div class="field full"><label>Ditinjau Oleh</label>
            <select name="reviewed_by" required><option value="">Pilih reviewer</option>${employees.map(e=>`<option value="${e.employee_id}">${esc(e.employee_name)}</option>`).join("")}</select>
          </div>
          <div class="field full"><label>Alasan / Catatan Review</label>
            <textarea name="notes" required placeholder="Jelaskan alasan selisih dapat diterima setelah memeriksa dokumen pendukung"></textarea>
          </div>`;
        const form=document.getElementById("dataForm");
        const submit=form.querySelector('button[type="submit"]');
        submit.style.display="";
        submit.textContent="Setujui Review";
        document.getElementById("cancelModal").textContent="Batal";
        form.onsubmit=async event=>{
            event.preventDefault();
            const payload={matching_id:Number(row.matching_id),reviewed_by:Number(form.elements.reviewed_by.value),notes:form.elements.notes.value.trim()};
            try{
                const res=await fetch("php/api/three_way_matching_review.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)});
                const out=await res.json();
                if(!res.ok||!out.success) throw new Error(out.message||"Review gagal disimpan.");
                closeModal();
                await renderPage();
                toast("Review disetujui. Faktur sudah terverifikasi.");
            }catch(error){alert(error.message);}
        };
        document.getElementById("modalBackdrop").classList.add("show");
    }catch(error){alert(error.message);}
}

async function openPaymentForm(){
    try{
        const response=await fetch("php/api/payable_payments_options.php"); const result=await response.json();
        if(!response.ok||!result.success) throw new Error(result.message||"Gagal mengambil data pembayaran.");
        const {invoices,banks,employees}=result.data;
        if(!invoices.length) throw new Error("Belum ada faktur terverifikasi dengan sisa utang yang dapat dibayar.");
        if(!banks.length) throw new Error("Belum ada rekening bank aktif.");
        if(employees.length<2) throw new Error("Dibutuhkan minimal dua karyawan aktif: satu pembuat voucher dan satu approver.");
        const today=new Date().toISOString().slice(0,10);
        const paymentNumber="PAY-"+today.replaceAll("-","")+"-"+String(Date.now()).slice(-4);
        document.getElementById("modalTitle").textContent="Buat Voucher Pembayaran";
        document.getElementById("modalDescription").textContent="Pembayaran akan menunggu persetujuan sebelum dapat dicatat sebagai dibayar.";
        document.getElementById("formFields").innerHTML=`
          <div class="field"><label>Nomor Voucher</label><input name="payment_number" value="${paymentNumber}" readonly required></div>
          <div class="field"><label>Tanggal Pembayaran</label><input name="payment_date" type="date" value="${today}" required></div>
          <div class="field full"><label>Faktur / Utang</label><select name="invoice_id" required><option value="">Pilih Faktur</option>${invoices.map(x=>`<option value="${x.invoice_id}">${esc(x.invoice_number)} · ${esc(x.supplier_invoice_no)} · Sisa Rp ${Number(x.outstanding_amount).toLocaleString("id-ID")}</option>`).join("")}</select></div>
          <div class="field"><label>Rekening Pembayaran</label><select name="bank_account_id" required><option value="">Pilih Rekening</option>${banks.map(x=>`<option value="${x.bank_account_id}">${esc(x.account_name)} · ${esc(x.bank_name)}</option>`).join("")}</select></div>
          <div class="field"><label>Nominal (Rp)</label><input name="amount" type="number" min="0.01" step="0.01" required></div>
          <div class="field"><label>Metode</label><select name="payment_method" required><option value="TRANSFER">Transfer</option><option value="TUNAI">Tunai</option><option value="GIRO">Giro</option><option value="LAINNYA">Lainnya</option></select></div>
          <div class="field"><label>No. Referensi</label><input name="reference_no" placeholder="Nomor transaksi / referensi"></div>
          <div class="field"><label>Dibuat Oleh</label><select name="created_by" required><option value="">Pilih Karyawan</option>${employees.map(x=>`<option value="${x.employee_id}">${esc(x.employee_name)}</option>`).join("")}</select></div>
          <div class="field"><label>Approver</label><select name="approver_id" required><option value="">Pilih Approver</option>${employees.map(x=>`<option value="${x.employee_id}">${esc(x.employee_name)}</option>`).join("")}</select></div>`;
        const form=document.getElementById("dataForm");
        const creatorSelect=form.elements.created_by;
        const approverSelect=form.elements.approver_id;
        function keepApproverDifferentFromCreator(){
            [...approverSelect.options].forEach(option=>{
                option.disabled=!!creatorSelect.value && option.value===creatorSelect.value;
            });
            if(approverSelect.value && approverSelect.value===creatorSelect.value){
                approverSelect.value="";
            }
        }
        creatorSelect.onchange=keepApproverDifferentFromCreator;
        keepApproverDifferentFromCreator();
        const submit=form.querySelector('button[type="submit"]'); submit.style.display=""; submit.textContent="Simpan Voucher";
        document.getElementById("cancelModal").textContent="Batal";
        form.onsubmit=async e=>{
            e.preventDefault();
            const payload={payment_number:form.elements.payment_number.value,invoice_id:Number(form.elements.invoice_id.value),bank_account_id:Number(form.elements.bank_account_id.value),payment_date:form.elements.payment_date.value,amount:Number(form.elements.amount.value),payment_method:form.elements.payment_method.value,reference_no:form.elements.reference_no.value,created_by:Number(form.elements.created_by.value),approver_id:Number(form.elements.approver_id.value)};
            try{
                const res=await fetch("php/api/payable_payments_create.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)}); const out=await res.json();
                if(!res.ok||!out.success) throw new Error(out.message||"Gagal membuat voucher.");
                closeModal(); await renderPage(); toast("Voucher pembayaran berhasil dibuat dan menunggu approval.");
            }catch(error){alert(error.message);}
        };
        document.getElementById("modalBackdrop").classList.add("show");
    }catch(error){alert(error.message);}
}

async function decidePayment(paymentId,approverId,decision,button=null){
    const row=(data.approval||[]).find(r=>Number(r.payment_id)===Number(paymentId));
    if(!row){toast("Data voucher tidak ditemukan. Muat ulang halaman.");return;}
    if(!Number(paymentId)||!Number(approverId)||!row.approval_id){
        alert("Data approver belum lengkap. Periksa kembali voucher dan penunjukan approver.");
        return;
    }
    const label=decision==="DISETUJUI"?"menyetujui":"menolak";
    if(!confirm(`Yakin ${label} voucher ${row.payment_number}?`)) return;
    const oldText=button?button.textContent:"";
    if(button){button.disabled=true;button.textContent="Memproses...";}
    try{
        const response=await fetch("php/api/payment_approval_decide.php",{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({payment_id:Number(paymentId),approver_id:Number(approverId),decision})
        });
        const result=await response.json();
        if(!response.ok||!result.success) throw new Error(result.message||"Gagal menyimpan keputusan approval.");
        await renderPage();
        toast("Keputusan approval berhasil disimpan.");
    }catch(error){
        alert(error.message);
        if(button){button.disabled=false;button.textContent=oldText;}
    }
}

// Delegasi klik dipasang satu kali agar tombol yang dibuat ulang oleh renderPage
// tetap dapat dipakai setelah berpindah menu, pencarian, atau pemuatan ulang tabel.
document.addEventListener("click",function(event){
    const button=event.target.closest("[data-payment-decision]");
    if(!button)return;
    event.preventDefault();
    if(button.disabled)return;
    decidePayment(
        Number(button.dataset.paymentId),
        Number(button.dataset.approverId),
        button.dataset.paymentDecision,
        button
    );
});

async function decidePurchaseRequisition(prId,decision,button=null){
    const label=decision==="DISETUJUI"?"menyetujui":"menolak";
    if(!confirm("Yakin "+label+" Purchase Requisition ini?")) return;
    if(button){button.disabled=true;button.textContent="Memproses...";}
    try{
        const response=await fetch("php/api/purchase_requisitions_approval_decide.php",{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({pr_id:Number(prId),decision})
        });
        const result=await response.json();
        if(!response.ok||!result.success) throw new Error(result.message||"Gagal memproses persetujuan PR.");
        await renderPage();
        toast(result.message||"Keputusan PR berhasil disimpan.");
    }catch(error){
        alert(error.message);
        if(button){button.disabled=false;button.textContent=decision==="DISETUJUI"?"Setujui":"Tolak";}
    }
}

document.addEventListener("click",function(event){
    const button=event.target.closest("[data-pr-decision]");
    if(!button)return;
    event.preventDefault();
    if(button.disabled)return;
    const index=Number(button.dataset.rowIndex);
    const row=data["purchase-requisition"]?.[index];
    if(!row?.pr_id){alert("Data PR tidak ditemukan. Muat ulang halaman.");return;}
    decidePurchaseRequisition(row.pr_id,button.dataset.prDecision,button);
});
async function settlePayment(index){
    const row=data.payment[index]; if(!row) return;
    if(!confirm(`Catat voucher ${row.payment_number} sebagai sudah dibayar? Saldo rekening dan sisa utang akan diperbarui.`)) return;
    try{
        const response=await fetch("php/api/payable_payments_settle.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({payment_id:Number(row.payment_id)})});
        const result=await response.json(); if(!response.ok||!result.success) throw new Error(result.message||"Gagal mencatat pembayaran.");
        await renderPage(); toast("Pembayaran berhasil dicatat.");
    }catch(error){alert(error.message);}
}

function closeModal(){
    document.getElementById("modalBackdrop").classList.remove("show");

    const submitButton=document.querySelector(
        '#dataForm button[type="submit"]'
    );

    if(submitButton){
        submitButton.style.display="";
    }

    document.getElementById("cancelModal").textContent="Batal";
}
async function showPurchaseRequisitionDetail(index){
    try{
        const prRow=data["purchase-requisition"][index];

        if(!prRow){
            throw new Error("Data PR tidak ditemukan.");
        }

        const response=await fetch(
            `php/api/purchase_requisitions_detail.php?pr_id=${prRow.pr_id}`
        );

        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"Gagal mengambil detail PR.");
        }

        const pr=result.data;

        const employee=(data.employees||[]).find(
            e=>Number(e.employee_id)===Number(pr.requested_by)
        );

        const itemRows=(pr.details||[]).map((detail,i)=>{
            const item=(data.items||[]).find(
                x=>Number(x.item_id)===Number(detail.item_id)
            );

            return `
                <tr>
                    <td>${i+1}</td>
                    <td>${esc(item?item.name:"Item #"+detail.item_id)}</td>
                    <td>${esc(detail.quantity)}</td>
                    <td>${esc(item?item.unit:"—")}</td>
                    <td>${esc(detail.needed_date||"—")}</td>
                    <td>${esc(detail.notes||"—")}</td>
                </tr>
            `;
        }).join("");

        document.getElementById("modalTitle").textContent=
            "Detail Purchase Requisition";

        document.getElementById("modalDescription").textContent=
            "Informasi lengkap permintaan pembelian.";

        document.getElementById("formFields").innerHTML=`
            <div class="field">
                <label>Nomor PR</label>
                <input value="${esc(pr.pr_number)}" readonly>
            </div>

            <div class="field">
                <label>Tanggal Permintaan</label>
                <input value="${esc(pr.request_date)}" readonly>
            </div>

            <div class="field">
                <label>Pemohon</label>
                <input value="${esc(employee?employee.name:"—")}" readonly>
            </div>

            <div class="field">
                <label>Departemen</label>
                <input value="${esc(pr.department||"—")}" readonly>
            </div>

            <div class="field">
                <label>Status</label>
                <input value="${esc(pr.status)}" readonly>
            </div>

            <div class="field full">
                <label>Alasan Permintaan</label>
                <textarea readonly>${esc(pr.purpose||"—")}</textarea>
            </div>

            <div class="field full">
                <label>Daftar Barang</label>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Barang</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Tanggal Dibutuhkan</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>${itemRows}</tbody>
                    </table>
                </div>
            </div>
        `;

        const submitButton=document.querySelector(
            '#dataForm button[type="submit"]'
        );

        if(submitButton)submitButton.style.display="none";

        document.getElementById("cancelModal").textContent="Tutup";

        document.getElementById("dataForm").onsubmit=e=>{
            e.preventDefault();
        };

        document.getElementById("modalBackdrop").classList.add("show");

    }catch(error){
        alert(error.message);
    }
}
async function showPurchaseOrderDetail(index){
    try{

        const poRow=data["purchase-order"][index];

        if(!poRow||!poRow.po_id){
            throw new Error("Data Purchase Order tidak ditemukan.");
        }

        const response=await fetch(
            `php/api/purchase_orders_detail.php?po_id=${poRow.po_id}`
        );

        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"Gagal mengambil detail PO.");
        }

        const po=result.data;

        const itemRows=(po.details||[]).map((detail,i)=>`
            <tr>
                <td>${i+1}</td>
                <td>${esc(detail.item_code)} - ${esc(detail.item_name)}</td>
                <td>${esc(detail.quantity)}</td>
                <td>${esc(detail.unit)}</td>
                <td>Rp ${rupiah(detail.unit_price)}</td>
                <td>Rp ${rupiah(detail.line_total)}</td>
                <td>${esc(detail.received_quantity)}</td>
            </tr>
        `).join("");

        document.getElementById("modalTitle").textContent=
            "Detail Purchase Order";

        document.getElementById("modalDescription").textContent=
            "Informasi lengkap pesanan pembelian.";

        document.getElementById("formFields").innerHTML=`

            <div class="field">
                <label>Nomor PO</label>
                <input value="${esc(po.po_number)}" readonly>
            </div>

            <div class="field">
                <label>Tanggal Pemesanan</label>
                <input value="${esc(po.order_date)}" readonly>
            </div>

            <div class="field">
                <label>Referensi PR</label>
                <input value="${esc(po.pr_number||"—")}" readonly>
            </div>

            <div class="field">
                <label>Pemasok</label>
                <input value="${esc(po.supplier_name)}" readonly>
            </div>

            <div class="field">
                <label>Kode Pemasok</label>
                <input value="${esc(po.supplier_code)}" readonly>
            </div>

            <div class="field">
                <label>Estimasi Kedatangan</label>
                <input value="${esc(po.expected_date||"—")}" readonly>
            </div>

            <div class="field">
                <label>Dibuat Oleh</label>
                <input value="${esc(po.employee_name)}" readonly>
            </div>

            <div class="field">
                <label>Status PO</label>
                <input value="${esc(po.status)}" readonly>
            </div>

            <div class="field full">
                <label>Daftar Barang Pesanan</label>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Barang</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Harga Satuan</th>
                                <th>Total</th>
                                <th>Diterima</th>
                            </tr>
                        </thead>

                        <tbody>
                            ${itemRows||`<tr><td colspan="7">Belum ada barang.</td></tr>`}
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="field">
                <label>Subtotal</label>
                <input value="Rp ${rupiah(po.subtotal)}" readonly>
            </div>

            <div class="field">
                <label>Pajak</label>
                <input value="Rp ${rupiah(po.tax_amount)}" readonly>
            </div>

            <div class="field">
                <label>Total Pembelian</label>
                <input value="Rp ${rupiah(po.total_amount)}" readonly>
            </div>

            <div class="field full">
                <label>Catatan</label>
                <textarea readonly>${esc(po.notes||"—")}</textarea>
            </div>
        `;

        const submitButton=document.querySelector(
            '#dataForm button[type="submit"]'
        );

        if(submitButton){
            submitButton.style.display="none";
        }

        document.getElementById("cancelModal").textContent="Tutup";

        document.getElementById("dataForm").onsubmit=e=>{
            e.preventDefault();
        };

        document.getElementById("modalBackdrop").classList.add("show");

    }catch(error){
        alert(error.message);
    }
}
async function showGoodsReceiptDetail(index){
    try{

        const receiptRow=data.receiving[index];

        if(!receiptRow||!receiptRow.receipt_id){
            throw new Error("Data penerimaan tidak ditemukan.");
        }

        const response=await fetch(
            `php/api/goods_receipts_detail.php?receipt_id=${receiptRow.receipt_id}`
        );

        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"Gagal mengambil detail penerimaan.");
        }

        const receipt=result.data;

        const itemRows=(receipt.details||[]).map((detail,i)=>`
            <tr>
                <td>${i+1}</td>
                <td>${esc(detail.item_code)} - ${esc(detail.item_name)}</td>
                <td>${esc(detail.quantity_received)}</td>
                <td>${esc(detail.quantity_accepted)}</td>
                <td>${esc(detail.quantity_rejected)}</td>
                <td>${esc(detail.unit)}</td>
                <td>${statusTag(detail.result)}</td>
                <td>${esc(detail.inspector_name||"—")}</td>
                <td>${esc(detail.qc_notes||"—")}</td>
            </tr>
        `).join("");

        document.getElementById("modalTitle").textContent=
            "Detail Penerimaan Barang + QC";

        document.getElementById("modalDescription").textContent=
            "Informasi penerimaan barang dan hasil pemeriksaan kualitas.";

        document.getElementById("formFields").innerHTML=`

            <div class="field">
                <label>Nomor Penerimaan</label>
                <input value="${esc(receipt.receipt_number)}" readonly>
            </div>

            <div class="field">
                <label>Tanggal Penerimaan</label>
                <input value="${esc(receipt.receipt_date)}" readonly>
            </div>

            <div class="field">
                <label>Nomor Purchase Order</label>
                <input value="${esc(receipt.po_number)}" readonly>
            </div>

            <div class="field">
                <label>Diterima Oleh</label>
                <input value="${esc(receipt.received_by_name)}" readonly>
            </div>

            <div class="field">
                <label>Nomor Surat Jalan</label>
                <input value="${esc(receipt.delivery_note_no||"—")}" readonly>
            </div>

            <div class="field">
                <label>Status Penerimaan</label>
                <input value="${esc(receipt.status)}" readonly>
            </div>

            <div class="field full">
                <label>Rincian Barang dan Hasil QC</label>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Barang</th>
                                <th>Diterima</th>
                                <th>Lolos</th>
                                <th>Ditolak</th>
                                <th>Satuan</th>
                                <th>Hasil QC</th>
                                <th>Pemeriksa</th>
                                <th>Catatan QC</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${itemRows||`<tr><td colspan="9">Belum ada rincian barang.</td></tr>`}
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="field full">
                <label>Catatan Penerimaan</label>
                <textarea readonly>${esc(receipt.notes||"—")}</textarea>
            </div>
        `;

        const submitButton=document.querySelector(
            '#dataForm button[type="submit"]'
        );

        if(submitButton){
            submitButton.style.display="none";
        }

        document.getElementById("cancelModal").textContent="Tutup";

        document.getElementById("dataForm").onsubmit=e=>{
            e.preventDefault();
        };

        document.getElementById("modalBackdrop").classList.add("show");

    }catch(error){
        alert(error.message);
    }
}
async function deleteRow(key,i){
    if(!confirm("Hapus data ini?"))return;

    if(key==="items"){
        try{
            const response=await fetch("php/api/items_delete.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify({
                    item_id:data.items[i].item_id
                })
            });

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal menghapus item.");
            }

            await renderPage();
            toast("Item berhasil dihapus atau dinonaktifkan.");
        }catch(error){
            alert(error.message);
        }
        return;
    
    }
           if(key==="purchase-requisition"){
        try{
            const response=await fetch("php/api/purchase_requisitions_delete.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify({
                    pr_id:data["purchase-requisition"][i].pr_id
                })
            });

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal menghapus PR.");
            }

            await renderPage();
            toast("Purchase Requisition berhasil dihapus.");

        }catch(error){
            alert(error.message);
        }

        return;
    }
    if(key==="coa"){
    try{
            const response=await fetch("php/api/coa_delete.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify({
                    account_id:data.coa[i].account_id
                })
            });

            const result=await response.json();

            if(!response.ok||!result.success){
                throw new Error(result.message||"Gagal menonaktifkan akun COA.");
            }

            await renderPage();
            toast("Akun COA berhasil dinonaktifkan.");

        }catch(error){
            alert(error.message);
        }

        return;
    }
if(key==="banks"){
    try{
        const response=await fetch("php/api/banks_delete.php",{
            method:"POST",
            headers:{"Content-Type":"application/json"},
            body:JSON.stringify({
                bank_account_id:data.banks[i].bank_account_id
            })
        });

        const result=await response.json();

        if(!response.ok||!result.success){
            throw new Error(result.message||"Gagal menonaktifkan rekening bank.");
        }

        await renderPage();
        toast("Rekening bank berhasil dinonaktifkan.");

    }catch(error){
        alert(error.message);
    }

    return;
}

    if(key==="customers"){
        try{
            const response=await fetch("php/api/customers_delete.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify({customer_id:data.customers[i].customer_id})
            });
            const result=await response.json();
            if(!response.ok||!result.success)throw new Error(result.message||"Gagal menghapus pelanggan.");
            await renderPage();
            toast("Pelanggan berhasil dihapus dari database.");
        }catch(error){alert(error.message);}
        return;
    }

    if(key==="suppliers"){
        try{
            const response=await fetch("php/api/suppliers_delete.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify({supplier_id:data.suppliers[i].supplier_id})
            });
            const result=await response.json();
            if(!response.ok||!result.success)throw new Error(result.message||"Gagal menghapus pemasok.");
            await renderPage();
            toast("Pemasok berhasil dinonaktifkan.");
        }catch(error){alert(error.message);}
        return;
    }

    if(key==="employees"){
        try{
            const response=await fetch("php/api/employees_delete.php",{
                method:"POST",
                headers:{"Content-Type":"application/json"},
                body:JSON.stringify({employee_id:data.employees[i].employee_id})
            });
            const result=await response.json();
            if(!response.ok||!result.success)throw new Error(result.message||"Gagal menghapus karyawan.");
            await renderPage();
            toast("Karyawan berhasil dinonaktifkan.");
        }catch(error){alert(error.message);}
        return;
    }

    data[key].splice(i,1);
    saveData();
    renderPage();
    toast("Data dihapus.");
}
function exportCSV(){let c=configs[current],rows=data[current]||[],csv=[c.cols.join(","),...rows.map(r=>c.keys.map(k=>`"${String(r[k]??"").replace(/"/g,'""')}"`).join(","))].join("\n");let blob=new Blob(["\ufeff"+csv],{type:"text/csv;charset=utf-8;"}),a=document.createElement("a");a.href=URL.createObjectURL(blob);a.download=current+"-sia-mbr.csv";a.click();URL.revokeObjectURL(a.href);toast("File CSV berhasil disiapkan.")}
let toastTimer;function toast(msg){let t=document.getElementById("toast");t.textContent=msg;t.classList.add("show");clearTimeout(toastTimer);toastTimer=setTimeout(()=>t.classList.remove("show"),2600)}
document.getElementById("closeModal").onclick=closeModal;document.getElementById("cancelModal").onclick=closeModal;document.getElementById("modalBackdrop").onclick=e=>{if(e.target.id==="modalBackdrop")closeModal()};document.getElementById("mobileMenu").onclick=()=>document.getElementById("sidebar").classList.toggle("open");document.getElementById("resetDemo").onclick=()=>{if(confirm("Kembalikan seluruh data ke data contoh awal?")){data=JSON.parse(JSON.stringify(defaultData));saveData();go("dashboard");toast("Data demo berhasil direset.")}};
document.getElementById("today").textContent=new Intl.DateTimeFormat("id-ID",{weekday:"long",day:"numeric",month:"long",year:"numeric"}).format(new Date());
renderNav();renderPage();
