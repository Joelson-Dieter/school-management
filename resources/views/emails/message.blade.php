<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin: 0; padding: 0; background: #f4f7fb; font-family: Arial, Helvetica, sans-serif; color: #0f1b2d;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table width="600" cellpadding="0" cellspacing="0" role="presentation"
                       style="max-width: 600px; width: 100%; background: #ffffff; border: 1px solid #dde4ec; border-radius: 12px; overflow: hidden;">
                    <tr>
                        <td style="background: #043f77; color: #ffffff; padding: 20px 28px; font-size: 18px; font-weight: bold;">
                            {{ $school }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 28px; font-size: 15px; line-height: 1.65; color: #0f1b2d;">
                            {!! nl2br(e($bodyText)) !!}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 16px 28px; border-top: 1px solid #dde4ec; font-size: 12px; color: #5b6b7e;">
                            This message was sent by {{ $school }}. You can change how we contact you from the parent portal, under Notifications.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>