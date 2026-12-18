<?php

namespace craft\contentmigrations;

use Craft;
use craft\ckeditor\Field as CkeditorField;
use craft\db\Migration;
use craft\fieldlayoutelements\assets\AltField;
use craft\fieldlayoutelements\CustomField;
use craft\fieldlayoutelements\entries\EntryTitleField;
use craft\fields\Assets;
use craft\fields\Categories;
use craft\fields\Dropdown;
use craft\fields\Email;
use craft\fields\Entries;
use craft\fields\Lightswitch;
use craft\fields\Matrix;
use craft\fields\Number;
use craft\fields\PlainText;
use craft\fields\Table;
use craft\fields\Url;
use craft\fs\Local;
use craft\models\CategoryGroup;
use craft\models\CategoryGroup_SiteSettings;
use craft\models\EntryType;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use craft\elements\GlobalSet;
use craft\models\Section;
use craft\models\Section_SiteSettings;
use craft\models\Volume;
use craft\services\Fields;

/**
 * Sets up the complete Craft CMS 5 schema for Meridian Legal & Consulting:
 * Filesystems, Volumes, Category Groups, Fields, Entry Types, Matrix Blocks,
 * Singles, Channels, and Global Sets.
 */
class m261219_000002_setup_meridian_schema extends Migration
{
    private array $fields = [];

    public function safeUp(): bool
    {
        $site = Craft::$app->getSites()->getPrimarySite();
        $siteId = $site->id;

        // 1. Filesystem & Media Volume
        $volume = $this->ensureMediaVolume();

        // 2. Category Group
        $categoryGroup = $this->ensureCategoryGroup($siteId);

        // 3. Base Fields
        $this->createBaseFields($volume, $categoryGroup);

        // 4. Matrix Entry Types & Matrix Fields
        $this->createMatrixFields($volume);

        // 5. Sections & Entry Types (Singles & Channels)
        $this->createSections($siteId);

        // 6. Global Sets
        $this->createGlobalSets();

        return true;
    }

    public function safeDown(): bool
    {
        // Schema rollback is managed via Project Config or fresh DB reset.
        return true;
    }

    private function ensureMediaVolume(): Volume
    {
        $fsService = Craft::$app->getFs();
        $fs = $fsService->getFilesystemByHandle('mediaFs');
        if (!$fs) {
            $fs = new Local([
                'name' => 'Media Library',
                'handle' => 'mediaFs',
                'hasUrls' => true,
                'url' => '@web/uploads/media',
                'path' => '@webroot/uploads/media',
            ]);
            if (!$fsService->saveFilesystem($fs)) {
                throw new \RuntimeException('Failed to save mediaFs: ' . implode(', ', $fs->getErrorSummary(true)));
            }
        }

        $volumesService = Craft::$app->getVolumes();
        $volume = $volumesService->getVolumeByHandle('media');
        if (!$volume) {
            $volume = new Volume([
                'name' => 'Media Library',
                'handle' => 'media',
                'fsHandle' => 'mediaFs',
                'titleTranslationMethod' => 'site',
            ]);

            $layout = new FieldLayout(['type' => \craft\elements\Asset::class]);
            $tab = new FieldLayoutTab([
                'name' => 'Content',
                'layout' => $layout,
                'elements' => [
                    new AltField(['required' => false]),
                ],
            ]);
            $layout->setTabs([$tab]);
            $volume->setFieldLayout($layout);

            if (!$volumesService->saveVolume($volume)) {
                throw new \RuntimeException('Failed to save media volume: ' . implode(', ', $volume->getErrorSummary(true)));
            }
        }

        return $volume;
    }

    private function ensureCategoryGroup(int $siteId): CategoryGroup
    {
        $categoriesService = Craft::$app->getCategories();
        $group = $categoriesService->getGroupByHandle('insightCategories');
        if (!$group) {
            $group = new CategoryGroup([
                'name' => 'Insight Categories',
                'handle' => 'insightCategories',
                'siteSettings' => [
                    $siteId => new CategoryGroup_SiteSettings([
                        'siteId' => $siteId,
                        'hasUrls' => true,
                        'uriFormat' => 'insights/category/{slug}',
                        'template' => 'insights/_category',
                    ]),
                ],
            ]);

            if (!$categoriesService->saveGroup($group)) {
                throw new \RuntimeException('Failed to save insightCategories: ' . implode(', ', $group->getErrorSummary(true)));
            }
        }

        return $group;
    }

