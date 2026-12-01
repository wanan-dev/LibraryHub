@extends('layouts.app')
@section('title', 'Реєстрація')
@section('content')
<div class="card mx-auto shadow-sm" style="max-width: 450px;">
    <div class="card-header"><h2>Реєстрація</h2></div>
    <div class="card-body">
        <form action="{{ route('register') }}" method="POST">
            @csrf
            <x-form.input name="name" label="Ім'я" required />
            <x-form.input name="email" label="Електронна пошта" type="email" required />
            <x-form.input name="password" label="Пароль" type="password" required />
            <x-form.input name="password_confirmation" label="Підтвердження пароля" type="password" required />
            <button type="submit" class="btn btn-primary w-100">Зареєструватися</button>
        </form>
    </div>
</div>
@endsection
