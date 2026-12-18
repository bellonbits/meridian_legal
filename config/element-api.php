<?php
/**
 * Craft CMS Element API Configuration
 *
 * Exposes read-only JSON endpoints for Practice Areas, Team Members, and Insights.
 */

use craft\elements\Entry;

return [
    'endpoints' => [
        'api/v1/practice-areas.json' => function () {
            return [
                'elementType' => Entry::class,
                'criteria' => ['section' => 'practiceAreas'],
                'paginate' => false,
                'transformer' => function (Entry $entry) {
                    $img = $entry->featuredImage->one();
                    return [
                        'id' => $entry->id,
                        'title' => $entry->title,
                        'slug' => $entry->slug,
                        'url' => $entry->url,
                        'introduction' => $entry->introduction,
                        'featuredImage' => $img ? ['url' => $img->url, 'alt' => $img->alt] : null,
                    ];
                },
            ];
        },
        'api/v1/team.json' => function () {
            return [
                'elementType' => Entry::class,
                'criteria' => ['section' => 'teamMembers'],
                'paginate' => false,
                'transformer' => function (Entry $entry) {
                    $photo = $entry->profilePhoto->one();
                    return [
                        'id' => $entry->id,
                        'name' => $entry->title,
                        'slug' => $entry->slug,
                        'url' => $entry->url,
                        'professionalTitle' => $entry->professionalTitle,
                        'officeLocation' => $entry->officeLocation,
                        'photo' => $photo ? ['url' => $photo->url, 'alt' => $photo->alt] : null,
                    ];
                },
            ];
        },
        'api/v1/insights.json' => function () {
            return [
                'elementType' => Entry::class,
                'criteria' => [
                    'section' => 'insights',
                    'orderBy' => 'postDate desc',
                ],
                'elementsPerPage' => 10,
                'transformer' => function (Entry $entry) {
                    $cat = $entry->insightCategory->one();
                    $author = $entry->authorProfile->one();
                    return [
                        'id' => $entry->id,
                        'title' => $entry->title,
                        'slug' => $entry->slug,
                        'url' => $entry->url,
                        'summary' => $entry->summary,
                        'postDate' => $entry->postDate?->format(\DateTime::ATOM),
                        'category' => $cat?->title,
                        'author' => $author ? ['name' => $author->title, 'url' => $author->url] : null,
                    ];
                },
            ];
        },
    ],
];
