@extends('layouts.app')
@section('title', 'Каталог книг')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Каталог книг</h1>
    @can('create', App\Models\Book::class)
    <a href="{{ route('books.create') }}" class="btn btn-primary">Додати новий запис</a>
    @endcan
</div>
<form method="GET" action="{{ route('books.index') }}" class="row g-2 mb-3">
    <div class="col-md-5"><input name="search" class="form-control" placeholder="Назва, ISBN або автор" value="{{ request('search') }}"></div>
    <div class="col-md-4"><select name="category_id" class="form-select"><option value="">Усі категорії</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
    <div class="col-auto"><button class="btn btn-outline-primary">Пошук</button> <a href="{{ route('books.index') }}" class="btn btn-outline-secondary">Скинути</a></div>
</form>
<div class="table-responsive bg-white">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark"><tr><th>ID</th><th>Назва / ISBN</th><th>Видавництво</th><th>Категорія</th><th>Автори</th><th>Рік</th><th>Доступно</th><th>Дії</th></tr></thead>
<tbody>
@forelse ($books as $book)
<tr><td>{{ $book->id }}</td><td>{{ $book->title }}<br><small class="text-secondary">{{ $book->isbn }}</small></td><td>{{ $book->publisher->name }}</td><td>{{ $book->category->name }}</td><td>{{ $book->authors->pluck('name')->join(', ') ?: '—' }}</td><td>{{ $book->publication_year }}</td><td>{{ $book->available_copies }}/{{ $book->total_copies }}</td><td>
<a class="btn btn-sm btn-info mb-1" href="{{ route('books.show', $book->id) }}">Перегляд</a>
@can('update', $book)
<a class="btn btn-sm btn-warning mb-1" href="{{ route('books.edit', $book->id) }}">Редагувати</a>
@endcan
@can('delete', $book)
<form class="d-inline" method="POST" action="{{ route('books.destroy', $book->id) }}" onsubmit="return confirm('Дійсно видалити книгу?');">@csrf @method('DELETE')<button class="btn btn-sm btn-danger mb-1">Видалити</button></form>
@endcan
</td></tr>
@empty
<tr><td colspan="8" class="text-center">Записів не знайдено.</td></tr>
@endforelse
</tbody></table></div>
{{ $books->links('pagination::bootstrap-5') }}
@endsection
