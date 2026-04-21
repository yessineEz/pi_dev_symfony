<?php

namespace App\Service;

use App\Entity\Utilisateur;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private string $mailerFrom,
    ) {
    }

    /**
     * Send email verification link after registration.
     */
    public function sendVerificationEmail(Utilisateur $user): void
    {
        $token = $user->getEmailVerificationToken();
        $verifyUrl = $this->urlGenerator->generate('app_verify_email', [
            'token' => $token,
        ], UrlGeneratorInterface::ABSOLUTE_URL);

        $html = $this->buildEmailTemplate(
            'Vérification de votre email',
            $user->getPrenom(),
            'Merci de vous être inscrit sur <strong>Smmart Hire</strong>. Pour activer votre compte, veuillez confirmer votre adresse email en cliquant sur le bouton ci-dessous.',
            $verifyUrl,
            'Vérifier mon email',
            'Si vous n\'avez pas créé de compte, ignorez cet email.'
        );

        $email = (new Email())
            ->from($this->mailerFrom)
            ->to($user->getEmail())
            ->subject('Smmart Hire - Vérifiez votre adresse email')
            ->html($html);

        $this->mailer->send($email);
    }

    /**
     * Send registration one-time code before creating the account.
     */
    public function sendRegistrationCode(string $emailAddress, string $firstName, string $code): void
    {
        $formattedCode = implode(' ', str_split($code, 3));

        $html = $this->buildEmailTemplate(
            'Vérification de création de compte',
            $firstName,
            'Utilisez ce code pour terminer la création de votre compte <strong>Smmart Hire</strong> :',
            null,
            null,
            'Ce code expire dans 10 minutes. Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet email.',
            '<div style="text-align:center;margin:24px 0;">
                <div style="display:inline-block;background:#1e293b;border:2px solid #3b82f6;border-radius:12px;padding:16px 32px;letter-spacing:12px;font-size:32px;font-weight:700;color:#60a5fa;font-family:\'Courier New\',monospace;">' . $code . '</div>
            </div>'
        );

        $email = (new Email())
            ->from($this->mailerFrom)
            ->to($emailAddress)
            ->subject('Smmart Hire - Code de validation : ' . $formattedCode)
            ->html($html);

        $this->mailer->send($email);
    }

    /**
     * Send 2FA code email after login.
     */
    public function sendTwoFactorCode(Utilisateur $user, string $code): void
    {
        $formattedCode = implode(' ', str_split($code, 3));

        $html = $this->buildEmailTemplate(
            'Code de vérification',
            $user->getPrenom(),
            'Votre code de vérification pour vous connecter à <strong>Smmart Hire</strong> est :',
            null,
            null,
            'Ce code expire dans 5 minutes. Si vous n\'avez pas tenté de vous connecter, changez immédiatement votre mot de passe.',
            '<div style="text-align:center;margin:24px 0;">
                <div style="display:inline-block;background:#1e293b;border:2px solid #3b82f6;border-radius:12px;padding:16px 32px;letter-spacing:12px;font-size:32px;font-weight:700;color:#60a5fa;font-family:\'Courier New\',monospace;">' . $code . '</div>
            </div>'
        );

        $email = (new Email())
            ->from($this->mailerFrom)
            ->to($user->getEmail())
            ->subject('Smmart Hire - Votre code de vérification : ' . $formattedCode)
            ->html($html);

        $this->mailer->send($email);
    }

    /**
     * Build a consistent HTML email template.
     */
    private function buildEmailTemplate(
        string $title,
        string $userName,
        string $message,
        ?string $buttonUrl = null,
        ?string $buttonText = null,
        ?string $footer = null,
        ?string $extraHtml = null,
    ): string {
        $buttonBlock = '';
        if ($buttonUrl && $buttonText) {
            $buttonBlock = '
            <div style="text-align:center;margin:28px 0;">
                <a href="' . $buttonUrl . '" style="display:inline-block;background:linear-gradient(135deg,#3b82f6,#2563eb);color:#ffffff;text-decoration:none;padding:14px 36px;border-radius:8px;font-weight:600;font-size:16px;">' . $buttonText . '</a>
            </div>';
        }

        $footerBlock = '';
        if ($footer) {
            $footerBlock = '<p style="font-size:13px;color:#94a3b8;margin-top:24px;padding-top:16px;border-top:1px solid #334155;">' . $footer . '</p>';
        }

        return '
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background-color:#0f172a;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;">
    <div style="max-width:520px;margin:40px auto;background:#1e293b;border-radius:16px;border:1px solid #334155;overflow:hidden;">
        <!-- Header -->
        <div style="background:linear-gradient(135deg,#1e40af,#3b82f6);padding:28px;text-align:center;">
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;">🔒 ' . $title . '</h1>
        </div>
        <!-- Body -->
        <div style="padding:32px;">
            <p style="color:#e2e8f0;font-size:15px;line-height:1.6;margin:0 0 8px;">
                Bonjour <strong>' . htmlspecialchars($userName) . '</strong>,
            </p>
            <p style="color:#cbd5e1;font-size:15px;line-height:1.6;margin:0 0 16px;">
                ' . $message . '
            </p>
            ' . ($extraHtml ?? '') . '
            ' . $buttonBlock . '
            ' . $footerBlock . '
        </div>
        <!-- Footer -->
        <div style="background:#0f172a;padding:16px 32px;text-align:center;">
            <p style="margin:0;color:#64748b;font-size:12px;">© ' . date('Y') . ' Smmart Hire — Tous droits réservés</p>
        </div>
    </div>
</body>
</html>';
    }
}
