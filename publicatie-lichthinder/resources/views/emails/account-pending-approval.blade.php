<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nieuw account wacht op goedkeuring</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f6f8; color: #233044; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f3f6f8;">
        <tr>
            <td align="center" style="padding: 40px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 600px;">
                    <tr>
                        <td style="padding: 0 0 18px; color: #526174; font-size: 13px; font-weight: bold; letter-spacing: 1.5px; text-align: center; text-transform: uppercase;">
                            {{ config('app.name') }} · Gebruikersbeheer
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 36px 40px; background-color: #ffffff; border: 1px solid #e4e9ee; border-radius: 12px;">
                            <p style="margin: 0 0 12px; color: #16845b; font-size: 13px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase;">
                                Nieuwe aanmelding
                            </p>
                            <h1 style="margin: 0 0 20px; color: #17283e; font-size: 26px; line-height: 1.3;">
                                Een account wacht op beoordeling
                            </h1>
                            <p style="margin: 0 0 24px; color: #526174; font-size: 15px; line-height: 1.7;">
                                Er is een nieuw account aangemaakt. Bekijk de gegevens en keur de aanvraag goed of af.
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 28px; background-color: #f7f9fb; border: 1px solid #e4e9ee; border-radius: 8px;">
                                <tr>
                                    <td style="padding: 18px;">
                                        <p style="margin: 0 0 12px; color: #526174; font-size: 12px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase;">
                                            Accountgegevens
                                        </p>
                                        <p style="margin: 0 0 8px; font-size: 14px; line-height: 1.6;">
                                            <strong>Naam:</strong> {{ $user->name }}
                                        </p>
                                        <p style="margin: 0 0 8px; font-size: 14px; line-height: 1.6;">
                                            <strong>E-mailadres:</strong> {{ $user->email }}
                                        </p>
                                        <p style="margin: 0; font-size: 14px; line-height: 1.6;">
                                            <strong>Aangemaakt op:</strong> {{ $user->created_at?->format('d-m-Y H:i') }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="padding-right: 10px;">
                                        <a href="{{ $approveUrl }}" style="display: inline-block; padding: 13px 22px; background-color: #16845b; border-radius: 7px; color: #ffffff; font-size: 14px; font-weight: bold; text-decoration: none;">
                                            Goedkeuren
                                        </a>
                                    </td>
                                    <td>
                                        <a href="{{ $rejectUrl }}" style="display: inline-block; padding: 13px 22px; background-color: #ffffff; border: 1px solid #d5dce3; border-radius: 7px; color: #a33131; font-size: 14px; font-weight: bold; text-decoration: none;">
                                            Afkeuren
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 24px 0 0; color: #7a8795; font-size: 12px; line-height: 1.6;">
                                Je moet zijn ingelogd als beheerder om een beslissing te bevestigen. De links zijn 7 dagen geldig.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
