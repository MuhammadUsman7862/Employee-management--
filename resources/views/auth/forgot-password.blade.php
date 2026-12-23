@extends('layouts.app')
@section('title', 'Forgot password')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <h1 class="h3 mb-3">Reset your password</h1>
        <p class="text-muted">Enter your email address and, if an account exists, we will send a reset link.</p>
        <form method="POST" action="{{ route('password.email') }}" class="card card-body">
            @csrf
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control mb-3" required autocomplete="username">

            <button type="submit" class="btn btn-primary">Email password reset link</button>
        </form>
    </div>
</div>
@endsection
