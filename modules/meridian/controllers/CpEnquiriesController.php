<?php

namespace modules\meridian\controllers;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use craft\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Control Panel controller for reviewing and managing client & candidate enquiries.
 */
class CpEnquiriesController extends Controller
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $this->requireCpRequest();
        $this->requirePermission('accessCp');
        return true;
    }

    public function actionIndex(): Response
    {
        $request = Craft::$app->getRequest();
        $status = $request->getQueryParam('status', 'all');
        $type = $request->getQueryParam('type', 'all');

        $query = (new Query())
            ->from('{{%meridian_enquiries}}')
            ->orderBy(['dateCreated' => SORT_DESC]);

        if (in_array($status, ['new', 'reviewed', 'archived'], true)) {
            $query->andWhere(['status' => $status]);
        }

        if (in_array($type, ['contact', 'consultation', 'career'], true)) {
            $query->andWhere(['enquiryType' => $type]);
        }

        $enquiries = $query->limit(100)->all();

        $counts = [
            'all' => (int) (new Query())->from('{{%meridian_enquiries}}')->count(),
            'new' => (int) (new Query())->from('{{%meridian_enquiries}}')->where(['status' => 'new'])->count(),
            'reviewed' => (int) (new Query())->from('{{%meridian_enquiries}}')->where(['status' => 'reviewed'])->count(),
            'archived' => (int) (new Query())->from('{{%meridian_enquiries}}')->where(['status' => 'archived'])->count(),
        ];

        return $this->renderTemplate('meridian/enquiries/index', [
            'enquiries' => $enquiries,
            'counts' => $counts,
            'activeStatus' => $status,
            'activeType' => $type,
        ]);
    }

    public function actionView(int $id): Response
    {
        $enquiry = (new Query())
            ->from('{{%meridian_enquiries}}')
            ->where(['id' => $id])
            ->one();

        if (!$enquiry) {
            throw new NotFoundHttpException('Enquiry not found.');
        }

        return $this->renderTemplate('meridian/enquiries/view', [
            'enquiry' => $enquiry,
        ]);
    }

    public function actionUpdateStatus(): Response
    {
        $this->requirePostRequest();
        $request = Craft::$app->getRequest();
        $id = (int) $request->getBodyParam('id');
        $status = (string) $request->getBodyParam('status', 'reviewed');

        if (!in_array($status, ['new', 'reviewed', 'archived'], true)) {
            $status = 'reviewed';
        }

        Craft::$app->getDb()->createCommand()->update(
            '{{%meridian_enquiries}}',
            [
                'status' => $status,
                'dateUpdated' => Db::prepareDateForDb(new \DateTime()),
            ],
            ['id' => $id]
        )->execute();

        Craft::$app->getSession()->setNotice('Enquiry status updated.');
        return $this->redirect('meridian/enquiries');
    }

    public function actionDelete(): Response
    {
        $this->requirePostRequest();
        $id = (int) Craft::$app->getRequest()->getBodyParam('id');

        Craft::$app->getDb()->createCommand()->delete('{{%meridian_enquiries}}', ['id' => $id])->execute();

        Craft::$app->getSession()->setNotice('Enquiry deleted.');
        return $this->redirect('meridian/enquiries');
    }
}
