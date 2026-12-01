@extends('layouts.app')
@section('title', 'Редагувати книгу')
@section('content')
<div class="card shadow-sm mx-auto" style="max-width: 800px"><div class="card-header bg-white"><h1 class="h3 mb-0">Редагувати книгу</h1></div><div class="card-body">
<form method="POST" action="{{ route('books.update', $book->id) }}" novalidate>
@csrf
@method('PUT')
@include('books.form')
</form></div></div>
@endsection
