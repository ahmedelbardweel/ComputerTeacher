@foreach($parents as $option)
    <option value="{{ $option->id }}" @selected($selected == $option->id)>
        @if($option instanceof App\Models\Grade){{ $option->stage->name }} · @endif
        {{ $option->name }}
        @if($option instanceof App\Models\AcademicYear) ({{ $option->starts_on }} — {{ $option->ends_on }}) @endif
        @unless($option->is_active) · غير نشط @endunless
    </option>
@endforeach
