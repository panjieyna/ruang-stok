<?php

namespace App\Features\Auth\Livewire;

use App\Features\Auth\Actions\RegisterUserAction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Daftar | Ruang Stok')]
class Register extends Component
{
    private const IDENTITY_FIELDS = ['name', 'username', 'email'];

    #[Locked]
    public int $step = 1;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function nextStep(): void
    {
        $this->validate(Arr::only($this->rules(), self::IDENTITY_FIELDS));

        $this->goToStep(2);
    }

    public function previousStep(): void
    {
        $this->resetValidation();

        $this->goToStep(1);
    }

    /**
     * Validate both steps again because an identity may be taken after the first step passed.
     */
    public function register(RegisterUserAction $action): mixed
    {
        try {
            $this->validate();
        } catch (ValidationException $exception) {
            if (Arr::hasAny($exception->errors(), self::IDENTITY_FIELDS)) {
                $this->goToStep(1);
            }

            throw $exception;
        }

        $user = $action->execute([
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'password' => $this->password,
            'role' => 'member',
        ]);

        Auth::login($user);
        session()->regenerate();
        session()->flash('success', 'Registrasi berhasil. Selamat datang di Ruang Stok.');

        return $this->redirectRoute('stocks.index');
    }

    private function goToStep(int $step): void
    {
        $this->step = $step;

        $this->dispatch('register-step-changed');
    }

    public function render(): View
    {
        return view('livewire.auth.register');
    }
}
