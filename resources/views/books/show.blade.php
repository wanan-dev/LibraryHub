@extends('layouts.app')
@section('title', $book->title)
@section('content')
<div class="card shadow-sm"><div class="card-body">
<h1>{{ $book->title }}</h1>
<dl class="row"><dt class="col-sm-3">ISBN</dt><dd class="col-sm-9">{{ $book->isbn }}</dd><dt class="col-sm-3">Рік видання</dt><dd class="col-sm-9">{{ $book->publication_year }}</dd><dt class="col-sm-3">Видавництво</dt><dd class="col-sm-9">{{ $book->publisher->name }}</dd><dt class="col-sm-3">Категорія</dt><dd class="col-sm-9">{{ $book->category->name }}</dd><dt class="col-sm-3">Автори</dt><dd class="col-sm-9">{{ $book->authors->pluck('name')->join(', ') ?: '—' }}</dd><dt class="col-sm-3">Доступність</dt><dd class="col-sm-9">{{ $book->available_copies }} з {{ $book->total_copies }}</dd></dl>
@can('update', $book)<a class="btn btn-warning" href="{{ route('books.edit', $book->id) }}">Редагувати</a>@endcan <a class="btn btn-secondary" href="{{ route('books.index') }}">До каталогу</a>
</div></div>
@endsection
