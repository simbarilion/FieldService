# Текущий контекст

**Сейчас:** у специалиста верхняя ссылка «Календарь» (`/field/calendar`) — день/неделя, только свои заявки. «Сегодня» — ссылка в шапке страницы на список на сегодня.

**Не делать:** коммит, пока пользователь не попросит.

**Следующий:** залить `routes/web.php`, `app/Services/CalendarBoard.php`, `app/Http/Controllers/Field/CalendarController.php`, `app/Http/Controllers/Office/CalendarController.php`, `resources/views/layouts/field.blade.php`, `resources/views/field/today.blade.php`, `resources/views/field/calendar/index.blade.php`, `resources/views/calendar/*`, `resources/views/office/calendar/index.blade.php`, `resources/views/office/calendar/partials/ticket.blade.php`.

**Не делать:** коммит, пока пользователь не попросит.

**Следующий:** залить `resources/views/office/users/form.blade.php`, `index.blade.php`, `resources/views/office/calendar/index.blade.php` и `public/build` (`app-BxKF3p4H.css`).

**Не делать:** коммит, пока пользователь не попросит.

**Следующий:** залить `resources/views/office/users/index.blade.php`, `form.blade.php`, `edit.blade.php` и весь `public/build` (`app-CyJeAJd3.css`). Без нового CSS таблица на телефоне снова обрежется.

**Не делать:** коммит, пока пользователь не попросит. Список заявок вместо таблицы не использовать.

**Сделано:** ссылка «Забыли пароль» снята; `/forgot-password` отдаёт 404. В карточке поля «Новый пароль» / подтверждение.

**Следующий:** залить на https://cc624439.tw1.ru/ : `routes/auth.php`, `resources/views/auth/login.blade.php`, `resources/views/office/users/*`, `resources/css/app.css` не нужен отдельно — залить весь `public/build` (`app-Fh70QPEo.css`).

**Не делать:** коммит, пока пользователь не попросит.

**Не делать:** коммит, пока пользователь не попросит. Список заявок вместо таблицы не использовать.

**Сделано:** подпись «Дата»; компактная таблица без горизонтального скролла; календарь «Назад — дата — Вперёд»; клиент-ссылка; скрыты широта/долгота; поле даты без внутреннего прямоугольника.

**Не делать:** коммит, пока пользователь не попросит.

**Следующий:** следующие улучшения от пользователя. Чтобы увидеть правки на https://cc624439.tw1.ru/ — залить обновлённые Blade и `public/build`.
