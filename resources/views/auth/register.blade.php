@extends('layouts.app')

@section('title', 'Đăng ký')

@section('content')
<div style="max-width: 440px; margin: 0 auto;">
    <div class="card">
        <h1 class="center">Tạo tài khoản</h1>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="form-group">
                <label for="name">Họ và tên</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="password_confirmation">Xác nhận mật khẩu</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required>
            </div>
            <button type="submit" class="btn btn-block">Đăng ký</button>
        </form>

        <div class="divider">hoặc</div>

        <div class="social-buttons">
            <a class="btn" href="{{ route('social.redirect', 'google') }}">Google</a>
            <a class="btn" href="{{ route('social.redirect', 'facebook') }}">Facebook</a>
        </div>

        <p class="center mt muted">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
    </div>
</div>
@endsection
