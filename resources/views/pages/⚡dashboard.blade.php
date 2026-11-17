<?php

use Livewire\Component;

new class extends Component {};
?>

<div>
    <h1>Selamat datang!</h1>

    <p>Nomor HP: {{ auth()->user()->no_hp }}</p>
    <p>Role: {{ ucfirst(auth()->user()->role) }}</p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Logout</button>
    </form>
</div>