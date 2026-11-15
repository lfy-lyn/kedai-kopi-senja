<?php

use Livewire\Component;

new class extends Component {
    public function logout()
    {
        Auth::logout();

        session()->invalidate();
        session()->regenerateToken();

        return $this->redirect(route('login'), navigate: true);
    }
};
?>

<div>
    <h1>Halo, {{ auth()->user()->name }}!</h1>

    <button wire:click="logout">Logout</button>
</div>
