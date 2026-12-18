<?php

namespace modules\meridian\controllers;

use Craft;
use craft\helpers\Db;
use craft\helpers\StringHelper;
use craft\web\Controller;
use yii\web\Response;

/**
 * Handles front-end Contact, Consultation, and Career Application enquiries.
 */
class EnquiryController extends Controller
{
    protected array|bool|int $allowAnonymous = ['submit'];

    public function actionSubmit(): ?Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $isAjax = $request->getAcceptsJson() || $request->getIsAjax();

        // 1. Honeypot check
        $honeypot = trim((string) $request->getBodyParam('website_url', ''));
        if ($honeypot !== '') {
            return $this->respondSuccess($isAjax, 'Thank you. Your enquiry has been received.', 0);
        }

        // 2. Time-gate spam check (at least 2 seconds between render and submit)
        $renderedAt = (int) $request->getBodyParam('_formRenderedAt', 0);
        if ($renderedAt > 0 && (time() - $renderedAt) < 2) {
            return $this->respondError($isAjax, ['general' => 'Please take a moment before submitting the form.'], 422);
        }

        // 3. Rate limiting per hashed IP
        $ip = $request->getUserIP() ?: 'unknown';
        $ipHash = hash('sha256', $ip . Craft::$app->getConfig()->getGeneral()->securityKey);
        $cacheKey = 'meridian_enquiry_rate_' . substr($ipHash, 0, 24);
        $cache = Craft::$app->getCache();
        $attempts = (int) ($cache->get($cacheKey) ?: 0);
        if ($attempts >= 8) {
            return $this->respondError($isAjax, ['general' => 'Too many enquiries submitted recently. Please try again shortly.'], 429);
        }

        // 4. Extract and sanitize inputs
        $allowedTypes = ['contact', 'consultation', 'career'];
        $enquiryType = trim((string) $request->getBodyParam('enquiryType', 'contact'));
        if (!in_array($enquiryType, $allowedTypes, true)) {
            $enquiryType = 'contact';
        }

        $fullName = trim(strip_tags((string) $request->getBodyParam('fullName', '')));
        $email = trim((string) $request->getBodyParam('email', ''));
        $phone = trim(strip_tags((string) $request->getBodyParam('phone', '')));
        $company = trim(strip_tags((string) $request->getBodyParam('company', '')));
        $practiceArea = trim(strip_tags((string) $request->getBodyParam('practiceArea', '')));
        $positionTitle = trim(strip_tags((string) $request->getBodyParam('positionTitle', '')));
        $preferredOffice = trim(strip_tags((string) $request->getBodyParam('preferredOffice', '')));
        $preferredDate = trim(strip_tags((string) $request->getBodyParam('preferredDate', '')));
        $subject = trim(strip_tags((string) $request->getBodyParam('subject', '')));
        $message = trim(strip_tags((string) $request->getBodyParam('message', '')));
        $consentAccepted = (bool) $request->getBodyParam('consentAccepted', false);

        // 5. Server-side validation
        $errors = [];

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
            $errors['fullName'] = 'Please enter your full name (2–120 characters).';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $errors['email'] = 'Please enter a valid business or personal email address.';
        }

        if ($phone !== '' && mb_strlen($phone) > 40) {
            $errors['phone'] = 'Phone number must be 40 characters or fewer.';
        }

        if ($enquiryType === 'consultation' && $practiceArea === '') {
            $errors['practiceArea'] = 'Please select a practice area for your consultation.';
        }

        if ($message === '' || mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
            $errors['message'] = 'Please provide details of your enquiry (at least 10 characters).';
        }

        if (!$consentAccepted) {
            $errors['consentAccepted'] = 'Please confirm you agree to our Privacy Policy so we may process your enquiry.';
        }

        if (!empty($errors)) {
            if (!$isAjax) {
                Craft::$app->getSession()->setFlash('enquiryErrors', $errors);
                Craft::$app->getSession()->setFlash('enquiryOld', [
                    'enquiryType' => $enquiryType,
                    'fullName' => $fullName,
                    'email' => $email,
                    'phone' => $phone,
                    'company' => $company,
                    'practiceArea' => $practiceArea,
                    'positionTitle' => $positionTitle,
                    'preferredOffice' => $preferredOffice,
                    'preferredDate' => $preferredDate,
                    'subject' => $subject,
                    'message' => $message,
                ]);
            }
            return $this->respondError($isAjax, $errors, 422);
        }

        // 6. Persist to PostgreSQL
        $now = Db::prepareDateForDb(new \DateTime());
        $uid = StringHelper::UUID();

        Craft::$app->getDb()->createCommand()->insert('{{%meridian_enquiries}}', [
            'enquiryType' => $enquiryType,
            'fullName' => $fullName,
            'email' => $email,
            'phone' => $phone ?: null,
            'company' => $company ?: null,
            'practiceArea' => $practiceArea ?: null,
            'positionTitle' => $positionTitle ?: null,
            'preferredOffice' => $preferredOffice ?: null,
            'preferredDate' => $preferredDate ?: null,
            'subject' => $subject ?: null,
            'message' => $message,
            'consentAccepted' => true,
            'status' => 'new',
            'ipHash' => substr($ipHash, 0, 64),
            'userAgent' => mb_substr((string) $request->getUserAgent(), 0, 255),
            'dateCreated' => $now,
            'dateUpdated' => $now,
            'uid' => $uid,
        ])->execute();

        $enquiryId = (int) Craft::$app->getDb()->getLastInsertID();
        $cache->set($cacheKey, $attempts + 1, 600);

        // 7. Best-effort email notification (does not block DB persistence if dev SMTP is unconfigured)
        try {
            $toEmail = Craft::$app->getSystemSettings()->getSettings('email')['fromEmail'] ?? null;
            if ($toEmail) {
                Craft::$app->getMailer()
                    ->compose()
                    ->setTo($toEmail)
                    ->setSubject(sprintf('[Meridian %s] %s', ucfirst($enquiryType), $fullName))
                    ->setTextBody(sprintf(
                        "New %s enquiry from %s (%s)\nCompany: %s\nPractice Area: %s\nOffice: %s\n\n%s",
                        $enquiryType,
                        $fullName,
                        $email,
                        $company ?: 'N/A',
                        $practiceArea ?: 'N/A',
                        $preferredOffice ?: 'N/A',
                        $message
                    ))
                    ->send();
            }
        } catch (\Throwable $e) {
            Craft::warning('Enquiry notification email skipped: ' . $e->getMessage(), __METHOD__);
        }

        $successMessage = match ($enquiryType) {
            'consultation' => 'Thank you. Your consultation request has been received by our client intake team, who will respond within one business day.',
            'career' => 'Thank you for your application. Our Talent & Recruitment team will review your submission and be in touch.',
            default => 'Thank you for contacting Meridian Legal & Consulting. A member of our team will respond promptly.',
        };

        return $this->respondSuccess($isAjax, $successMessage, $enquiryId);
    }

    private function respondSuccess(bool $isAjax, string $message, int $enquiryId): Response
    {
        if ($isAjax) {
            return $this->asJson([
                'success' => true,
                'message' => $message,
                'enquiryId' => $enquiryId,
            ]);
        }

        Craft::$app->getSession()->setFlash('enquirySuccess', $message);
        return $this->redirectToPostedUrl();
    }

    private function respondError(bool $isAjax, array $errors, int $statusCode): Response
    {
        if ($isAjax) {
            Craft::$app->getResponse()->setStatusCode($statusCode);
            return $this->asJson([
                'success' => false,
                'errors' => $errors,
            ]);
        }

        return $this->redirectToPostedUrl();
    }
}
