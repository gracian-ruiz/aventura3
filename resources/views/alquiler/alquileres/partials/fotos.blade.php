{{-- Fotos del DNI para añadir a un alquiler. Opcional: $rotulo. --}}
<label for="imagenes_dni" class="mb-1 block text-sm font-medium text-slate-600">{{ $rotulo ?? 'Fotos del DNI (opcional)' }}</label>
<input type="file" id="imagenes_dni" name="imagenes_dni[]" accept="image/*" multiple data-reducir="dni-vista" class="w-full cursor-pointer rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm">
<div id="dni-vista" class="mt-3 flex flex-wrap gap-3 empty:hidden"></div>
<p class="mt-1 text-sm text-slate-600">Se borran solas al finalizar el alquiler.</p>
