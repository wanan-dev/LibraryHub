@if ($errors->any())
<div class="alert alert-danger">Виправте помилки у формі нижче.</div>
@endif
<x-form.input name="title" label="Назва книги" :value="$book->title ?? ''" />
<x-form.input name="isbn" label="ISBN" :value="$book->isbn ?? ''" />
<x-form.input name="publication_year" label="Рік видання" type="number" :value="$book->publication_year ?? ''" />
<x-form.input name="total_copies" label="Кількість примірників" type="number" :value="$book->total_copies ?? ''" />
@foreach ([['publisher_id', 'Видавництво', $publishers], ['category_id', 'Категорія', $categories]] as [$field, $label, $options])
<div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label><select class="form-select @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}"><option value="">Оберіть {{ $label }}</option>@foreach ($options as $option)<option value="{{ $option->id }}" @selected(old($field, $book->{$field}) == $option->id)>{{ $option->name }}</option>@endforeach</select>@error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
@endforeach
<div class="mb-3"><label class="form-label d-block">Автори</label>
@php($selected = (array) old('author_ids', $errors->any() ? [] : ($book->exists ? $book->authors->modelKeys() : [])))
@foreach ($authors as $author)
<div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="author_ids[]" id="author_{{ $author->id }}" value="{{ $author->id }}" @checked(in_array($author->id, $selected))><label class="form-check-label" for="author_{{ $author->id }}">{{ $author->name }}</label></div>
@endforeach
@error('author_ids')<div class="text-danger">{{ $message }}</div>@enderror
@error('author_ids.*')<div class="text-danger">{{ $message }}</div>@enderror
</div>
<button class="btn btn-success">{{ $book->exists ? 'Оновити' : 'Зберегти' }}</button> <a class="btn btn-secondary" href="{{ route('books.index') }}">Скасувати</a>
