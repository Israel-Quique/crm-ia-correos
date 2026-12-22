@extends('layouts.crm', ['title' => 'Campañas'])
@section('content')
    @livewire('postal-campaign-registry', ['scope' => $scope ?? 'all', 'channel' => $channel ?? 'all'])
@endsection
