@extends('layouts.app')
@section('title','Видати книгу')
@section('content')
<h1>Видати книгу</h1><form class="card card-body" action="{{ route('loans.store') }}" method="POST">@csrf
@if($errors->any())<div class="alert alert-danger">Виправте помилки у формі нижче.</div>@endif
@foreach(['user_id'=>['Читач',$readers], 'book_id'=>['Книга',$books]] as $field=>[$label,$choices])
<div class="mb-3"><label for="{{ $field }}" class="form-label">{{ $label }}</label><select id="{{ $field }}" name="{{ $field }}" class="form-select @error($field) is-invalid @enderror"><option value="">Оберіть {{ $label }}</option>@foreach($choices as $choice)<option value="{{ $choice->id }}" @selected(old($field)==$choice->id)>{{ $field==='user_id' ? $choice->name.' — '.$choice->email : $choice->title.' — '.$choice->isbn.' ('.$choice->available_copies.')' }}</option>@endforeach</select>@error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
@endforeach
<x-form.input name="due_at" label="Строк повернення" type="date" />
<div><button class="btn btn-success">Видати</button> <a href="{{ route('loans.index') }}" class="btn btn-secondary">Скасувати</a></div></form>
@endsection
