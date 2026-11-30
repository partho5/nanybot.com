<?php

namespace App\Enums;

/** schema.org / Google `applicationCategory` values for SoftwareApplication. */
enum SoftwareCategory: string
{
    case Business = 'BusinessApplication';
    case Communication = 'CommunicationApplication';
    case Design = 'DesignApplication';
    case DesktopEnhancement = 'DesktopEnhancementApplication';
    case Developer = 'DeveloperApplication';
    case Educational = 'EducationalApplication';
    case Entertainment = 'EntertainmentApplication';
    case Finance = 'FinanceApplication';
    case Game = 'GameApplication';
    case Health = 'HealthApplication';
    case Home = 'HomeApplication';
    case Lifestyle = 'LifestyleApplication';
    case Multimedia = 'MultimediaApplication';
    case Reference = 'ReferenceApplication';
    case Security = 'SecurityApplication';
    case SocialNetworking = 'SocialNetworkingApplication';
    case Utilities = 'UtilitiesApplication';

    public function label(): string
    {
        return match ($this) {
            self::Business => 'Business',
            self::Communication => 'Communication',
            self::Design => 'Design',
            self::DesktopEnhancement => 'Desktop enhancement',
            self::Developer => 'Developer tools',
            self::Educational => 'Education',
            self::Entertainment => 'Entertainment',
            self::Finance => 'Finance',
            self::Game => 'Game',
            self::Health => 'Health',
            self::Home => 'Home',
            self::Lifestyle => 'Lifestyle',
            self::Multimedia => 'Multimedia',
            self::Reference => 'Reference',
            self::Security => 'Security',
            self::SocialNetworking => 'Social networking',
            self::Utilities => 'Utilities',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
