@extends('layouts.app')

@section('title', 'Bảng điều khiển')

@section('content')
<div class="card">
    <div class="grid-2" style="align-items:center;">
        <div>
            <h1>Xin chào, {{ $user->name }} 👋</h1>
            <p class="muted">Mô tả ý tưởng tự động hoá và nhận về workflow n8n sẵn sàng để import.</p>
        </div>
        <div class="text-right">
            <p class="muted" style="margin:0;">Số dư hiện tại</p>
            <p style="font-size:1.8rem; font-weight:700; margin:4px 0;">
                {{ number_format((float) $user->balance, 0, ',', '.') }} ₫
            </p>
            <a class="btn" href="{{ route('workflow.index') }}">Tạo workflow</a>
            <a class="btn btn-secondary" href="{{ route('deposit') }}">Nạp tiền</a>
        </div>
    </div>
</div>

<div class="card">
    <h2>Workflow gần đây</h2>
    @forelse ($workflows as $wf)
        <div class="kv">
            <span class="k">{{ \Illuminate\Support\Str::limit($wf->prompt_idea, 70) }}</span>
            <span class="v">
                <span class="complexity complexity-{{ $wf->estimated_complexity }}">{{ ucfirst($wf->estimated_complexity) }}</span>
                · {{ number_format((float) $wf->cost, 0, ',', '.') }} ₫
                · <a href="{{ route('workflow.download', $wf) }}">Tải JSON</a>
            </span>
        </div>
    @empty
        <p class="muted">Chưa có workflow nào. <a href="{{ route('workflow.index') }}">Tạo ngay</a>.</p>
    @endforelse
</div>

<div class="card">
    <h2>Lịch sử nạp tiền</h2>
    @forelse ($transactions as $tx)
        <div class="kv">
            <span class="k">{{ $tx->transaction_code }} · {{ $tx->created_at->format('d/m/Y H:i') }}</span>
            <span class="v">
                {{ number_format((float) $tx->amount, 0, ',', '.') }} ₫
                @if ($tx->status === 'completed')
                    <span class="complexity complexity-easy">Hoàn tất</span>
                @elseif ($tx->status === 'failed')
                    <span class="complexity complexity-hard">Thất bại</span>
                @else
                    <span class="complexity complexity-medium">Chờ thanh toán</span>
                @endif
            </span>
        </div>
    @empty
        <p class="muted">Chưa có giao dịch nạp tiền nào.</p>
    @endforelse
</div>
@endsection
