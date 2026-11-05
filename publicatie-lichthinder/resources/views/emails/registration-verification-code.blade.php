<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bevestig je e-mailadres</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f6f8; color: #233044; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f3f6f8;">
        <tr>
            <td align="center" style="padding: 40px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px;">
                    <tr>
                        <td style="padding: 0 0 18px; color: #526174; font-size: 13px; font-weight: bold; letter-spacing: 1.5px; text-align: center; text-transform: uppercase;">
                            {{ config('app.name') }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 36px 40px; background-color: #ffffff; border: 1px solid #e4e9ee; border-radius: 12px;">
                            <p style="margin: 0 0 12px; color: #16845b; font-size: 13px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase;">
                                Nog één stap
                            </p>
                            <h1 style="margin: 0 0 20px; color: #17283e; font-size: 28px; line-height: 1.25;">
                                Bevestig je e-mailadres
                            </h1>
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.7;">
                                Beste {{ $firstName }},
                            </p>
                            <p style="margin: 0 0 24px; color: #526174; font-size: 15px; line-height: 1.7;">
                                Gebruik deze code om je e-mailadres te bevestigen en je registratie af te ronden:
                            </p>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 auto 24px;">
                                <tr>
                                    <td style="padding: 16px 28px; background-color: #f0f8f4; border: 1px solid #d5ecdf; border-radius: 8px; color: #176b4a; font-size: 32px; font-weight: bold; letter-spacing: 8px; text-align: center;">
                                        {{ $code }}
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0 0 24px; color: #526174; font-size: 14px; line-height: 1.7; text-align: center;">
                                De code is 10 minuten geldig. Heb je deze registratie niet aangevraagd? Dan kun je deze e-mail negeren.
                            </p>
                            <p style="margin: 0; color: #526174; font-size: 15px; line-height: 1.7;">
                                Met vriendelijke groet,<br>
                                <strong style="color: #233044;">{{ config('app.name') }}</strong>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
