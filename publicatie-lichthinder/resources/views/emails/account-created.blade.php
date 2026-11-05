<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Je registratie is ontvangen</title>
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
                                Bedankt voor je aanmelding
                            </p>
                            <h1 style="margin: 0 0 20px; color: #17283e; font-size: 28px; line-height: 1.25;">
                                Je e-mailadres is bevestigd
                            </h1>
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.7;">
                                Beste {{ $user->first_name }},
                            </p>
                            <p style="margin: 0 0 24px; color: #526174; font-size: 15px; line-height: 1.7;">
                                Bedankt voor je aanmelding. Je e-mailadres is bevestigd en je aanvraag is naar onze beheerders gestuurd. Je account is nog niet goedgekeurd; je kunt inloggen zodra een beheerder je aanvraag heeft beoordeeld.
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px; background-color: #f0f8f4; border: 1px solid #d5ecdf; border-radius: 8px;">
                                <tr>
                                    <td style="padding: 16px 18px;">
                                        <p style="margin: 0 0 5px; color: #176b4a; font-size: 14px; font-weight: bold;">
                                            Wat gebeurt er nu?
                                        </p>
                                        <p style="margin: 0; color: #3e5e50; font-size: 14px; line-height: 1.6;">
                                            We laten je per e-mail weten zodra je account is goedgekeurd. Daarna kun je inloggen.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0; color: #526174; font-size: 15px; line-height: 1.7;">
                                Met vriendelijke groet,<br>
                                <strong style="color: #233044;">{{ config('app.name') }}</strong>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px 12px 0; color: #7a8795; font-size: 12px; line-height: 1.6; text-align: center;">
                            Dit bericht is verzonden naar {{ $user->email }} omdat je je e-mailadres hebt bevestigd.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
