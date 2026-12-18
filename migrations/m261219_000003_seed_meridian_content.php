<?php

namespace craft\contentmigrations;

use Craft;
use craft\db\Migration;
use craft\elements\Asset;
use craft\elements\Category;
use craft\elements\Entry;
use craft\helpers\Assets as AssetsHelper;

/**
 * Seeds Meridian Legal & Consulting with production-quality editorial content,
 * indexed media assets, practice areas, team profiles, insights, careers,
 * singles, and global settings.
 */
class m261219_000003_seed_meridian_content extends Migration
{
    private array $assets = [];
    private array $categories = [];
    private array $team = [];
    private array $practices = [];

    public function safeUp(): bool
    {
        $this->seedAssets();
        $this->seedCategories();
        $this->seedTeamMembers();
        $this->seedPracticeAreas();
        $this->linkTeamToPractices();
        $this->seedInsights();
        $this->seedCareers();
        $this->seedSingles();
        $this->seedGlobals();

        return true;
    }

    public function safeDown(): bool
    {
        return true;
    }

    private function seedAssets(): void
    {
        $volume = Craft::$app->getVolumes()->getVolumeByHandle('media');
        $rootFolder = Craft::$app->getAssets()->getRootFolderByVolumeId($volume->id);
        $mediaDir = Craft::getAlias('@webroot/uploads/media');

        $files = [
            'hero-headquarters.jpg' => 'Sunlit glass and limestone atrium of Meridian Legal & Consulting headquarters',
            'about-boardroom.jpg' => 'Executive boardroom overlooking the international financial district at dusk',
            'team-eleanor-vance.jpg' => 'Portrait of Eleanor Vance, Managing Partner at Meridian Legal & Consulting',
            'team-marcus-thorne.jpg' => 'Portrait of Marcus Thorne, Senior Partner in Dispute Resolution',
            'team-claire-dubois.jpg' => 'Portrait of Claire Dubois, Partner in Intellectual Property',
            'team-david-okafor.jpg' => 'Portrait of David Okafor, Partner in Business Advisory',
        ];

        foreach ($files as $filename => $altText) {
            $existing = Asset::find()->volumeId($volume->id)->filename($filename)->one();
            if ($existing) {
                $this->assets[$filename] = $existing;
                continue;
            }

            $filePath = $mediaDir . DIRECTORY_SEPARATOR . $filename;
            if (!is_file($filePath)) {
                continue;
            }

            // Copy to temp so Craft's saveElement moves/indexes cleanly without deleting source if needed
            $tempPath = Craft::$app->getPath()->getTempPath() . DIRECTORY_SEPARATOR . 'seed_' . $filename;
            copy($filePath, $tempPath);

            $asset = new Asset();
            $asset->tempFilePath = $tempPath;
            $asset->filename = $filename;
            $asset->newFolderId = $rootFolder->id;
            $asset->volumeId = $volume->id;
            $asset->avoidFilenameConflicts = true;
            $asset->setScenario(Asset::SCENARIO_CREATE);
            $asset->title = pathinfo($filename, PATHINFO_FILENAME);
            $asset->alt = $altText;

            if (Craft::$app->getElements()->saveElement($asset)) {
                $this->assets[$filename] = $asset;
            }
        }
    }

    private function seedCategories(): void
    {
        $group = Craft::$app->getCategories()->getGroupByHandle('insightCategories');
        $items = [
            'corporate-governance' => 'Corporate Governance',
            'intellectual-property' => 'Intellectual Property',
            'employment-labour' => 'Employment & Labour',
            'cross-border-disputes' => 'Cross-Border Disputes',
            'real-estate-esg' => 'Real Estate & ESG',
        ];

        foreach ($items as $slug => $title) {
            $existing = Category::find()->groupId($group->id)->slug($slug)->one();
            if ($existing) {
                $this->categories[$slug] = $existing;
                continue;
            }

            $cat = new Category();
            $cat->groupId = $group->id;
            $cat->title = $title;
            $cat->slug = $slug;
            Craft::$app->getElements()->saveElement($cat);
            $this->categories[$slug] = $cat;
        }
    }

    private function seedTeamMembers(): void
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('teamMembers');
        $entryType = $section->getEntryTypes()[0];

