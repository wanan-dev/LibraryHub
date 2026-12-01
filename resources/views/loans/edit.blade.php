@extends('layouts.app')
@section('title','Редагування видачі')
@section('content')
<h1>Редагування видачі #{{ $loan->id }}</h1><form class="card card-body" method="POST" action="{{ route('loans.update', $loan->id) }}">@csrf @method('PUT')
<p>Книга: {{ $loan->book->title }}. Читач: {{ $loan->user->name }}.</p><x-form.input name="due_at" label="Строк повернення" type="date" :value="$loan->due_at->format('Y-m-d')" /><div><button class="btn btn-success">Оновити</button> <a class="btn btn-secondary" href="{{ route('loans.index') }}">Скасувати</a></div></form>
@endsection
