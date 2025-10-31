<?php
set_error_handler(function($severity, $message, $file, $line) {
    $error_types = [
        E_ERROR => 'خطأ حرج',
        E_WARNING => 'تحذير',
        E_PARSE => 'خطأ في التحليل',
        E_NOTICE => 'ملاحظة',
        E_CORE_ERROR => 'خطأ أساسي',
        E_CORE_WARNING => 'تحذير أساسي',
        E_COMPILE_ERROR => 'خطأ في الترجمة',
        E_COMPILE_WARNING => 'تحذير في الترجمة',
        E_USER_ERROR => 'خطأ من المستخدم',
        E_USER_WARNING => 'تحذير من المستخدم',
        E_USER_NOTICE => 'ملاحظة من المستخدم',
        E_STRICT => 'تحذير الصرامة',
        E_RECOVERABLE_ERROR => 'خطأ قابل للاسترجاع',
        E_DEPRECATED => 'الميزة قديمة',
        E_USER_DEPRECATED => 'الميزة قديمة (من المستخدم)'
    ];

    $type = $error_types[$severity] ?? 'خطأ غير معروف';
    
    $log_message = "[" . date('Y-m-d H:i:s') . "] $type: $message in $file on line $line\n";
    error_log($log_message, 3, 'error.log');
    
    if ($severity === E_ERROR || $severity === E_PARSE || $severity === E_CORE_ERROR || $severity === E_COMPILE_ERROR) {
        http_response_code(500);
        die("حدث خطأ في النظام. يرجى المحاولة لاحقاً.");
    }
    
    return true;
});

set_exception_handler(function($exception) {
    $log_message = "[" . date('Y-m-d H:i:s') . "] Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine() . "\n";
    error_log($log_message, 3, 'error.log');
    
    http_response_code(500);
    
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ في معالجة طلبك',
        'error' => $exception->getMessage()
    ], JSON_UNESCAPED_UNICODE);
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null) {
        $log_message = "[" . date('Y-m-d H:i:s') . "] Fatal Error: " . $error['message'] . " in " . $error['file'] . " on line " . $error['line'] . "\n";
        error_log($log_message, 3, 'error.log');
    }
});
?>
