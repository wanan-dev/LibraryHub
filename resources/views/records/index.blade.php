@extends('layouts.app')
@section('title', $heading)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1>{{ $heading }}</h1>@can('manage-library')<a class="btn btn-primary" href="{{ route($section.'.create') }}">Додати новий запис</a>@endcan</div>
<div class="table-responsive"><table class="table table-bordered table-striped"><thead class="table-dark"><tr><th>ID</th>@foreach($fields as $label)<th>{{ $label }}</th>@endforeach<th>Дії</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->id }}</td>@foreach($fields as $field => $label)<td>{{ $field === 'active' ? ($item->$field ? 'Так' : 'Ні') : ($item->$field ?? '—') }}</td>@endforeach<td>
<a class="btn btn-sm btn-info" href="{{ route($section.'.show', $item->id) }}">Перегляд</a>
@can('manage-library')
<a class="btn btn-sm btn-warning" href="{{ route($section.'.edit', $item->id) }}">Редагувати</a>
<form action="{{ route($section.'.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Дійсно видалити?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Видалити</button></form>@endcan</td></tr>
@empty<tr><td colspan="{{ count($fields)+2 }}">Записів не знайдено.</td></tr>@endforelse
</tbody></table></div>{{ $items->links('pagination::bootstrap-5') }}
@endsection
