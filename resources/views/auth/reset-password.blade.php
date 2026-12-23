@extends('layouts.app')
@section('title', 'Choose a new password')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <h1 class="h3 mb-3">Choose a new password</h1>
        <form method="POST" action="{{ route('password.update') }}" class="card card-body">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" class="form-control mb-3" required autocomplete="username">

            <label for="password" class="form-label">New password</label>
            <input id="password" name="password" type="password" class="form-control mb-3" required minlength="12" autocomplete="new-password">

            <label for="password_confirmation" class="form-label">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control mb-3" required minlength="12" autocomplete="new-password">

            <button type="submit" class="btn btn-primary">Reset password</button>
        </form>
    </div>
</div>
@endsection
