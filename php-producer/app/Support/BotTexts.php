<?php

namespace App\Support;

final class BotTexts
{
    /** Что делает бот — приходит после нажатия «Начать» */
    public static function welcome(): string
    {
        $formats = PaperFormat::supportedLine();

        return "Печатаю документы и фото: считаю страницы, называю цену и принимаю оплату здесь, в чате.\n\n"
            ."Что можно прислать:\n"
            ."• PDF — посчитаю страницы и форматы листа;\n"
            ."• DOCX — то же самое, вёрстку типография откроет в Word;\n"
            ."• фото и скриншоты (JPG/PNG) — соберу в один PDF, по странице на фото, до 50 раз за раз.\n\n"
            ."Форматы листа: {$formats}; A5, A6 не печатаю.\n\n"
            ."Как проходит заказ:\n"
            ."1. Выбираете корпус — где напечатать и где забрать.\n"
            ."2. Присылаете файл — отвечаю числом страниц и ценой в цветной или черно-белой конфигурации.\n"
            ."3. Выбираете цвет конфигурации печати. Отдельные страницы можно печатать в другой конфигурации (в черно-белой, либо в цветной).\n"
            ."4. Нажимаете «Подтвердить» — получаете ссылку на оплату.\n"
            ."5. После оплаты пишу «передаю в печать», после печати — «готово» и кабинет, где забрать.\n\n"
            ."Нужен человек, а не бот? Под кнопками корпусов есть «Оператор»: включится режим оператора, "
            ."сообщения увидит сотрудник типографии и ответит в этом же чате. "
            ."Вернуться к расчёту — кнопка «Вернуться к боту».\n\n"
            .'Начнём: выберите корпус.';
    }

    /** Инструкция после нажатия «Отправить файл» */
    public static function fileInstructions(): string
    {
        return "Пришлите файл в этот чат:\n"
            ."• PDF или DOCX — посчитаю страницы и форматы листа, назову цену;\n"
            ."• фото или скриншоты — можно несколько сообщений подряд, соберу их в один PDF (до 50 страниц).\n\n"
            ."Если файл ещё не в PDF:\n"
            .'Word → «Файл» → «Сохранить как» → тип «PDF»;'."\n"
            .'На телефоне: Word → «Поделиться» → «Экспорт в PDF».'."\n\n"
            .'Корпус выбирается заранее — от него зависят цена и где забрать заказ.';
    }

    public static function campusRequired(): string
    {
        return 'Выберите корпус, где нужно напечатать и потом забрать заказ:';
    }

    /** Не тот формат: подсказываем, как получить PDF */
    public static function wrongFormat(): string
    {
        $formats = PaperFormat::supportedLine();

        return "Такой формат не принимаю.\n\n"
            ."Работаю с PDF, DOCX и фото (JPG/PNG).\n\n"
            .".doc, .rtf, .odt, .pages — сохраните как PDF или DOCX:\n"
            .'Word → «Файл» → «Сохранить как» → тип «PDF»;'."\n"
            .'На телефоне: Word → «Поделиться» → «Экспорт в PDF».'."\n\n"
            ."Скриншоты и фото можно просто отправить в чат.\n"
            ."Форматы листа: {$formats}.";
    }

    /** @param int|null $queued сколько оплаченных документов уже ждёт печати в этом корпусе */
    public static function campusChosen(
        string $campusTitle,
        ?string $schedule = null,
        ?int $queued = null,
    ): string {
        $text = "Вы выбрали: {$campusTitle}.\n";

        if ($schedule !== null) {
            $text .= "\n{$schedule}\n";
        }

        if ($queued !== null) {
            $text .= "\n".self::queueLoad($queued);
        }

        return $text."\n\nОтправьте PDF, DOCX или фотографии — потом спрошу, печатать в черно-белой или цветной конфигурации.\n"
        ."Затем можно выбрать отдельные страницы черно-белой или цветной конфигураций.";
    }

