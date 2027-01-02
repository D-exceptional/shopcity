<?php

declare(strict_types=1);

namespace App\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use App\Core\Config;
use App\Core\LogManager;
use App\Models\Mail;
use App\Models\Notification;

class MailManager
{
    protected array $smtpConfig = [];

    public function __construct(
        protected Config $config,
        protected LogManager $logger,
        protected Mail $mailModel,
        protected Notification $notificationModel
    ) {
        $this->smtpConfig = $this->config->get('mail');

        date_default_timezone_set('Africa/Lagos');
    }

    // =====================================================
    // BUILD MAILER INSTANCE
    // =====================================================
    private function buildMailer(): PHPMailer
    {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->SMTPDebug  = 0;
        $mail->Host       = $this->smtpConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $this->smtpConfig['username'];
        $mail->Password   = $this->smtpConfig['password'];
        $mail->SMTPSecure = $this->smtpConfig['secure'];
        $mail->Port       = $this->smtpConfig['port'];

        // From headers
        $mail->setFrom(
            $this->smtpConfig['fromEmail'],
            $this->smtpConfig['fromName']
        );

        // Content settings
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        return $mail;
    }

    // =====================================================
    // LOAD MAIL TEMPLATE
    // =====================================================
    private function loadTemplate(
        string $message
    ): string {

        $templatePath = dirname(__DIR__, 2)
            . "/resources/templates/mail.php";

        if (!file_exists($templatePath)) {
            throw new \RuntimeException(
                'Mail template not found'
            );
        }

        $emailBody = file_get_contents($templatePath);

        return str_replace(
            '{{message}}',
            $message,
            $emailBody
        );
    }

    // =====================================================
    // SEND SIMPLE MAIL
    // =====================================================
    public function sendSimpleMail(
        string $subject,
        string $email,
        string $message
    ): array {

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $this->logger
                ->channel('mail')
                ->error('Invalid email address', [
                    'code' => 'INVALID_EMAIL',
                    'context' => ['email' => $email],
                ]);

            throw new \RuntimeException(
                "Invalid email address: {$email}"
            );
        }

