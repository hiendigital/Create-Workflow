// Global jQuery setup — attach CSRF token to every AJAX request.
$(function () {
    const token = $('meta[name="csrf-token"]').attr('content');
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': token },
    });
});

// Format an integer VND amount, e.g. 100000 -> "100.000 ₫".
function formatVnd(amount) {
    return new Intl.NumberFormat('vi-VN').format(Math.round(amount)) + ' ₫';
}

// Extract a human-friendly error message from a failed jQuery XHR.
function ajaxError(xhr, fallback) {
    if (xhr && xhr.responseJSON) {
        if (xhr.responseJSON.message) return xhr.responseJSON.message;
        if (xhr.responseJSON.errors) {
            const first = Object.values(xhr.responseJSON.errors)[0];
            if (Array.isArray(first)) return first[0];
        }
    }
    return fallback || 'Đã xảy ra lỗi. Vui lòng thử lại.';
}
