@props(['type' => 'success'])

@if(session($type))
    <div class="mb-6 px-4 py-3 rounded-md border border-green-300 bg-green-50 text-green-800 text-sm" role="alert">
        {{ session($type) }}
    </div>
@endif