    /**
     * Вопрос о режиме: форматы и итог за весь документ в каждом режиме.
     *
     * @param  array<string, int>  $formats  формат => страниц
     * @param  array<string, int>  $totals   режим => копеек
     */
    public static function modeQuestion(
        array $formats,
        array $totals,
        bool $fromDocx = false,
    ): string {
        $text = self::formatLines($formats)."\n\n".self::totalsLines($totals);

        $text .= "\n";

        if ($fromDocx) {
            $text .= "\n\n".self::docxNote();
        }

        return $text
            ."\n\nШаг 1 из 2 — выберите основную конфигурацию: в нём напечатается весь документ."
            ."\nШаг 2 (по желанию) — на следующем экране отметите отдельные страницы, "
            .'которые нужно напечатать в другой конфигурации.'
            ."\n\nВыберите основную конфигурацию печати:";
    }
    /**
     * Режим выбран: страницы по форматам, цена формата и итог.
     *
     * $canPickPages — есть ли под сообщением кнопка выбора страниц другого режима
     * (в VK она есть, в MAX — нет).
     */
    public static function modeConfirmed(
        string $modeLabel,
        array $formats,
        array $prices,
        int $totalKopecks,
        bool $fromDocx = false,
        bool $canPickPages = true,
        array $allModeTotals = [],
    ): string {
        $text = "Печать: {$modeLabel}";

        foreach ($formats as $format => $pages) {
            $price = (int) ($prices[$format] ?? 0);
            $text .= "\n{$format} — {$pages} стр. × ".Money::rub($price)
                .' = '.Money::rub($price * (int) $pages);
        }

        $text .= "\nИтого: ".Money::rub($totalKopecks).' — за весь документ.';

        if ($allModeTotals !== []) {
            $text .= "\n\n".self::totalsLines($allModeTotals);
        }

        if ($fromDocx) {
            $text .= "\n\n".self::docxNote();
        }

        $text .= "\n\nНажмите «Подтвердить», чтобы получить ссылку на оплату.";

        if ($canPickPages) {
            // То же название, что у кнопки в VkKeyboard::confirmOrPickPages()
            $otherLabel = $modeLabel === PrintMode::label(PrintMode::COLOR)
                ? 'ЧБ страницы'
                : 'Цветные страницы';

            $text .= "\nЕсли отдельные страницы нужны в другом режиме — нажмите «{$otherLabel}» "
                .'и отправьте их номера через пробел, например: 1 3 5.';
        }

        return $text;
    }
    
        /** «ЧБ»/«Цветной» → прилагательное для фразы «весь документ в …» */
    private static function modeAdjective(string $mode): string
    {
        return $mode === PrintMode::BW ? 'чёрно-белой' : 'цветной';
    }

    /**
     * Итог за весь документ в каждом режиме.
     *
     * @param  array<string, int>  $totals  режим => копеек
     */
    private static function totalsLines(array $totals): string
    {
        $lines = [];

        foreach ($totals as $mode => $kopecks) {
            $lines[] = 'Весь документ в '.self::modeAdjective((string) $mode).' конфигурации — '
                .Money::rub((int) $kopecks);
        }

        return implode("\n", $lines);
    }

    /** Только страницы и форматы: цены в корпусе не заданы */
    public static function pagesOnly(array $formats, bool $fromDocx = false): string
    {
        $text = self::formatLines($formats);

        if ($fromDocx) {
            $text .= "\n\n".self::docxNote();
        }

        return $text;
    }

    /** Строка форматов для админки и сообщений: «A4 ×10, A3 ×2» */
    public static function formatsLine(array $formats): string
    {
        if ($formats === []) {
            return '';
        }

        $parts = [];

        foreach ($formats as $format => $pages) {
            $parts[] = $format.' ×'.$pages;
        }

        return implode(', ', $parts);
    }

