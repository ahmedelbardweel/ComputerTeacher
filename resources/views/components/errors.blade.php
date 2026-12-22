@if($errors->any())
<div role="alert" class="p-3 mb-4 bg-danger-soft text-red-800 rounded-control">
@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach
</div>
@endif