    private function saveField(string $handle, \craft\base\FieldInterface $field): \craft\base\FieldInterface
    {
        $fieldsService = Craft::$app->getFields();
        $existing = $fieldsService->getFieldByHandle($handle);
        if ($existing) {
            $this->fields[$handle] = $existing;
            return $existing;
        }

        $field->handle = $handle;
        if (!$fieldsService->saveField($field)) {
            throw new \RuntimeException("Failed to save field {$handle}: " . implode(', ', $field->getErrorSummary(true)));
        }

        $this->fields[$handle] = $field;
        return $field;
    }

    private function saveEntryType(string $handle, string $name, array $tabsConfig, ?string $icon = null, bool $hasTitleField = true): EntryType
    {
        $entriesService = Craft::$app->getEntries();
        $existing = $entriesService->getEntryTypeByHandle($handle);
        if ($existing) {
            return $existing;
        }

        $entryType = new EntryType([
            'name' => $name,
            'handle' => $handle,
            'hasTitleField' => $hasTitleField,
            'icon' => $icon,
        ]);

        $layout = new FieldLayout(['type' => \craft\elements\Entry::class]);
        $tabs = [];
        $first = true;

        foreach ($tabsConfig as $tabName => $fieldHandles) {
            $elements = [];
            if ($first && $hasTitleField) {
                $elements[] = new EntryTitleField();
            }
            $first = false;

            foreach ($fieldHandles as $item) {
                $fHandle = is_array($item) ? $item['handle'] : $item;
                $required = is_array($item) ? ($item['required'] ?? false) : false;
                $width = is_array($item) ? ($item['width'] ?? 100) : 100;

                if (isset($this->fields[$fHandle])) {
                    $elements[] = new CustomField($this->fields[$fHandle], [
                        'required' => $required,
                        'width' => $width,
                    ]);
                }
            }

            $tabs[] = new FieldLayoutTab([
                'name' => $tabName,
                'layout' => $layout,
                'elements' => $elements,
            ]);
        }

        $layout->setTabs($tabs);
        $entryType->setFieldLayout($layout);

        if (!$entriesService->saveEntryType($entryType)) {
            throw new \RuntimeException("Failed to save entry type {$handle}: " . implode(', ', $entryType->getErrorSummary(true)));
        }

        return $entryType;
    }

