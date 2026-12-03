@extends('main')

@section('content')
<h1 class="h4"><i class="fas fa-wifi"></i> Wi-Fi: {{ $predio->nome }}</h1>
<div class="alert alert-info">Este prédio ainda não tem plantas.</div>
<a href="{{ route('home') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
@endsection
