<?php

declare(strict_types=1);

namespace App\Admin\Menu;

final readonly class MenuItem
{
    private function __construct(
        public string $group,
        public string $label,
        public string $icon,
        public ?string $route,
        public ?string $url,
    ) {
    }

    /**
     * @param string $icon a key of App\Admin\Icons::PATHS
     */
    public static function page(string $group, string $label, string $icon, string $route): self
    {
        return new self($group, $label, $icon, $route, null);
    }

    public static function link(string $group, string $label, string $icon, string $url): self
    {
        return new self($group, $label, $icon, null, $url);
    }

    public function isCurrent(string $route): bool
    {
        return null !== $this->route && ($route === $this->route || str_starts_with($route, $this->route.'_'));
    }
}
