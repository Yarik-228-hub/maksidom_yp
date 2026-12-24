<?php

namespace App\\Support;

class Display
{
    public static function status(?string $value): string
    {
        if ($value === null || $value === '') return 'Создано';

        return [
            'open' => 'Открыта',
            'choosing' => 'Выбор исполнителя',
            'in_progress' => 'В работе',
            'review' => 'На проверке',
            'completed' => 'Завершена',
            'cancelled' => 'Отменена',
            'pending' => 'Ожидает проверки',
            'accepted' => 'Принято',
            'rejected' => 'Отклонено',
            'withdrawn' => 'Отозвано',
            'planned' => 'Запланирован',
            'submitted' => 'Отправлен на проверку',
            'done' => 'Принят',
            'approved' => 'Одобрено',
            'blocked' => 'Заблокировано',
            'draft' => 'Черновик',
            'new' => 'Новое',
            'waiting_user' => 'Ожидает ответа пользователя',
            'solved' => 'Решено',
            'closed' => 'Закрыто',
            'stage_created' => 'Этап создан',
            'active' => 'Активно',
            'hidden' => 'Скрыто',
        ][$value] ?? 'Неизвестный статус';
    }

    public static function role(?string $value): string
    {
        return [
            'customer' => 'Заказчик',
            'executor' => 'Исполнитель',
            'admin' => 'Администратор',
        ][$value ?? ''] ?? 'Пользователь';
    }
}
