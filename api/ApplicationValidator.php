<?php
declare(strict_types=1);

final class ApplicationValidator
{
    public const ALLOWED_DIRECTIONS = [
        'Kompyuter injiniringi',
        'Dasturiy injiniring',
        'Iqtisodiyot',
        'Xalqaro munosabatlar',
    ];

    public const ALLOWED_STATUSES = ['pending', 'approved', 'rejected'];

    /**
     * @return array<string, string>
     */
    public function validateCreate(array $input): array
    {
        $errors = [];

        $fullName = trim((string)($input['full_name'] ?? ''));
        if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120) {
            $errors['full_name'] = 'Ism-familiya 3 dan 120 belgigacha bo‘lishi kerak.';
        }

        $phone = trim((string)($input['phone'] ?? ''));
        if (!preg_match('/^\+?[0-9\s\-()]{9,25}$/', $phone)) {
            $errors['phone'] = 'Telefon raqam formati noto‘g‘ri.';
        }

        $email = trim((string)($input['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 120) {
            $errors['email'] = 'Email manzil noto‘g‘ri.';
        }

        $direction = trim((string)($input['direction'] ?? ''));
        if (!in_array($direction, self::ALLOWED_DIRECTIONS, true)) {
            $errors['direction'] = 'Tanlangan yo‘nalish mavjud emas.';
        }

        foreach (['subject1_score', 'subject2_score'] as $field) {
            if (!isset($input[$field]) || !is_numeric($input[$field])) {
                $errors[$field] = 'Ball raqam ko‘rinishida bo‘lishi kerak.';
                continue;
            }
            $score = (float)$input[$field];
            if ($score < 0 || $score > 94.5) {
                $errors[$field] = 'Ball 0 va 94.5 oralig‘ida bo‘lishi kerak.';
            }
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    public function validateUpdate(array $input): array
    {
        $errors = [];

        if (isset($input['status'])) {
            $status = (string)$input['status'];
            if (!in_array($status, self::ALLOWED_STATUSES, true)) {
                $errors['status'] = 'Status qiymati noto‘g‘ri.';
            }
        }

        if (isset($input['direction'])) {
            $direction = trim((string)$input['direction']);
            if (!in_array($direction, self::ALLOWED_DIRECTIONS, true)) {
                $errors['direction'] = 'Tanlangan yo‘nalish mavjud emas.';
            }
        }

        foreach (['subject1_score', 'subject2_score'] as $field) {
            if (array_key_exists($field, $input)) {
                if (!is_numeric($input[$field])) {
                    $errors[$field] = 'Ball raqam bo‘lishi kerak.';
                    continue;
                }
                $score = (float)$input[$field];
                if ($score < 0 || $score > 94.5) {
                    $errors[$field] = 'Ball 0 va 94.5 oralig‘ida bo‘lishi kerak.';
                }
            }
        }

        return $errors;
    }
}
