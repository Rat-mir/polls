<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Generates the diagram source and a machine-readable schema from actual MySQL metadata.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$db = DB::connection();
$schema = $db->getDatabaseName();
$tables = $db->select('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME', [$schema]);
$foreign = $db->select('SELECT k.TABLE_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=? AND k.REFERENCED_TABLE_NAME IS NOT NULL', [$schema]);
$domain = ['users', 'categories', 'polls', 'questions', 'options', 'short_links', 'poll_forms', 'link_visits', 'responses', 'answers', 'answer_choices', 'api_tokens', 'audit_logs'];
$dot = "digraph ERD {\n graph [rankdir=LR, bgcolor=\"#f6f8f4\", pad=0.5, nodesep=0.45, ranksep=1.1, fontname=Arial, label=\"POLLSPACE / VARIANT 5E\\nActual MySQL schema | PK primary | UK unique | FK foreign | ? nullable\\nEdges: parent 1 to child many; labels specify ON DELETE\", labelloc=t, fontsize=22, splines=polyline];\n node [shape=plain, fontname=Arial, fontsize=11];\n edge [fontname=Arial, fontsize=9, color=\"#729580\", arrowsize=0.8, dir=both, arrowtail=tee, arrowhead=crow];\n";
$metadata = ['tables' => [], 'foreign_keys' => $foreign];
foreach (['domain', 'framework'] as $group) {
    $dot .= 'subgraph cluster_'.$group.' { label="'.($group === 'domain' ? 'Application tables' : 'Laravel infrastructure tables').'"; color="#dce5d9"; style=rounded;'."\n";
    foreach ($tables as $table) {
        $name = $table->TABLE_NAME;
        if (in_array($name, $domain, true) !== ($group === 'domain')) {
            continue;
        }
        $columns = $db->select('SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION', [$schema, $name]);
        $indexes = $db->select('SHOW INDEX FROM `'.str_replace('`', '``', $name).'`');
        $metadata['tables'][$name] = ['columns' => $columns, 'indexes' => $indexes];
        $rows = '';
        foreach ($columns as $column) {
            $key = $column->COLUMN_KEY === 'PRI' ? 'PK' : ($column->COLUMN_KEY === 'UNI' ? 'UK' : '');
            foreach ($foreign as $f) {
                if ($f->TABLE_NAME === $name && $f->COLUMN_NAME === $column->COLUMN_NAME) {
                    $key = trim($key.' FK');
                }
            }
            $type = preg_replace('/enum\(.+\)/', 'enum', $column->COLUMN_TYPE);
            $rows .= '<TR><TD ALIGN="LEFT">'.htmlspecialchars($key).'</TD><TD PORT="'.$column->COLUMN_NAME.'" ALIGN="LEFT">'.htmlspecialchars($column->COLUMN_NAME).($column->IS_NULLABLE === 'YES' ? ' ?' : '').'</TD><TD ALIGN="LEFT"><FONT COLOR="#7a857c">'.htmlspecialchars($type).'</FONT></TD></TR>';
        }
        $unique = [];
        foreach ($indexes as $index) {
            if (! $index->Non_unique && $index->Key_name !== 'PRIMARY') {
                $unique[$index->Key_name][] = $index->Column_name;
            }
        }
        foreach ($unique as $fields) {
            if (count($fields) > 1) {
                $rows .= '<TR><TD COLSPAN="3" ALIGN="LEFT"><FONT POINT-SIZE="9" COLOR="#2e6b50">UQ ('.htmlspecialchars(implode(', ', $fields)).')</FONT></TD></TR>';
            }
        }
        $dot .= '"'.$name.'" [label=<<TABLE BORDER="1" COLOR="#cbd9cc" CELLBORDER="0" CELLSPACING="0" CELLPADDING="5" BGCOLOR="white"><TR><TD COLSPAN="3" BGCOLOR="#2e6b50"><FONT COLOR="white"><B>'.$name.'</B></FONT></TD></TR>'.$rows.'</TABLE>>];'."\n";
    }
    if ($group === 'framework') {
        $names = array_values(array_filter(array_map(fn ($t) => $t->TABLE_NAME, $tables), fn ($name) => ! in_array($name, $domain, true)));
        foreach (array_chunk($names, 2) as $pair) {
            $dot .= '{rank=same; "'.implode('"; "', $pair).'";}';
        }
        for ($i = 0; $i + 2 < count($names); $i += 2) {
            $dot .= '"'.$names[$i].'" -> "'.$names[$i + 2].'" [style=invis,weight=10];';
        }
    }
    $dot .= "}\n";
}
foreach ($foreign as $f) {
    $unique = false;
    $nullable = false;
    foreach ($metadata['tables'][$f->TABLE_NAME]['columns'] as $column) {
        if ($column->COLUMN_NAME === $f->COLUMN_NAME) {
            $unique = $column->COLUMN_KEY === 'UNI' || $column->COLUMN_KEY === 'PRI';
            $nullable = $column->IS_NULLABLE === 'YES';
        }
    }
    $dot .= '"'.$f->REFERENCED_TABLE_NAME.'":e -> "'.$f->TABLE_NAME.'":w [arrowhead='.($unique ? 'odottee' : 'odotcrow').', arrowtail='.($nullable ? 'odottee' : 'tee').', label="'.$f->COLUMN_NAME.'\\n'.$f->DELETE_RULE.'"];'."\n";
}
$dot .= "}\n";
file_put_contents(base_path('ERD_scheme.dot'), $dot);
file_put_contents(base_path('schema.json'), json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo count($tables).' tables, '.count($foreign).' foreign keys'.PHP_EOL;