    /** «В файле 12 стр.:» + строка на каждый формат */
    private static function formatLines(array $formats): string
    {
        $total = array_sum($formats);
        $lines = ["В файле {$total} стр.:"];

        foreach ($formats as $format => $pages) {
            $lines[] = "{$format} — {$pages} стр.";
        }

        return implode("\n", $lines);
    }

    /** Режим в корпусе не настроен: цены 0 в админке */
    public static function modeUnavailable(string $modeLabel, array $missing = []): string
    {
        $text = "Режим «{$modeLabel}» в этом корпусе сейчас недоступен";

        if ($missing !== []) {
            $text .= ' для формата '.implode(', ', $missing);
        }

        return $text.' — выберите другой.';
    }

    /** Загруженность корпуса: сколько файлов стоит в очереди на печать */
    private static function queueLoad(int $queued): string
    {
        if ($queued === 0) {
            return 'Очередь на печать: свободно, напечатаем сразу.';
        }

        $word = self::plural($queued, 'документ', 'документа', 'документов');

        return "В очереди на печать: {$queued} {$word}.";
    }

    private static function plural(int $count, string $one, string $few, string $many): string
    {
        $mod10 = $count % 10;
        $mod100 = $count % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return $one;
        }

        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return $few;
        }

        return $many;
    }

    /** Неизвестный текст: подсказываем, что делать дальше */
    public static function unknownCommand(): string
    {
        return "Не понял сообщение.\n"
            .'Выберите корпус кнопкой ниже и пришлите PDF — посчитаю страницы и назову цену.';
    }

    /** Платёжный сервис не ответил — ссылку создать не удалось */
    public static function paymentUnavailable(): string
    {
        return "Не удалось сформировать ссылку на оплату: платёжный сервис не ответил.\n\n"
            .'Заказ сохранён. Нажмите «Подтвердить» ещё раз через минуту.';
    }

    public static function orderCanceled(int $id): string
    {
        return "Заказ №{$id} отменён, файл удалён.\n Можно прислать другой файл.";
    }

    public static function orderCancelForbidden(int $id): string
    {
        return "Заказ №{$id} уже оплачен — отменить его кнопкой нельзя.\n"
            .'Напишите в типографию, если нужно оформить возврат.';
    }



    public static function counting(): string
    {
        return 'Файл получил. Считаю страницы и стоимость — ответ пришлю в этот чат.';
    }

    public static function campusInactive(string $campusNumber): string
    {
        return "{$campusNumber} сейчас не принимает заказы — выберите другой корпус.";
    }

    public static function orderNotFound(): string
    {
        return 'Не нашёл ваш заказ — пришлите PDF ещё раз.';
    }

    public static function orderFailed(): string
    {
        return 'Не смог создать заказ, попробуйте ещё раз.';
    }

    /** Приходит сразу после нажатия «Подтвердить» */
    public static function paymentLinkCreating(): string
    {
        return 'Формирую ссылку на оплату…';
    }

    public static function orderConfirmed(
        int $id,
        string $fileName,
        int $pages,
        int $amountKopecks,
        ?string $paymentUrl = null,
        ?string $modeLabel = null,
        ?string $formats = null,
        ?string $specialPages = null,
    ): string {
        $text = "Заказ №{$id}\n"
            ."Файл: {$fileName}\n"
            ."Страниц: {$pages}\n";

        if ($formats !== null && $formats !== '') {
            $text .= "Форматы цвета на страницах: {$formats}\n";
        }

        if ($modeLabel !== null) {
            $text .= "Основной цвет печати: {$modeLabel}\n";
        }

        if ($specialPages !== null && $specialPages !== '') {
            $text .= "Форматы листов: {$specialPages}\n";
        }

        $text .= 'К оплате: '.Money::rub($amountKopecks);

        return $paymentUrl !== null ? $text."\n\nОплатить: {$paymentUrl}" : $text;
    }



    public static function orderPrinted(
        int $id,
        string $fileName,
        int $pages,
        string $campusTitle,
        ?string $address = null,
        ?string $room = null,
        ?string $modeLabel = null,
        ?string $formats = null,
    ): string {
        $text = "Заказ №{$id} готов и напечатан.\n\n"
            ."Файл: {$fileName}\n"
            ."Страниц: {$pages}\n";

        if ($formats !== null && $formats !== '') {
            $text .= "Форматы: {$formats}\n";
        }

        if ($modeLabel !== null) {
            $text .= "Печать: {$modeLabel}\n";
        }

        $text .= "Корпус: {$campusTitle}";

        if ($address !== null && $address !== '') {
            $text .= "\nАдрес: {$address}";
        }

        if ($room !== null && $room !== '') {
            $text .= "\nКабинет: {$room}";
        }

        return $text."\n\nЗаберите документ в часы работы типографии.";
    }

    /** Формат страницы не поддерживается: печатаем только A4…A0 */
    public static function formatNotSupported(): string
    {
        return "Не могу напечатать: формат страницы не поддерживается.\n"
            .'Печатаю только '.PaperFormat::supportedLine()." — пришлите файл в одном из этих форматов.\n"
            .'Для A5/A6 и нестандартных размеров: Word → «Файл» → «Сохранить как» → PDF, размер страницы A4.';
    }

        /** Включили режим оператора */
    public static function operatorWelcome(): string
    {
        return "Включил режим оператора.\n\n"
            ."Пишите сообщения — их увидит сотрудник типографии и ответит в этом чате.\n"
            ."Файлы в этом режиме бот не считает.\n\n"
            .'Кнопка «Вернуться к боту» всегда внизу.';
    }
    /** Уведомление оператору: кто перешёл в режим оператора и где печатать */
    public static function operatorRequested(
        ?string $name,
        int $userId,
        ?string $campusTitle = null,
        ?string $title = null,
    ): string {
        $who = $name !== null && trim($name) !== '' ? trim($name) : 'имя не получено';

        $text = ($title ?? 'Пользователь перешёл в режим оператора.')."\n\n"
            ."Имя: {$who}\n"
            ."id: {$userId}\n";

        if ($campusTitle !== null && $campusTitle !== '') {
            $text .= "Корпус: {$campusTitle}\n";
        }

        return $text."\nОтветить: ВК → «Сообщения сообщества» → этот диалог.";
    }

        /** Просьба выбрать корпус в режиме оператора */
    public static function operatorCampusRequired(): string
    {
        return 'Выберите корпус, где нужно напечатать — оператор увидит его в заявке.';
    }

    /** Корпус для оператора выбран */
    public static function operatorCampusChosen(string $campusTitle): string
    {
        return "Корпус: {$campusTitle}.\n\n"
            .'Пишите сообщения — их увидит сотрудник типографии. '
            .'Кнопка «Вернуться к боту» всегда внизу.';
    }

        /** Фото приняты: сколько в этой пачке и сколько всего */
    public static function photosCollected(int $batch, int $total): string
    {
        return "Принял {$batch} фото (всего страниц: {$total}).\n"
            .'Пришлите остальные или нажмите «Подтвердить», если это всё.';
    }

    /** Фото удалены по кнопке «Отмена» */
    public static function photosCanceled(): string
    {
        return "Удалил все отправленные фото.\n"
            .'Пришлите файл (PDF/DOCX) или фото заново.';
    }

    /** Одно из фото не скачалось */
    public static function photosFailed(): string
    {
        return "Не смог скачать фото из чата.\n"
            .'Отправьте их ещё раз или пришлите документ файлом (PDF).';
    }

    /** Превышен лимит страниц в одном заказе */
    public static function photosLimit(int $limit): string
    {
        return "За раз принимаю не больше {$limit} страниц.\n"
            .'Нажмите «Подтвердить» — этот заказ оформлю, остальные пришлите следующим.';
    }

        /** Просьба прислать номера страниц */
    public static function pagesPrompt(string $exceptionLabel, int $pages): string
    {
        return "Какие страницы печатать «{$exceptionLabel}»?\n\n"
            ."Напишите номера через пробел, например: 1 3 5\n"
            ."Всего в документе {$pages} стр.\n\n"
            .'«Отмена» — вернуться к выбору режима.';
    }

    /** Неверный формат ввода */
    public static function pagesInvalid(int $pages): string
    {
        return "Не понял. Нужны только номера страниц через пробел, например: 1 3 5\n"
            ."Всего в документе {$pages} стр. Запятые и текст не подойдут.\n\n"
            .'Или напишите «отмена».';
    }

    /** Номера вне диапазона */
    public static function pagesOutOfRange(int $pages): string
    {
        return "Такой страницы в документе нет: их всего {$pages}.\n"
            ."Напишите номера от 1 до {$pages}, например: 1 3 5. Или «отмена».";
    }

    /** Отменили выбор страниц */
    public static function pagesCanceled(): string
    {
        return 'Отменил выбор страниц. Выберите режим печати:';
    }

    /** Итог с исключениями */
    public static function modeConfirmedMixed(
        string $baseLabel,
        string $exceptionLabel,
        array $groups,
        int $totalKopecks,
        bool $fromDocx = false,
    ): string {
        $text = "Печать: {$baseLabel}";

        foreach ($groups as $group) {
            $pages = (int) $group['pages'];
            $price = (int) $group['price'];

            // Пометка «в другом режиме» — про страницы, а не про формат
            $mark = $group['exception'] ? " (конфигурация «{$exceptionLabel}»)" : '';

            $text .= "\n{$group['format']} — {$pages} стр. × ".Money::rub($price)
                .' = '.Money::rub($price * $pages).$mark;
        }

        $text .= "\nИтого: ".Money::rub($totalKopecks).' — за весь документ.';

        if ($fromDocx) {
            $text .= "\n\n".self::docxNote();
        }

        $otherLabel = $baseLabel === PrintMode::label(PrintMode::COLOR)
            ? 'ЧБ страницы'
            : 'Цветные страницы';

        return $text
            ."\n\nНажмите «Подтвердить», чтобы получить ссылку на оплату."
            ."\nЧтобы изменить список страниц — нажмите «{$otherLabel}».";
    }

    /** Вернулись к боту */
    public static function backToBot(): string
    {
        return "Снова бот.\n"
            .'Выберите корпус и пришлите PDF, DOCX или фотографии — посчитаю страницы, назову цену и спрошу про ЧБ или цвет.';
    }

    /** Формат поддерживается, но в корпусе на него нет цены */
    public static function priceMissing(array $formats): string
    {
        return 'В этом корпусе нет цены на формат '.implode(', ', $formats).".\n"
            .'Выберите другой корпус.';
    }

    public static function orderPaid(int $id): string
    {
        return "Заказ №{$id} оплачен, передаю в печать.";
    }


    public static function fileCanceled(): string
    {
        return "Файл отменён и удалён.\nВыберите корпус и пришлите другой.";
    }

    public static function alreadyConfirmed(int $id, ?string $paymentUrl = null): string
    {
        $text = "Заказ №{$id} уже создан.";

        return $paymentUrl !== null ? $text."\nОплатить: {$paymentUrl}" : $text;
    }

    public static function cancelBtn(): string
    {
        return "Отмена выбора\n";
    }

    public static function noFileLink(): string
    {
        return 'Не получил ссылку на файл, попробуйте отправить ещё раз.';
    }

    public static function tooBig(int $megabytes): string
    {
        return "Файл больше {$megabytes} МБ — такой не обработаю.";
    }

    public static function countFailed(string $reason): string
    {
        return 'Не смог посчитать страницы: '.$reason;
    }

    /** Оговорка для DOCX: число страниц взято из метаданных файла */
    private static function docxNote(): string
    {
        return 'Типография откроет файл в Word — вёрстка останется вашей.';
    }
}