    private function createBaseFields(Volume $volume, CategoryGroup $categoryGroup): void
    {
        $volumeSource = 'volume:' . $volume->uid;
        $catSource = 'group:' . $categoryGroup->uid;

        // SEO Fields
        $this->saveField('seoTitle', new PlainText(['name' => 'SEO Title', 'instructions' => 'Overrides the default page title for search engines (50–60 chars recommended).']));
        $this->saveField('seoDescription', new PlainText(['name' => 'SEO Description', 'multiline' => true, 'initialRows' => 3, 'instructions' => 'Meta description for search results and social previews (140–160 chars).']));
        $this->saveField('seoImage', new Assets(['name' => 'SEO / Social Share Image', 'sources' => [$volumeSource], 'maxRelations' => 1, 'allowedKinds' => ['image']]));
        $this->saveField('seoNoIndex', new Lightswitch(['name' => 'Discourage Search Indexing (noindex)', 'default' => false]));
        $this->saveField('canonicalUrl', new Url(['name' => 'Canonical URL Override']));

        // Hero Fields
        $this->saveField('heroEyebrow', new PlainText(['name' => 'Hero Eyebrow']));
        $this->saveField('heroHeading', new PlainText(['name' => 'Hero Heading']));
        $this->saveField('heroSubheading', new PlainText(['name' => 'Hero Subheading', 'multiline' => true, 'initialRows' => 3]));
        $this->saveField('heroImage', new Assets(['name' => 'Hero Image', 'sources' => [$volumeSource], 'maxRelations' => 1, 'allowedKinds' => ['image']]));
        $this->saveField('heroCtaLabel', new PlainText(['name' => 'Hero CTA Label']));
        $this->saveField('heroCtaUrl', new PlainText(['name' => 'Hero CTA URL']));

        // Rich Text & Content Fields
        $this->saveField('introduction', new PlainText(['name' => 'Introduction', 'multiline' => true, 'initialRows' => 4]));
        $this->saveField('bodyContent', new CkeditorField(['name' => 'Body Content']));
        $this->saveField('featuredImage', new Assets(['name' => 'Featured Image', 'sources' => [$volumeSource], 'maxRelations' => 1, 'allowedKinds' => ['image']]));
        $this->saveField('profilePhoto', new Assets(['name' => 'Profile Photograph', 'sources' => [$volumeSource], 'maxRelations' => 1, 'allowedKinds' => ['image']]));
        $this->saveField('sectionHeading', new PlainText(['name' => 'Section Heading']));
        $this->saveField('summary', new PlainText(['name' => 'Summary', 'multiline' => true, 'initialRows' => 3]));

        // CTA Fields
        $this->saveField('ctaHeading', new PlainText(['name' => 'CTA Heading']));
        $this->saveField('ctaBody', new PlainText(['name' => 'CTA Body', 'multiline' => true, 'initialRows' => 3]));
        $this->saveField('ctaLabel', new PlainText(['name' => 'CTA Button Label']));
        $this->saveField('ctaUrl', new PlainText(['name' => 'CTA Button URL']));

        // Practice Area Fields
        $this->saveField('practiceIcon', new Dropdown([
            'name' => 'Practice Icon',
            'options' => [
                ['label' => 'Scales of Justice', 'value' => 'scale', 'default' => true],
                ['label' => 'Shield / IP', 'value' => 'shield'],
                ['label' => 'Briefcase / Corporate', 'value' => 'briefcase'],
                ['label' => 'Gavel / Disputes', 'value' => 'gavel'],
                ['label' => 'Compass / Advisory', 'value' => 'compass'],
                ['label' => 'Architecture / Real Estate', 'value' => 'building'],
            ],
        ]));
        $this->saveField('keyServices', new Table([
            'name' => 'Key Services',
            'columns' => [
                'col1' => ['heading' => 'Service', 'handle' => 'service', 'type' => 'singleline', 'width' => '35%'],
                'col2' => ['heading' => 'Description', 'handle' => 'detail', 'type' => 'multiline', 'width' => '65%'],
            ],
            'addRowLabel' => 'Add Service',
        ]));
        $this->saveField('featuredOnHome', new Lightswitch(['name' => 'Feature on Homepage', 'default' => true]));

        // Team Member Fields
        $this->saveField('professionalTitle', new PlainText(['name' => 'Professional Title']));
        $this->saveField('qualifications', new PlainText(['name' => 'Qualifications & Admissions', 'multiline' => true, 'initialRows' => 4]));
        $this->saveField('areasOfExpertise', new Table([
            'name' => 'Areas of Expertise',
            'columns' => [
                'col1' => ['heading' => 'Expertise', 'handle' => 'area', 'type' => 'singleline'],
            ],
            'addRowLabel' => 'Add Expertise',
        ]));
        $this->saveField('professionalExperience', new CkeditorField(['name' => 'Professional Experience']));
        $this->saveField('memberEmail', new Email(['name' => 'Email Address']));
        $this->saveField('memberPhone', new PlainText(['name' => 'Direct Telephone']));
        $this->saveField('linkedInUrl', new Url(['name' => 'LinkedIn Profile URL']));
        $this->saveField('officeLocation', new PlainText(['name' => 'Primary Office']));

        // Career Fields
        $this->saveField('jobLocation', new PlainText(['name' => 'Office Location']));
        $this->saveField('employmentType', new Dropdown([
            'name' => 'Employment Type',
            'options' => [
                ['label' => 'Full-time', 'value' => 'Full-time', 'default' => true],
                ['label' => 'Part-time', 'value' => 'Part-time'],
                ['label' => 'Senior Counsel / Fixed-term', 'value' => 'Counsel / Fixed-term'],
            ],
        ]));
        $this->saveField('responsibilities', new CkeditorField(['name' => 'Key Responsibilities']));
        $this->saveField('requirements', new CkeditorField(['name' => 'Candidate Requirements']));

        // Category & Table Fields for Matrix
        $this->saveField('insightCategory', new Categories(['name' => 'Categories', 'source' => $catSource]));
        $this->saveField('itemsTable', new Table([
            'name' => 'Items',
            'columns' => [
                'col1' => ['heading' => 'Title / Year', 'handle' => 'heading', 'type' => 'singleline', 'width' => '30%'],
                'col2' => ['heading' => 'Description / Milestone', 'handle' => 'description', 'type' => 'multiline', 'width' => '70%'],
            ],
            'addRowLabel' => 'Add Item',
        ]));
        $this->saveField('statsTable', new Table([
            'name' => 'Key Metrics',
            'columns' => [
                'col1' => ['heading' => 'Metric (e.g. 25+)', 'handle' => 'metric', 'type' => 'singleline', 'width' => '30%'],
                'col2' => ['heading' => 'Label', 'handle' => 'label', 'type' => 'singleline', 'width' => '70%'],
            ],
            'addRowLabel' => 'Add Metric',
        ]));

        // Matrix block helper fields
        $this->saveField('pillarTitle', new PlainText(['name' => 'Pillar Title']));
        $this->saveField('pillarDescription', new PlainText(['name' => 'Pillar Description', 'multiline' => true, 'initialRows' => 3]));
        $this->saveField('pillarStat', new PlainText(['name' => 'Highlight Figure (Optional)']));

        $this->saveField('navLabel', new PlainText(['name' => 'Link Label']));
        $this->saveField('navUrl', new PlainText(['name' => 'Link URL / Path']));
        $this->saveField('openInNewTab', new Lightswitch(['name' => 'Open in New Tab', 'default' => false]));

        $this->saveField('officeCity', new PlainText(['name' => 'City / Office Name']));
        $this->saveField('officeAddress', new PlainText(['name' => 'Street Address', 'multiline' => true, 'initialRows' => 3]));
        $this->saveField('officePhone', new PlainText(['name' => 'Telephone']));
        $this->saveField('officeEmail', new Email(['name' => 'Office Email']));
        $this->saveField('officeHours', new PlainText(['name' => 'Office Hours']));
        $this->saveField('latitude', new PlainText(['name' => 'Latitude']));
        $this->saveField('longitude', new PlainText(['name' => 'Longitude']));

        // Site Settings & Contact Globals
        $this->saveField('firmName', new PlainText(['name' => 'Firm Name']));
        $this->saveField('firmTagline', new PlainText(['name' => 'Firm Tagline', 'multiline' => true, 'initialRows' => 2]));
        $this->saveField('copyrightText', new PlainText(['name' => 'Copyright Notice']));
        $this->saveField('primaryEmail', new Email(['name' => 'General Enquiries Email']));
        $this->saveField('primaryPhone', new PlainText(['name' => 'Main Switchboard']));
        $this->saveField('socialLinkedIn', new Url(['name' => 'LinkedIn URL']));
        $this->saveField('socialX', new Url(['name' => 'X / Twitter URL']));
        $this->saveField('cookieBannerText', new PlainText(['name' => 'Cookie Consent Banner Copy', 'multiline' => true, 'initialRows' => 3]));
        $this->saveField('mapsEmbedZoom', new Number(['name' => 'Default Map Zoom', 'min' => 1, 'max' => 20, 'defaultValue' => 15]));
    }

