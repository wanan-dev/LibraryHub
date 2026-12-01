@extends('layouts.app')
@section('title', $heading)
@section('content')
<h1>{{ $heading }} — #{{ $item->id }}</h1><dl class="row bg-white p-3 border rounded">@foreach($fields as $field=>$label)<dt class="col-sm-3">{{ $label }}</dt><dd class="col-sm-9">{{ $field === 'active' ? ($item->$field ? 'Так' : 'Ні') : ($item->$field ?? '—') }}</dd>@endforeach</dl>
@if($section === 'users')<a class="btn btn-info" href="{{ route('users.loans', $item->id) }}">Історія видач</a>
@else<h2 class="h5">Пов’язані книги</h2><ul>@forelse($item->books as $book)<li><a href="{{ route('books.show', $book->id) }}">{{ $book->title }}</a></li>@empty<li>Немає книг</li>@endforelse</ul>@endif
@can('manage-library')<a class="btn btn-warning" href="{{ route($section.'.edit', $item->id) }}">Редагувати</a>@endcan <a class="btn btn-secondary" href="{{ route($section.'.index') }}">Назад</a>
@endsection
