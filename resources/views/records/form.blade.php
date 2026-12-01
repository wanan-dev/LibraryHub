@extends('layouts.app')
@section('title', $item->exists ? 'Редагування' : 'Створення')
@section('content')
<div class="card shadow-sm"><div class="card-header"><h2>{{ $item->exists ? 'Редагування' : 'Створення' }} — {{ $heading }}</h2></div><div class="card-body">
@if($errors->any())<div class="alert alert-danger">Виправте помилки у формі нижче.</div>@endif
<form method="POST" action="{{ $item->exists ? route($section.'.update', $item->id) : route($section.'.store') }}">@csrf @if($item->exists) @method('PUT') @endif
@foreach($fields as $field => $label)
@if($field === 'active' || $field === 'role')
<div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label><select class="form-select @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}">
@foreach($field === 'role' ? ['reader'=>'Читач','admin'=>'Бібліотекар'] : [1=>'Так',0=>'Ні'] as $key => $option)<option value="{{ $key }}" @selected((string)old($field, $item->$field ?? ($field === 'role' ? 'reader' : 1)) === (string)$key)>{{ $option }}</option>@endforeach
</select>@error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
@elseif(in_array($field, ['description','biography']))
<div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label><textarea class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" id="{{ $field }}">{{ old($field, $item->$field) }}</textarea>@error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
@else
<x-form.input :name="$field" :label="$label" :value="$item->$field ?? ''" :type="match($field) {'email'=>'email','website'=>'url','birth_year'=>'number',default=>'text'}" />
@endif
@endforeach
@if($section === 'users')<x-form.input name="password" label="Пароль (для редагування — лише якщо змінюється)" type="password" />@endif
<button class="btn btn-success">{{ $item->exists ? 'Оновити' : 'Зберегти' }}</button> <a class="btn btn-secondary" href="{{ route($section.'.index') }}">Скасувати</a>
</form></div></div>
@endsection
