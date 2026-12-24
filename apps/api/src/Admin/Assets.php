<?php

declare(strict_types=1);

namespace App\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFunction;

/**
 * The files of public/admin-assets/, under a URL that changes with them: no browser keeps an old one.
 */
final readonly class Assets
{
    public function __construct(#[Autowire('%kernel.project_dir%/public/admin-assets/')] private string $folder)
    {
    }

    #[AsTwigFunction('admin_asset')]
    public function url(string $file): string
    {
        return '/admin-assets/'.$file.'?v='.substr((string) hash_file('xxh3', $this->folder.$file), 0, 8);
    }
}
