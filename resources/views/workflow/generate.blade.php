@extends('layouts.app')

@section('title', 'Tạo workflow n8n')

@section('content')
<div class="card">
    <h1>Tạo workflow n8n từ ý tưởng</h1>
    <p class="muted">Mô tả ý tưởng tự động hoá của bạn bằng ngôn ngữ tự nhiên. Hệ thống sẽ phân tích độ phức tạp, báo giá, rồi tạo file workflow <code>.json</code> kèm hướng dẫn cài đặt.</p>

    <form id="idea-form">
        <div class="form-group">
            <label for="prompt_idea">Ý tưởng của bạn</label>
            <textarea id="prompt_idea" name="prompt_idea" minlength="10" maxlength="5000" required
                placeholder="Ví dụ: Khi có email mới trong Gmail chứa từ 'hoá đơn', lưu file đính kèm vào Google Drive và gửi thông báo qua Telegram."></textarea>
            <div class="form-error hidden" id="idea-error"></div>
        </div>
        <button type="submit" class="btn" id="analyze-btn">Phân tích &amp; báo giá</button>
    </form>
</div>

<div class="card hidden" id="result-card">
    <h2>Kết quả</h2>
    <div id="result-meta" class="mt"></div>
    <div class="text-right mt">
        <a class="btn" id="download-btn" href="#">⬇️ Tải file JSON</a>
    </div>
    <h3 class="mt">Hướng dẫn cài đặt</h3>
    <div class="guide" id="guide-content"></div>
</div>

<!-- Confirmation modal -->
<div class="modal-overlay" id="confirm-modal">
    <div class="modal">
        <h2>Xác nhận tạo workflow</h2>
        <div id="quote-body"></div>
        <div class="modal-actions">
            <button class="btn btn-secondary" id="cancel-btn" type="button">Huỷ</button>
            <button class="btn" id="confirm-btn" type="button">Xác nhận &amp; tạo</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    let pending = null; // { prompt_idea, complexity, cost }

    $('#idea-form').on('submit', function (e) {
        e.preventDefault();
        const idea = $('#prompt_idea').val();
        const $btn = $('#analyze-btn');
        $('#idea-error').addClass('hidden').text('');
        $btn.prop('disabled', true).html('<span class="spinner"></span>Đang phân tích...');

        $.post('{{ route('workflow.analyze') }}', { prompt_idea: idea })
            .done(function (res) {
                pending = { prompt_idea: idea, complexity: res.complexity, cost: res.cost };
                let html = '<div class="kv"><span class="k">Độ phức tạp</span><span class="v">'
                    + '<span class="complexity complexity-' + res.complexity + '">' + res.complexity_label + '</span></span></div>'
                    + '<div class="kv"><span class="k">Lý do</span><span class="v">' + $('<div>').text(res.reason).html() + '</span></div>'
                    + '<div class="kv"><span class="k">Chi phí</span><span class="v">' + formatVnd(res.cost) + '</span></div>'
                    + '<div class="kv"><span class="k">Số dư hiện tại</span><span class="v">' + formatVnd(res.balance) + '</span></div>';
                if (!res.sufficient) {
                    html += '<div class="alert alert-error mt">Số dư không đủ. Vui lòng <a href="{{ route('deposit') }}">nạp thêm tiền</a> trước khi tạo.</div>';
                }
                $('#quote-body').html(html);
                $('#confirm-btn').prop('disabled', !res.sufficient);
                $('#confirm-modal').addClass('open');
            })
            .fail(function (xhr) {
                $('#idea-error').removeClass('hidden').text(ajaxError(xhr));
            })
            .always(function () {
                $btn.prop('disabled', false).text('Phân tích & báo giá');
            });
    });

    $('#cancel-btn').on('click', function () {
        $('#confirm-modal').removeClass('open');
        pending = null;
    });

    $('#confirm-btn').on('click', function () {
        if (!pending) return;
        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner"></span>Đang tạo...');

        $.post('{{ route('workflow.generate') }}', {
            prompt_idea: pending.prompt_idea,
            complexity: pending.complexity,
        })
            .done(function (res) {
                $('#confirm-modal').removeClass('open');
                $('.balance strong').text(formatVnd(res.balance));
                $('#result-meta').html('<div class="alert alert-success">✅ Đã tạo thành công! Đã trừ '
                    + formatVnd(res.cost) + ' khỏi tài khoản.</div>');
                $('#download-btn').attr('href', res.download_url);
                $('#guide-content').html(res.guide_html);
                $('#result-card').removeClass('hidden');
                $('html, body').animate({ scrollTop: $('#result-card').offset().top - 20 }, 300);
            })
            .fail(function (xhr) {
                $('#quote-body').append('<div class="alert alert-error mt">' + ajaxError(xhr) + '</div>');
            })
            .always(function () {
                $btn.prop('disabled', false).text('Xác nhận & tạo');
            });
    });
});
</script>
@endpush
