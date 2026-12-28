<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserByAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateAccount', $this->target());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'imie' => ['required', 'string', 'max:255'],
            'nazwisko' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->target()->id)],
            'miasto' => ['required', 'string', 'max:255'],
            'rokur' => ['required', 'integer', 'between:1900,' . now()->year],
            'klub' => ['nullable', 'string', 'max:255'],
            'admin' => ['required', 'integer', 'between:0,' . User::SUPER_ADMIN, $this->roleChangeRule()],
        ];
    }

    public function target(): User
    {
        return User::findOrFail($this->route('id'));
    }

    /** Only the super admin may grant or remove the administrator role. */
    private function roleChangeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $current = (int) $this->target()->admin;
            $requested = (int) $value;
            $assignable = [0, 1, 2];

            if ($requested === $current || $this->user()->isSuperAdmin()) {
                return;
            }

            if (! in_array($current, $assignable, true) || ! in_array($requested, $assignable, true)) {
                $fail('Brak uprawnień do nadania tej roli.');
            }
        };
    }
}
