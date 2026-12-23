@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <h1 class="h3 mb-3">Sign in</h1>
        <form method="POST" action="{{ route('login.store') }}" class="card card-body">
            @csrf
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control mb-3" required autofocus autocomplete="username">

            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" class="form-control mb-3" required autocomplete="current-password">

            <div class="form-check mb-3">
                <input id="remember" name="remember" type="checkbox" value="1" class="form-check-input">
                <label for="remember" class="form-check-label">Remember me</label>
            </div>

            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>
        <div class="mt-3 d-flex justify-content-between">
            <a href="{{ route('password.request') }}">Forgot your password?</a>
            <a href="{{ route('register') }}">Create an account</a>
        </div>
    </div>
</div>
@endsection
