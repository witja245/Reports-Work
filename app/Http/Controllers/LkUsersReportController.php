<?php

namespace App\Http\Controllers;

use App\Services\Diagnostics\ConnectionsProbe;
use App\Services\Report\LkUsersReport;
use App\Support\Facades\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Отчёт по пользователям личного кабинета (ЛК).
 *
 * Страница отчёта + JSON-данные + страница диагностики соединений.
 * Все маршруты защищены middleware `auth` (см. routes/report.php).
 */
class LkUsersReportController extends Controller
{
    /**
     * Страница отчёта (HTML).
     *
     * Сюда отдаётся только конфиг для фронтенда: таблица и фильтры
     * рисуются на JS, данные подгружаются отдельным запросом к data().
     */
    public function index(): View
    {
        // «Сегодня» в часовом поясе отчёта.
        $today = now(config('report.timezone'));

        return view('reports.lk_users', [
            'config' => [
                // Адрес, откуда JS забирает данные отчёта.
                'dataUrl' => route('reports.lk-users.data', [], false),

                // Период по умолчанию — с начала текущего месяца по сегодня.
                'from' => $today->copy()->startOfMonth()->toDateString(),
                'to'   => $today->toDateString(),

                // Ссылки на карточки: клиент в ЛК, заявка в ЛК, контакт в Битрикс24.
                'lkUrl'    => rtrim((string) Settings::get('backoffice.base_url'), '/') . '/manager/clients/',
                'claimUrl' => rtrim((string) Settings::get('backoffice.base_url'), '/') . '/manager/claims/',
                'b24Url'   => rtrim((string) Settings::get('bitrix.portal_url'), '/') . '/crm/contact/details/',

                // Есть ли у текущего пользователя доступ к странице настроек.
                'isAdmin' => (bool) auth()->user()?->is_admin,
            ],
        ]);
    }

    /**
     * Страница диагностики соединений с ЛК и Битрикс24.
     *
     * Проверяет доступ к каждому эндпоинту ЛК и вебхук Битрикс24.
     */
    public function probe(ConnectionsProbe $probe): View
    {
        return view('reports.probe', [
            // Результаты по эндпоинтам ЛК (users, claims, contracts, тесты, utm).
            'lk'      => $probe->lk(),
            // Результат проверки вебхука Битрикс24.
            'bitrix'  => $probe->bitrix(),
            // Время проверки — показываем на странице.
            'checked' => now(config('report.timezone'))->format('d.m.Y H:i:s'),
        ]);
    }

    /**
     * Данные отчёта в JSON.
     *
     * Принимает период и необязательный флаг fresh (перечитать без кеша),
     * возвращает клиентов, заявки ДБО/внебиржи и предупреждения.
     */
    public function data(Request $request, LkUsersReport $report): JsonResponse
    {
        // Проверка входных параметров.
        $input = $request->validate([
            'from'  => ['required', 'date_format:Y-m-d'],                                   // начало периода
            'to'    => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],            // конец периода (не раньше начала)
            'fresh' => ['nullable', 'boolean'],                                             // 1 = не читать кеш
        ]);

        // Сборка отчёта может долго опрашивать ЛК и Битрикс — даём больше времени.
        set_time_limit(300);

        try {
            return response()->json($report->build($input['from'], $input['to'], $request->boolean('fresh')));
        } catch (RuntimeException $e) {
            // Ошибка связи с ЛК/Битриксом: логируем и отдаём понятное сообщение.
            report($e);

            return response()->json(['message' => $e->getMessage()], 502);
        }
    }
}
