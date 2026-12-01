@extends('layouts.app')
@section('title','Видача книги')
@section('content')
<h1>Видача #{{ $loan->id }}</h1><dl class="row bg-white border rounded p-3"><dt class="col-sm-3">Книга</dt><dd class="col-sm-9">{{ $loan->book->title }}</dd><dt class="col-sm-3">Читач</dt><dd class="col-sm-9">{{ $loan->user->name }}</dd><dt class="col-sm-3">Видано</dt><dd class="col-sm-9">{{ $loan->issued_at }}</dd><dt class="col-sm-3">Строк повернення</dt><dd class="col-sm-9">{{ $loan->due_at }}</dd><dt class="col-sm-3">Повернено</dt><dd class="col-sm-9">{{ $loan->returned_at ?? '—' }}</dd><dt class="col-sm-3">Статус</dt><dd class="col-sm-9">{{ $loan->status }}</dd></dl><a class="btn btn-secondary" href="{{ route('loans.index') }}">Назад</a>
@endsection
