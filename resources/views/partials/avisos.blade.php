{{-- Avisos de la última acción: guardado, error o campos que faltan. Los incluye cada plantilla. --}}
@if (session('success'))
    <div class="mb-5 rounded-lg border border-green-300 bg-green-50 p-4 text-green-800" role="status">{{ session('success') }}</div>
@endif
@if (session('warning'))
    <div class="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-900" role="alert">{{ session('warning') }}</div>
@endif
@if (session('error') || $errors->any())
    <div class="mb-5 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800" role="alert">
        @if (session('error'))<p>{{ session('error') }}</p>@endif
        @if ($errors->any())
            <p class="font-semibold">Revisa estos datos:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
    </div>
@endif
