<?php

// Sandbox fixture for SEO Bridge (Joomla): a tag, a tag template with the SEO element, a menu item
// that links to the tag, and a Meta Description on the en-GB content language. Argument "on" creates
// them and prints "tag=<id>"; "titled" does the same with a Browser Page Title on the menu item (Joomla
// finds the item from the tag's URL by itself); "off" removes them.
$mode = $argv[1] ?? '';
$on = in_array($mode, ['on', 'titled'], true);
require '/var/www/html/configuration.php';
$c = new JConfig();
$db = new mysqli($c->host, $c->user, $c->password, $c->db);
$p = $c->dbprefix;
$backup = '/tmp/seo-bridge-language-metadesc.txt';

// Always start clean. Both tables are nested sets; the fixture's nodes are the last leaves.
foreach (["{$p}menu", "{$p}tags"] as $table) {
    while ($node = $db->query("SELECT id, rgt FROM $table WHERE alias = 'seo-bridge-tag' LIMIT 1")->fetch_row()) {
        $db->query("DELETE FROM $table WHERE id = {$node[0]}");
        $db->query("UPDATE $table SET rgt = rgt - 2 WHERE rgt > {$node[1]}");
        $db->query("UPDATE $table SET lft = lft - 2 WHERE lft > {$node[1]}");
    }
}

$language = static function (string $description) use ($db, $p): void {
    $stmt = $db->prepare("UPDATE {$p}languages SET metadesc = ? WHERE lang_code = 'en-GB'");
    $stmt->bind_param('s', $description);
    $stmt->execute();
};

if (is_file($backup)) {
    $language((string) file_get_contents($backup));
    unlink($backup);
}

$row = $db->query("SELECT custom_data FROM {$p}extensions WHERE element = 'yootheme' AND folder = 'system'")->fetch_row();
$data = json_decode($row[0] ?: '{}', true) ?: [];
unset($data['templates']['seobridgetag']);

if ($on) {
    file_put_contents($backup, (string) $db->query("SELECT metadesc FROM {$p}languages WHERE lang_code = 'en-GB'")->fetch_row()[0]);
    $language('Language default description.');

    $append = static function (string $table) use ($db): int {
        $right = (int) $db->query("SELECT rgt FROM $table WHERE parent_id = 0 ORDER BY id LIMIT 1")->fetch_row()[0];
        $db->query("UPDATE $table SET rgt = rgt + 2 WHERE parent_id = 0 AND rgt = $right");

        return $right;
    };

    $left = $append("{$p}tags");
    $db->query("INSERT INTO {$p}tags (parent_id, lft, rgt, level, path, title, alias, note, description, published, access,
        params, metadesc, metakey, metadata, created_time, modified_time, images, urls, language)
        VALUES (1, $left, $left + 1, 1, 'seo-bridge-tag', 'SEO Bridge tag', 'seo-bridge-tag', '', '', 1, 1,
        '{}', '', '', '{}', NOW(), NOW(), '{}', '{}', '*')");
    $tag = $db->insert_id;

    $left = $append("{$p}menu");
    $params = json_encode($mode === 'titled' ? ['page_title' => 'Tag title written by hand'] : new stdClass());
    $db->query("INSERT INTO {$p}menu (menutype, title, alias, note, path, link, type, published, parent_id, level,
        component_id, browserNav, access, img, template_style_id, params, lft, rgt, home, language, client_id)
        SELECT 'mainmenu', 'SEO Bridge tag', 'seo-bridge-tag', '', 'seo-bridge-tag',
        'index.php?option=com_tags&view=tag&id[0]=$tag', 'component', 1, 1, 1, extension_id, 0, 1, '', 0,
        '$params', $left, $left + 1, 0, '*', 0
        FROM {$p}extensions WHERE element = 'com_tags' AND type = 'component'");
    echo "tag=$tag\n";

    $element = ['type' => 'seo_bridge', 'props' => [
        'seo_title' => 'Tag element title',
        'seo_description' => 'Tag element description.',
        'seo_image' => 'images/joomla_black.png',
    ]];
    $data['templates']['seobridgetag'] = ['query' => [], 'type' => 'com_tags.tag', 'name' => 'SEO Bridge tag', 'layout' => [
        'type' => 'layout', 'version' => '5.0.60', 'children' => [[
            'type' => 'section', 'props' => new stdClass(), 'children' => [[
                'type' => 'row', 'children' => [['type' => 'column', 'props' => new stdClass(), 'children' => [$element]]],
            ]],
        ]],
    ]];
}

$json = json_encode($data, JSON_UNESCAPED_SLASHES);
$stmt = $db->prepare("UPDATE {$p}extensions SET custom_data = ? WHERE element = 'yootheme' AND folder = 'system'");
$stmt->bind_param('s', $json);
$stmt->execute();