        try {

            $mail = $this->buildMailer();

            $mail->addAddress($email);

            $mail->Subject = $subject;
            $mail->Body    = $this->loadTemplate($message);

            $mail->send();

            $response = $this->report(
                true,
                'Email sent successfully',
                'MAIL_SENT',
                ['email' => $email]
            );

            $this->logger
                ->channel('mail')
                ->info($response['message'], [
                    'code' => $response['code'],
                    'context' => $response['context'],
                ]);

            return $response;

        } catch (Exception $e) {

            $this->logger
                ->channel('mail')
                ->error($e->getMessage(), [
                    'code' => 'SMTP_ERROR',
                    'context' => ['email' => $email],
                ]);

            // Allow QueueWorker to handle retry/failure
            throw $e;

        } catch (\Throwable $e) {

            $this->logger
                ->channel('mail')
                ->error($e->getMessage(), [
                    'code' => 'SYSTEM_ERROR',
                    'context' => ['email' => $email],
                ]);

            // Allow QueueWorker to handle retry/failure
            throw $e;
        }
    }

    // =====================================================
    // SEND ADVANCED MAIL
    // =====================================================
    public function sendAdvancedMail(
        array $payload,
        bool $hasAttachment = false
    ): array {

        try {

            $mail = $this->buildMailer();

            $mail->addAddress(
                $payload['mail_receiver']
            );

            // Attachments
            if (
                $hasAttachment
                && isset($payload['filePath'])
                && file_exists($payload['filePath'])
            ) {

                $mail->addAttachment(
                    $payload['filePath']
                );
            }

            $mail->Subject = $payload['mail_subject'];
            $mail->Body    = $payload['mail_message'];

            $mail->send();

            $response = $this->report(
                true,
                'Advanced mail sent successfully',
                'MAIL_SENT',
                [
                    'email' => $payload['mail_receiver']
                ]
            );

            $this->logger
                ->channel('mail')
                ->error($response['message'], [
                    'code' => $response['code'],
                    'context' => $response['context'],
                ]);

            return $response;

        } catch (Exception $e) {

            $this->logger
                ->channel('mail')
                ->error($e->getMessage(), [
                    'code' => 'SMTP_ERROR',
                    'context' => ['email' => $payload['mail_receiver']],
                ]);

            // Allow QueueWorker to handle retry/failure
            throw $e;

        } catch (\Throwable $e) {

            $this->logger
                ->channel('mail')
                ->error($e->getMessage(), [
                    'code' => 'SYSTEM_ERROR',
                    'context' => ['email' => $payload['mail_receiver']],
                ]);

            // Allow QueueWorker to handle retry/failure
            throw $e;
        }
    }

    // =====================================================
    // SEND BULK MAIL
    // =====================================================
    public function sendBulkMail(
        array $recipients,
        bool $hasAttachment = false,
        string $type = 'Text'
    ): void {

        $errors = [];

        $successful = 0;

        if (count($recipients) === 0) {

            $this->logger
                ->channel('mail')
                ->info('No recipients found', [
                    'code' => 'NO_RECIPIENTS',
                    'context' => ['emails' => []],
                ]);

            throw new \RuntimeException(
                "No recipients found for this batch mailing process."
            );
        }

        $batches = array_chunk($recipients, 10);

        foreach ($batches as $index => $batch) {

            foreach ($batch as $payload) {

                // -----------------------------------------
                // SAVE MAIL RECORD
                // -----------------------------------------
                $mailCreated = $this->mailModel->createMail(
                    $payload['mail_type'],
                    $payload['mail_subject'],
                    $payload['mail_sender'],
                    $payload['mail_receiver'],
                    date('Y-m-d'),
                    date('H:i:s'),
                    $payload['mail_message'],
                    $payload['mail_filename'],
                    $payload['mail_extension']
                );

                if (!$mailCreated) {

                    $errors[] = [
                        'type'    => 'MAIL_RECORD_ERROR',
                        'email'   => $payload['mail_receiver'],
                        'message' => 'Failed to save mail record'
                    ];

                    continue;
                }

                // -----------------------------------------
                // SAVE NOTIFICATION
                // -----------------------------------------
                $notificationCreated =
                    $this->notificationModel->create(
                        'An incoming mail was received',
                        'New Message',
                        $payload['userId']
                    );

                if (!$notificationCreated) {

                    $errors[] = [
                        'type'    => 'NOTIFICATION_ERROR',
                        'email'   => $payload['mail_receiver'],
                        'message' => 'Failed to create notification'
                    ];

                    continue;
                }

                // -----------------------------------------
                // SEND MAIL
                // -----------------------------------------
                try {

                    $result = $type === 'Text' 
                        ? $this->sendSimpleMail(
                            $payload['mail_subject'],
                            $payload['mail_receiver'],
                            $payload['mail_message']
                        )
                        : $this->sendAdvancedMail(
                            $payload,
                            $hasAttachment
                        );

                    if ($result['success'] === true) {
                        $successful++;
                    }

                } catch (\Throwable $e) {

                    // MailManager has already logged the
                    // original error. We record it here so
                    // bulk processing can continue.
                    $errors[] = [
                        'type'    => 'MAIL_SEND_ERROR',
                        'email'   => $payload['mail_receiver'],
                        'message' => $e->getMessage()
                    ];

                    continue;
                }
            }

            // -----------------------------------------
            // PREVENT SMTP FLOODING
            // -----------------------------------------
            if ($index < count($batches) - 1) {
                sleep(2);
            }
        }

        // ---------------------------------------------
        // LOG BULK MAIL OPERATION RESULT
        // ---------------------------------------------
        $response = [
            'success' => empty($errors),

            'message' => empty($errors)
                ? 'All mails sent successfully'
                : 'Some mails failed to send',

            'summary' => [
                'total'      => count($recipients),
                'successful' => $successful,
                'failed'     => count($errors)
            ],

            'errors' => $errors
        ];

        $this->logger
            ->channel('mail')
            ->info($response['message'], [
                'success' => $response['success'],
                'summary' => $response['summary'],
                'errors' => $response['errors'],
            ]);
    }

    // =====================================================
    // STANDARDIZED RESPONSE FORMAT
    // =====================================================
    private function report(
        bool $success,
        string $message,
        string $code = 'OK',
        array $context = []
    ): array {

        return [
            'success' => $success,
            'message' => $message,
            'code'    => $code,
            'context' => $context
        ];
    }
}