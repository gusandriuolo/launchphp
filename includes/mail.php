<?php
// ============================================================
// mail.php — Envío de emails via SMTP
// ============================================================
// Implementación sin dependencias externas.
// Para producción con volumen alto, reemplazar por PHPMailer o Resend API.
// ============================================================

/**
 * Enviar un email usando la función mail() de PHP o SMTP simple.
 *
 * @param string $para      Email del destinatario
 * @param string $nombre    Nombre del destinatario
 * @param string $asunto    Asunto del email
 * @param string $cuerpo_html Contenido HTML del email
 * @return bool
 */
function enviar_mail(string $para, string $nombre, string $asunto, string $cuerpo_html): bool
{
    $de        = config_valor('mail_from');
    $de_nombre = config_valor('mail_from_nombre', APP_NOMBRE);

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: =?UTF-8?B?" . base64_encode($de_nombre) . "?= <{$de}>\r\n";
    $headers .= "Reply-To: {$de}\r\n";
    $headers .= "X-Mailer: LaunchPHP\r\n";

    $para_header = "=?UTF-8?B?" . base64_encode($nombre) . "?= <{$para}>";

    $ok = @mail($para_header, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo_html, $headers);

    if (!$ok) {
        error_log("[LaunchPHP] Error enviando mail a {$para}: {$asunto}");
    }

    return $ok;
}

// ── Templates de email ────────────────────────────────────────

/**
 * Wrapper que aplica el layout base a cualquier cuerpo de email.
 */
function mail_layout(string $contenido): string
{
    $app = APP_NOMBRE;
    $url = BASE_URL;
    return <<<HTML
    <!DOCTYPE html>
    <html lang="es">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>{$app}</title>
    </head>
    <body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif">
      <table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:40px 20px">
        <tr><td align="center">
          <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08)">
            <tr>
              <td style="background:#0f172a;padding:24px 32px;text-align:center">
                <span style="color:#ffffff;font-size:20px;font-weight:700;letter-spacing:-.5px">{$app}</span>
              </td>
            </tr>
            <tr>
              <td style="padding:32px">
                {$contenido}
              </td>
            </tr>
            <tr>
              <td style="padding:16px 32px;border-top:1px solid #e2e8f0;text-align:center">
                <p style="margin:0;color:#94a3b8;font-size:12px">&copy; {$app} · <a href="{$url}" style="color:#6366f1;text-decoration:none">{$url}</a></p>
              </td>
            </tr>
          </table>
        </td></tr>
      </table>
    </body>
    </html>
    HTML;
}

/**
 * Email de verificación de cuenta.
 */
function mail_verificacion(string $nombre, string $token): string
{
    $link = BASE_URL . '/verificar.php?token=' . $token;
    $app  = APP_NOMBRE;
    return mail_layout(<<<HTML
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px">Verificá tu cuenta</h2>
      <p style="margin:0 0 24px;color:#475569;font-size:15px;line-height:1.6">
        Hola <strong>{$nombre}</strong>, gracias por registrarte en {$app}.<br>
        Hacé clic en el botón para activar tu cuenta:
      </p>
      <div style="text-align:center;margin:0 0 24px">
        <a href="{$link}" style="display:inline-block;background:#6366f1;color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:8px;font-weight:600;font-size:15px">
          Verificar cuenta
        </a>
      </div>
      <p style="margin:0;color:#94a3b8;font-size:13px;text-align:center">
        Este link expira en 24 horas. Si no te registraste, ignorá este email.
      </p>
    HTML);
}

/**
 * Email de recuperación de contraseña.
 */
function mail_recuperacion(string $nombre, string $token): string
{
    $link = BASE_URL . '/restablecer.php?token=' . $token;
    return mail_layout(<<<HTML
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px">Recuperar contraseña</h2>
      <p style="margin:0 0 24px;color:#475569;font-size:15px;line-height:1.6">
        Hola <strong>{$nombre}</strong>, recibimos una solicitud para restablecer tu contraseña.
      </p>
      <div style="text-align:center;margin:0 0 24px">
        <a href="{$link}" style="display:inline-block;background:#6366f1;color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:8px;font-weight:600;font-size:15px">
          Restablecer contraseña
        </a>
      </div>
      <p style="margin:0;color:#94a3b8;font-size:13px;text-align:center">
        Este link expira en 2 horas. Si no solicitaste esto, ignorá este email.
      </p>
    HTML);
}
