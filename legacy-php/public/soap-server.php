<?php

require __DIR__ . "/../src/Db.php";
require __DIR__ . "/../src/LegacyLibraryService.php";

if (!extension_loaded("soap")) {
    http_response_code(500);
    header("Content-Type: text/plain; charset=utf-8");
    echo "Ошибка: расширение PHP SOAP (ext-soap) не включено.\n";
    exit;
}

$wsdlPath = __DIR__ . "/wsdl/library.wsdl";
if (!file_exists($wsdlPath)) {
    http_response_code(500);
    header("Content-Type: text/plain; charset=utf-8");
    echo "WSDL не найден: " . $wsdlPath . "\n";
    exit;
}

// Создаем сервер
$server = new SoapServer($wsdlPath, [
    "cache_wsdl" => WSDL_CACHE_NONE,
    "exceptions" => true,
    "encoding" => "UTF-8",
]);

// Установка соединения с БД и создание объекта для работы с ней
$pdo = Db::pdo();
$service = new LegacyLibraryService($pdo);

// Привязываем объект с методами, которые описаны в WSDL
$server->setObject($service);

try {
    $server->handle();
} catch (Exception $e) {
    // Отдаем SOAP Fault, чтобы клиент видел ошибку как fault
    $server->fault("Server", $e->getMessage());
}