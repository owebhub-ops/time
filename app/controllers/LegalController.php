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
            'metaDescription' => 'Answers to common questions about our calculators, accuracy, privacy and support.',
            'metaKeywords'    => 'calculator faq, help, questions, support',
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
                        'name'           => 'Are your calculators free to use?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Yes. All calculators are completely free, with no accounts, no ads and no usage limits.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'How accurate are the results?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'Every formula is reviewed against primary sources such as published tax brackets, standard BMI thresholds and verified EMI schedules. Where assumptions apply, we document them.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Do you store what I calculate?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'No. Calculations run entirely in your browser. We do not store your inputs or share them with third parties.',
                        ],
                    ],
                    [
                        '@type'          => 'Question',
                        'name'           => 'Can I use these calculators for financial decisions?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text'  => 'The calculators are provided for informational purposes. They are not a substitute for professional financial, medical or legal advice.',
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
            'metaDescription' => 'The terms that govern your use of our website and calculators.',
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