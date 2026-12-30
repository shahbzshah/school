<?php

namespace App\Services\Messaging;

class MessageTemplates
{
    public const KEYS = [
        'fee_reminder',
        'receipt',
        'absent_alert',
        'report_ready',
        'term_opening',
    ];

    public static function keys(): array
    {
        return self::KEYS;
    }

    public static function labels(): array
    {
        return [
            'fee_reminder' => 'Fee reminder',
            'receipt' => 'Payment receipt',
            'absent_alert' => 'Absent alert',
            'report_ready' => 'Report ready',
            'term_opening' => 'Term opening',
        ];
    }

    public static function defaults(): array
    {
        return [
            'fee_reminder' => [
                'subject' => 'Fee reminder',
                'body' => 'Dear parent, fee balance for [student_name] is KES [balance]. Please pay by [due_date]. Thank you. - [school_name]',
                'variables' => ['student_name', 'balance', 'due_date', 'school_name'],
            ],
            'receipt' => [
                'subject' => 'Payment receipt',
                'body' => 'Payment received. Receipt [receipt]. Amount KES [amount]. Student [student_name] ([admission_no]). Balance KES [balance]. - [school_name]',
                'variables' => ['receipt', 'amount', 'student_name', 'admission_no', 'balance', 'school_name'],
            ],
            'absent_alert' => [
                'subject' => 'Absent alert',
                'body' => 'Dear parent, [student_name] was absent on [date]. Please contact the school. - [school_name]',
                'variables' => ['student_name', 'date', 'school_name'],
            ],
            'report_ready' => [
                'subject' => 'Report ready',
                'body' => 'Dear parent, the [term] report for [student_name] is ready. [report] - [school_name]',
                'variables' => ['student_name', 'term', 'report', 'school_name'],
            ],
            'term_opening' => [
                'subject' => 'Term opening',
                'body' => 'Dear parent, term [term] opens on [date]. [note] - [school_name]',
                'variables' => ['term', 'date', 'note', 'school_name'],
            ],
        ];
    }

    public static function body(string $key): string
    {
        return self::defaults()[$key]['body'] ?? '';
    }

    public static function subject(string $key): string
    {
        return self::defaults()[$key]['subject'] ?? ucfirst(str_replace('_', ' ', $key));
    }
}
