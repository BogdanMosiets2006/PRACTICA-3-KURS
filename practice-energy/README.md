# Производственная практика — Вариант 6
 
Веб-приложение для обработки статистических данных по теме «Производство электроэнергии» (3 курс, направление 09.03.01).
 
## Стек
 
- Backend: PHP 8.2, Laravel 12, MySQL
- Frontend: Vue 3, Vite, Chart.js
## Задание
 
Исходные данные — объём производства электроэнергии (млрд кВт·ч) по 4 странам за 2000, 2005 и 2010 годы.
 
1. Найти страну с максимальным абсолютным приростом за 2000–2005 гг.
2. Найти страны, где производство ни в один год не превысило заданное значение Z.
3. Найти страны с приростом производства за 2000–2010 гг. более 30%.
## Функционал
 
- список с сортировкой по любому полю
- добавление / редактирование / удаление записей (в т.ч. массовое)
- расчёт итоговых показателей (сумма, среднее)
- сохранение результатов в CSV-файл
- график по странам и годам (Chart.js)
- выполнение заданий 1–3 по варианту
## Установка
 
\`\`\`bash
composer install
npm install
 
cp .env.example .env
php artisan key:generate
\`\`\`
 
В \`.env\` указать подключение к MySQL:
 
\`\`\`
DB_CONNECTION=mysql
DB_DATABASE=practice_energy
DB_USERNAME=root
DB_PASSWORD=
\`\`\`
 
Дальше:
 
\`\`\`bash
php artisan migrate
php artisan db:seed --class=EnergyProductionSeeder
 
npm run dev      # в одном терминале
php artisan serve # в другом
\`\`\`
 
Открыть \`http://127.0.0.1:8000\`.
 
## Структура БД
 
Таблица \`energy_productions\`: region, country, year_2000, year_2005, year_2010.
 
## API
 
Маршрут - Метод - Что делает 

GET /api/energy - index - список + сортировка 
POST /api/energy - store - добавление 
PUT /api/energy/{id} - update - редактирование 
DELETE /api/energy - destroyMany - удаление нескольких
GET /api/energy/totals - totals - итоги 
GET /api/energy/export - export - экспорт в CSV 
GET /api/energy/task1 - task1 - задание 1 
GET /api/energy/task2?z= - task2 - задание 2 
GET /api/energy/task3 - task3 - задание 3 