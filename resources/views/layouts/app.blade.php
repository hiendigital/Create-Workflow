<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AI n8n Workflow Generator')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">⚙️ AI n8n Generator</a>
            @auth
                <nav class="nav">
                    <a href="{{ route('dashboard') }}">Bảng điều khiển</a>
                    <a href="{{ route('workflow.index') }}">Tạo workflow</a>
                    <a href="{{ route('deposit') }}">Nạp tiền</a>
                    <span class="balance">Số dư: <strong>{{ number_format((float) auth()->user()->balance, 0, ',', '.') }} ₫</strong></span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="link-btn">Đăng xuất</button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>

    <main class="container">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">
        <div class="container">© {{ date('Y') }} AI n8n Workflow Generator</div>
    </footer>

    <script src="{{ asset('js/jquery.min.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
