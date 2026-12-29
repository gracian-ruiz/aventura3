{{-- Datos de un usuario, comunes a crear y editar. Recibe $user (null al crear). --}}
@php
    $campo = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-base';
    $etiqueta = 'mb-1 block font-medium text-slate-700';
    $ayuda = 'mt-1 text-sm text-slate-600';
    $roles = Auth::user()->isAdmin()
        ? ['user' => 'Cliente', 'premium' => 'Cliente premium', 'taller' => 'Taller (mecánico)', 'admin' => 'Administrador']
        : ['user' => 'Cliente', 'premium' => 'Cliente premium'];
    $esSuPropiaFicha = $user && $user->is(Auth::user());
@endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <div>
        <label for="name" class="{{ $etiqueta }}">Nombre y apellidos</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user?->name) }}" maxlength="255" class="{{ $campo }}" required>
    </div>
    <div>
        <label for="telefono" class="{{ $etiqueta }}">Teléfono</label>
        <input type="tel" id="telefono" name="telefono" value="{{ old('telefono', $user?->telefono) }}" maxlength="20" class="{{ $campo }}" placeholder="Ej.: 612345678" required>
        <p class="{{ $ayuda }}">Pon un móvil: aquí le llegan los avisos de WhatsApp.</p>
    </div>
    <div>
        <label for="email" class="{{ $etiqueta }}">Correo (opcional para clientes)</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user?->email) }}" maxlength="255" class="{{ $campo }}" aria-describedby="email-ayuda">
        <p id="email-ayuda" class="{{ $ayuda }}">Si no lo tienes, déjalo vacío. No inventes uno: los avisos le llegarían a otra persona.</p>
    </div>
    <div>
        <label for="dni" class="{{ $etiqueta }}">DNI (opcional)</label>
        <input type="text" id="dni" name="dni" value="{{ old('dni', $user?->dni) }}" maxlength="20" autocomplete="off" class="{{ $campo }}" placeholder="Ej.: 12345678Z">
    </div>
    <div>
        <label for="role" class="{{ $etiqueta }}">Tipo de usuario</label>
        @if ($user && ($esSuPropiaFicha || !Auth::user()->isAdmin()))
            <input type="hidden" name="role" value="{{ $user->role }}">
            <p class="py-2">{{ ['admin' => 'Administrador', 'premium' => 'Cliente premium', 'taller' => 'Taller (mecánico)'][$user->role] ?? 'Cliente' }}@if ($esSuPropiaFicha) <span class="text-sm text-slate-600">(el tuyo no se puede cambiar)</span>@endif</p>
        @else
            <select id="role" name="role" class="{{ $campo }}" required>
                @foreach ($roles as $rol => $texto)
                    <option value="{{ $rol }}" @selected(old('role', $user->role ?? 'user') === $rol)>{{ $texto }}</option>
                @endforeach
            </select>
        @endif
    </div>
</div>

<fieldset class="mt-6 border-t border-slate-200 pt-5">
    <legend class="sr-only">Contraseña</legend>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label for="password" class="{{ $etiqueta }}">{{ $user ? 'Nueva contraseña (opcional)' : 'Contraseña (opcional para clientes)' }}</label>
            <input type="password" id="password" name="password" minlength="6" autocomplete="new-password" class="{{ $campo }}" aria-describedby="password-ayuda">
            <p id="password-ayuda" class="{{ $ayuda }}">{{ $user ? 'Déjala en blanco para mantener la actual.' : 'Si la dejas en blanco, el cliente puede crear la suya con «¿Has olvidado tu contraseña?».' }}</p>
        </div>
        <div>
            <label for="password_confirmation" class="{{ $etiqueta }}">Repetir contraseña</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="{{ $campo }}">
        </div>
    </div>
</fieldset>
