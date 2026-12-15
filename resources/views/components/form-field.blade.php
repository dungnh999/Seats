@props(['name','label','type'=>'text','help'=>null,'required'=>true,'value'=>null])
<div>
    <label for="{{ $name }}" class="mb-2 block text-sm font-semibold text-slate-700">{{ $label }} @if($required)<span class="text-indigo-600" aria-hidden="true">*</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" @if($help || $errors->has($name)) aria-describedby="{{ $name }}-help" @endif {{ $attributes->class(['field']) }}>
    @if($errors->has($name))<p id="{{ $name }}-help" class="mt-2 text-sm text-red-600">{{ $errors->first($name) }}</p>
    @elseif($help)<p id="{{ $name }}-help" class="mt-2 text-xs leading-5 text-slate-500">{{ $help }}</p>@endif
</div>
