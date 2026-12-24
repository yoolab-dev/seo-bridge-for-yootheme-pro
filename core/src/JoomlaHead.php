<?php

declare(strict_types=1);

namespace SeoBridge\Core;

/**
 * What a Joomla user set by hand wins over the SEO element, the same rule as with the WordPress
 * SEO plugins. These checks read only what Joomla itself already decided for the page.
 */
final class JoomlaHead
{
    /**
     * Joomla starts every page with a site-wide Meta Description (the content language's one, else
     * the global one) and replaces it with the article's, category's or menu item's own one when
     * set. Anything else than that default was therefore typed for this page.
     */
    public static function ownDescription(string $current, string $siteDefault): bool
    {
        $current = trim($current);

        return $current !== '' && $current !== trim($siteDefault);
    }

    /**
     * A "Browser Page Title" is set on a menu item, and Joomla uses it only when that item links
     * to the page being shown (same component, view and id).
     *
     * The request values are passed as Joomla's Input returns them: it filters an array element by
     * element, so a tag page ("id[0]=2") gives an array of ids, and so does its menu item's link.
     *
     * @param array<mixed> $menuQuery the active menu item's link query (option, view, id)
     */
    public static function ownTitle(array $menuQuery, string $pageTitle, mixed $option, mixed $view, mixed $id): bool
    {
        if (trim($pageTitle) === '' || ($menuQuery['option'] ?? null) !== $option || ($menuQuery['view'] ?? null) !== $view) {
            return false;
        }

        return !isset($menuQuery['id']) || array_intersect(self::ids($menuQuery['id']), self::ids($id)) !== [];
    }

    /** @return list<int> one id or a list of them; "12:alias" counts as 12 */
    private static function ids(mixed $ids): array
    {
        $ids = array_map(static fn(mixed $id): int => is_scalar($id) ? (int) $id : 0, array_values((array) $ids));

        return array_values(array_filter($ids, static fn(int $id): bool => $id > 0));
    }
}
