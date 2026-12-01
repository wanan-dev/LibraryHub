@extends('layouts.app')
@section('title', 'Додати книгу')
@section('content')
<div class="card shadow-sm mx-auto" style="max-width: 800px"><div class="card-header bg-white"><h1 class="h3 mb-0">Додати книгу</h1></div><div class="card-body">
<form method="POST" action="{{ route('books.store') }}" novalidate>
@csrf

@include('books.form')
</form></div></div>
@endsection