    private function createMatrixFields(Volume $volume): void
    {
        // Flexible Page Builder Matrix
        $richTextBlock = $this->saveEntryType('richTextSection', 'Rich Text Section', [
            'Content' => ['sectionHeading', 'bodyContent'],
        ], null, false);

        $twoColBlock = $this->saveEntryType('twoColumnSection', 'Two-Column Editorial', [
            'Content' => ['sectionHeading', 'introduction', 'bodyContent', 'featuredImage'],
        ], null, false);

        $valuesBlock = $this->saveEntryType('valuesGrid', 'Values & Principles Grid', [
            'Content' => ['sectionHeading', 'introduction', 'itemsTable'],
        ], null, false);

        $timelineBlock = $this->saveEntryType('timelineSection', 'Firm History Timeline', [
            'Content' => ['sectionHeading', 'itemsTable'],
        ], null, false);

        $statsBlock = $this->saveEntryType('statsBand', 'Key Statistics Band', [
            'Content' => ['sectionHeading', 'statsTable'],
        ], null, false);

        $calloutBlock = $this->saveEntryType('calloutBanner', 'Callout Banner', [
            'Content' => ['ctaHeading', 'ctaBody', 'ctaLabel', 'ctaUrl'],
        ], null, false);

        $pageBuilder = new Matrix(['name' => 'Page Sections']);
        $pageBuilder->setEntryTypes([$richTextBlock, $twoColBlock, $valuesBlock, $timelineBlock, $statsBlock, $calloutBlock]);
        $this->saveField('pageBuilder', $pageBuilder);

        // Why Choose Meridian Matrix
        $pillarType = $this->saveEntryType('pillarItem', 'Pillar', [
            'Content' => ['pillarTitle', 'pillarDescription', 'pillarStat'],
        ], null, false);
        $whyMatrix = new Matrix(['name' => 'Why Choose Meridian']);
        $whyMatrix->setEntryTypes([$pillarType]);
        $this->saveField('whyChooseMeridian', $whyMatrix);

        // Navigation Matrix
        $navItemType = $this->saveEntryType('navItem', 'Navigation Item', [
            'Content' => ['navLabel', 'navUrl', 'openInNewTab'],
        ], null, false);

        $primaryNav = new Matrix(['name' => 'Primary Navigation']);
        $primaryNav->setEntryTypes([$navItemType]);
        $this->saveField('primaryNav', $primaryNav);

        $footerNav = new Matrix(['name' => 'Footer Links']);
        $footerNav->setEntryTypes([$navItemType]);
        $this->saveField('footerLinks', $footerNav);

        // Offices Matrix
        $officeType = $this->saveEntryType('officeItem', 'Office Location', [
            'Content' => ['officeCity', 'officeAddress', 'officePhone', 'officeEmail', 'officeHours', 'latitude', 'longitude'],
        ], null, false);
        $officesMatrix = new Matrix(['name' => 'Global Offices']);
        $officesMatrix->setEntryTypes([$officeType]);
        $this->saveField('offices', $officesMatrix);
    }

