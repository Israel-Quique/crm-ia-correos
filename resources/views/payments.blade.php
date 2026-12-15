@extends('layouts.crm', ['title' => 'Pagos y QR · Conversa OS'])

@php($paymentQrPath = (string) \Illuminate\Support\Facades\DB::table('app_settings')->where('key', 'payment_qr_path')->value('value'))

@section('content')
<main class="content payments-page">
    <div class="welcome">
        <div><h1>Pagos y QR</h1><p>Administra el medio de pago que recibirán los clientes después de una cotización.</p></div>
    </div>

    @if(session('paymentQrSaved'))
        <div class="payment-alert success" role="status">{{ session('paymentQrSaved') }}</div>
    @endif
    @error('payment_qr')<div class="payment-alert error" role="alert">{{ $message }}</div>@enderror

    <section class="payment-layout">
        <article class="card payment-card">
            <div class="payment-card-heading"><div class="payment-icon">QR</div><div><h2>QR oficial de pagos</h2><p>Este QR se enviará automáticamente por WhatsApp cuando el cliente acepte pagar su cotización.</p></div></div>
            <form method="POST" action="{{ route('settings.payment-qr') }}" enctype="multipart/form-data" class="payment-form">
                @csrf
                <label for="payment_qr">Seleccionar imagen</label>
                <input id="payment_qr" type="file" name="payment_qr" accept="image/jpeg,image/png,image/webp" required>
                <small>Formatos permitidos: JPG, PNG o WEBP. Tamaño máximo: 5 MB.</small>
                <button class="primary-btn" type="submit">Guardar QR</button>
            </form>
        </article>

        <article class="card payment-card preview-card">
            <div class="payment-card-heading"><div class="payment-icon">✓</div><div><h2>Vista previa</h2><p>Así se verá el QR configurado.</p></div></div>
            @if($paymentQrPath)
                <img class="qr-preview" src="{{ route('payments.qr') }}" alt="QR oficial de pagos">
                <span class="payment-status active">QR activo</span>
            @else
                <div class="qr-empty">Todavía no hay una imagen QR configurada.</div>
                <span class="payment-status pending">Pendiente de configuración</span>
            @endif
        </article>
    </section>

    <section class="card payment-help"><h2>Cómo funciona</h2><p>Cuando una cotización tenga una tarifa verificada, el cliente podrá responder “sí” para pagar. El sistema enviará este QR y dejará el pago pendiente de verificación administrativa. El envío no se confirma automáticamente.</p></section>
</main>
<style>
.payments-page{display:grid;gap:18px}.payment-layout{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);gap:18px}.payment-card,.payment-help{padding:22px}.payment-card-heading{display:flex;gap:14px;align-items:flex-start;border-bottom:1px solid #dbe3ed;padding-bottom:16px}.payment-card-heading h2,.payment-help h2{margin:0;color:#172b45;font-size:18px}.payment-card-heading p,.payment-help p{margin:6px 0 0;color:#64748b;font-size:13px;line-height:1.6}.payment-icon{width:42px;height:42px;border-radius:10px;background:#fff4d6;color:#9a6700;display:grid;place-items:center;font-weight:800}.payment-form{display:grid;gap:10px;margin-top:20px}.payment-form label{font-weight:700;color:#334155}.payment-form input[type=file]{padding:12px;border:1px dashed #94a3b8;border-radius:9px;background:#f8fafc}.payment-form small{color:#64748b}.payment-form .primary-btn{justify-self:start;margin-top:8px}.preview-card{display:flex;flex-direction:column}.qr-preview{width:min(100%,280px);aspect-ratio:1;object-fit:contain;margin:22px auto 12px;border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#fff}.qr-empty{min-height:250px;display:grid;place-items:center;text-align:center;color:#64748b;padding:20px}.payment-status{align-self:center;border-radius:999px;padding:6px 12px;font-size:12px;font-weight:700}.payment-status.active{background:#dcfce7;color:#166534}.payment-status.pending{background:#fef3c7;color:#92400e}.payment-alert{padding:12px 16px;border-radius:9px;font-size:13px}.payment-alert.success{background:#dcfce7;color:#166534}.payment-alert.error{background:#fee2e2;color:#991b1b}@media(max-width:800px){.payment-layout{grid-template-columns:1fr}}
</style>
@endsection
