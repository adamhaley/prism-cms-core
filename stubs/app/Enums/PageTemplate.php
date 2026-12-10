<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabels;
use PrismCms\Contracts\PageTemplate as PageTemplateContract;
use PrismCms\Enums\PageSection;
use PrismCms\Templates\DescribesPageTemplate;

/**
 * The site's page templates. Each renders `resources/views/pages/{value}.blade.php`. Add a case,
 * its view and its label in `lang/en/enums.php` to add a template.
 */
enum PageTemplate: string implements PageTemplateContract
{
    use DescribesPageTemplate;
    use TranslatesLabels;

    case Home = 'home';
    case Standard = 'standard';
    case Service = 'service';
    case Contact = 'contact';
    case Faq = 'faq';

    /** @return list<PageSection> */
    public function sections(): array
    {
        return match ($this) {
            self::Home => [PageSection::Hero, PageSection::Content, PageSection::Buttons, PageSection::CallToAction],
            self::Standard => [PageSection::Hero, PageSection::HeroImage, PageSection::Content, PageSection::Bullets, PageSection::Buttons, PageSection::CircleImage, PageSection::CallToAction],
            self::Service => [PageSection::Hero, PageSection::HeroImage, PageSection::Content, PageSection::Bullets, PageSection::Buttons, PageSection::Card, PageSection::CallToAction],
            self::Contact, self::Faq => [PageSection::Hero, PageSection::Content],
        };
    }

    /** Standard and Service pages can be added and removed freely; the rest hold the site together. */
    public function isSystem(): bool
    {
        return ! in_array($this, [self::Standard, self::Service], true);
    }
}
