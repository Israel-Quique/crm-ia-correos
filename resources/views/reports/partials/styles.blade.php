@push('styles')
<style>
.reports-page{color:#102a4c!important}.reports-hero,.reports-panel,.reports-stat,.reports-index-card{border:1px solid #33495b;border-radius:14px;background:linear-gradient(145deg,#1b2c3a,#223746);box-shadow:0 12px 28px #02081725}.reports-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:16px;padding:20px 24px;border-left:3px solid #dfaa43}.reports-hero h1{margin:0;color:#f8fafc;font-size:23px}.reports-hero p{margin:7px 0 0;color:#b7c4d8;font-size:13px;line-height:1.55}.reports-panel{padding:19px}.reports-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #dfaa4355}.reports-panel-head h2{margin:0;color:#f8fafc;font-size:17px}.reports-panel-head p{margin:5px 0 0;color:#aabbd0;font-size:11px;line-height:1.5}.reports-filters{display:flex;align-items:end;flex-wrap:wrap;gap:12px;margin-bottom:18px;padding:15px;border:1px solid #33495b;border-radius:12px;background:#1a2a38}.reports-filters label{display:grid;gap:6px;color:#cbd5e1;font-size:11px;font-weight:700}.reports-filters input,.reports-filters select{min-height:38px;padding:8px 10px;border:1px solid #52677b;border-radius:8px;background:#111f2c;color:#f8fafc}.reports-filters button{min-height:38px;padding:8px 15px;border:1px solid #eab308;border-radius:8px;background:#facc15;color:#172033;font-weight:800;cursor:pointer}.reports-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:14px 0}.reports-stat{min-height:102px;padding:15px}.reports-stat span{display:block;color:#aabbd0;font-size:11px;font-weight:700}.reports-stat strong{display:block;margin-top:8px;color:#f8fafc;font-size:25px;line-height:1.15}.reports-stat small{display:block;margin-top:5px;color:#91a5b8;font-size:10px}.reports-columns{display:grid;grid-template-columns:1fr 1fr;gap:14px}.reports-subpanel{min-width:0;padding:14px;border:1px solid #33495b;border-radius:11px;background:#182936}.reports-subpanel h3{margin:0 0 10px;color:#e5edf5;font-size:13px}.reports-table-wrap{width:100%;overflow:auto}.reports-table{width:100%;border-collapse:collapse;font-size:11px;text-align:left}.reports-table th{padding:9px 8px;color:#aabbd0;font-size:10px;font-weight:800;white-space:nowrap}.reports-table td{padding:9px 8px;border-top:1px solid #33495b;color:#e5edf5;vertical-align:top}.reports-table small{display:block;margin-top:3px;color:#91a5b8;font-size:10px}.reports-empty{padding:15px 8px!important;color:#91a5b8!important}.reports-note{margin:13px 0 0;padding:11px 12px;border:1px solid #52677b;border-radius:9px;background:#152838;color:#b7c4d8;font-size:11px;line-height:1.55}.reports-badge{display:inline-flex;padding:4px 7px;border-radius:999px;background:#263f54;color:#dbeafe;font-size:10px;font-weight:700;white-space:nowrap}.reports-link{color:#facc15;font-size:11px;font-weight:700;text-decoration:none}.reports-link:hover{text-decoration:underline}.reports-index-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.reports-index-card{display:flex;min-height:180px;flex-direction:column;align-items:flex-start;padding:21px;color:#e5edf5;text-decoration:none;transition:transform .16s ease,border-color .16s ease}.reports-index-card:hover{transform:translateY(-2px);border-color:#dfaa43}.reports-index-card .reports-index-number{margin-bottom:15px;color:#facc15;font-size:11px;font-weight:800;letter-spacing:.08em}.reports-index-card h2{margin:0;color:#f8fafc;font-size:17px}.reports-index-card p{margin:8px 0 18px;color:#aabbd0;font-size:12px;line-height:1.55}.reports-index-card .reports-link{margin-top:auto}body.night-mode .reports-page{color:#e2e8f0!important}body.night-mode .reports-hero,body.night-mode .reports-panel,body.night-mode .reports-stat,body.night-mode .reports-index-card{background:linear-gradient(145deg,#111f30,#18283a);border-color:#334766}body.night-mode .reports-subpanel{background:#0e1b29;border-color:#334766}body.night-mode .reports-panel-head h2,body.night-mode .reports-subpanel h3,body.night-mode .reports-stat strong,body.night-mode .reports-index-card h2{color:#f8fafc}body.night-mode .reports-table td{border-color:#334766;color:#e2e8f0}body.night-mode .reports-filters{background:#111f30;border-color:#334766}body.night-mode .reports-note{background:#142943;border-color:#31527a;color:#dbe5f0}@media(max-width:900px){.reports-columns{grid-template-columns:1fr}}@media(max-width:600px){.reports-hero{flex-direction:column;padding:17px}.reports-index-grid{grid-template-columns:1fr}.reports-kpis{grid-template-columns:1fr 1fr}.reports-stat{padding:12px}.reports-stat strong{font-size:21px}.reports-panel{padding:13px}.reports-filters{align-items:stretch}.reports-filters label,.reports-filters button{width:100%}}
</style>
<style>
.reports-hero-actions{display:flex;align-items:center;gap:14px;flex-shrink:0}
.reports-download{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:42px;padding:0 17px;border:1px solid #c58f00;border-radius:10px;background:linear-gradient(135deg,#ffe17b,#facc15);box-shadow:0 5px 14px #eab30840;color:#172033!important;-webkit-text-fill-color:#172033;font-size:12px;font-weight:800;letter-spacing:.015em;text-decoration:none;transition:transform .16s ease,box-shadow .16s ease,background .16s ease}
.reports-download svg{width:18px;height:18px;flex:none}
.reports-download:hover{transform:translateY(-1px);background:linear-gradient(135deg,#ffea9d,#ffda36);box-shadow:0 7px 18px #eab30866;color:#172033!important}
.reports-download:focus-visible{outline:3px solid #2563eb;outline-offset:3px}
.reports-download:active{transform:translateY(0)}
body.night-mode .reports-download{color:#172033!important;-webkit-text-fill-color:#172033}
.reports-overview-card{min-height:220px}
.reports-overview-card .reports-overview-value{display:block;margin:6px 0 2px;color:#f8fafc;font-size:32px;line-height:1.1}
.reports-overview-card p{margin:4px 0 0}
.reports-overview-card small{display:block;margin:7px 0 14px;color:#b7c4d8;font-size:10px;line-height:1.5}
.reports-overview-card .reports-link{margin-top:auto}
.reports-overview-priorities{margin-top:20px;padding:19px;border:1px solid #33495b;border-radius:14px;background:linear-gradient(145deg,#1b2c3a,#223746);box-shadow:0 12px 28px #02081725}
.reports-overview-priorities .reports-panel-head{margin-bottom:13px}
.reports-overview-priorities .reports-panel-head h2{margin:0;color:#f8fafc;font-size:17px}
.reports-overview-priorities .reports-panel-head p{margin:5px 0 0;color:#aabbd0;font-size:11px;line-height:1.5}
.reports-priority-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px}
.reports-priority-item{display:flex;min-height:105px;flex-direction:column;align-items:flex-start;padding:13px;border:1px solid #40576a;border-radius:10px;background:#182936;text-decoration:none;transition:border-color .16s ease,transform .16s ease}
.reports-priority-item:hover{transform:translateY(-1px);border-color:#facc15}
.reports-priority-item.is-alert{border-left:3px solid #facc15}
.reports-priority-item>span{color:#facc15;font-size:9px;font-weight:800;letter-spacing:.06em}
.reports-priority-item strong{margin-top:7px;color:#f8fafc;font-size:13px}
.reports-priority-item small{margin-top:5px;color:#aabbd0;font-size:10px;line-height:1.45}
body.night-mode .reports-overview-priorities{background:linear-gradient(145deg,#111f30,#18283a);border-color:#334766}
body.night-mode .reports-priority-item{background:#0e1b29;border-color:#334766}
body.night-mode .reports-priority-item strong{color:#f8fafc}
@media(max-width:900px){.reports-priority-grid{grid-template-columns:1fr}}
@media(max-width:600px){.reports-hero-actions{align-items:flex-start;flex-direction:column;gap:10px}.reports-overview-priorities{padding:14px}.reports-overview-card .reports-overview-value{font-size:28px}}
</style>
<style>
.reports-chart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
.reports-chart-panel{min-width:0;padding:19px;border:1px solid #33495b;border-radius:14px;background:linear-gradient(145deg,#1b2c3a,#223746);box-shadow:0 12px 28px #02081725}
.reports-chart-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:17px;padding-bottom:12px;border-bottom:1px solid #dfaa4355}
.reports-chart-head h2{margin:0;color:#f8fafc;font-size:16px}
.reports-chart-head p{margin:5px 0 0;color:#aabbd0;font-size:11px;line-height:1.5}
.reports-chart-head .reports-link{flex:none}
.reports-donut-layout{display:grid;grid-template-columns:170px minmax(0,1fr);align-items:center;gap:20px;min-height:180px}
.reports-donut{position:relative;display:grid;width:160px;max-width:100%;aspect-ratio:1;place-items:center;border-radius:50%}
.reports-donut:after{position:absolute;inset:23%;border-radius:50%;background:#1b2c3a;content:""}
.reports-donut-center{z-index:1;display:grid;text-align:center}
.reports-donut-center strong{color:#f8fafc;font-size:27px}
.reports-donut-center span{color:#aabbd0;font-size:11px}
.reports-chart-legend{display:grid;gap:10px}
.reports-chart-legend-item{display:grid;grid-template-columns:10px minmax(0,1fr) auto;align-items:center;gap:9px;color:#dbe5f0;font-size:11px}
.reports-chart-legend-item i{width:9px;height:9px;border-radius:50%}
.reports-chart-legend-item strong{color:#f8fafc;font-size:11px;white-space:nowrap}
.reports-chart-bars{display:grid;gap:15px;padding:8px 0}
.reports-chart-bar-row{display:grid;grid-template-columns:minmax(105px,140px) minmax(0,1fr) 45px;align-items:center;gap:10px;color:#cbd5e1;font-size:11px}
.reports-chart-bar-row>span:first-child{overflow-wrap:anywhere}
.reports-chart-bar-row>strong{text-align:right;color:#f8fafc;font-size:12px}
.reports-chart-track{display:block;height:11px;overflow:hidden;border-radius:20px;background:#354a59}
.reports-chart-fill{display:block;height:100%;min-width:0;border-radius:inherit}
.reports-chart-fill.blue{background:#65a9ff}.reports-chart-fill.good{background:#20c997}.reports-chart-fill.gold{background:#e5ad3f}.reports-chart-fill.bad{background:#ff7582}.reports-chart-fill.muted{background:#8da0b3}.reports-chart-fill.purple{background:#a78bfa}
.reports-chart-note{margin:12px 0 0;padding-top:10px;border-top:1px solid #3a5061;color:#aabbd0;font-size:10px;line-height:1.5}
.reports-chart-empty{grid-column:1/-1;margin:0;color:#aabbd0;font-size:12px}
body.night-mode .reports-chart-panel{background:linear-gradient(145deg,#111f30,#18283a);border-color:#334766}
body.night-mode .reports-donut:after{background:#111f30}
@media(max-width:1050px){.reports-chart-grid{grid-template-columns:1fr}}
@media(max-width:600px){.reports-chart-panel{padding:14px}.reports-donut-layout{grid-template-columns:125px minmax(0,1fr);gap:12px;min-height:140px}.reports-donut{width:120px}.reports-chart-legend{gap:7px}.reports-chart-legend-item{grid-template-columns:8px minmax(0,1fr);gap:6px}.reports-chart-legend-item strong{grid-column:2}.reports-chart-bar-row{grid-template-columns:minmax(85px,110px) minmax(0,1fr) 36px;gap:7px}}
</style>
@endpush