    private function createSections(int $siteId): void
    {
        $sectionsService = Craft::$app->getEntries();

        // Create Channel Sections first so relational fields can reference them
        $practiceType = $this->saveEntryType('practiceArea', 'Practice Area', [
            'Content' => ['featuredImage', 'practiceIcon', 'introduction', 'bodyContent', 'keyServices', 'featuredOnHome'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $practiceSection = $this->ensureSection('Practice Areas', 'practiceAreas', Section::TYPE_CHANNEL, [$practiceType], $siteId, 'practice-areas/{slug}', 'practice-areas/_entry');

        $teamType = $this->saveEntryType('teamMember', 'Team Member', [
            'Profile' => ['professionalTitle', 'profilePhoto', 'officeLocation', 'introduction', 'bodyContent', 'qualifications', 'areasOfExpertise', 'professionalExperience', 'featuredOnHome'],
            'Contact & Links' => ['memberEmail', 'memberPhone', 'linkedInUrl'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $teamSection = $this->ensureSection('Team Members', 'teamMembers', Section::TYPE_CHANNEL, [$teamType], $siteId, 'team/{slug}', 'team/_entry');

        // Now create relational fields linking Practice Areas <-> Team Members <-> Insights <-> Careers
        $this->saveField('relatedProfessionals', new Entries([
            'name' => 'Related Professionals',
            'sources' => ['section:' . $teamSection->uid],
        ]));
        $this->saveField('practiceAreas', new Entries([
            'name' => 'Practice Areas',
            'sources' => ['section:' . $practiceSection->uid],
        ]));
        $this->saveField('authorProfile', new Entries([
            'name' => 'Author',
            'sources' => ['section:' . $teamSection->uid],
            'maxRelations' => 1,
        ]));
        $this->saveField('relatedPracticeAreas', new Entries([
            'name' => 'Related Practice Areas',
            'sources' => ['section:' . $practiceSection->uid],
        ]));
        $this->saveField('department', new Entries([
            'name' => 'Department / Practice Area',
            'sources' => ['section:' . $practiceSection->uid],
            'maxRelations' => 1,
        ]));

        // Update Practice Area & Team Member EntryType layouts to include the cross-relations
        $this->appendFieldsToEntryType($practiceType, 'Relations', ['relatedProfessionals']);
        $this->appendFieldsToEntryType($teamType, 'Profile', ['practiceAreas']);

        // Insights Channel
        $insightType = $this->saveEntryType('insight', 'Insight Article', [
            'Article' => ['featuredImage', 'insightCategory', 'authorProfile', 'relatedPracticeAreas', 'summary', 'bodyContent', 'featuredOnHome'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Insights', 'insights', Section::TYPE_CHANNEL, [$insightType], $siteId, 'insights/{slug}', 'insights/_entry');

        // Careers Channel
        $careerType = $this->saveEntryType('career', 'Career Position', [
            'Position' => ['department', 'jobLocation', 'employmentType', 'summary', 'bodyContent', 'responsibilities', 'requirements'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Careers', 'careers', Section::TYPE_CHANNEL, [$careerType], $siteId, 'careers/{slug}', 'careers/_entry');

        // Singles
        $homeType = $this->saveEntryType('homePage', 'Homepage', [
            'Hero' => ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage', 'heroCtaLabel', 'heroCtaUrl'],
            'Firm Overview' => ['sectionHeading', 'introduction', 'bodyContent', 'featuredImage'],
            'Why Meridian & CTA' => ['whyChooseMeridian', 'ctaHeading', 'ctaBody', 'ctaLabel', 'ctaUrl'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Homepage', 'home', Section::TYPE_SINGLE, [$homeType], $siteId, '__home__', 'index');

        $aboutType = $this->saveEntryType('aboutPage', 'About Us', [
            'Hero' => ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage'],
            'Editorial Sections' => ['introduction', 'pageBuilder'],
            'CTA' => ['ctaHeading', 'ctaBody', 'ctaLabel', 'ctaUrl'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('About Us', 'about', Section::TYPE_SINGLE, [$aboutType], $siteId, 'about', 'about');

        $practiceIndexType = $this->saveEntryType('practiceAreasIndexPage', 'Practice Areas Landing', [
            'Hero' => ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage'],
            'Content' => ['introduction', 'ctaHeading', 'ctaBody', 'ctaLabel', 'ctaUrl'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Practice Areas Page', 'practiceAreasIndex', Section::TYPE_SINGLE, [$practiceIndexType], $siteId, 'practice-areas', 'practice-areas/index');

        $teamIndexType = $this->saveEntryType('teamIndexPage', 'Our Team Landing', [
            'Hero' => ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage'],
            'Content' => ['introduction', 'ctaHeading', 'ctaBody', 'ctaLabel', 'ctaUrl'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Our Team Page', 'teamIndex', Section::TYPE_SINGLE, [$teamIndexType], $siteId, 'team', 'team/index');

        $insightsIndexType = $this->saveEntryType('insightsIndexPage', 'Insights Landing', [
            'Hero' => ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage'],
            'Content' => ['introduction'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Insights Page', 'insightsIndex', Section::TYPE_SINGLE, [$insightsIndexType], $siteId, 'insights', 'insights/index');

        $careersIndexType = $this->saveEntryType('careersIndexPage', 'Careers Landing', [
            'Hero' => ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage'],
            'Content' => ['introduction', 'bodyContent', 'pageBuilder'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Careers Page', 'careersIndex', Section::TYPE_SINGLE, [$careersIndexType], $siteId, 'careers', 'careers/index');

        $contactType = $this->saveEntryType('contactPage', 'Contact Page', [
            'Hero' => ['heroEyebrow', 'heroHeading', 'heroSubheading', 'heroImage'],
            'Content' => ['introduction', 'bodyContent'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Contact', 'contact', Section::TYPE_SINGLE, [$contactType], $siteId, 'contact', 'contact');

        $privacyType = $this->saveEntryType('privacyPolicyPage', 'Privacy & Cookie Policy', [
            'Content' => ['heroEyebrow', 'heroHeading', 'introduction', 'bodyContent'],
            'SEO' => ['seoTitle', 'seoDescription', 'seoImage', 'seoNoIndex', 'canonicalUrl'],
        ]);
        $this->ensureSection('Privacy Policy', 'privacyPolicy', Section::TYPE_SINGLE, [$privacyType], $siteId, 'privacy-policy', 'privacy-policy');
    }

    private function appendFieldsToEntryType(EntryType $entryType, string $tabName, array $fieldHandles): void
    {
        $layout = $entryType->getFieldLayout();
        $tabs = $layout->getTabs();
        $targetTab = null;

        foreach ($tabs as $tab) {
            if ($tab->name === $tabName) {
                $targetTab = $tab;
                break;
            }
        }

        if (!$targetTab) {
            $targetTab = new FieldLayoutTab(['name' => $tabName, 'layout' => $layout, 'elements' => []]);
            $tabs[] = $targetTab;
        }

        $elements = $targetTab->getElements();
        foreach ($fieldHandles as $handle) {
            if (isset($this->fields[$handle])) {
                $elements[] = new CustomField($this->fields[$handle]);
            }
        }
        $targetTab->setElements($elements);
        $layout->setTabs($tabs);
        $entryType->setFieldLayout($layout);
        Craft::$app->getEntries()->saveEntryType($entryType);
    }

    private function ensureSection(
        string $name,
        string $handle,
        string $type,
        array $entryTypes,
        int $siteId,
        string $uriFormat,
        string $template
    ): Section {
        $sectionsService = Craft::$app->getEntries();
        $existing = $sectionsService->getSectionByHandle($handle);
        if ($existing) {
            return $existing;
        }

        $section = new Section([
            'name' => $name,
            'handle' => $handle,
            'type' => $type,
            'siteSettings' => [
                $siteId => new Section_SiteSettings([
                    'siteId' => $siteId,
                    'enabledByDefault' => true,
                    'hasUrls' => true,
                    'uriFormat' => $uriFormat,
                    'template' => $template,
                ]),
            ],
        ]);
        $section->setEntryTypes($entryTypes);

        if (!$sectionsService->saveSection($section)) {
            throw new \RuntimeException("Failed to save section {$handle}: " . implode(', ', $section->getErrorSummary(true)));
        }

        return $section;
    }

    private function createGlobalSets(): void
    {
        $this->ensureGlobalSet('Site Settings', 'siteSettings', [
            'General' => ['firmName', 'firmTagline', 'copyrightText', 'cookieBannerText'],
            'SEO & Maps' => ['seoTitle', 'seoDescription', 'seoImage', 'mapsEmbedZoom'],
        ]);

        $this->ensureGlobalSet('Navigation', 'navigation', [
            'Menus' => ['primaryNav', 'footerLinks'],
        ]);

        $this->ensureGlobalSet('Contact Information', 'contactInfo', [
            'Primary Details' => ['primaryEmail', 'primaryPhone', 'socialLinkedIn', 'socialX'],
            'Offices' => ['offices'],
        ]);
    }

    private function ensureGlobalSet(string $name, string $handle, array $tabsConfig): GlobalSet
    {
        $globalsService = Craft::$app->getGlobals();
        $existing = $globalsService->getSetByHandle($handle);
        if ($existing) {
            return $existing;
        }

        $globalSet = new GlobalSet([
            'name' => $name,
            'handle' => $handle,
        ]);

        $layout = new FieldLayout(['type' => \craft\elements\GlobalSet::class]);
        $tabs = [];
        foreach ($tabsConfig as $tabName => $fieldHandles) {
            $elements = [];
            foreach ($fieldHandles as $fHandle) {
                if (isset($this->fields[$fHandle])) {
                    $elements[] = new CustomField($this->fields[$fHandle]);
                }
            }
            $tabs[] = new FieldLayoutTab([
                'name' => $tabName,
                'layout' => $layout,
                'elements' => $elements,
            ]);
        }
        $layout->setTabs($tabs);
        $globalSet->setFieldLayout($layout);

        if (!$globalsService->saveSet($globalSet)) {
            throw new \RuntimeException("Failed to save global set {$handle}: " . implode(', ', $globalSet->getErrorSummary(true)));
        }

        return $globalSet;
    }
}
