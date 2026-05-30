<?php
declare(strict_types=1);

namespace TonBooks\Core;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailerException;
use RuntimeException;

/**
 * Adapter PHPMailer para envio de e-mails transacionais.
 * Lê todas as configurações do .env (MAIL_*).
 */
final class Mailer
{
    private function createMailer(): PHPMailer
    {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host        = $_ENV['MAIL_HOST'] ?? 'localhost';
        $mail->SMTPAuth    = true;
        $mail->Username    = $_ENV['MAIL_USERNAME'] ?? '';
        $mail->Password    = $_ENV['MAIL_PASSWORD'] ?? '';
        $mail->SMTPSecure  = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port        = (int) ($_ENV['MAIL_PORT'] ?? 587);
        $mail->CharSet     = 'UTF-8';
        $mail->isHTML(true);

        $mail->setFrom(
            $_ENV['MAIL_FROM'] ?? 'noreply@tonbooks.dev',
            $_ENV['MAIL_FROM_NAME'] ?? 'TonBooks'
        );

        return $mail;
    }

    /**
     * Envia e-mail de entrega de ebooks com links de download.
     *
     * @param string $to E-mail do comprador
     * @param array<array{title: string, url: string}> $links Links de download
     * @param string $txHash Hash da transação TON
     * @param string $explorerUrl URL do explorer para a transação
     * @param string $orderRef Referência do pedido (ex: ORD-00001)
     */
    public function sendOrderDelivery(
        string $to,
        array  $links,
        string $txHash,
        string $explorerUrl,
        string $orderRef
    ): void {
        try {
            $mail = $this->createMailer();
            $mail->addAddress($to);
            $mail->Subject = "Seus ebooks — {$orderRef} — TonBooks";

            $linksHtml = '';
            foreach ($links as $link) {
                $linksHtml .= sprintf(
                    '<div style="margin:16px 0;padding:16px;background:#0a1628;border-radius:8px;border:1px solid #1a3a5c;">'
                    . '<p style="margin:0 0 8px;font-weight:600;color:#e2e8f0;">%s</p>'
                    . '<a href="%s" style="color:#0088cc;text-decoration:none;font-size:14px;">⬇ Baixar ebook</a>'
                    . '</div>',
                    htmlspecialchars($link['title']),
                    htmlspecialchars($link['url'])
                );
            }

            $mail->Body = <<<HTML
            <!DOCTYPE html>
            <html lang="pt-BR">
            <head><meta charset="UTF-8"></head>
            <body style="font-family:'Segoe UI',Arial,sans-serif;background:#060d1f;color:#e2e8f0;padding:32px;">
              <div style="max-width:600px;margin:0 auto;">
                <div style="text-align:center;margin-bottom:32px;">
                  <h1 style="color:#0088cc;font-size:28px;margin:0;">TonBooks</h1>
                  <p style="color:#94a3b8;margin:8px 0 0;">Pagamento confirmado com sucesso!</p>
                </div>
                <div style="background:#0d1f3c;border-radius:12px;padding:24px;margin-bottom:24px;">
                  <h2 style="color:#e2e8f0;margin-top:0;">Seus ebooks estão prontos!</h2>
                  <p style="color:#94a3b8;">Seus links de download são válidos por 48 horas.</p>
                  {$linksHtml}
                </div>
                <div style="background:#0a1628;border-radius:8px;padding:16px;font-size:13px;color:#64748b;">
                  <p style="margin:0 0 4px;">Pedido: <strong style="color:#94a3b8;">{$orderRef}</strong></p>
                  <p style="margin:0 0 4px;">Transação: <a href="{$explorerUrl}" style="color:#0088cc;">{$txHash}</a></p>
                  <p style="margin:0;color:#475569;">Acesse sua biblioteca a qualquer momento em <a href="/biblioteca" style="color:#0088cc;">TonBooks</a>.</p>
                </div>
              </div>
            </body>
            </html>
            HTML;

            $mail->AltBody = "Seu pedido {$orderRef} foi confirmado. Acesse seus links de download no e-mail HTML.";

            $mail->send();
        } catch (MailerException $e) {
            throw new RuntimeException('Falha ao enviar e-mail: ' . $e->getMessage(), 0, $e);
        }
    }
}
