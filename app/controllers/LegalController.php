<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\View;

class LegalController
{
    private function renderLegal(string $view, array $seo): void
    {
        View::render('frontend/legal/' . $view, $seo + [
            'appName'   => config('app.name'),
            'updatedAt' => '2025-01-01', // bump when you edit the text
        ]);
    }

    public function faq(): void
    {
        $this->renderLegal('faq', [
            'title'           => 'Frequently Asked Questions',
            'metaDescription' => 'Answers to common questions about our time and date tools, accuracy, privacy and support.',
            'metaKeywords'    => 'time tool faq, timezone help, questions, support',
            'canonical'       => base_url('faq'),
            'robots'          => 'index, follow',
            'ogType'          => 'website',
            'ogImage'         => asset_url('images/og-faq.png'),
            'jsonLd'          => [
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type'          => 'Question',
                        'name'           => 'Are your time tools free to use?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Yes. All time and date tools are completely free, with no accounts, no ads and no usage limits.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'How accurate are the time zone conversions?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Time zone data is sourced from the IANA tz database and refreshed with each release. Daylight-saving transitions and historical offsets are handled per-zone. Where assumptions apply, we document them on the tool page.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Do you store what I calculate?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'No. Time and date calculations run entirely in your browser. We do not store your inputs or share them with third parties.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Can I rely on these tools for scheduling?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'The tools are provided for informational and planning purposes. For contractual or legal deadlines, always confirm against an authoritative source in the relevant jurisdiction.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Why does my city show a different offset than expected?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Cities follow the time zone rules of their governing region, which can change (e.g. DST or policy changes). We sync with the IANA database on each release; if you spot a stale offset, email info@onlinewebhub.com.',
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function privacy(): void
    {
        $this->renderLegal('privacy', [
            'title'           => 'Privacy Policy',
            'metaDescription' => 'How we collect, use and protect your data. We do not sell personal information.',
            'metaKeywords'    => 'privacy policy, data protection, GDPR',
            'canonical'       => base_url('privacy'),
            'robots'          => 'index, follow',
            'ogType'          => 'article',
            'ogImage'         => asset_url('images/og-privacy.png'),
        ]);
    }

    public function terms(): void
    {
        $this->renderLegal('terms', [
            'title'           => 'Terms of Service',
            'metaDescription' => 'The terms that govern your use of our website and time tools.',
            'metaKeywords'    => 'terms of service, terms of use, legal',
            'canonical'       => base_url('terms'),
            'robots'          => 'index, follow',
            'ogType'          => 'article',
            'ogImage'         => asset_url('images/og-terms.png'),
        ]);
    }

    public function cookies(): void
    {
        $this->renderLegal('cookies', [
            'title'           => 'Cookie Policy',
            'metaDescription' => 'Which cookies we use, why, and how you can control them.',
            'metaKeywords'    => 'cookie policy, cookies, tracking',
            'canonical'       => base_url('cookies'),
            'robots'          => 'index, follow',
            'ogType'          => 'article',
            'ogImage'         => asset_url('images/og-cookies.png'),
        ]);
    }
}