        $members = [
            [
                'slug' => 'eleanor-vance',
                'title' => 'Eleanor Vance',
                'professionalTitle' => 'Managing Partner — Corporate & M&A',
                'photo' => 'team-eleanor-vance.jpg',
                'officeLocation' => 'London',
                'memberEmail' => 'e.vance@meridianlegal.example',
                'memberPhone' => '+44 20 7946 0101',
                'linkedInUrl' => 'https://www.linkedin.com',
                'introduction' => 'Eleanor Vance leads Meridian’s global corporate practice, advising boards, sovereign wealth funds, and multinational enterprises on cross-border mergers, strategic joint ventures, and governance.',
                'bodyContent' => '<p>With over twenty years of experience across London, Zurich, and New York, Eleanor has structured some of Europe’s most complex cross-border acquisitions and corporate reorganisations.</p><p>She regularly counsels boards of directors on fiduciary duties, activist shareholder defence, and regulatory clearance across multi-jurisdictional transactions.</p>',
                'qualifications' => "LL.B. (Hons), London School of Economics\nLL.M., Harvard Law School\nSolicitor of the Senior Courts of England and Wales\nMember of the New York State Bar",
                'areasOfExpertise' => [
                    ['area' => 'Cross-Border Mergers & Acquisitions'],
                    ['area' => 'Corporate Governance & Board Advisory'],
                    ['area' => 'Private Equity & Institutional Investments'],
                    ['area' => 'Joint Ventures & Strategic Alliances'],
                ],
                'professionalExperience' => '<ul><li>Advised a European energy consortium on a €4.2 billion infrastructure joint venture across four jurisdictions.</li><li>Lead counsel to a FTSE 100 industrial group on its cross-border demerger and dual listing.</li><li>Recognised in Chambers Global and Legal 500 Hall of Fame for Corporate/M&A.</li></ul>',
                'featuredOnHome' => true,
            ],
            [
                'slug' => 'marcus-thorne',
                'title' => 'Marcus Thorne, KC',
                'professionalTitle' => 'Senior Partner — Dispute Resolution & Arbitration',
                'photo' => 'team-marcus-thorne.jpg',
                'officeLocation' => 'London',
                'memberEmail' => 'm.thorne@meridianlegal.example',
                'memberPhone' => '+44 20 7946 0102',
                'linkedInUrl' => 'https://www.linkedin.com',
                'introduction' => 'Marcus Thorne represents sovereign states, financial institutions, and global corporations in high-stakes commercial litigation and international arbitration under ICC, LCIA, and UNCITRAL rules.',
                'bodyContent' => '<p>Called to the Bar and appointed King’s Counsel, Marcus brings formidable courtroom advocacy and strategic settlement judgement to disputes exceeding $100 million.</p><p>His practice spans energy infrastructure disputes, post-M&A warranty claims, and sovereign immunity proceedings.</p>',
                'qualifications' => "B.A. Jurisprudence, University of Oxford\nBarrister (Inner Temple) & King’s Counsel\nFellow of the Chartered Institute of Arbitrators (FCIArb)",
                'areasOfExpertise' => [
                    ['area' => 'International Commercial Arbitration'],
                    ['area' => 'Investor-State Dispute Settlement'],
                    ['area' => 'Banking & Financial Litigation'],
                    ['area' => 'Cross-Border Asset Recovery'],
                ],
                'professionalExperience' => '<ul><li>Lead advocate in a $1.4 billion ICC arbitration concerning offshore energy concessions.</li><li>Successfully defended a global financial institution in multi-jurisdictional derivatives litigation.</li></ul>',
                'featuredOnHome' => true,
            ],
            [
                'slug' => 'claire-dubois',
                'title' => 'Claire Dubois',
                'professionalTitle' => 'Partner — Intellectual Property & Technology',
                'photo' => 'team-claire-dubois.jpg',
                'officeLocation' => 'Geneva / London',
                'memberEmail' => 'c.dubois@meridianlegal.example',
                'memberPhone' => '+41 22 555 0140',
                'linkedInUrl' => 'https://www.linkedin.com',
                'introduction' => 'Claire Dubois heads the firm’s Intellectual Property and Technology practice, protecting flagship patents, trade secrets, and AI-era licensing portfolios for life sciences and technology leaders.',
                'bodyContent' => '<p>Dual-qualified in civil and common law jurisdictions, Claire coordinates multi-forum patent enforcement before the Unified Patent Court (UPC) and national courts.</p><p>She also advises R&D-intensive enterprises on commercialising proprietary algorithms and global brand architectures.</p>',
                'qualifications' => "Master en Droit, Université Paris-Panthéon-Assas\nLL.M. Intellectual Property, ETH Zurich\nAvocat au Barreau de Paris & Registered UPC Representative",
                'areasOfExpertise' => [
                    ['area' => 'Global Patent Strategy & UPC Litigation'],
                    ['area' => 'AI, Data & Software Licensing'],
                    ['area' => 'Trade Secrets & R&D Collaborations'],
                    ['area' => 'Brand Protection & Trademarks'],
                ],
                'professionalExperience' => '<ul><li>Coordinated parallel patent enforcement across Germany, France, and the UK for a medical device pioneer.</li><li>Structured global IP licensing frameworks for an enterprise AI foundation model provider.</li></ul>',
                'featuredOnHome' => true,
            ],
            [
                'slug' => 'david-okafor',
                'title' => 'David Okafor',
                'professionalTitle' => 'Partner — Business Advisory & Regulatory Strategy',
                'photo' => 'team-david-okafor.jpg',
                'officeLocation' => 'New York / London',
                'memberEmail' => 'd.okafor@meridianlegal.example',
                'memberPhone' => '+1 212 555 0184',
                'linkedInUrl' => 'https://www.linkedin.com',
                'introduction' => 'David Okafor leads Meridian’s Business Advisory division, guiding C-suite executives through market entry, ESG compliance, antitrust clearance, and operational restructuring.',
                'bodyContent' => '<p>Combining legal rigour with commercial strategy, David works alongside founders, institutional investors, and general counsel to turn regulatory complexity into durable competitive advantage.</p>',
                'qualifications' => "J.D., Columbia Law School\nM.B.A., Wharton School of the University of Pennsylvania\nAdmitted in New York and England & Wales",
                'areasOfExpertise' => [
                    ['area' => 'Cross-Border Market Entry Strategy'],
                    ['area' => 'Regulatory & Antitrust Risk'],
                    ['area' => 'ESG Governance & Supply Chain'],
                    ['area' => 'Corporate Restructuring'],
                ],
                'professionalExperience' => '<ul><li>Guided a North American fintech group through European licensing and market expansion.</li><li>Advised an international manufacturing board on CSRD and supply-chain governance transformation.</li></ul>',
                'featuredOnHome' => true,
            ],
            [
                'slug' => 'sophia-chen',
                'title' => 'Sophia Chen',
                'professionalTitle' => 'Partner — Employment & Labour Law',
                'photo' => 'team-eleanor-vance.jpg',
                'officeLocation' => 'Singapore / London',
                'memberEmail' => 's.chen@meridianlegal.example',
                'memberPhone' => '+65 6555 0192',
                'linkedInUrl' => 'https://www.linkedin.com',
                'introduction' => 'Sophia Chen advises multinational employers on executive compensation, cross-border workforce transitions, restrictive covenants, and sensitive board-level workplace investigations.',
                'bodyContent' => '<p>Sophia provides pragmatic, commercially attuned counsel on all aspects of global employment law, helping leadership teams navigate works councils, TUPE transfers, and executive exits discreetly.</p>',
                'qualifications' => "LL.B., National University of Singapore\nLL.M., University of Cambridge\nAdvocate & Solicitor, Singapore; Solicitor, England & Wales",
                'areasOfExpertise' => [
                    ['area' => 'Executive Severance & Compensation'],
                    ['area' => 'Cross-Border Workforce Restructuring'],
                    ['area' => 'Workplace Investigations & Whistleblowing'],
                    ['area' => 'Global Mobility & Restrictive Covenants'],
                ],
                'professionalExperience' => '<ul><li>Managed employment aspects of a 3,500-person post-merger integration across EMEA and APAC.</li><li>Conducted independent board-mandated governance investigations for listed financial firms.</li></ul>',
                'featuredOnHome' => false,
            ],
            [
                'slug' => 'julian-hart',
                'title' => 'Julian Hart',
                'professionalTitle' => 'Partner — Real Estate & Property Law',
                'photo' => 'team-marcus-thorne.jpg',
                'officeLocation' => 'London',
                'memberEmail' => 'j.hart@meridianlegal.example',
                'memberPhone' => '+44 20 7946 0108',
                'linkedInUrl' => 'https://www.linkedin.com',
                'introduction' => 'Julian Hart advises institutional property funds, sovereign developers, and corporate occupiers on landmark commercial real estate acquisitions, development finance, and green leasing.',
                'bodyContent' => '<p>Julian has over 18 years of experience structuring complex real estate joint ventures, urban regeneration schemes, and cross-border logistics portfolios.</p>',
                'qualifications' => "B.A. Law, University of Durham\nSolicitor of the Senior Courts of England and Wales",
                'areasOfExpertise' => [
                    ['area' => 'Institutional Real Estate Acquisitions'],
                    ['area' => 'Commercial Development & Joint Ventures'],
                    ['area' => 'Real Estate Finance'],
                    ['area' => 'Sustainable & Green Leasing'],
                ],
                'professionalExperience' => '<ul><li>Advised on the £680 million forward funding and development of a London net-zero commercial campus.</li><li>Acted for an Asian sovereign fund on a pan-European logistics portfolio acquisition.</li></ul>',
                'featuredOnHome' => false,
            ],
        ];

