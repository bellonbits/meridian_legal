<?php

namespace craft\contentmigrations;

use craft\db\Migration;

/**
 * Creates the meridian_enquiries table for storing Contact, Consultation,
 * and Career Application enquiries submitted through the website.
 */
class m261219_000001_create_enquiries_table extends Migration
{
    public function safeUp(): bool
    {
        if ($this->db->tableExists('{{%meridian_enquiries}}')) {
            return true;
        }

        $this->createTable('{{%meridian_enquiries}}', [
            'id' => $this->primaryKey(),
            'enquiryType' => $this->string(32)->notNull()->defaultValue('contact'),
            'fullName' => $this->string(120)->notNull(),
            'email' => $this->string(180)->notNull(),
            'phone' => $this->string(40),
            'company' => $this->string(160),
            'practiceArea' => $this->string(160),
            'positionTitle' => $this->string(160),
            'preferredOffice' => $this->string(120),
            'preferredDate' => $this->string(40),
            'subject' => $this->string(200),
            'message' => $this->text()->notNull(),
            'consentAccepted' => $this->boolean()->notNull()->defaultValue(false),
            'status' => $this->string(24)->notNull()->defaultValue('new'),
            'ipHash' => $this->string(64),
            'userAgent' => $this->string(255),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, '{{%meridian_enquiries}}', ['enquiryType', 'status']);
        $this->createIndex(null, '{{%meridian_enquiries}}', ['dateCreated']);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists('{{%meridian_enquiries}}');
        return true;
    }
}
