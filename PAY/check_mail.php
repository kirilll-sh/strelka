<?php
function sendPurchaseReceipt($email, $name, $total, $subscriptions) {
    // Функция логирования
    $log_file = __DIR__ . '/debug.log';
    $log = function($msg) use ($log_file) {
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($log_file, "[$timestamp] [MAIL] $msg\n", FILE_APPEND);
    };
    
    $log("Начало отправки письма на: $email");
    
    $mail = new PHPMailer(true);
    
    try {
        $log("Настройка SMTP...");
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ksdydggd@gmail.com';
        $mail->Password   = 'q59iopuy';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';
        
        // Включаем подробный debug
        $mail->SMTPDebug = 2; // или 4 для полной отладки
        $mail->Debugoutput = function($str, $level) use ($log) {
            $log("SMTP Debug: $str");
        };
        
        $log("Установка получателя...");
        $mail->setFrom('ksdydggd@gmail.com', 'ПодпискаХаб');
        $mail->addAddress($email, $name);
        
        $mail->isHTML(true);
        $mail->Subject = 'Подтверждение оплаты — ПодпискаХаб';
        // $mail->Body    = ;
        
        $log("Отправка письма...");
        $mail->send();
        $log("Письмо успешно отправлено!");
        return true;
        
    } catch (Exception $e) {
        $log("ОШИБКА: " . $mail->ErrorInfo);
        $log("Исключение: " . $e->getMessage());
        return false;
    }
}