# Hybrid Library — гибридная система управления библиотекой

Учебное веб-приложение, объединяющее **Legacy PHP (SOAP + XML/XSLT)** и **современный REST gateway на Node.js (Express) с TinyDB (JSON)**, а также простой **frontend (HTML/CSS/Vanilla JS)** с 3 вкладками.

## Что реализовано
### Legacy PHP (физические книги)
- SOAP-сервер `/soap-server.php` с 4 операциями:
  - `getBookByInventory` — получить книгу по инвентарному номеру (возвращает XML-строку)
  - `searchBooksByAuthor` — поиск книг по автору (возвращает XML-строку)
  - `registerLoan` — оформить выдачу книги (возвращает объект результата)
  - `returnBook` — оформить возврат книги (возвращает объект результата)
- SOAP-клиент-админка `/admin.php` для ручного вызова операций
- Отчёт:
  - `/report.php?type=overdue` — HTML (генерируется как XML → XSLT → HTML)
  - `/report.php?type=overdue&raw=1` — raw XML (без XSLT, используется Node.js)

### Node.js Gateway (API для фронтенда)
- REST API на Express
- Прокси к SOAP (физические книги): SOAP → XML → JSON
- TinyDB (JSON-файлы) для цифровых ресурсов + логирование скачиваний
- Внутренняя интеграция отчёта: Node забирает raw XML отчёт из PHP и отдаёт JSON

### Frontend
Одна страница с 3 вкладками:
1) **Физические книги**: поиск (инв. номер/автор), выдача/возврат  
2) **Цифровые ресурсы**: список, кнопка “Скачать” (увеличивает downloadCount, пишет DownloadLog)  
3) **Отчёт**: `<iframe>` на `report.php?type=overdue`  

---

## Технологии
- PHP + расширения: `soap`, `xsl`, `pdo_sqlite`
- SQLite (таблицы physical_books, physical_loans)
- Node.js (LTS) + Express
- TinyDB как файловые JSON-коллекции
- XML/XSLT
- HTML/CSS/Vanilla JS

---

## Структура проекта

```text
hybrid-library/
  legacy-php/                         # Legacy часть на PHP
    config/
      config.php                      # настройки SQLite (путь к .sqlite/.db)
    db/
      init_sqlite.sql                 # SQL код для начальной инициализации БД SQLite
      library.sqlite                  # База данных SQLite
    public/
      soap-server.php                 # SOAP endpoint (сервер)
      admin.php                       # SOAP клиент (админка для ручных запросов)
      report.php                      # генерация XML + (опционально) XSLT->HTML
      wsdl/
        library.wsdl                  # WSDL (описание SOAP сервиса)
    src/
      Db.php                          # PDO подключение к SQLite
      LegacyLibraryService.php        # реализация SOAP методов (логика выдачи/возврата)
    xsl/
      report.xsl                      # XSLT преобразование XML отчёта в HTML

  gateway-node/                       # Node.js REST API + SOAP client + TinyDB
    package.json                      # зависимости + npm start
    .env                              # конфигурация
    src/
      app.js                          # Express сервер, маршруты API
      config.js                       # чтение env + дефолты
      soap.js                         # SOAP клиент (node-soap)
      xml.js                          # парсинг XML (SOAP XML и report XML) -> JSON
      tinydb.js                       # TinyDB JSON: ресурсы + download_log
    data/
      tinydb/
        digital_resources.json        # коллекция DigitalResource
        download_log.json             # коллекция DownloadLog

  frontend/                           # статический фронтенд
    index.html                        # UI с 3 вкладками
    styles.css                        # стили
    app.js                            # логика UI + вызовы REST API Node.js

  ```
---
## Требования (перед запуском)
1) PHP с расширениями:
    - soap
    - xsl
    - pdo_sqlite
2) Node.js (желательно LTS)
3) Python (для поднятия статического сервера фронтенда)
---
## Запуск по этапам (локально)
1) Запуск SOAP-сервера и отчёта (порт 8001)
```text
cd legacy-php
php -S 127.0.0.1:8001 -t public
```
2) Запуск admin.php (порт 8002)
```text
cd legacy-php
php -S 127.0.0.1:8002 -t public
```
3) Запуск Node.js Gateway (REST API + TinyDB + SOAP proxy)
```text
cd gateway-node
npm i
npm start
```
4) Frontend
```text
cd frontend
python -m http.server 8080
```
---
## Сквозной тест (как убедиться, что всё связано)
1) Открой фронтенд: http://127.0.0.1:8080/
2) Вкладка Физические книги:
    - Введи LIB-2024-001 → Найти
    - Введи R-12345 → Выдать
3) Вкладка Отчёт:
    - Убедись, что iframe открывает report.php?type=overdue
    - Если “нет просрочек”, для теста можно использовать:
    http://127.0.0.1:8001/report.php?type=overdue&days=1
3) Вкладка Цифровые ресурсы:
    - Обновить список
    - Нажать Скачать → downloadCount увеличится