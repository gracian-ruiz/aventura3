{{-- Dueño de la bici, con buscador. Recibe $users y $elegido. Necesita layouts.librerias.select2 --}}
<div class="sm:col-span-2 lg:col-span-3">
    <label for="user_id" class="mb-1 block font-medium text-slate-700">Cliente</label>
    <select name="user_id" id="user_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base" required>
        <option value=""></option>
        @foreach ($users as $user)
            <option value="{{ $user->id }}" @selected((string) $elegido === (string) $user->id)>{{ $user->name }}{{ $user->telefono ? " · {$user->telefono}" : '' }}</option>
        @endforeach
    </select>
</div>
<script>
    $(function () {
        $('#user_id').select2({ placeholder: 'Busca por nombre o teléfono', width: '100%' });
    });
</script>
