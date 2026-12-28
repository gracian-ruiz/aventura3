<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('dni')) {
            $this->merge(['dni' => mb_strtoupper(trim((string) $this->input('dni')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('user') ? $this->route('user')->id : null;

        return [
            'name' => 'required|string|max:255',
            'email' => "required|string|email|max:255|unique:users,email,$userId",
            'password' => $this->isMethod('post') ? 'required|string|min:6|confirmed' : 'nullable|required_with:password_confirmation|string|min:6|confirmed',
            // Solo un administrador puede asignar roles del personal
            'role' => 'required|in:' . ($this->user()?->isAdmin() ? 'admin,user,taller,premium' : 'user,premium'),
            'telefono' => 'nullable|string|max:20',
            'dni' => 'nullable|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'telefono.required' => 'El telefono es obligatorio.',
            'email.email' => 'Debes ingresar un correo válido.',
            'email.unique' => 'Este correo ya está registrado.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.required_with' => 'Escribe la nueva contraseña en los dos campos.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'dni.max' => 'El DNI no puede tener más de 20 caracteres.',
            'role.required' => 'El rol es obligatorio.',
            'role.in' => 'No puedes asignar ese rol.',
        ];
    }
}
