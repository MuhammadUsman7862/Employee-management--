@extends('layouts.app')
@section('title', 'Verify your email')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <h1 class="h3 mb-3">Verify your email address</h1>
        <div class="card card-body">
            <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Verify your address before opening the employee portal.</p>
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn-primary">Resend verification email</button>
            </form>
        </div>
    </div>
</div>
@endsection
