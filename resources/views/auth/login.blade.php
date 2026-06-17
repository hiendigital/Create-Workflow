@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<div style="max-width: 440px; margin: 0 auto;">
    <div class="card">
        <h1 class="center">Đăng nhập</h1>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label class="inline" style="font-weight: 400;">
                    <input type="checkbox" name="remember" style="width:auto;"> Ghi nhớ đăng nhập
                </label>
            </div>
            <button type="submit" class="btn btn-block">Đăng nhập</button>
        </form>

        <div class="divider">hoặc</div>

        <div class="social-buttons">
            <a class="btn" href="{{ route('social.redirect', 'google') }}">Google</a>
            <a class="btn" href="{{ route('social.redirect', 'facebook') }}">Facebook</a>
        </div>

        <p class="center mt muted">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
    </div>
</div>
@endsection
