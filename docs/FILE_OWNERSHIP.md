# Владение файлами

Каждый участник изменяет только свой набор файлов. Дополнительный файл внутри общего каталога согласуйте с Yerassyl до реализации. Фиксируйте тестовые наблюдения в собственном файле evidence и включайте результат в PR.

| Владелец | Точные пути после foundation |
| --- | --- |
| Yerassyl | `.gitignore`, `README.md`, `TESTING_GUIDE.md`, `AGENTS.md`, `CLAUDE.md`, `app/{bootstrap,database,auth,http,rental,config.example,stub-page}.php`, `app/partials/**`, `public/{about,contact,login,logout,register}.php`, `public/assets/css/style.css`, `public/assets/js/site.js (planned)`, `public/assets/images/logo.svg`, `database/{schema,seed}.sql`, `tests/core/**`, `tests/integration/**`, `tests/smoke.sh`, общий `docs/**` за исключением индивидуальных файлов ниже, `docs/task-yerassyl/{EXPLANATION,evidence}.md` и `tasks/**`, интеграционные и deployment файлы общего пользования |
| Danaya | `public/{index,cars,car-details,booking,confirmation}.php`, `public/api/{cars,availability,bookings}.php`, `app/catalog.php`, `app/booking_create.php`, `public/assets/css/{home,catalog,booking}.css`, `public/assets/js/{home,catalog,booking}.js`, `public/assets/images/{camry.jpg,civic.jpg,tucson.jpg,cars/**}`, `tests/catalog/**`, `docs/task-danaya/{EXPLANATION,evidence}.md` |
| Sabit | `public/profile.php`, `public/admin/**`, `public/api/admin/**`, `app/{profile,admin,reports}.php`, `public/assets/css/{profile,admin}.css`, `public/assets/js/{profile,admin}.js`, `tests/admin-profile/**`, `docs/task-sabit/{EXPLANATION,evidence}.md` |

`app/config.local.php` и локальная БД персональны. Danaya и Sabit подключают общую верстку и функции через опубликованный контракт. Изменение схемы, seed, shared CSS/JS, bootstrap и авторизации проходит отдельный PR с Yerassyl. Другие участники используют независимую БД и проверяют модуль через seed. `docs/ENDTERM_CHECKLIST.md`, `docs/FOUNDATION_STATUS.md`, `tests/TEST_CASES.md` обновляет Yerassyl при интеграции по evidence из PR.

Каждый добавляет недостающие комментарии в принадлежащих ему исходниках foundation. Yerassyl проверяет общие helpers, auth, layout, CSS и SQL schema/seed. Danaya проверяет Home, каталог, booking/confirmation и свои API. Sabit проверяет Profile, Admin и API отчётов. [Обязательные правила комментариев](CODING_STANDARDS.md)
