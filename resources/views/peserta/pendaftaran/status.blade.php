@extends('layouts.peserta')

@section('title', __('Status Pendaftaran Kelompok'))
@section('page_title', __('Status Pendaftaran Kelompok'))

@section('content')
    <x-gentelella.card>
        <h1>{{ __('Status Pendaftaran Kelompok') }}</h1>
        <p>{{ $nomorPendaftaran }} · {{ __($status->label()) }}</p>
        <a href="{{ route('peserta.pendaftaran.index') }}" class="btn btn-primary">{{ __('Kembali ke Pendaftaran') }}</a>
    </x-gentelella.card>
@endsection
