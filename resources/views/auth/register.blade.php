@extends('layouts.app')
@section('title', 'Create an account')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <h1 class="h3 mb-3">Create an employee account</h1>
        <p class="text-muted">Use the active work email address on your employee record. We will email you a verification link.</p>
        <form method="POST" action="{{ route('register.store') }}" class="card card-body">
            @csrf
            <label for="email" class="form-label">Work email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control mb-3" required autocomplete="username">

            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" class="form-control mb-3" required minlength="12" autocomplete="new-password">

            <label for="password_confirmation" class="form-label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control mb-3" required minlength="12" autocomplete="new-password">

            <button type="submit" class="btn btn-primary">Register</button>
        </form>
    </div>
</div>
@endsection
