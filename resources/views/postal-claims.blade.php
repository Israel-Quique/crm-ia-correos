@extends('layouts.crm', ['title' => 'Reclamos postales'])
@section('content') @livewire('postal-claims') @endsection
@push('styles')
<style>
.tracking-overlay{position:fixed;inset:0;z-index:10000;display:grid;place-items:center;padding:20px;background:rgba(10,15,20,.78);backdrop-filter:blur(4px)}
.tracking-sync-modal{width:min(720px,94vw);max-height:calc(100vh - 40px);overflow:auto;background:#334352!important;color:#e2e8f0!important}
.tracking-sync-modal .modal-head{display:flex;justify-content:space-between;align-items:center;padding:18px 20px;border-bottom:1px solid #526373}.tracking-sync-modal .modal-head h2{margin:0}
.tracking-sync-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;padding:20px}.tracking-sync-form label{display:grid;gap:6px}.tracking-sync-form label:nth-last-of-type(-n+2){grid-column:1/-1}.tracking-sync-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px}.tracking-sync-actions button{margin:0}.modal-close{border:0;background:transparent;color:inherit;font-size:26px;cursor:pointer}
@media(max-width:650px){.tracking-sync-form{grid-template-columns:1fr}.tracking-sync-form label:nth-last-of-type(-n+2){grid-column:auto}}
</style>
@endpush
