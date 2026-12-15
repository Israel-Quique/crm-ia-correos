@extends('layouts.crm')

@section('content')
    <main class="content settings-page">
        <div class="welcome">
            <div>
                <h1>Comprobantes de pago</h1>
                <p>Revisa en Yape que el dinero haya llegado antes de confirmar el pago aquí.</p>
            </div>
        </div>
        @livewire('payment-verifications')
    </main>
@endsection
