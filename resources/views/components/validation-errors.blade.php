@if($errors->any())
<x-alert tone="error" class="mb-6"><p class="font-semibold">Please check your details.</p><ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert>
@endif
