@extends('layouts.app')
@section('title', 'Видачі книг')
@section('content')
<div class="d-flex justify-content-between mb-3"><h1>Видачі книг @isset($user) — {{ $user->name }} @endisset</h1>@can('manage-library')<a href="{{ route('loans.create') }}" class="btn btn-primary">Видати книгу</a>@endcan</div>
@unless(isset($user))<a class="btn btn-outline-secondary mb-3" href="{{ route('loans.index', ['overdue'=>1]) }}">Прострочені</a> <a class="btn btn-outline-secondary mb-3" href="{{ route('loans.index') }}">Усі</a>@endunless
<div class="table-responsive"><table class="table table-bordered table-striped"><thead class="table-dark"><tr><th>ID</th><th>Книга</th><th>Читач</th><th>Видано</th><th>Повернути до</th><th>Повернено</th><th>Статус</th><th>Дії</th></tr></thead><tbody>
@forelse($loans as $loan)<tr><td>{{ $loan->id }}</td><td>{{ $loan->book->title }}</td><td>{{ $loan->user->name }}</td><td>{{ $loan->issued_at->format('d.m.Y') }}</td><td>{{ $loan->due_at->format('d.m.Y') }}</td><td>{{ $loan->returned_at?->format('d.m.Y') ?? '—' }}</td><td>{{ $loan->returned_at ? 'Повернено' : ($loan->due_at->isPast() ? 'Прострочено' : 'Видано') }}</td><td><a class="btn btn-sm btn-info" href="{{ route('loans.show', $loan->id) }}">Перегляд</a>@can('manage-library')
@if(!$loan->returned_at)<a class="btn btn-sm btn-warning" href="{{ route('loans.edit', $loan->id) }}">Редагувати</a><form method="POST" action="{{ route('loans.return', $loan->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">Повернути</button></form>@endif
@endcan</td></tr>
@empty<tr><td colspan="8">Записів немає.</td></tr>@endforelse</tbody></table></div>{{ $loans->withQueryString()->links('pagination::bootstrap-5') }}
@endsection
