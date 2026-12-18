<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    public const TYPES = [
        'payment_receipt'  => 'Payment receipt',
        'fee_reminder'     => 'Fee reminder',
        'absence_alert'    => 'Absence alert',
        'support_joined'   => 'Support group: joined',
        'support_progress' => 'Support group: progress note',
        'transport_dropped' => 'School bus: dropped off', 'transport_boarded' => 'School bus: boarded', 'transport_delay' => 'School bus: running late',
        'transport_cancelled' => 'School bus: cancelled', 'transport_decision' => 'School bus: application decision',
        'report_ready'     => 'Report cards ready',
    ];

    public const CHANNELS = [
        'sms'   => 'SMS',
        'email' => 'Email',
    ];

    /** The placeholders each message type can use, as {name} */
    public const PLACEHOLDERS = [
        'payment_receipt'  => ['school', 'parent', 'learner', 'class', 'amount', 'receipt', 'date', 'method', 'balance'],
        'fee_reminder'     => ['school', 'parent', 'learner', 'class', 'balance', 'due', 'pay_how', 'paybill', 'account'],
        'absence_alert'    => ['school', 'parent', 'learner', 'class', 'date'],
        'support_joined'   => ['school', 'parent', 'learner', 'class', 'subject', 'topic', 'teacher', 'schedule', 'group'],
        'support_progress' => ['school', 'parent', 'learner', 'class', 'subject', 'topic', 'teacher', 'outcome', 'attendance', 'note', 'group'],
        ...\App\Support\Transport\TransportNotices::PLACEHOLDERS,
        'report_ready'     => ['school', 'parent', 'learners', 'term', 'year', 'link'],
    ];

    protected $fillable = ['type', 'channel', 'subject', 'body', 'enabled'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    /**
     * The template for a message, created from the defaults the first time it is needed.
     */
    public static function forSend(string $type, string $channel): self
    {
        return static::firstOrCreate(
            ['type' => $type, 'channel' => $channel],
            static::defaults($type, $channel) + ['enabled' => true]
        );
    }

    /**
     * Make sure every template exists (used by the editor).
     */
    public static function ensureAll(): void
    {
        foreach (array_keys(self::TYPES) as $type) {
            foreach (array_keys(self::CHANNELS) as $channel) {
                static::forSend($type, $channel);
            }
        }
    }

    public static function defaults(string $type, string $channel): array
    {
        $text = [
            'payment_receipt' => [
                'sms' => [
                    'subject' => null,
                    'body'    => '{school}: Received KES {amount} for {learner} on {date}. Receipt {receipt}. Balance KES {balance}. Thank you.',
                ],
                'email' => [
                    'subject' => 'Payment receipt {receipt} for {learner}',
                    'body'    => "Dear {parent},\n\nWe have received your payment of KES {amount} for {learner} ({class}) on {date} by {method}.\n\nReceipt number: {receipt}\nBalance remaining: KES {balance}\n\nThank you for your payment.\n\n{school}",
                ],
            ],
            'fee_reminder' => [
                'sms' => [
                    'subject' => null,
                    'body'    => '{school}: Fee balance for {learner} is KES {balance}, {due}. {pay_how} Please ignore if already paid.',
                ],
                'email' => [
                    'subject' => 'Fee balance for {learner}',
                    'body'    => "Dear {parent},\n\nThis is a friendly reminder that {learner} ({class}) has a fee balance of KES {balance}, {due}.\n\n{pay_how}\n\nIf you have already paid, please ignore this message and accept our thanks.\n\n{school}",
                ],
            ],
            'absence_alert' => [
                'sms' => [
                    'subject' => null,
                    'body'    => '{school}: {learner} ({class}) was marked absent on {date}. If you have not yet told the school why, please contact us.',
                ],
                'email' => [
                    'subject' => '{learner} was absent on {date}',
                    'body'    => "Dear {parent},\n\n{learner} ({class}) was marked absent on {date}.\n\nIf you have not yet told the school the reason, please contact us.\n\n{school}",
                ],
            ],
            'support_joined' => [
                'sms' => [
                    'subject' => null,
                    'body'    => '{school}: {learner} is joining a small {subject} support group ({topic}) with {teacher}. {schedule} It is extra help to build confidence. Please contact the school with any questions.',
                ],
                'email' => [
                    'subject' => '{learner} is joining a support group for {subject}',
                    'body'    => "Dear {parent},\n\nTo help {learner} ({class}) feel confident in {subject}, we are placing {learner} in a small support group for {topic}. The group is led by {teacher}.\n\n{schedule}\n\nThis is extra help alongside normal lessons, in a small group where learners get more attention.\n\nYou can help by asking {learner} to explain what was covered in the group, and by encouraging them to attend every session.\n\nIf you have any questions, please contact {teacher} or the school office.\n\n{school}",
                ],
            ],
            'support_progress' => [
                'sms' => [
                    'subject' => null,
                    'body'    => "{school}: {learner}'s {subject} support group ({topic}) has finished. {learner} {outcome}. {attendance}",
                ],
                'email' => [
                    'subject' => 'Progress update: {learner}, {subject} support group',
                    'body'    => "Dear {parent},\n\n{learner}'s support group for {subject} ({topic}) has now finished.\n\n{learner} {outcome}. {attendance}\n\n{note}\n\nIf you would like to talk about how to help {learner} at home, please contact {teacher}.\n\n{school}",
                ],
            ],
        ];

        return $text[$type][$channel] ?? \App\Support\Transport\TransportNotices::defaults($type, $channel) ?? ['subject' => null, 'body' => ''];
        $text['report_ready'] = [
            'sms' => [
                'subject' => null,
                'body'    => '{school}: Term {term} {year} report cards for {learners} are now ready. Log in to the parent portal to view and print: {link}',
            ],
            'email' => [
                'subject' => 'Term {term} report card ready for {learners}',
                'body'    => "Dear {parent},\n\nThe Term {term}, {year} progress report for {learners} has been published.\n\nYou can view and print it from the parent portal:\n{link}\n\nIf you have trouble logging in, please contact the school office.\n\n{school}",
            ],
        ];
    }
}