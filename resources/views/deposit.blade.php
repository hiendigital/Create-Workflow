@extends('layouts.app')

@section('title', 'Nạp tiền')

@section('content')
<div class="grid-2">
    <div class="card">
        <h1>Nạp tiền vào tài khoản</h1>
        <p class="muted">Nhập số tiền muốn nạp, hệ thống sẽ tạo mã QR chuyển khoản. Sau khi chuyển khoản thành công, số dư sẽ được cộng tự động.</p>

        <form id="deposit-form">
            <div class="form-group">
                <label for="amount">Số tiền (VND)</label>
                <input type="number" id="amount" name="amount" min="10000" step="1000" value="50000" required>
                <div class="form-error hidden" id="amount-error"></div>
            </div>
            <div class="form-group">
                <button type="button" class="btn btn-secondary" data-quick="50000">50.000</button>
                <button type="button" class="btn btn-secondary" data-quick="100000">100.000</button>
                <button type="button" class="btn btn-secondary" data-quick="300000">300.000</button>
                <button type="button" class="btn btn-secondary" data-quick="500000">500.000</button>
            </div>
            <button type="submit" class="btn btn-block" id="deposit-submit">Tạo mã QR thanh toán</button>
        </form>
    </div>

    <div class="card hidden" id="qr-panel">
        <h2>Quét mã để thanh toán</h2>
        <div class="qr-box">
            <img id="qr-img" src="" alt="VietQR">
        </div>
        <div class="mt">
            <div class="kv"><span class="k">Ngân hàng</span><span class="v" id="qr-bank"></span></div>
            <div class="kv"><span class="k">Số tài khoản</span><span class="v" id="qr-account"></span></div>
            <div class="kv"><span class="k">Chủ tài khoản</span><span class="v" id="qr-name"></span></div>
            <div class="kv"><span class="k">Số tiền</span><span class="v" id="qr-amount"></span></div>
            <div class="kv"><span class="k">Nội dung CK</span><span class="v" id="qr-code"></span></div>
        </div>
        <div class="alert alert-success mt" id="qr-waiting">
            <span class="spinner" style="border-color: rgba(19,122,63,.3); border-top-color:#137a3f;"></span>
            Đang chờ thanh toán... Giữ trang này mở, số dư sẽ tự cập nhật.
        </div>
        <div class="alert alert-success mt hidden" id="qr-done">
            ✅ Thanh toán thành công! Số dư đã được cập nhật.
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    let pollTimer = null;

    $('[data-quick]').on('click', function () {
        $('#amount').val($(this).data('quick'));
    });

    $('#deposit-form').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#deposit-submit');
        $('#amount-error').addClass('hidden').text('');
        $btn.prop('disabled', true).html('<span class="spinner"></span>Đang tạo...');

        $.post('{{ route('deposit.store') }}', { amount: $('#amount').val() })
            .done(function (res) {
                $('#qr-img').attr('src', res.qr_url);
                $('#qr-bank').text(res.bank_code);
                $('#qr-account').text(res.bank_account);
                $('#qr-name').text(res.account_name);
                $('#qr-amount').text(formatVnd(res.amount));
                $('#qr-code').text(res.transaction_code);
                $('#qr-panel').removeClass('hidden');
                $('#qr-done').addClass('hidden');
                $('#qr-waiting').removeClass('hidden');
                startPolling(res.status_url);
            })
            .fail(function (xhr) {
                $('#amount-error').removeClass('hidden').text(ajaxError(xhr));
            })
            .always(function () {
                $btn.prop('disabled', false).text('Tạo mã QR thanh toán');
            });
    });

    function startPolling(statusUrl) {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(function () {
            $.get(statusUrl).done(function (res) {
                if (res.status === 'completed') {
                    clearInterval(pollTimer);
                    $('#qr-waiting').addClass('hidden');
                    $('#qr-done').removeClass('hidden');
                    $('.balance strong').text(formatVnd(res.balance));
                } else if (res.status === 'failed') {
                    clearInterval(pollTimer);
                    $('#qr-waiting').removeClass('alert-success').addClass('alert-error')
                        .text('Giao dịch thất bại. Vui lòng kiểm tra lại số tiền chuyển khoản.');
                }
            });
        }, 4000);
    }
});
</script>
@endpush
