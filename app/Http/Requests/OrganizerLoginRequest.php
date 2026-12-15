<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrganizerLoginRequest extends FormRequest
{
    protected $redirectRoute = 'login';
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => trim($this->input('username'))]);
        }
    }
    public function rules(): array
    {
        return ['username' => ['required', 'string', 'max:64'], 'password' => ['required', 'string', 'max:1024']];
    }
}
