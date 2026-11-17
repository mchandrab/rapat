@extends('layouts.app')

@section('title', 'Scan QR')
@section('pretitle', 'Presensi')
@section('body-class', 'erat-halaman-scan')

@section('content')
    <livewire:presensi-scan />
@endsection
