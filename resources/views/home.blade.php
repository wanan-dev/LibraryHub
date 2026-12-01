@extends('layouts.app')
@section('title', 'Головна — LibraryHub')
@section('content')
    <div class="p-4 p-md-5 mb-4 bg-white border rounded-3 shadow-sm">
        <h1 class="display-5 fw-semibold">LibraryHub</h1>
        <p class="lead text-secondary">Вебсистема керування бібліотекою</p>
        <p>Переглядайте каталог книг, працюйте з авторами, категоріями, видавництвами та обліком видач.</p>
        <a href="{{ route('books.index') }}" class="btn btn-primary">Перейти до каталогу</a>
    </div>
    <div class="row g-3">
        @foreach ([['Автори', 'authors.index'], ['Категорії', 'categories.index'], ['Видавництва', 'publishers.index'], ['Користувачі', 'users.index'], ['Видачі книг', 'loans.index']] as [$label, $route])
            @if (($route !== 'users.index' || auth()->user()?->can('manage-library')) && ($route !== 'loans.index' || auth()->check()))
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">{{ $label }}</h2>
                        <a class="btn btn-outline-primary btn-sm" href="{{ route($route) }}">Переглянути</a>
                    </div>
                </div>
            </div>
            @endif
        @endforeach
    </div>
@endsection