        foreach ($members as $data) {
            $existing = Entry::find()->sectionId($section->id)->slug($data['slug'])->one();
            if ($existing) {
                $this->team[$data['slug']] = $existing;
                continue;
            }

            $entry = new Entry();
            $entry->sectionId = $section->id;
            $entry->typeId = $entryType->id;
            $entry->title = $data['title'];
            $entry->slug = $data['slug'];
            $entry->setFieldValues([
                'professionalTitle' => $data['professionalTitle'],
                'profilePhoto' => isset($this->assets[$data['photo']]) ? [$this->assets[$data['photo']]->id] : [],
                'officeLocation' => $data['officeLocation'],
                'memberEmail' => $data['memberEmail'],
                'memberPhone' => $data['memberPhone'],
                'linkedInUrl' => $data['linkedInUrl'],
                'introduction' => $data['introduction'],
                'bodyContent' => $data['bodyContent'],
                'qualifications' => $data['qualifications'],
                'areasOfExpertise' => $data['areasOfExpertise'],
                'professionalExperience' => $data['professionalExperience'],
                'featuredOnHome' => $data['featuredOnHome'],
                'seoTitle' => $data['title'] . ' | ' . $data['professionalTitle'],
                'seoDescription' => $data['introduction'],
            ]);

            Craft::$app->getElements()->saveElement($entry);
            $this->team[$data['slug']] = $entry;
        }
    }

    private function seedPracticeAreas(): void
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('practiceAreas');
        $entryType = $section->getEntryTypes()[0];

        $items = [
            [
                'slug' => 'corporate-and-commercial-law',
                'title' => 'Corporate and Commercial Law',
                'practiceIcon' => 'briefcase',
                'image' => 'about-boardroom.jpg',
                'introduction' => 'Structuring cross-border transactions, strategic alliances, and resilient corporate governance for global enterprises and institutional capital.',
                'bodyContent' => '<p>Meridian’s Corporate and Commercial practice partners with boards, founders, and institutional investors at every stage of strategic growth. From complex multi-jurisdictional M&amp;A to day-to-day commercial contracting, we deliver clear, decisive execution.</p><p>Our teams operate seamlessly across London, New York, Geneva, and Singapore, ensuring regulatory alignment, tax-efficient structuring, and rigorous risk allocation.</p>',
                'keyServices' => [
                    ['service' => 'Mergers & Acquisitions', 'detail' => 'Buy-side and sell-side representation for public and private cross-border transactions.'],
                    ['service' => 'Corporate Governance', 'detail' => 'Boardroom advisory, fiduciary compliance, and shareholder engagement strategies.'],
                    ['service' => 'Commercial Contracts', 'detail' => 'Master service agreements, international supply chains, and strategic licensing.'],
                    ['service' => 'Private Equity & Venture Capital', 'detail' => 'Fund formation, growth equity investments, and leveraged buyouts.'],
                ],
                'professionals' => ['eleanor-vance', 'david-okafor'],
            ],
            [
                'slug' => 'intellectual-property',
                'title' => 'Intellectual Property',
                'practiceIcon' => 'shield',
                'image' => 'hero-headquarters.jpg',
                'introduction' => 'Protecting, commercialising, and enforcing high-value patents, trademarks, and proprietary technologies across international markets.',
                'bodyContent' => '<p>In an economy defined by intangible assets, your intellectual property is often your most valuable competitive moat. Our IP specialists combine deep technical fluency with litigation strength across the Unified Patent Court, UK, US, and Asian forums.</p><p>We advise life sciences innovators, software leaders, and luxury brands on portfolio strategy, AI licensing, and trade secret defence.</p>',
                'keyServices' => [
                    ['service' => 'Patent Litigation & UPC', 'detail' => 'Coordinated multi-jurisdictional patent enforcement and invalidity defence.'],
                    ['service' => 'Technology & AI Licensing', 'detail' => 'Commercialisation of proprietary software, datasets, and R&D collaborations.'],
                    ['service' => 'Global Brand Management', 'detail' => 'Trademark prosecution, anti-counterfeiting, and domain dispute resolution.'],
                ],
                'professionals' => ['claire-dubois', 'marcus-thorne'],
            ],
            [
                'slug' => 'employment-and-labour-law',
                'title' => 'Employment and Labour Law',
                'practiceIcon' => 'scale',
                'image' => 'about-boardroom.jpg',
                'introduction' => 'Navigating complex workforce transitions, executive leadership arrangements, and regulatory compliance with discretion and clarity.',
                'bodyContent' => '<p>Modern organisations face unprecedented scrutiny over workplace culture, executive remuneration, and cross-border mobility. Meridian’s Employment &amp; Labour team provides strategic, human-centred counsel to boards and HR leadership.</p><p>We handle everything from post-merger workforce harmonisation and works council negotiations to high-stakes restrictive covenant injunctions.</p>',
                'keyServices' => [
                    ['service' => 'Executive Arrangements', 'detail' => 'C-suite service agreements, equity incentives, and negotiated exits.'],
                    ['service' => 'Workforce Restructuring', 'detail' => 'Cross-border redundancies, TUPE transfers, and union consultations.'],
                    ['service' => 'Workplace Investigations', 'detail' => 'Independent, confidential investigations into regulatory or conduct matters.'],
                ],
                'professionals' => ['sophia-chen', 'eleanor-vance'],
            ],
            [
                'slug' => 'dispute-resolution',
                'title' => 'Dispute Resolution',
                'practiceIcon' => 'gavel',
                'image' => 'hero-headquarters.jpg',
                'introduction' => 'Decisive representation in high-stakes international arbitration, commercial litigation, and cross-border enforcement.',
                'bodyContent' => '<p>When commercial relationships fracture, Meridian brings disciplined advocacy and strategic foresight. Our Dispute Resolution partners appear before leading arbitral tribunals (ICC, LCIA, SIAC) and appellate courts worldwide.</p><p>We focus on protecting commercial value—whether through urgent injunctive relief, early strategic mediation, or full trial advocacy.</p>',
                'keyServices' => [
                    ['service' => 'International Arbitration', 'detail' => 'Commercial and investor-state proceedings under ICC, LCIA, SIAC, and UNCITRAL rules.'],
                    ['service' => 'Commercial Litigation', 'detail' => 'High-value contractual, banking, and shareholder disputes.'],
                    ['service' => 'Regulatory Investigations', 'detail' => 'Defence against cross-border enforcement, sanctions, and anti-bribery inquiries.'],
                ],
                'professionals' => ['marcus-thorne', 'claire-dubois'],
            ],
            [
                'slug' => 'business-advisory',
                'title' => 'Business Advisory',
                'practiceIcon' => 'compass',
                'image' => 'about-boardroom.jpg',
                'introduction' => 'Integrated legal and strategic advisory for market expansion, regulatory transformation, and board-level risk management.',
                'bodyContent' => '<p>Meridian Business Advisory bridges the gap between pure legal counsel and executive decision-making. We partner with CEOs, general counsel, and private capital sponsors to evaluate geopolitical, regulatory, and operational risks before capital is committed.</p>',
                'keyServices' => [
                    ['service' => 'Market Entry & Expansion', 'detail' => 'Regulatory roadmaps, entity structuring, and local licensing strategies.'],
                    ['service' => 'ESG & Regulatory Strategy', 'detail' => 'Board governance frameworks aligned with CSRD, ISSB, and supply-chain mandates.'],
                    ['service' => 'Turnaround & Crisis Advisory', 'detail' => 'Stakeholder alignment and distressed asset restructuring.'],
                ],
                'professionals' => ['david-okafor', 'eleanor-vance'],
            ],
            [
                'slug' => 'real-estate-and-property-law',
                'title' => 'Real Estate and Property Law',
                'practiceIcon' => 'building',
                'image' => 'hero-headquarters.jpg',
                'introduction' => 'Advising institutional investors, developers, and corporate occupiers on landmark acquisitions, financing, and sustainable portfolios.',
                'bodyContent' => '<p>From prime commercial headquarters to pan-European logistics and urban regeneration projects, Meridian’s Real Estate practice delivers seamless execution across the entire property lifecycle.</p>',
                'keyServices' => [
                    ['service' => 'Acquisitions & Disposals', 'detail' => 'Structuring direct and indirect institutional real estate investments.'],
                    ['service' => 'Development & Construction', 'detail' => 'Forward funding, JCT/FIDIC contracting, and planning strategy.'],
                    ['service' => 'Commercial Leasing', 'detail' => 'Headquarters lettings, green lease clauses, and portfolio asset management.'],
                ],
                'professionals' => ['julian-hart', 'david-okafor'],
            ],
        ];

        foreach ($items as $data) {
            $existing = Entry::find()->sectionId($section->id)->slug($data['slug'])->one();
            if ($existing) {
                $this->practices[$data['slug']] = $existing;
                continue;
            }

            $profIds = [];
            foreach ($data['professionals'] as $pSlug) {
                if (isset($this->team[$pSlug])) {
                    $profIds[] = $this->team[$pSlug]->id;
                }
            }

            $entry = new Entry();
            $entry->sectionId = $section->id;
            $entry->typeId = $entryType->id;
            $entry->title = $data['title'];
            $entry->slug = $data['slug'];
            $entry->setFieldValues([
                'practiceIcon' => $data['practiceIcon'],
                'featuredImage' => isset($this->assets[$data['image']]) ? [$this->assets[$data['image']]->id] : [],
                'introduction' => $data['introduction'],
                'bodyContent' => $data['bodyContent'],
                'keyServices' => $data['keyServices'],
                'relatedProfessionals' => $profIds,
                'featuredOnHome' => true,
                'seoTitle' => $data['title'] . ' | Meridian Legal & Consulting',
                'seoDescription' => $data['introduction'],
            ]);

            Craft::$app->getElements()->saveElement($entry);
            $this->practices[$data['slug']] = $entry;
        }
    }

    private function linkTeamToPractices(): void
    {
        $map = [
            'eleanor-vance' => ['corporate-and-commercial-law', 'business-advisory', 'employment-and-labour-law'],
            'marcus-thorne' => ['dispute-resolution', 'intellectual-property'],
            'claire-dubois' => ['intellectual-property', 'dispute-resolution'],
            'david-okafor' => ['business-advisory', 'corporate-and-commercial-law', 'real-estate-and-property-law'],
            'sophia-chen' => ['employment-and-labour-law'],
            'julian-hart' => ['real-estate-and-property-law'],
        ];

        foreach ($map as $teamSlug => $practiceSlugs) {
            if (!isset($this->team[$teamSlug])) {
                continue;
            }
            $ids = [];
            foreach ($practiceSlugs as $pSlug) {
                if (isset($this->practices[$pSlug])) {
                    $ids[] = $this->practices[$pSlug]->id;
                }
            }
            $member = $this->team[$teamSlug];
            $member->setFieldValue('practiceAreas', $ids);
            Craft::$app->getElements()->saveElement($member);
        }
    }

    private function seedInsights(): void
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('insights');
        $entryType = $section->getEntryTypes()[0];

        $articles = [
            [
                'slug' => 'cross-border-ma-regulatory-convergence-2026',
                'title' => 'Cross-Border M&A in 2026: Navigating Multi-Jurisdictional FDI and Antitrust Convergence',
                'cat' => 'corporate-governance',
                'author' => 'eleanor-vance',
                'practice' => 'corporate-and-commercial-law',
                'image' => 'about-boardroom.jpg',
                'date' => '2026-11-18 09:00:00',
                'summary' => 'How dealmakers are sequencing foreign direct investment filings and merger control remedies to preserve transaction certainty.',
                'bodyContent' => '<p>Cross-border acquirers face an increasingly coordinated network of antitrust and foreign direct investment (FDI) regimes across the European Union, the United Kingdom, and North America. Deal timelines that once centred on a single competition clearance now require simultaneous regulatory choreography.</p><h2>Early Regulatory Mapping</h2><p>Successful transactions begin with pre-signing jurisdictional triage. Identifying sensitive sectors—from semiconductor supply chains to critical energy infrastructure—allows parties to draft realistic long-stop dates and bespoke risk-allocation clauses.</p><h2>Structuring Remedies Proactively</h2><p>Boards should prepare clean-team protocols and structural carve-out options well before Phase I filings. Regulators increasingly favour clear, self-executing commitments over behavioural undertakings.</p>',
                'featuredOnHome' => true,
            ],
            [
                'slug' => 'unified-patent-court-strategic-playbook',
                'title' => 'The Unified Patent Court: Two Years of Strategic Enforcement Lessons',
                'cat' => 'intellectual-property',
                'author' => 'claire-dubois',
                'practice' => 'intellectual-property',
                'image' => 'hero-headquarters.jpg',
                'date' => '2026-11-04 09:00:00',
                'summary' => 'Key procedural takeaways from recent UPC preliminary injunction rulings and what they mean for European patent portfolios.',
                'bodyContent' => '<p>The Unified Patent Court (UPC) has rapidly established itself as a decisive forum for pan-European patent litigation. Speed—often reaching merits hearings within twelve months—has fundamentally altered settlement leverage for both patentees and challengers.</p><h2>Preliminary Injunctions & Validity Scrutiny</h2><p>Divisions have demonstrated willingness to grant cross-border preliminary injunctions where urgency and technical validity are persuasively documented. Conversely, defendants are leveraging central revocation actions to apply pressure across multiple jurisdictions simultaneously.</p>',
                'featuredOnHome' => true,
            ],
            [
                'slug' => 'ai-governance-and-board-fiduciary-duties',
                'title' => 'AI Governance in the Boardroom: Fiduciary Oversight Beyond Compliance',
                'cat' => 'corporate-governance',
                'author' => 'david-okafor',
                'practice' => 'business-advisory',
                'image' => 'about-boardroom.jpg',
                'date' => '2026-10-22 09:00:00',
                'summary' => 'Why enterprise deployment of generative and agentic AI requires board-level risk frameworks, vendor indemnification, and clear accountability.',
                'bodyContent' => '<p>As enterprises embed automated decision-making across financial, HR, and customer-facing workflows, AI governance has moved from an IT policy question to a core boardroom fiduciary responsibility.</p><h2>Contractual Risk & Provenance</h2><p>General counsel must scrutinise training-data warranties, output indemnification caps, and model-drift monitoring obligations when contracting with foundation model vendors.</p>',
                'featuredOnHome' => true,
            ],
            [
                'slug' => 'enforcing-arbitral-awards-against-sovereign-entities',
                'title' => 'Enforcing International Arbitral Awards Against Sovereign and State-Owned Entities',
                'cat' => 'cross-border-disputes',
                'author' => 'marcus-thorne',
                'practice' => 'dispute-resolution',
                'image' => 'hero-headquarters.jpg',
                'date' => '2026-10-08 09:00:00',
                'summary' => 'Practical strategies for overcoming state immunity defences and tracing commercial assets across major financial centres.',
                'bodyContent' => '<p>Securing a favourable arbitral award is often only half the battle when the counterparty is a sovereign state or state-owned enterprise. Effective enforcement requires early asset-tracing and careful navigation of commercial-purpose exceptions under the New York Convention and national immunity statutes.</p>',
                'featuredOnHome' => false,
            ],
            [
                'slug' => 'executive-mobility-and-restrictive-covenants',
                'title' => 'Cross-Border Executive Mobility: Drafting Enforceable Non-Competes in 2026',
                'cat' => 'employment-labour',
                'author' => 'sophia-chen',
                'practice' => 'employment-and-labour-law',
                'image' => 'about-boardroom.jpg',
                'date' => '2026-09-25 09:00:00',
                'summary' => 'With tightening statutory limits on post-termination restrictions, employers must rely on garden leave, deferred equity, and tailored confidentiality.',
                'bodyContent' => '<p>Across the UK, US, and Continental Europe, courts and legislators continue to narrow the permissible scope of post-termination non-compete clauses. Multinational employers are shifting toward holistic retention architectures combining garden leave with long-term incentive forfeiture provisions.</p>',
                'featuredOnHome' => false,
            ],
            [
                'slug' => 'net-zero-commercial-leases-and-esg-financing',
                'title' => 'Green Leases & ESG-Linked Real Estate Finance: Aligning Landlord and Occupier Incentives',
                'cat' => 'real-estate-esg',
                'author' => 'julian-hart',
                'practice' => 'real-estate-and-property-law',
                'image' => 'hero-headquarters.jpg',
                'date' => '2026-09-10 09:00:00',
                'summary' => 'How institutional landlords and corporate tenants are structuring capital expenditure sharing and data transparency in modern commercial leases.',
                'bodyContent' => '<p>Institutional lenders increasingly tie margin ratchets on real estate facilities to verified building energy performance. As a result, green lease clauses covering metering data access, fit-out sustainability standards, and retrofit cost recovery have become central to commercial negotiations.</p>',
                'featuredOnHome' => false,
            ],
        ];

        foreach ($articles as $data) {
            $existing = Entry::find()->sectionId($section->id)->slug($data['slug'])->one();
            if ($existing) {
                continue;
            }

            $entry = new Entry();
            $entry->sectionId = $section->id;
            $entry->typeId = $entryType->id;
            $entry->title = $data['title'];
            $entry->slug = $data['slug'];
            $entry->postDate = new \DateTime($data['date']);
            $entry->setFieldValues([
                'featuredImage' => isset($this->assets[$data['image']]) ? [$this->assets[$data['image']]->id] : [],
                'insightCategory' => isset($this->categories[$data['cat']]) ? [$this->categories[$data['cat']]->id] : [],
                'authorProfile' => isset($this->team[$data['author']]) ? [$this->team[$data['author']]->id] : [],
                'relatedPracticeAreas' => isset($this->practices[$data['practice']]) ? [$this->practices[$data['practice']]->id] : [],
                'summary' => $data['summary'],
                'bodyContent' => $data['bodyContent'],
                'featuredOnHome' => $data['featuredOnHome'],
                'seoTitle' => $data['title'],
                'seoDescription' => $data['summary'],
            ]);

            Craft::$app->getElements()->saveElement($entry);
        }
    }

    private function seedCareers(): void
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('careers');
        $entryType = $section->getEntryTypes()[0];

        $jobs = [
            [
                'slug' => 'senior-associate-corporate-ma',
                'title' => 'Senior Associate — Cross-Border Corporate & M&A',
                'practice' => 'corporate-and-commercial-law',
                'jobLocation' => 'London (Hybrid)',
                'employmentType' => 'Full-time',
                'summary' => 'Join our flagship Corporate & M&A group advising international boards and private capital sponsors on complex cross-border transactions.',
                'bodyContent' => '<p>We are seeking a 5–8 PQE Corporate &amp; M&amp;A Senior Associate to take a leading role on high-value acquisitions, joint ventures, and corporate reorganisations.</p>',
                'responsibilities' => '<ul><li>Lead drafting and negotiation of share purchase agreements, shareholders’ agreements, and ancillary transaction documents.</li><li>Manage multi-jurisdictional due diligence and coordinate international local counsel.</li><li>Mentor junior associates and contribute to client business development.</li></ul>',
                'requirements' => '<ul><li>Qualified Solicitor (England &amp; Wales) or equivalent common-law qualification with 5–8 years’ post-qualification experience.</li><li>Strong track record in private M&amp;A or private equity transactions at a leading international firm.</li><li>Exceptional commercial judgement and client communication skills.</li></ul>',
            ],
            [
                'slug' => 'counsel-intellectual-property-technology',
                'title' => 'IP & Technology Counsel',
                'practice' => 'intellectual-property',
                'jobLocation' => 'Geneva or London',
                'employmentType' => 'Full-time',
                'summary' => 'Advise global technology and life sciences clients on patent strategy, UPC litigation, and commercial AI licensing.',
                'bodyContent' => '<p>Our Intellectual Property practice is expanding to meet growing demand across European patent enforcement and AI-era commercial contracting.</p>',
                'responsibilities' => '<ul><li>Manage complex multi-jurisdictional patent litigation and licensing negotiations.</li><li>Advise R&amp;D teams on IP structuring, trade secrets, and regulatory compliance.</li></ul>',
                'requirements' => '<ul><li>6+ years of specialised IP litigation or technology transactions experience.</li><li>Technical or scientific undergraduate background advantageous.</li></ul>',
            ],
            [
                'slug' => 'associate-international-arbitration',
                'title' => 'Associate — International Arbitration & Disputes',
                'practice' => 'dispute-resolution',
                'jobLocation' => 'London',
                'employmentType' => 'Full-time',
                'summary' => 'Work directly with King’s Counsel and senior partners on high-value ICC, LCIA, and commercial court disputes.',
                'bodyContent' => '<p>An exceptional opportunity for a 2–5 PQE litigator to gain hands-on advocacy and case strategy experience in international commercial and investment arbitration.</p>',
                'responsibilities' => '<ul><li>Draft memorials, witness statements, and procedural submissions.</li><li>Coordinate expert witnesses and quantum analyses in complex disputes.</li></ul>',
                'requirements' => '<ul><li>2–5 years’ PQE in commercial litigation or international arbitration.</li><li>Fluency in a second European language is welcomed.</li></ul>',
            ],
            [
                'slug' => 'senior-consultant-business-advisory',
                'title' => 'Senior Consultant — Regulatory & Business Advisory',
                'practice' => 'business-advisory',
                'jobLocation' => 'New York or London',
                'employmentType' => 'Full-time',
                'summary' => 'Bridge legal strategy and commercial execution for multinational clients navigating market entry and ESG governance.',
                'bodyContent' => '<p>We invite applications from dual-qualified lawyers or strategy consultants with deep experience in regulatory risk, antitrust, and corporate transformation.</p>',
                'responsibilities' => '<ul><li>Deliver board-level regulatory readiness assessments and market-entry roadmaps.</li><li>Collaborate across practice groups to craft integrated commercial solutions.</li></ul>',
                'requirements' => '<ul><li>4+ years in legal advisory, management consulting, or corporate strategy.</li><li>Analytical rigour and executive presentation polish.</li></ul>',
            ],
        ];

        foreach ($jobs as $data) {
            $existing = Entry::find()->sectionId($section->id)->slug($data['slug'])->one();
            if ($existing) {
                continue;
            }

            $entry = new Entry();
            $entry->sectionId = $section->id;
            $entry->typeId = $entryType->id;
            $entry->title = $data['title'];
            $entry->slug = $data['slug'];
            $entry->setFieldValues([
                'department' => isset($this->practices[$data['practice']]) ? [$this->practices[$data['practice']]->id] : [],
                'jobLocation' => $data['jobLocation'],
                'employmentType' => $data['employmentType'],
                'summary' => $data['summary'],
                'bodyContent' => $data['bodyContent'],
                'responsibilities' => $data['responsibilities'],
                'requirements' => $data['requirements'],
                'seoTitle' => $data['title'] . ' | Careers at Meridian',
                'seoDescription' => $data['summary'],
            ]);

            Craft::$app->getElements()->saveElement($entry);
        }
    }

    private function seedSingles(): void
    {
        $entriesService = Craft::$app->getEntries();

        // 1. Homepage
        $home = Entry::find()->section('home')->one();
        if ($home) {
            $home->setFieldValues([
                'heroEyebrow' => 'International Law & Strategic Advisory',
                'heroHeading' => 'Clarity, Precision, and Counsel for Complex Global Decisions.',
                'heroSubheading' => 'Meridian Legal & Consulting advises multinational corporations, financial institutions, and founders across cross-border transactions, high-stakes disputes, and regulatory strategy.',
                'heroImage' => isset($this->assets['hero-headquarters.jpg']) ? [$this->assets['hero-headquarters.jpg']->id] : [],
                'heroCtaLabel' => 'Request a Consultation',
                'heroCtaUrl' => '/contact#consultation',
                'sectionHeading' => 'An International Firm Built for Consequential Moments',
                'introduction' => 'Founded on the principle that legal excellence must be inseparable from commercial foresight, Meridian brings together senior partners across London, New York, Geneva, and Singapore.',
                'bodyContent' => '<p>We reject unnecessary complexity. Every engagement is led by experienced partners who combine deep jurisdictional mastery with pragmatic business judgement—helping our clients move decisively in uncertain markets.</p>',
                'featuredImage' => isset($this->assets['about-boardroom.jpg']) ? [$this->assets['about-boardroom.jpg']->id] : [],
                'whyChooseMeridian' => [
                    ['type' => 'pillarItem', 'fields' => ['pillarStat' => '40+ Jurisdictions', 'pillarTitle' => 'Cross-Border Fluency', 'pillarDescription' => 'Seamless coordination across common-law and civil-law systems from London, New York, Geneva, and Singapore.']],
                    ['type' => 'pillarItem', 'fields' => ['pillarStat' => '100% Partner-Led', 'pillarTitle' => 'Senior Accountability', 'pillarDescription' => 'Every mandate is actively directed by senior partners from initial structuring through final execution.']],
                    ['type' => 'pillarItem', 'fields' => ['pillarStat' => 'Integrated Counsel', 'pillarTitle' => 'Law Meets Strategy', 'pillarDescription' => 'Legal rigour paired with commercial advisory to turn regulatory complexity into strategic advantage.']],
                    ['type' => 'pillarItem', 'fields' => ['pillarStat' => '24/7 Responsiveness', 'pillarTitle' => 'Disciplined Execution', 'pillarDescription' => 'Clear timelines, transparent governance, and decisive communication when stakes are highest.']],
                ],
                'ctaHeading' => 'Discuss Your Mandate With Our Partners',
                'ctaBody' => 'Whether you are structuring a cross-border acquisition, protecting critical IP, or resolving a complex dispute, our senior team is ready to assist.',
                'ctaLabel' => 'Schedule a Confidential Consultation',
                'ctaUrl' => '/contact#consultation',
                'seoTitle' => 'Meridian Legal & Consulting | International Law & Business Advisory',
                'seoDescription' => 'Meridian Legal & Consulting is an international law and business consulting firm advising global enterprises on corporate law, IP, disputes, employment, and strategic advisory.',
            ]);
            Craft::$app->getElements()->saveElement($home);
        }

        // 2. About Us
        $about = Entry::find()->section('about')->one();
        if ($about) {
            $about->setFieldValues([
                'heroEyebrow' => 'About Meridian',
                'heroHeading' => 'Independent Thinking. Global Perspective.',
                'heroSubheading' => 'Since our founding, Meridian Legal & Consulting has been dedicated to delivering measured, commercially astute counsel to the world’s most ambitious organisations.',
                'heroImage' => isset($this->assets['about-boardroom.jpg']) ? [$this->assets['about-boardroom.jpg']->id] : [],
                'introduction' => 'Meridian was established to offer an alternative to fragmented, high-volume legal factories: a focused international partnership where senior judgement, intellectual rigour, and client trust define every relationship.',
                'pageBuilder' => [
                    [
                        'type' => 'twoColumnSection',
                        'fields' => [
                            'sectionHeading' => 'Our Mission & Professional Approach',
                            'introduction' => 'We measure our success by the durability of our clients’ outcomes—not by billable volume.',
                            'bodyContent' => '<p>Our multidisciplinary model integrates specialist legal teams with seasoned business consultants. Rather than delivering abstract legal memoranda, we provide clear options, quantified risk assessments, and actionable execution plans.</p><p>Clients rely on Meridian when matters cross borders, involve competing regulators, or demand discretion at the highest corporate level.</p>',
                            'featuredImage' => isset($this->assets['hero-headquarters.jpg']) ? [$this->assets['hero-headquarters.jpg']->id] : [],
                        ],
                    ],
                    [
                        'type' => 'statsBand',
                        'fields' => [
                            'sectionHeading' => 'Meridian in Numbers',
                            'statsTable' => [
                                ['metric' => '$48B+', 'label' => 'Cross-border transactions advised'],
                                ['metric' => '4 Global Hubs', 'label' => 'London, New York, Geneva & Singapore'],
                                ['metric' => '94%', 'label' => 'Multi-year client retention rate'],
                                ['metric' => '25+ Years', 'label' => 'Of international legal leadership'],
                            ],
                        ],
                    ],
                    [
                        'type' => 'valuesGrid',
                        'fields' => [
                            'sectionHeading' => 'Core Values',
                            'introduction' => 'Four enduring principles guide our partnership and every client mandate.',
                            'itemsTable' => [
                                ['heading' => 'Intellectual Rigour', 'description' => 'We interrogate every assumption, precedent, and commercial angle to build airtight legal strategies.'],
                                ['heading' => 'Uncompromising Integrity', 'description' => 'Independent judgement and strict confidentiality form the bedrock of our client relationships.'],
                                ['heading' => 'Commercial Clarity', 'description' => 'We communicate in plain, decisive language focused on business objectives and measurable outcomes.'],
                                ['heading' => 'Global Stewardship', 'description' => 'We invest in diverse talent, sustainable governance, and pro bono access to justice across our communities.'],
                            ],
                        ],
                    ],
                    [
                        'type' => 'timelineSection',
                        'fields' => [
                            'sectionHeading' => 'Firm History & Milestones',
                            'itemsTable' => [
                                ['heading' => '2001', 'description' => 'Founded in London by four corporate and arbitration partners as an independent boutique practice.'],
                                ['heading' => '2008', 'description' => 'Opened the Geneva office to anchor our European Intellectual Property and International Arbitration practices.'],
                                ['heading' => '2015', 'description' => 'Launched Meridian Business Advisory and expanded into New York to serve transatlantic institutional clients.'],
                                ['heading' => '2021', 'description' => 'Established our Singapore hub, creating a 24-hour global corridor across EMEA, the Americas, and APAC.'],
                            ],
                        ],
                    ],
                ],
                'ctaHeading' => 'Meet the Partners Leading Our Practice',
                'ctaBody' => 'Explore the backgrounds, qualifications, and track records of Meridian’s global leadership team.',
                'ctaLabel' => 'Explore Our Team',
                'ctaUrl' => '/team',
                'seoTitle' => 'About Us | Meridian Legal & Consulting',
                'seoDescription' => 'Learn about Meridian Legal & Consulting’s mission, core values, leadership, and 25-year history as an international law and business advisory firm.',
            ]);
            Craft::$app->getElements()->saveElement($about);
        }

        // 3. Practice Areas Index
        $paIndex = Entry::find()->section('practiceAreasIndex')->one();
        if ($paIndex) {
            $paIndex->setFieldValues([
                'heroEyebrow' => 'Capabilities',
                'heroHeading' => 'Practice Areas',
                'heroSubheading' => 'Focused expertise across six core disciplines, uniting legal authority with strategic business advisory.',
                'introduction' => 'Each Meridian practice group is led by recognised authorities in their field, collaborating seamlessly across borders and industries.',
                'ctaHeading' => 'Require Tailored Cross-Practice Counsel?',
                'ctaBody' => 'Contact our client intake partners to assemble a bespoke multidisciplinary team for your organisation.',
                'ctaLabel' => 'Request a Consultation',
                'ctaUrl' => '/contact#consultation',
                'seoTitle' => 'Practice Areas | Meridian Legal & Consulting',
                'seoDescription' => 'Explore Meridian Legal & Consulting’s six core practice areas: Corporate & Commercial Law, IP, Employment, Dispute Resolution, Business Advisory, and Real Estate.',
            ]);
            Craft::$app->getElements()->saveElement($paIndex);
        }

        // 4. Team Index
        $teamIndex = Entry::find()->section('teamIndex')->one();
        if ($teamIndex) {
            $teamIndex->setFieldValues([
                'heroEyebrow' => 'Leadership & Counsel',
                'heroHeading' => 'Our Team',
                'heroSubheading' => 'Experienced partners and consultants united by intellectual rigour and a commitment to client outcomes.',
                'introduction' => 'Our professionals bring decades of experience across international courts, arbitral tribunals, boardrooms, and regulatory bodies.',
                'ctaHeading' => 'Interested in Joining Meridian?',
                'ctaBody' => 'We welcome accomplished lawyers and strategic consultants who share our commitment to excellence.',
                'ctaLabel' => 'View Open Positions',
                'ctaUrl' => '/careers',
                'seoTitle' => 'Our Team | Meridian Legal & Consulting',
                'seoDescription' => 'Meet the partners and senior consultants at Meridian Legal & Consulting across London, New York, Geneva, and Singapore.',
            ]);
            Craft::$app->getElements()->saveElement($teamIndex);
        }

        // 5. Insights Index
        $insightsIndex = Entry::find()->section('insightsIndex')->one();
        if ($insightsIndex) {
            $insightsIndex->setFieldValues([
                'heroEyebrow' => 'Editorial & Publications',
                'heroHeading' => 'Insights & Publications',
                'heroSubheading' => 'Analysis, regulatory briefings, and thought leadership from our international partners.',
                'introduction' => 'Stay informed on developments shaping cross-border transactions, intellectual property, workforce governance, and dispute resolution.',
                'seoTitle' => 'Insights & Publications | Meridian Legal & Consulting',
                'seoDescription' => 'Read legal briefings, market commentary, and publications from Meridian Legal & Consulting partners.',
            ]);
            Craft::$app->getElements()->saveElement($insightsIndex);
        }

        // 6. Careers Index
        $careersIndex = Entry::find()->section('careersIndex')->one();
        if ($careersIndex) {
            $careersIndex->setFieldValues([
                'heroEyebrow' => 'Careers at Meridian',
                'heroHeading' => 'Build an Extraordinary Practice',
                'heroSubheading' => 'We cultivate independent thinkers who thrive on complex, consequential international work.',
                'introduction' => 'At Meridian, associates and consultants work closely with senior partners from day one, gaining direct exposure to landmark transactions and international disputes.',
                'bodyContent' => '<p>We offer a collaborative, meritocratic culture supported by competitive global compensation, structured mentorship across offices, and flexible hybrid working arrangements.</p>',
                'seoTitle' => 'Careers | Meridian Legal & Consulting',
                'seoDescription' => 'Explore open legal and business consulting roles at Meridian Legal & Consulting.',
            ]);
            Craft::$app->getElements()->saveElement($careersIndex);
        }

        // 7. Contact Page
        $contact = Entry::find()->section('contact')->one();
        if ($contact) {
            $contact->setFieldValues([
                'heroEyebrow' => 'Get in Touch',
                'heroHeading' => 'Contact & Consultation',
                'heroSubheading' => 'Connect with our global offices or schedule a confidential consultation with a Meridian partner.',
                'introduction' => 'All enquiries are treated in strict confidence. Please use the general contact form or select the consultation tab to specify your practice area and preferred office.',
                'seoTitle' => 'Contact Us | Meridian Legal & Consulting',
                'seoDescription' => 'Contact Meridian Legal & Consulting offices in London, New York, Geneva, and Singapore, or request a confidential consultation.',
            ]);
            Craft::$app->getElements()->saveElement($contact);
        }

        // 8. Privacy & Cookie Policy
        $privacy = Entry::find()->section('privacyPolicy')->one();
        if ($privacy) {
            $privacy->setFieldValues([
                'heroEyebrow' => 'Governance & Compliance',
                'heroHeading' => 'Privacy & Cookie Policy',
                'introduction' => 'Meridian Legal & Consulting is committed to safeguarding personal data in accordance with applicable data protection laws, including UK/EU GDPR.',
                'bodyContent' => '<h2>1. Information We Collect</h2><p>When you submit a contact, consultation, or career enquiry, we collect only the contact details and context you provide so our team can respond to your request.</p><h2>2. Cookies & Analytics</h2><p>We use strictly necessary cookies to ensure site security (including CSRF protection) and session integrity. Optional analytics cookies (Google Analytics 4 / Google Tag Manager) are only activated if you explicitly grant consent via our cookie preferences banner.</p><h2>3. Your Rights</h2><p>You may withdraw consent, request access to, or request deletion of your personal data at any time by contacting <a href="mailto:privacy@meridianlegal.example">privacy@meridianlegal.example</a>.</p>',
                'seoTitle' => 'Privacy & Cookie Policy | Meridian Legal & Consulting',
                'seoDescription' => 'Read Meridian Legal & Consulting’s Privacy and Cookie Policy.',
            ]);
            Craft::$app->getElements()->saveElement($privacy);
        }
    }

    private function seedGlobals(): void
    {
        $globalsService = Craft::$app->getGlobals();

        $siteSettings = $globalsService->getSetByHandle('siteSettings');
        if ($siteSettings) {
            $siteSettings->setFieldValues([
                'firmName' => 'Meridian Legal & Consulting',
                'firmTagline' => 'International law and strategic business advisory across London, New York, Geneva, and Singapore.',
                'copyrightText' => '© ' . date('Y') . ' Meridian Legal & Consulting LLP. All rights reserved.',
                'cookieBannerText' => 'We use essential cookies to keep this site secure and functional. With your permission, we also use analytics cookies to understand how visitors engage with our insights and services.',
                'seoTitle' => 'Meridian Legal & Consulting | International Law & Business Advisory',
                'seoDescription' => 'Premium international law and strategic consulting firm advising global enterprises, institutions, and founders.',
                'seoImage' => isset($this->assets['hero-headquarters.jpg']) ? [$this->assets['hero-headquarters.jpg']->id] : [],
                'mapsEmbedZoom' => 15,
            ]);
            Craft::$app->getElements()->saveElement($siteSettings);
        }

        $navigation = $globalsService->getSetByHandle('navigation');
        if ($navigation) {
            $navigation->setFieldValues([
                'primaryNav' => [
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'About', 'navUrl' => '/about', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Practice Areas', 'navUrl' => '/practice-areas', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Our Team', 'navUrl' => '/team', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Insights', 'navUrl' => '/insights', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Careers', 'navUrl' => '/careers', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Contact', 'navUrl' => '/contact', 'openInNewTab' => false]],
                ],
                'footerLinks' => [
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'About Us', 'navUrl' => '/about', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Practice Areas', 'navUrl' => '/practice-areas', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Our Team', 'navUrl' => '/team', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Insights', 'navUrl' => '/insights', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Careers', 'navUrl' => '/careers', 'openInNewTab' => false]],
                    ['type' => 'navItem', 'fields' => ['navLabel' => 'Privacy & Cookies', 'navUrl' => '/privacy-policy', 'openInNewTab' => false]],
                ],
            ]);
            Craft::$app->getElements()->saveElement($navigation);
        }

        $contactInfo = $globalsService->getSetByHandle('contactInfo');
        if ($contactInfo) {
            $contactInfo->setFieldValues([
                'primaryEmail' => 'enquiries@meridianlegal.example',
                'primaryPhone' => '+44 20 7946 0100',
                'socialLinkedIn' => 'https://www.linkedin.com',
                'socialX' => 'https://x.com',
                'offices' => [
                    [
                        'type' => 'officeItem',
                        'fields' => [
                            'officeCity' => 'London (Headquarters)',
                            'officeAddress' => "22 Bishopsgate, Level 34\nLondon EC2N 4BQ, United Kingdom",
                            'officePhone' => '+44 20 7946 0100',
                            'officeEmail' => 'london@meridianlegal.example',
                            'officeHours' => 'Mon–Fri, 08:30–19:00 GMT',
                            'latitude' => '51.5145',
                            'longitude' => '-0.0825',
                        ],
                    ],
                    [
                        'type' => 'officeItem',
                        'fields' => [
                            'officeCity' => 'New York',
                            'officeAddress' => "One Vanderbilt Avenue, 42nd Floor\nNew York, NY 10017, United States",
                            'officePhone' => '+1 212 555 0180',
                            'officeEmail' => 'newyork@meridianlegal.example',
                            'officeHours' => 'Mon–Fri, 08:30–18:30 EST',
                            'latitude' => '40.7530',
                            'longitude' => '-73.9785',
                        ],
                    ],
                    [
                        'type' => 'officeItem',
                        'fields' => [
                            'officeCity' => 'Geneva',
                            'officeAddress' => "Rue du Rhône 42\n1204 Genève, Switzerland",
                            'officePhone' => '+41 22 555 0140',
                            'officeEmail' => 'geneva@meridianlegal.example',
                            'officeHours' => 'Mon–Fri, 08:30–18:30 CET',
                            'latitude' => '46.2036',
                            'longitude' => '6.1481',
                        ],
                    ],
                    [
                        'type' => 'officeItem',
                        'fields' => [
                            'officeCity' => 'Singapore',
                            'officeAddress' => "Marina Bay Financial Centre Tower 2, #28-04\nSingapore 018983",
                            'officePhone' => '+65 6555 0190',
                            'officeEmail' => 'singapore@meridianlegal.example',
                            'officeHours' => 'Mon–Fri, 09:00–18:30 SGT',
                            'latitude' => '1.2793',
                            'longitude' => '103.8543',
                        ],
                    ],
                ],
            ]);
            Craft::$app->getElements()->saveElement($contactInfo);
        }
    }
}
